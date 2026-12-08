<?php
require __DIR__ . '/../../src/bootstrap.php';

require_admin();

$counts = fetch_one(
    "SELECT
        (SELECT COUNT(*) FROM Users) AS Users,
        (SELECT COUNT(*) FROM Users WHERE AccountStatus = 'Suspended') AS Suspended,
        (SELECT COUNT(*) FROM ClientProfiles) AS Clients,
        (SELECT COUNT(*) FROM FreelancerProfiles) AS Freelancers,
        (SELECT COUNT(*) FROM Services WHERE IsActive = 1) AS LiveServices,
        (SELECT COUNT(*) FROM Complaints WHERE Status = 'Open') AS OpenComplaints,
        (SELECT ISNULL(SUM(Amount), 0) FROM Payments WHERE Status = 'Paid') AS PaidTotal,
        (SELECT ISNULL(SUM(Amount), 0) FROM Payments WHERE Status = 'Pending') AS PendingTotal"
);

$groups = [
    'Projects' => fetch_all('SELECT Status, COUNT(*) AS Total FROM Projects GROUP BY Status'),
    'Proposals' => fetch_all('SELECT Status, COUNT(*) AS Total FROM Proposals GROUP BY Status'),
    'Service orders' => fetch_all('SELECT Status, COUNT(*) AS Total FROM ServiceOrders GROUP BY Status'),
    'Payments' => fetch_all('SELECT Status, COUNT(*) AS Total FROM Payments GROUP BY Status'),
];

$recentProposals = fetch_all(
    'SELECT TOP 8 pr.Price, pr.Status, pr.SubmittedAt, p.ProjectID, p.Title, u.FullName
     FROM Proposals pr
     JOIN Projects p ON p.ProjectID = pr.ProjectID
     JOIN FreelancerProfiles f ON f.FreelancerID = pr.FreelancerID
     JOIN Users u ON u.UserID = f.UserID
     ORDER BY pr.SubmittedAt DESC'
);

$title = 'Admin';
require __DIR__ . '/../../src/layout/header.php';
require __DIR__ . '/../../src/partials/admin-nav.php';
?>
<dl class="mb-10 grid grid-cols-2 gap-4 sm:grid-cols-4">
    <div class="card"><dt class="muted">Users</dt><dd class="text-2xl font-medium"><?= $counts['Users'] ?></dd><dd class="text-xs text-steel"><?= $counts['Clients'] ?> hiring &middot; <?= $counts['Freelancers'] ?> working &middot; <?= $counts['Suspended'] ?> suspended</dd></div>
    <div class="card"><dt class="muted">Live services</dt><dd class="text-2xl font-medium"><?= $counts['LiveServices'] ?></dd></div>
    <div class="card"><dt class="muted">Paid so far</dt><dd class="text-2xl font-medium"><?= money($counts['PaidTotal']) ?></dd><dd class="text-xs text-steel"><?= money($counts['PendingTotal']) ?> pending</dd></div>
    <div class="card"><dt class="muted">Open complaints</dt><dd class="text-2xl font-medium"><?= $counts['OpenComplaints'] ?></dd><dd><a class="btn-link text-xs" href="/admin/complaints.php">Review</a></dd></div>
</dl>

<div class="mb-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <?php foreach ($groups as $label => $rows): ?>
        <div class="card">
            <h2 class="mb-3 font-medium"><?= $label ?></h2>
            <ul class="space-y-1.5 text-sm">
                <?php foreach ($rows as $row): ?>
                    <li class="flex justify-between"><?= status_badge($row['Status']) ?><span><?= $row['Total'] ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endforeach; ?>
</div>

<h2 class="h2 mb-3">Latest proposals</h2>
<table class="table">
    <thead><tr><th>Project</th><th>Freelancer</th><th>Price</th><th>Status</th><th>Sent</th></tr></thead>
    <tbody>
    <?php foreach ($recentProposals as $proposal): ?>
        <tr>
            <td><a class="hover:underline" href="/project.php?id=<?= $proposal['ProjectID'] ?>"><?= e($proposal['Title']) ?></a></td>
            <td><?= e($proposal['FullName']) ?></td>
            <td><?= money($proposal['Price']) ?></td>
            <td><?= status_badge($proposal['Status']) ?></td>
            <td><?= nice_date($proposal['SubmittedAt']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
