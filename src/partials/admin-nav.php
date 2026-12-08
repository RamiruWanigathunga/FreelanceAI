<?php
$adminPages = [
    '/admin/' => 'Overview',
    '/admin/users.php' => 'Users',
    '/admin/listings.php' => 'Projects & services',
    '/admin/catalog.php' => 'Skills & categories',
    '/admin/payments.php' => 'Payments',
    '/admin/complaints.php' => 'Complaints',
    '/admin/reports.php' => 'Reports',
];
$here = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$here = $here === '/admin/index.php' ? '/admin/' : $here;
?>
<nav class="mb-10 flex flex-wrap gap-2">
    <?php foreach ($adminPages as $href => $label): ?>
        <a href="<?= $href ?>" class="tab <?= $here === $href ? 'tab-active' : '' ?>"><?= $label ?></a>
    <?php endforeach; ?>
</nav>
