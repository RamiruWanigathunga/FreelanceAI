<?php
// Lets either person on a project assignment or service order send a complaint to admins.
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$assignmentId = int_input('assignment') ?: null;
$orderId = int_input('order') ?: null;

if ($assignmentId) {
    $job = fetch_one(
        'SELECT p.Title, c.UserID AS ClientUserID, f.UserID AS FreelancerUserID, p.ProjectID
         FROM Assignments a
         JOIN Projects p ON p.ProjectID = a.ProjectID
         JOIN ClientProfiles c ON c.ClientID = p.ClientID
         JOIN Proposals pr ON pr.ProposalID = a.ProposalID
         JOIN FreelancerProfiles f ON f.FreelancerID = pr.FreelancerID
         WHERE a.AssignmentID = ?',
        [$assignmentId]
    );
    $back = $job ? '/project.php?id=' . $job['ProjectID'] : '/';
} else {
    $job = fetch_one(
        'SELECT o.TitleAtOrder AS Title, c.UserID AS ClientUserID, f.UserID AS FreelancerUserID
         FROM ServiceOrders o
         JOIN ClientProfiles c ON c.ClientID = o.ClientID
         JOIN Services s ON s.ServiceID = o.ServiceID
         JOIN FreelancerProfiles f ON f.FreelancerID = s.FreelancerID
         WHERE o.OrderID = ?',
        [$orderId]
    );
    $back = '/order.php?id=' . $orderId;
}

if (!$job || !in_array($user['UserID'], [$job['ClientUserID'], $job['FreelancerUserID']])) {
    not_found();
}

if (is_post()) {
    if (input('subject') === '' || input('details') === '') {
        flash('Add a subject and some details.', 'error');
    } else {
        query(
            'INSERT INTO Complaints (RaisedBy, AssignmentID, OrderID, Subject, Details) VALUES (?, ?, ?, ?, ?)',
            [$user['UserID'], $assignmentId, $assignmentId ? null : $orderId, input('subject'), input('details')]
        );
        flash('Sent. An admin will look at it and reply on your dashboard.');
        redirect($back);
    }
}

$title = 'Report a problem';
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mx-auto max-w-xl">
    <h1 class="h1 mb-1">Report a problem</h1>
    <p class="muted mb-6"><?= e($job['Title']) ?></p>

    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="label" for="subject">Subject</label>
            <input class="field" id="subject" name="subject" required maxlength="150">
        </div>
        <div>
            <label class="label" for="details">What happened?</label>
            <textarea class="field" id="details" name="details" rows="5" required maxlength="2000"></textarea>
        </div>
        <div class="flex gap-3">
            <button class="btn">Send to admin</button>
            <a class="btn-light" href="<?= e($back) ?>">Back</a>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
