<?php
// Create or edit a service. We hide services with IsActive = 0 instead of deleting them so past orders stay linked.
require __DIR__ . '/../src/bootstrap.php';

$freelancerId = require_freelancer();
$serviceId = int_input('id');
$service = null;
$error = null;

if ($serviceId) {
    $service = fetch_one('SELECT * FROM Services WHERE ServiceID = ? AND FreelancerID = ?', [$serviceId, $freelancerId]) ?? not_found();
}

if (is_post()) {
    if (input('action') === 'toggle' && $service) {
        query('UPDATE Services SET IsActive = 1 - IsActive WHERE ServiceID = ?', [$serviceId]);
        flash($service['IsActive'] ? 'Service hidden. Existing orders are not affected.' : 'Service is live again.');
        redirect('/service.php?id=' . $serviceId);
    }

    $values = [int_input('category'), input('title'), input('description'), (float) input('price'), int_input('days')];

    if ($values[1] === '' || $values[2] === '' || $values[3] <= 0 || $values[4] < 1) {
        $error = 'Fill in every field. Price and delivery days must be above zero.';
    } else {
        try {
            if ($service) {
                query('UPDATE Services SET CategoryID = ?, Title = ?, Description = ?, Price = ?, DeliveryDays = ? WHERE ServiceID = ?', [...$values, $serviceId]);
            } else {
                $serviceId = fetch_value(
                    'INSERT INTO Services (CategoryID, Title, Description, Price, DeliveryDays, FreelancerID) OUTPUT INSERTED.ServiceID VALUES (?, ?, ?, ?, ?, ?)',
                    [...$values, $freelancerId]
                );
            }
            flash('Service saved.');
            redirect('/service.php?id=' . $serviceId);
        } catch (PDOException $e) {
            $error = db_error_message($e);
        }
    }
}

$categories = fetch_all('SELECT CategoryID, CategoryName FROM ServiceCategories WHERE IsActive = 1 ORDER BY CategoryName');
$value = fn ($key, $column) => e($_POST[$key] ?? $service[$column] ?? '');

$title = $service ? 'Edit service' : 'List a service';
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mx-auto max-w-2xl">
    <h1 class="h1 mb-6"><?= $title ?></h1>

    <?php if ($error): ?>
        <p class="flash flash-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="space-y-5">
        <?= csrf_field() ?>
        <div>
            <label class="label" for="title">Title</label>
            <input class="field" id="title" name="title" required maxlength="150" placeholder="e.g. RAG chatbot over your documents" value="<?= $value('title', 'Title') ?>">
        </div>
        <div>
            <label class="label" for="category">Category</label>
            <select class="field" id="category" name="category" required>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= $category['CategoryID'] ?>" <?= $value('category', 'CategoryID') == $category['CategoryID'] ? 'selected' : '' ?>><?= e($category['CategoryName']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="label" for="description">What the client gets</label>
            <textarea class="field" id="description" name="description" rows="5" required maxlength="2000"><?= $value('description', 'Description') ?></textarea>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="label" for="price">Price ($)</label>
                <input class="field" id="price" name="price" type="number" min="1" required value="<?= $value('price', 'Price') ?>">
            </div>
            <div>
                <label class="label" for="days">Delivery (days)</label>
                <input class="field" id="days" name="days" type="number" min="1" max="365" required value="<?= $value('days', 'DeliveryDays') ?>">
            </div>
        </div>
        <?php if ($service): ?>
            <p class="muted">Changing the price only affects new orders.</p>
        <?php endif; ?>
        <button class="btn">Save service</button>
    </form>

    <?php if ($service): ?>
        <form method="post" class="mt-8 border-t border-hairline pt-6">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle">
            <button class="btn-light"><?= $service['IsActive'] ? 'Stop taking orders' : 'Start taking orders again' ?></button>
        </form>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
