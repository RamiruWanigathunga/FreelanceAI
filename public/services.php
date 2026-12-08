<?php
require __DIR__ . '/../src/bootstrap.php';

$search = input('q');
$categoryId = int_input('category');
$maxPrice = int_input('price');
$maxDays = int_input('days');

$sorts = [
    'rating' => 'v.Rating DESC, v.ReviewCount DESC',
    'cheap' => 's.Price ASC',
    'fast' => 's.DeliveryDays ASC',
];
$sort = array_key_exists(input('sort'), $sorts) ? input('sort') : 'rating';

$where = ['s.IsActive = 1', "v.AccountStatus = 'Active'"];
$params = [];

if ($search !== '') {
    $where[] = '(s.Title LIKE ? OR s.Description LIKE ? OR v.FullName LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
if ($categoryId) {
    $where[] = 's.CategoryID = ?';
    $params[] = $categoryId;
}
if ($maxPrice) {
    $where[] = 's.Price <= ?';
    $params[] = $maxPrice;
}
if ($maxDays) {
    $where[] = 's.DeliveryDays <= ?';
    $params[] = $maxDays;
}

$services = fetch_all(
    'SELECT s.ServiceID, s.Title, s.Price, s.DeliveryDays, sc.CategoryName, v.FullName, v.Rating, v.ReviewCount
     FROM Services s
     JOIN ServiceCategories sc ON sc.CategoryID = s.CategoryID
     JOIN vw_FreelancerSummary v ON v.FreelancerID = s.FreelancerID
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY ' . $sorts[$sort],
    $params
);
$categories = fetch_all('SELECT CategoryID, CategoryName FROM ServiceCategories WHERE IsActive = 1 ORDER BY CategoryName');

$title = 'Services';
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mb-6 flex items-baseline justify-between">
    <h1 class="h1">Services</h1>
    <a class="btn-link" href="/service-new.php">List a service</a>
</div>

<form class="mb-8 flex flex-wrap gap-3">
    <label class="sr-only" for="q">Keyword</label>
    <input class="search w-64" id="q" name="q" type="search" placeholder="Keyword or freelancer" value="<?= e($search) ?>">
    <label class="sr-only" for="category">Category</label>
    <select class="filter" id="category" name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= $category['CategoryID'] ?>" <?= $categoryId === (int) $category['CategoryID'] ? 'selected' : '' ?>><?= e($category['CategoryName']) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="price">Price</label>
    <select class="filter" id="price" name="price">
        <option value="">Any price</option>
        <?php foreach ([100, 300, 500] as $amount): ?>
            <option value="<?= $amount ?>" <?= $maxPrice === $amount ? 'selected' : '' ?>>Up to <?= money($amount) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="days">Delivery</label>
    <select class="filter" id="days" name="days">
        <option value="">Any delivery time</option>
        <?php foreach ([3, 7, 14] as $days): ?>
            <option value="<?= $days ?>" <?= $maxDays === $days ? 'selected' : '' ?>>Within <?= $days ?> days</option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="sort">Sort</label>
    <select class="filter" id="sort" name="sort">
        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Best rated</option>
        <option value="cheap" <?= $sort === 'cheap' ? 'selected' : '' ?>>Lowest price</option>
        <option value="fast" <?= $sort === 'fast' ? 'selected' : '' ?>>Fastest</option>
    </select>
    <?= search_button('Filter services') ?>
</form>

<?php if (!$services): ?>
    <p class="muted">No services match that. Try fewer filters.</p>
<?php endif; ?>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($services as $service): ?>
        <a class="card-link flex flex-col" href="/service.php?id=<?= $service['ServiceID'] ?>">
            <p class="text-xs text-steel"><?= e($service['CategoryName']) ?></p>
            <p class="mt-1 font-medium text-ink"><?= e($service['Title']) ?></p>
            <p class="mt-3 flex items-center gap-2 text-sm"><?= avatar($service['FullName'], 'size-6 text-[10px]') ?> <?= e($service['FullName']) ?></p>
            <p class="mt-auto flex justify-between pt-4 text-sm">
                <span class="text-steel"><?= rating_text($service['Rating'], (int) $service['ReviewCount']) ?></span>
                <span><span class="text-steel"><?= $service['DeliveryDays'] ?>d &middot;</span> <span class="font-medium"><?= money($service['Price']) ?></span></span>
            </p>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
