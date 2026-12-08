<?php
// Admin overview of projects and services. Taking down a project cancels it and rejects open proposals.
require __DIR__ . '/../../src/bootstrap.php';
require __DIR__ . '/../../src/engagement.php';

require_admin();

if (is_post()) {
    if (input('action') === 'cancel_project') {
        cancel_open_project(int_input('id'), 'Project taken down.', 'Only open projects can be taken down.');
    } elseif (input('action') === 'toggle_service') {
        query('UPDATE Services SET IsActive = 1 - IsActive WHERE ServiceID = ?', [int_input('id')]);
        flash('Service updated.');
    }
    redirect('/admin/listings.php');
}

$projects = fetch_all('SELECT TOP 50 * FROM vw_ClientProjectSummary ORDER BY CreatedAt DESC');
$services = fetch_all(
    'SELECT s.ServiceID, s.Title, s.Price, s.IsActive, sc.CategoryName, u.FullName,
            (SELECT COUNT(*) FROM ServiceOrders o WHERE o.ServiceID = s.ServiceID) AS OrderCount
     FROM Services s
     JOIN ServiceCategories sc ON sc.CategoryID = s.CategoryID
     JOIN FreelancerProfiles f ON f.FreelancerID = s.FreelancerID
     JOIN Users u ON u.UserID = f.UserID
     ORDER BY s.CreatedAt DESC'
);

$title = 'Projects & services';
require __DIR__ . '/../../src/layout/header.php';
require __DIR__ . '/../../src/partials/admin-nav.php';
?>
<h2 class="h2 mb-3">Projects</h2>
<table class="table mb-12">
    <thead><tr><th>Project</th><th>Client</th><th>Status</th><th>Proposals</th><th>Freelancer</th><th>Price</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($projects as $project): ?>
        <tr>
            <td><a class="hover:underline" href="/project.php?id=<?= $project['ProjectID'] ?>"><?= e($project['Title']) ?></a></td>
            <td><?= e($project['ClientName']) ?></td>
            <td><?= status_badge($project['Status']) ?> <?= $project['IsOverdue'] ? '<span class="badge badge-red">Overdue</span>' : '' ?></td>
            <td><?= $project['ProposalCount'] ?></td>
            <td><?= e($project['FreelancerName'] ?? '–') ?></td>
            <td><?= $project['AgreedPrice'] ? money($project['AgreedPrice']) : '' ?></td>
            <td class="text-right">
                <?php if ($project['Status'] === 'Open'): ?>
                    <form method="post" data-confirm="Take this project down?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel_project">
                        <input type="hidden" name="id" value="<?= $project['ProjectID'] ?>">
                        <button class="btn-link">Take down</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<h2 class="h2 mb-3">Services</h2>
<table class="table">
    <thead><tr><th>Service</th><th>Freelancer</th><th>Category</th><th>Price</th><th>Orders</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($services as $service): ?>
        <tr>
            <td><?= e($service['Title']) ?> <?= $service['IsActive'] ? '' : status_badge('Hidden') ?></td>
            <td><?= e($service['FullName']) ?></td>
            <td><?= e($service['CategoryName']) ?></td>
            <td><?= money($service['Price']) ?></td>
            <td><?= $service['OrderCount'] ?></td>
            <td class="text-right">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle_service">
                    <input type="hidden" name="id" value="<?= $service['ServiceID'] ?>">
                    <button class="btn-link"><?= $service['IsActive'] ? 'Hide' : 'Show' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
