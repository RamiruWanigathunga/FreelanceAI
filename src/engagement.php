<?php
// Shared payment, review, and cancellation helpers. We pass either ['assignment' => id] or ['order' => id] into these.

function job_columns(array $job): array
{
    return isset($job['assignment'])
        ? [$job['assignment'], null]
        : [null, $job['order']];
}

function pay_job(array $job): void
{
    [$assignmentId, $orderId] = job_columns($job);
    $updated = query(
        "UPDATE Payments SET Status = 'Paid'
         WHERE Status = 'Pending' AND (AssignmentID = ? OR OrderID = ?)",
        [$assignmentId, $orderId]
    )->rowCount();
    flash($updated ? 'Payment recorded.' : 'Nothing to pay.', $updated ? 'ok' : 'error');
}

function save_review(array $job, int $reviewerId, int $revieweeId): void
{
    [$assignmentId, $orderId] = job_columns($job);
    $rating = int_input('rating');

    if ($rating < 1 || $rating > 5) {
        flash('Pick a rating from 1 to 5.', 'error');
        return;
    }

    if (attempt(fn () => query(
        'INSERT INTO Reviews (AssignmentID, OrderID, ReviewerID, RevieweeID, Rating, Comment) VALUES (?, ?, ?, ?, ?, ?)',
        [$assignmentId, $orderId, $reviewerId, $revieweeId, $rating, input('comment') ?: null]
    ))) {
        flash('Thanks, your review is posted.');
    }
}

function job_reviews(array $job): array
{
    [$assignmentId, $orderId] = job_columns($job);
    return fetch_all(
        'SELECT r.ReviewerID, r.Rating, r.Comment, r.CreatedAt, u.FullName
         FROM Reviews r JOIN Users u ON u.UserID = r.ReviewerID
         WHERE r.AssignmentID = ? OR r.OrderID = ?',
        [$assignmentId, $orderId]
    );
}

function job_payment(array $job): ?array
{
    [$assignmentId, $orderId] = job_columns($job);
    return fetch_one(
        'SELECT PaymentID, Amount, Status, PaidAt, dbo.fn_AmountOutstanding(?, ?) AS Outstanding
         FROM Payments WHERE AssignmentID = ? OR OrderID = ?',
        [$assignmentId, $orderId, $assignmentId, $orderId]
    );
}

function cancel_open_project(int $projectId, string $doneMessage, string $notOpenMessage): void
{
    $changed = 0;
    if (transaction(function () use ($projectId, &$changed) {
        $changed = query("UPDATE Projects SET Status = 'Cancelled' WHERE ProjectID = ? AND Status = 'Open'", [$projectId])->rowCount();
        if ($changed) {
            query("UPDATE Proposals SET Status = 'Rejected' WHERE ProjectID = ? AND Status = 'Submitted'", [$projectId]);
        }
    })) {
        flash($changed ? $doneMessage : $notOpenMessage, $changed ? 'ok' : 'error');
    }
}
