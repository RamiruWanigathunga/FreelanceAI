<?php
// Admin reporting page. We run sp_RevenueReport and summary queries, then pass the chart arrays as JSON.
require __DIR__ . '/../../src/bootstrap.php';

require_admin();

$from = input('from') ?: date('Y-m-01', strtotime('-5 months'));
$to = input('to') ?: date('Y-m-d');

$revenue = fetch_all('EXEC sp_RevenueReport @From = ?, @To = ?', [$from, $to]);
$byStatus = fetch_all(
    "SELECT Status, COUNT(*) AS Total FROM Projects GROUP BY Status
     ORDER BY CASE Status WHEN 'Open' THEN 1 WHEN 'In Progress' THEN 2 WHEN 'Delivered' THEN 3 WHEN 'Completed' THEN 4 ELSE 5 END"
);
$topFreelancers = fetch_all('SELECT TOP 5 * FROM vw_FreelancerSummary WHERE ReviewCount > 0 ORDER BY Rating DESC, ReviewCount DESC');
$topSkills = fetch_all(
    'SELECT TOP 5 s.SkillName, COUNT(DISTINCT ps.ProjectID) AS Projects,
            (SELECT COUNT(*) FROM FreelancerSkills fs WHERE fs.SkillID = s.SkillID) AS Freelancers
     FROM Skills s JOIN ProjectSkills ps ON ps.SkillID = s.SkillID
     GROUP BY s.SkillID, s.SkillName
     ORDER BY Projects DESC'
);
$categories = fetch_all(
    "SELECT sc.CategoryName, COUNT(DISTINCT sv.ServiceID) AS Services, COUNT(o.OrderID) AS Orders,
            ISNULL(SUM(CASE WHEN o.Status = 'Completed' THEN o.PriceAtOrder END), 0) AS CompletedValue
     FROM ServiceCategories sc
     LEFT JOIN Services sv ON sv.CategoryID = sc.CategoryID
     LEFT JOIN ServiceOrders o ON o.ServiceID = sv.ServiceID
     GROUP BY sc.CategoryName
     HAVING COUNT(DISTINCT sv.ServiceID) > 0
     ORDER BY Orders DESC"
);
$topClients = fetch_all(
    "SELECT TOP 5 ClientName, COUNT(*) AS Payments, SUM(Amount) AS Total
     FROM vw_PaymentSummary WHERE Status = 'Paid'
     GROUP BY ClientName ORDER BY Total DESC"
);

$revLabels = [];
$revProjects = [];
$revServices = [];
foreach ($revenue as $row) {
    $revLabels[] = date('M Y', strtotime($row['MonthStart']));
    $revProjects[] = (float) $row['ProjectTotal'];
    $revServices[] = (float) $row['ServiceTotal'];
}

$statusLabels = [];
$statusCounts = [];
foreach ($byStatus as $row) {
    $statusLabels[] = $row['Status'];
    $statusCounts[] = (int) $row['Total'];
}

$chartData = [
    'revenue' => [
        'labels' => $revLabels,
        'projects' => $revProjects,
        'services' => $revServices,
    ],
    'status' => [
        'labels' => $statusLabels,
        'values' => $statusCounts,
    ],
];

$title = 'Reports';
require __DIR__ . '/../../src/layout/header.php';
require __DIR__ . '/../../src/partials/admin-nav.php';
?>
<form class="mb-8 flex flex-wrap items-end gap-3">
    <div>
        <label class="label" for="from">From</label>
        <input class="field" id="from" name="from" type="date" value="<?= e($from) ?>">
    </div>
    <div>
        <label class="label" for="to">To</label>
        <input class="field" id="to" name="to" type="date" value="<?= e($to) ?>">
    </div>
    <button class="btn">Update</button>
</form>

<div class="mb-12 grid gap-8 lg:grid-cols-[2fr_1fr]">
    <section class="card">
        <h2 class="font-medium">Money paid per month</h2>
        <p class="muted mb-4">Simulated payments marked Paid, from sp_RevenueReport</p>
        <div class="h-64"><canvas id="revenue-chart" aria-label="Bar chart of money paid per month, projects and services" role="img"></canvas></div>
        <details class="mt-4 text-sm">
            <summary class="cursor-pointer text-steel">Show as table</summary>
            <table class="table mt-2">
                <thead><tr><th>Month</th><th>Projects</th><th>Services</th><th>Total</th><th>Payments</th></tr></thead>
                <tbody>
                <?php foreach ($revenue as $row): ?>
                    <tr><td><?= date('M Y', strtotime($row['MonthStart'])) ?></td><td><?= money($row['ProjectTotal']) ?></td><td><?= money($row['ServiceTotal']) ?></td><td class="font-medium"><?= money($row['Total']) ?></td><td><?= $row['PaymentCount'] ?></td></tr>
                <?php endforeach; ?>
                <tr><td class="font-medium">Total</td><td><?= money(array_sum(array_column($revenue, 'ProjectTotal'))) ?></td><td><?= money(array_sum(array_column($revenue, 'ServiceTotal'))) ?></td><td class="font-medium"><?= money(array_sum(array_column($revenue, 'Total'))) ?></td><td><?= array_sum(array_column($revenue, 'PaymentCount')) ?></td></tr>
                </tbody>
            </table>
        </details>
    </section>

    <section class="card">
        <h2 class="font-medium">Projects by status</h2>
        <p class="muted mb-4">All time</p>
        <div class="h-64"><canvas id="status-chart" aria-label="Bar chart of projects by status" role="img"></canvas></div>
    </section>
</div>

<div class="grid gap-10 lg:grid-cols-2">
    <section>
        <h2 class="h2 mb-3">Top rated freelancers</h2>
        <table class="table">
            <thead><tr><th>Freelancer</th><th>Rating</th><th>Reviews</th><th>Jobs</th><th>Earned</th></tr></thead>
            <tbody>
            <?php foreach ($topFreelancers as $row): ?>
                <tr><td><?= e($row['FullName']) ?></td><td><?= number_format($row['Rating'], 1) ?></td><td><?= $row['ReviewCount'] ?></td><td><?= $row['CompletedJobs'] ?></td><td><?= money($row['TotalEarned']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2 class="h2 mb-3">Biggest clients</h2>
        <table class="table">
            <thead><tr><th>Client</th><th>Payments</th><th>Total paid</th></tr></thead>
            <tbody>
            <?php foreach ($topClients as $row): ?>
                <tr><td><?= e($row['ClientName']) ?></td><td><?= $row['Payments'] ?></td><td><?= money($row['Total']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2 class="h2 mb-3">Most requested skills</h2>
        <p class="muted mb-2">Demand (projects asking for it) next to supply (freelancers who have it)</p>
        <table class="table">
            <thead><tr><th>Skill</th><th>Projects</th><th>Freelancers</th></tr></thead>
            <tbody>
            <?php foreach ($topSkills as $row): ?>
                <tr><td><?= e($row['SkillName']) ?></td><td><?= $row['Projects'] ?></td><td><?= $row['Freelancers'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2 class="h2 mb-3">Services by category</h2>
        <table class="table">
            <thead><tr><th>Category</th><th>Services</th><th>Orders</th><th>Completed value</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $row): ?>
                <tr><td><?= e($row['CategoryName']) ?></td><td><?= $row['Services'] ?></td><td><?= $row['Orders'] ?></td><td><?= money($row['CompletedValue']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<script type="application/json" id="chart-data"><?= json_encode($chartData, JSON_HEX_TAG) ?></script>
<script src="/assets/vendor/chart.umd.js"></script>
<script src="/assets/reports.js"></script>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
