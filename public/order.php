<?php
// Order tracking page. We block everyone except the buyer, the freelancer, and admins right after loading the row.
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/engagement.php';

$user = require_login();
$orderId = int_input('id');

$order = fetch_one(
    'SELECT o.*, s.FreelancerID, s.Price AS PriceNow, c.UserID AS ClientUserID, c.DisplayName AS ClientName,
            f.UserID AS FreelancerUserID, fu.FullName AS FreelancerName
     FROM ServiceOrders o
     JOIN Services s ON s.ServiceID = o.ServiceID
     JOIN ClientProfiles c ON c.ClientID = o.ClientID
     JOIN FreelancerProfiles f ON f.FreelancerID = s.FreelancerID
     JOIN Users fu ON fu.UserID = f.UserID
     WHERE o.OrderID = ?',
    [$orderId]
);

$isClient = $order && $user['UserID'] == $order['ClientUserID'];
$isFreelancer = $order && $user['UserID'] == $order['FreelancerUserID'];

if (!$order || (!$isClient && !$isFreelancer && !$user['IsAdmin'])) {
    not_found();
}

$job = ['order' => $orderId];
$payment = job_payment($job);
$here = '/order.php?id=' . $orderId;

function move_order(int $orderId, string $from, string $to, string $stampColumn): bool
{
    return query(
        "UPDATE ServiceOrders SET Status = ?, $stampColumn = SYSDATETIME() WHERE OrderID = ? AND Status = ?",
        [$to, $orderId, $from]
    )->rowCount() > 0;
}

if (is_post()) {
    $action = input('action');

    if ($action === 'pay' && $isClient) {
        pay_job($job);
    } elseif ($action === 'start' && $isFreelancer) {
        if ($payment['Status'] !== 'Paid') {
            flash('Wait for the client to pay before starting.', 'error');
        } elseif (move_order($orderId, 'Pending', 'In Progress', 'StartedAt')) {
            flash('Order started.');
        }
    } elseif ($action === 'deliver' && $isFreelancer && move_order($orderId, 'In Progress', 'Delivered', 'DeliveredAt')) {
        flash('Marked as delivered.');
    } elseif ($action === 'complete' && $isClient && move_order($orderId, 'Delivered', 'Completed', 'CompletedAt')) {
        flash('Order completed. Leave a review if you like.');
    } elseif ($action === 'cancel' && $isClient && $payment['Status'] === 'Pending') {
        transaction(function () use ($orderId) {
            if (query("UPDATE ServiceOrders SET Status = 'Cancelled' WHERE OrderID = ? AND Status = 'Pending'", [$orderId])->rowCount()) {
                query("UPDATE Payments SET Status = 'Failed' WHERE OrderID = ? AND Status = 'Pending'", [$orderId]);
                flash('Order cancelled.');
            }
        });
    } elseif ($action === 'review' && ($isClient || $isFreelancer) && $order['Status'] === 'Completed') {
        save_review($job, $user['UserID'], $isClient ? $order['FreelancerUserID'] : $order['ClientUserID']);
    }

    redirect($here);
}

$reviews = job_reviews($job);
$steps = ['Pending', 'In Progress', 'Delivered', 'Completed'];
$currentStep = array_search($order['Status'], $steps);

$title = 'Order #' . $orderId;
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mx-auto max-w-3xl space-y-8">
    <div>
        <p class="muted mb-1">Order #<?= $orderId ?> &middot; placed <?= nice_date($order['OrderedAt']) ?></p>
        <h1 class="h1"><?= e($order['TitleAtOrder']) ?></h1>
        <p class="muted mt-1">
            <?= e($order['ClientName']) ?> ordered from
            <a class="btn-link" href="/freelancer.php?id=<?= $order['FreelancerID'] ?>"><?= e($order['FreelancerName']) ?></a>
        </p>
    </div>

    <?php if ($order['Status'] === 'Cancelled'): ?>
        <p><?= status_badge('Cancelled') ?></p>
    <?php else: ?>
        <ol class="flex text-xs">
            <?php foreach ($steps as $i => $step): ?>
                <li class="flex-1 border-t-2 pt-2 <?= $i <= $currentStep ? 'border-brand text-ink' : 'border-hairline text-muted' ?>"><?= $step ?></li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <dl class="grid grid-cols-3 gap-4 text-sm">
        <div><dt class="text-steel">Price agreed</dt><dd class="font-medium"><?= money($order['PriceAtOrder']) ?></dd></div>
        <div><dt class="text-steel">Delivery</dt><dd><?= $order['DeliveryDaysAtOrder'] ?> days</dd></div>
        <div><dt class="text-steel">Listing price today</dt><dd><?= money($order['PriceNow']) ?></dd></div>
    </dl>

    <?php if ($order['Notes']): ?>
        <div>
            <p class="label">Notes from the client</p>
            <p class="text-sm"><?= e($order['Notes']) ?></p>
        </div>
    <?php endif; ?>

    <?php
    $nextAction = null;
    if ($isFreelancer && $order['Status'] === 'Pending' && $payment['Status'] === 'Paid') {
        $nextAction = ['start', 'Start work'];
    } elseif ($isFreelancer && $order['Status'] === 'In Progress') {
        $nextAction = ['deliver', 'Mark as delivered'];
    } elseif ($isClient && $order['Status'] === 'Delivered') {
        $nextAction = ['complete', 'Confirm completion'];
    }
    ?>
    <div class="flex gap-3">
        <?php if ($nextAction): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $nextAction[0] ?>">
                <button class="btn"><?= $nextAction[1] ?></button>
            </form>
        <?php endif; ?>
        <?php if ($isClient && $order['Status'] === 'Pending' && $payment['Status'] === 'Pending'): ?>
            <form method="post" data-confirm="Cancel this order?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <button class="btn-light">Cancel order</button>
            </form>
        <?php endif; ?>
    </div>

    <section class="card">
        <?php
        $isDone = $order['Status'] === 'Completed' && ($isClient || $isFreelancer);
        $otherName = $isClient ? $order['FreelancerName'] : $order['ClientName'];
        require __DIR__ . '/../src/partials/job-panel.php';
        ?>
    </section>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
