<?php
// User dashboard with Hiring and Working tabs. We load data for whichever tab is open.
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$userId = $user['UserID'];
$tab = input('tab') ?: ($user['ClientID'] || !$user['FreelancerID'] ? 'hiring' : 'working');

if ($tab === 'hiring') {
    $projects = fetch_all(
        'SELECT ProjectID, Title, Status, ProposalCount, FreelancerName, AgreedPrice, DueDate, IsOverdue
         FROM vw_ClientProjectSummary WHERE ClientUserID = ? ORDER BY CreatedAt DESC',
        [$userId]
    );
    $orders = fetch_all(
        'SELECT o.OrderID, o.TitleAtOrder, o.PriceAtOrder, o.Status, o.OrderedAt, u.FullName AS OtherParty
         FROM ServiceOrders o
         JOIN ClientProfiles c ON c.ClientID = o.ClientID
         JOIN Services s ON s.ServiceID = o.ServiceID
         JOIN FreelancerProfiles f ON f.FreelancerID = s.FreelancerID
         JOIN Users u ON u.UserID = f.UserID
         WHERE c.UserID = ? ORDER BY o.OrderedAt DESC',
        [$userId]
    );
    $payments = fetch_all('SELECT * FROM vw_PaymentSummary WHERE ClientUserID = ? ORDER BY CreatedAt DESC', [$userId]);
} else {
    $proposals = fetch_all(
        "SELECT pr.Price, pr.Status, pr.SubmittedAt, p.ProjectID, p.Title, p.Status AS ProjectStatus, p.DueDate
         FROM Proposals pr
         JOIN Projects p ON p.ProjectID = pr.ProjectID
         JOIN FreelancerProfiles f ON f.FreelancerID = pr.FreelancerID
         WHERE f.UserID = ? AND pr.Status <> 'Withdrawn'
         ORDER BY CASE pr.Status WHEN 'Accepted' THEN 0 WHEN 'Submitted' THEN 1 ELSE 2 END, pr.SubmittedAt DESC",
        [$userId]
    );
    $orders = fetch_all(
        'SELECT o.OrderID, o.TitleAtOrder, o.PriceAtOrder, o.Status, o.OrderedAt, c.DisplayName AS OtherParty
         FROM ServiceOrders o
         JOIN Services s ON s.ServiceID = o.ServiceID
         JOIN FreelancerProfiles f ON f.FreelancerID = s.FreelancerID
         JOIN ClientProfiles c ON c.ClientID = o.ClientID
         WHERE f.UserID = ? ORDER BY o.OrderedAt DESC',
        [$userId]
    );
    $services = fetch_all(
        'SELECT s.ServiceID, s.Title, s.Price, s.IsActive,
                (SELECT COUNT(*) FROM ServiceOrders o WHERE o.ServiceID = s.ServiceID) AS OrderCount
         FROM Services s JOIN FreelancerProfiles f ON f.FreelancerID = s.FreelancerID
         WHERE f.UserID = ? ORDER BY s.IsActive DESC, s.CreatedAt DESC',
        [$userId]
    );
    $payments = fetch_all('SELECT * FROM vw_PaymentSummary WHERE FreelancerUserID = ? ORDER BY CreatedAt DESC', [$userId]);
    $summary = fetch_one('SELECT * FROM vw_FreelancerSummary WHERE UserID = ?', [$userId]);
}

$complaints = fetch_all('SELECT Subject, Status, AdminNote, CreatedAt FROM Complaints WHERE RaisedBy = ? ORDER BY CreatedAt DESC', [$userId]);
$paidTotal = 0;
foreach ($payments as $p) {
    if ($p['Status'] === 'Paid') {
        $paidTotal += $p['Amount'];
    }
}

$title = 'Dashboard';
require __DIR__ . '/../src/layout/header.php';
?>
<h1 class="h1 mb-6">Hi, <?= e(explode(' ', $user['FullName'])[0]) ?></h1>

<nav class="mb-10 flex gap-2">
    <a href="?tab=hiring" class="tab <?= $tab === 'hiring' ? 'tab-active' : '' ?>">Hiring</a>
    <a href="?tab=working" class="tab <?= $tab === 'working' ? 'tab-active' : '' ?>">Working</a>
</nav>

