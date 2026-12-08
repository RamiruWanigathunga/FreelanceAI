<?php
// Manage AI skills and service categories. We deactivate items instead of deleting them so old listings stay valid.
require __DIR__ . '/../../src/bootstrap.php';

require_admin();

$tables = [
    'skill' => ['table' => 'Skills', 'id' => 'SkillID', 'name' => 'SkillName'],
    'category' => ['table' => 'ServiceCategories', 'id' => 'CategoryID', 'name' => 'CategoryName'],
];

if (is_post()) {
    $target = $tables[input('type')] ?? null;

    if ($target && input('action') === 'add' && input('name') !== '') {
        if (attempt(fn () => query("INSERT INTO {$target['table']} ({$target['name']}) VALUES (?)", [input('name')]))) {
            flash('Added.');
        }
    } elseif ($target && input('action') === 'toggle') {
        query("UPDATE {$target['table']} SET IsActive = 1 - IsActive WHERE {$target['id']} = ?", [int_input('id')]);
        flash('Updated.');
    }
    redirect('/admin/catalog.php');
}

$skills = fetch_all(
    'SELECT s.SkillID AS ID, s.SkillName AS Name, s.IsActive,
            (SELECT COUNT(*) FROM FreelancerSkills fs WHERE fs.SkillID = s.SkillID) AS Freelancers,
            (SELECT COUNT(*) FROM ProjectSkills ps WHERE ps.SkillID = s.SkillID) AS Projects
     FROM Skills s ORDER BY s.SkillName'
);
$categories = fetch_all(
    'SELECT c.CategoryID AS ID, c.CategoryName AS Name, c.IsActive,
            (SELECT COUNT(*) FROM Services s WHERE s.CategoryID = c.CategoryID) AS Services
     FROM ServiceCategories c ORDER BY c.CategoryName'
);

$title = 'Skills & categories';
require __DIR__ . '/../../src/layout/header.php';
require __DIR__ . '/../../src/partials/admin-nav.php';

function catalog_list(string $type, string $heading, array $rows, array $countColumns): void
{
    ?>
    <section>
        <h2 class="h2 mb-3"><?= $heading ?></h2>
        <form method="post" class="mb-4 flex gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="type" value="<?= $type ?>">
            <label class="sr-only" for="new-<?= $type ?>">New <?= $type ?></label>
            <input class="field" id="new-<?= $type ?>" name="name" required maxlength="80" placeholder="New <?= $type ?>">
            <button class="btn-light">Add</button>
        </form>
        <table class="table">
            <thead><tr><th>Name</th><?php foreach ($countColumns as $column): ?><th><?= $column ?></th><?php endforeach; ?><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr class="<?= $row['IsActive'] ? '' : 'text-muted' ?>">
                    <td><?= e($row['Name']) ?></td>
                    <?php foreach ($countColumns as $column): ?><td><?= $row[$column] ?></td><?php endforeach; ?>
                    <td class="text-right">
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="type" value="<?= $type ?>">
                            <input type="hidden" name="id" value="<?= $row['ID'] ?>">
                            <button class="btn-link"><?= $row['IsActive'] ? 'Turn off' : 'Turn on' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php
}
?>
<div class="grid gap-12 lg:grid-cols-2">
    <?php catalog_list('skill', 'AI skills', $skills, ['Freelancers', 'Projects']); ?>
    <?php catalog_list('category', 'Service categories', $categories, ['Services']); ?>
</div>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
