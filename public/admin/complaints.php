<?php
require __DIR__ . '/../../src/bootstrap.php';

require_admin();

if (is_post()) {
    if (input('note') === '') {
        flash('Write a short note for the user before closing.', 'error');
    } else {
        query(
            "UPDATE Complaints SET Status = 'Resolved', AdminNote = ?, ResolvedAt = SYSDATETIME()
             WHERE ComplaintID = ? AND Status = 'Open'",
            [input('note'), int_input('id')]
        );
        flash('Complaint resolved.');
    }
    redirect('/admin/complaints.php');
}

$complaints = fetch_all(
    "SELECT cm.*, u.FullName,
            COALESCE(p.Title, o.TitleAtOrder) AS JobTitle,
            CASE WHEN cm.AssignmentID IS NOT NULL THEN '/project.php?id=' + CAST(p.ProjectID AS VARCHAR(10))
                 ELSE '/order.php?id=' + CAST(cm.OrderID AS VARCHAR(10)) END AS JobLink
     FROM Complaints cm
     JOIN Users u ON u.UserID = cm.RaisedBy
     LEFT JOIN Assignments a ON a.AssignmentID = cm.AssignmentID
     LEFT JOIN Projects p ON p.ProjectID = a.ProjectID
     LEFT JOIN ServiceOrders o ON o.OrderID = cm.OrderID
     ORDER BY CASE cm.Status WHEN 'Open' THEN 0 ELSE 1 END, cm.CreatedAt DESC"
);

$title = 'Complaints';
require __DIR__ . '/../../src/layout/header.php';
require __DIR__ . '/../../src/partials/admin-nav.php';
?>
<div class="space-y-4">
    <?php foreach ($complaints as $complaint): ?>
        <div class="card">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="font-medium"><?= e($complaint['Subject']) ?> <?= status_badge($complaint['Status']) ?></p>
                    <p class="muted"><?= e($complaint['FullName']) ?> about <a class="btn-link" href="<?= e($complaint['JobLink']) ?>"><?= e($complaint['JobTitle']) ?></a> &middot; <?= nice_date($complaint['CreatedAt']) ?></p>
                </div>
            </div>
            <p class="mt-3 text-sm"><?= e($complaint['Details']) ?></p>
            <?php if ($complaint['Status'] === 'Resolved'): ?>
                <p class="mt-3 border-l-2 border-brand pl-3 text-sm text-slate"><?= e($complaint['AdminNote']) ?></p>
            <?php else: ?>
                <form method="post" class="mt-4 flex gap-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $complaint['ComplaintID'] ?>">
                    <label class="sr-only" for="note-<?= $complaint['ComplaintID'] ?>">Note to user</label>
                    <input class="field" id="note-<?= $complaint['ComplaintID'] ?>" name="note" required placeholder="What was done about it">
                    <button class="btn-light shrink-0">Resolve</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