<?php if ($tab === 'hiring'): ?>

    <?php if (!$user['ClientID']): ?>
        <p class="muted">You haven't hired anyone yet. <a class="btn-link" href="/project-new.php">Post a project</a> or <a class="btn-link" href="/services.php">browse services</a>.</p>
    <?php else: ?>
        <section class="mb-12">
            <div class="mb-3 flex items-baseline justify-between">
                <h2 class="h2">Your projects</h2>
                <a class="btn-link" href="/project-new.php">Post a project</a>
            </div>
            <?php if (!$projects): ?><p class="muted">No projects yet.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Project</th><th>Status</th><th>Proposals</th><th>Freelancer</th><th>Due</th></tr></thead>
                <tbody>
                <?php foreach ($projects as $project): ?>
                    <tr>
                        <td><a class="hover:underline" href="/project.php?id=<?= $project['ProjectID'] ?>"><?= e($project['Title']) ?></a></td>
                        <td><?= status_badge($project['Status']) ?> <?= $project['IsOverdue'] ? '<span class="badge badge-red">Overdue</span>' : '' ?></td>
                        <td><?= $project['ProposalCount'] ?></td>
                        <td><?= e($project['FreelancerName'] ?? '–') ?></td>
                        <td><?= nice_date($project['DueDate']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
    <?php endif; ?>

<?php else: ?>

    <?php if (!$user['FreelancerID']): ?>
        <p class="muted">Want to take on work? <a class="btn-link" href="/account.php?setup=freelancer">Set up a freelancer profile</a>.</p>
    <?php else: ?>
        <dl class="mb-12 grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div class="card"><dt class="muted">Rating</dt><dd class="text-xl font-medium"><?= $summary['Rating'] ? number_format($summary['Rating'], 1) . ' ★' : '–' ?></dd></div>
            <div class="card"><dt class="muted">Reviews</dt><dd class="text-xl font-medium"><?= $summary['ReviewCount'] ?></dd></div>
            <div class="card"><dt class="muted">Jobs done</dt><dd class="text-xl font-medium"><?= $summary['CompletedJobs'] ?></dd></div>
            <div class="card"><dt class="muted">Earned</dt><dd class="text-xl font-medium"><?= money($summary['TotalEarned']) ?></dd></div>
        </dl>

        <section class="mb-12">
            <div class="mb-3 flex items-baseline justify-between">
                <h2 class="h2">Your proposals</h2>
                <a class="btn-link" href="/projects.php">Find work</a>
            </div>
            <?php if (!$proposals): ?><p class="muted">No proposals yet.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Project</th><th>Your price</th><th>Proposal</th><th>Project</th><th>Due</th></tr></thead>
                <tbody>
                <?php foreach ($proposals as $proposal): ?>
                    <tr>
                        <td><a class="hover:underline" href="/project.php?id=<?= $proposal['ProjectID'] ?>"><?= e($proposal['Title']) ?></a></td>
                        <td><?= money($proposal['Price']) ?></td>
                        <td><?= status_badge($proposal['Status']) ?></td>
                        <td><?= $proposal['Status'] === 'Accepted' ? status_badge($proposal['ProjectStatus']) : '' ?></td>
                        <td><?= $proposal['Status'] === 'Accepted' ? nice_date($proposal['DueDate']) : '' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>

        <section class="mb-12">
            <div class="mb-3 flex items-baseline justify-between">
                <h2 class="h2">Your services</h2>
                <a class="btn-link" href="/service-new.php">List a service</a>
            </div>
            <?php if (!$services): ?><p class="muted">You haven't listed any services.</p><?php else: ?>
            <table class="table">
                <thead><tr><th>Service</th><th>Price</th><th>Orders</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><a class="hover:underline" href="/service.php?id=<?= $service['ServiceID'] ?>"><?= e($service['Title']) ?></a></td>
                        <td><?= money($service['Price']) ?></td>
                        <td><?= $service['OrderCount'] ?></td>
                        <td><?= $service['IsActive'] ? '' : status_badge('Hidden') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
    <?php endif; ?>

<?php endif; ?>

<?php if (($tab === 'hiring' && $user['ClientID']) || ($tab === 'working' && $user['FreelancerID'])): ?>
    <section class="mb-12">
        <h2 class="h2 mb-3"><?= $tab === 'hiring' ? 'Services you ordered' : 'Orders for your services' ?></h2>
        <?php if (!$orders): ?><p class="muted">No orders yet.</p><?php else: ?>
        <table class="table">
            <thead><tr><th>Service</th><th><?= $tab === 'hiring' ? 'Freelancer' : 'Client' ?></th><th>Price</th><th>Status</th><th>Ordered</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><a class="hover:underline" href="/order.php?id=<?= $order['OrderID'] ?>"><?= e($order['TitleAtOrder']) ?></a></td>
                    <td><?= e($order['OtherParty']) ?></td>
                    <td><?= money($order['PriceAtOrder']) ?></td>
                    <td><?= status_badge($order['Status']) ?></td>
                    <td><?= nice_date($order['OrderedAt']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if ($payments): ?>
    <section class="mb-12">
        <div class="mb-3 flex items-baseline justify-between">
            <h2 class="h2">Payments</h2>
            <p class="muted"><?= money($paidTotal) ?> <?= $tab === 'hiring' ? 'paid' : 'received' ?></p>
        </div>
        <table class="table">
            <thead><tr><th>For</th><th><?= $tab === 'hiring' ? 'To' : 'From' ?></th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $payment): ?>
                <tr>
                    <td><?= e($payment['Title']) ?> <span class="text-muted">(<?= $payment['PaidFor'] ?>)</span></td>
                    <td><?= e($tab === 'hiring' ? $payment['FreelancerName'] : $payment['ClientName']) ?></td>
                    <td><?= money($payment['Amount']) ?></td>
                    <td><?= status_badge($payment['Status']) ?></td>
                    <td><?= nice_date($payment['PaidAt'] ?? $payment['CreatedAt']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>

<?php if ($complaints): ?>
    <section>
        <h2 class="h2 mb-3">Problems you reported</h2>
        <table class="table">
            <thead><tr><th>Subject</th><th>Status</th><th>Admin note</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($complaints as $complaint): ?>
                <tr>
                    <td><?= e($complaint['Subject']) ?></td>
                    <td><?= status_badge($complaint['Status']) ?></td>
                    <td class="text-steel"><?= e($complaint['AdminNote'] ?? '') ?></td>
                    <td><?= nice_date($complaint['CreatedAt']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
