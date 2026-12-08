<?php
// Admin payment log from vw_PaymentSummary. Only Pending rows can be marked Failed; Paid rows are locked by the trigger.
require __DIR__ . '/../../src/bootstrap.php';

require_admin();

if (is_post()) {
    $changed = query("UPDATE Payments SET Status = 'Failed' WHERE PaymentID = ? AND Status = 'Pending'", [int_input('id')])->rowCount();
    flash($changed ? 'Payment marked as failed.' : 'Only pending payments can be changed.', $changed ? 'ok' : 'error');
    redirect('/admin/payments.php');
}

$status = in_array(input('status'), ['Pending', 'Paid', 'Failed']) ? input('status') : '';
$payments = fetch_all(
    'SELECT * FROM vw_PaymentSummary WHERE ? = \'\' OR Status = ? ORDER BY CreatedAt DESC',
    [$status, $status]
);

$title = 'Payments';
require __DIR__ . '/../../src/layout/header.php';
require __DIR__ . '/../../src/partials/admin-nav.php';
?>
<div class="mb-6 flex gap-2 text-sm">
    <?php foreach (['' => 'All', 'Pending' => 'Pending', 'Paid' => 'Paid', 'Failed' => 'Failed'] as $value => $label): ?>
        <a href="?status=<?= $value ?>" class="tab <?= $status === $value ? 'tab-active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>

<table class="table">
    <thead><tr><th>#</th><th>For</th><th>Client</th><th>Freelancer</th><th>Amount</th><th>Status</th><th>Created</th><th>Paid</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payments as $payment): ?>
        <tr>
            <td class="text-muted"><?= $payment['PaymentID'] ?></td>
            <td><?= e($payment['Title']) ?> <span class="text-muted">(<?= $payment['PaidFor'] ?>)</span></td>
            <td><?= e($payment['ClientName']) ?></td>
            <td><?= e($payment['FreelancerName']) ?></td>
            <td><?= money($payment['Amount']) ?></td>
            <td><?= status_badge($payment['Status']) ?></td>
            <td><?= nice_date($payment['CreatedAt']) ?></td>
            <td><?= nice_date($payment['PaidAt']) ?></td>
            <td class="text-right">
                <?php if ($payment['Status'] === 'Pending'): ?>
                    <form method="post" data-confirm="Mark payment #<?= $payment['PaymentID'] ?> as failed?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= $payment['PaymentID'] ?>">
                        <button class="btn-link">Mark failed</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
