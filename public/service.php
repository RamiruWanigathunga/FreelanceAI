<?php
// Service listing and order form. When someone orders, we snapshot the title, price, and days onto ServiceOrders.
require __DIR__ . '/../src/bootstrap.php';

$serviceId = int_input('id');
$service = fetch_one(
    'SELECT s.*, sc.CategoryName, v.FullName, v.Headline, v.UserID AS FreelancerUserID,
            v.Rating, v.ReviewCount, v.CompletedJobs, v.AccountStatus
     FROM Services s
     JOIN ServiceCategories sc ON sc.CategoryID = s.CategoryID
     JOIN vw_FreelancerSummary v ON v.FreelancerID = s.FreelancerID
     WHERE s.ServiceID = ?',
    [$serviceId]
) ?? not_found();

$user = current_user();
$isMine = $user && $user['UserID'] == $service['FreelancerUserID'];
$canOrder = $service['IsActive'] && $service['AccountStatus'] === 'Active' && !$isMine;

if (!$service['IsActive'] && !$isMine) {
    not_found();
}

if (is_post() && $canOrder) {
    $clientId = require_client();

    $orderId = null;
    $ordered = transaction(function () use ($service, $clientId, &$orderId) {
        $orderId = fetch_value(
            'INSERT INTO ServiceOrders (ServiceID, ClientID, TitleAtOrder, PriceAtOrder, DeliveryDaysAtOrder, Notes)
             OUTPUT INSERTED.OrderID
             SELECT ServiceID, ?, Title, Price, DeliveryDays, ? FROM Services WHERE ServiceID = ? AND IsActive = 1',
            [$clientId, input('notes') ?: null, $service['ServiceID']]
        );
        query('INSERT INTO Payments (OrderID, Amount) SELECT OrderID, PriceAtOrder FROM ServiceOrders WHERE OrderID = ?', [$orderId]);
    });

    if ($ordered && $orderId) {
        flash('Order placed. Pay to let the freelancer start.');
        redirect('/order.php?id=' . $orderId);
    }
    if ($ordered) {
        flash('This service stopped taking orders.', 'error');
    }
    redirect('/service.php?id=' . $serviceId);
}

$reviews = fetch_all(
    'SELECT TOP 5 r.Rating, r.Comment, r.CreatedAt, u.FullName
     FROM Reviews r
     JOIN ServiceOrders o ON o.OrderID = r.OrderID
     JOIN Users u ON u.UserID = r.ReviewerID
     WHERE o.ServiceID = ? AND r.RevieweeID = ?
     ORDER BY r.CreatedAt DESC',
    [$serviceId, $service['FreelancerUserID']]
);

$title = $service['Title'];
require __DIR__ . '/../src/layout/header.php';
?>
<div class="grid gap-10 lg:grid-cols-[1fr_20rem]">
    <div class="space-y-8">
        <div>
            <p class="muted mb-1"><a class="hover:underline" href="/services.php?category=<?= $service['CategoryID'] ?>"><?= e($service['CategoryName']) ?></a></p>
            <h1 class="h1"><?= e($service['Title']) ?></h1>
            <?php if (!$service['IsActive']): ?>
                <p class="mt-2"><?= status_badge('Inactive') ?> <span class="muted">Only you can see this.</span></p>
            <?php endif; ?>
        </div>

        <a class="flex items-center gap-3" href="/freelancer.php?id=<?= $service['FreelancerID'] ?>">
            <?= avatar($service['FullName']) ?>
            <span>
                <span class="block font-medium hover:underline"><?= e($service['FullName']) ?></span>
                <span class="muted"><?= rating_text($service['Rating'], (int) $service['ReviewCount']) ?> &middot; <?= $service['CompletedJobs'] ?> jobs done</span>
            </span>
        </a>

        <p class="whitespace-pre-line leading-relaxed"><?= e($service['Description']) ?></p>

        <?php if ($reviews): ?>
            <section>
                <h2 class="h2 mb-3">Reviews</h2>
                <?php foreach ($reviews as $review): ?>
                    <div class="border-t border-hairline-soft py-3">
                        <p class="text-sm"><span class="font-medium"><?= e($review['FullName']) ?></span> <span class="stars"><?= str_repeat('★', (int) $review['Rating']) ?></span> <span class="text-muted"><?= nice_date($review['CreatedAt']) ?></span></p>
                        <?php if ($review['Comment']): ?><p class="muted mt-1"><?= e($review['Comment']) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </div>

    <aside>
        <div class="card space-y-4">
            <div class="flex items-baseline justify-between">
                <span class="text-2xl font-medium"><?= money($service['Price']) ?></span>
                <span class="muted"><?= $service['DeliveryDays'] ?> day delivery</span>
            </div>
            <?php if ($isMine): ?>
                <a class="btn-light w-full" href="/service-new.php?id=<?= $serviceId ?>">Edit service</a>
            <?php elseif ($canOrder): ?>
                <form method="post" class="space-y-3" data-confirm="Order this service for <?= money($service['Price']) ?>?">
                    <?= csrf_field() ?>
                    <label class="label" for="notes">Anything the freelancer should know?</label>
                    <textarea class="field" id="notes" name="notes" rows="3" maxlength="1000"></textarea>
                    <button class="btn w-full"><?= $user ? 'Order now' : 'Log in to order' ?></button>
                </form>
            <?php else: ?>
                <p class="muted">This service is not taking orders.</p>
            <?php endif; ?>
        </div>
    </aside>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
