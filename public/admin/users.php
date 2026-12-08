<?php
// User moderation table. We block admins from suspending themselves or other admin accounts.
require __DIR__ . '/../../src/bootstrap.php';

$admin = require_admin();

if (is_post()) {
    $userId = int_input('user');
    $changed = query(
        "UPDATE Users SET AccountStatus = CASE AccountStatus WHEN 'Active' THEN 'Suspended' ELSE 'Active' END
         WHERE UserID = ? AND IsAdmin = 0",
        [$userId]
    )->rowCount();
    flash($changed ? 'Account updated.' : 'That account cannot be changed here.', $changed ? 'ok' : 'error');
    redirect('/admin/users.php?' . http_build_query(['q' => input('q')]));
}

$search = input('q');
$users = fetch_all(
    'SELECT u.UserID, u.Email, u.FullName, u.IsAdmin, u.AccountStatus, u.CreatedAt,
            c.ClientID, f.FreelancerID,
            (SELECT COUNT(*) FROM Projects p WHERE p.ClientID = c.ClientID) AS Projects,
            (SELECT COUNT(*) FROM Services s WHERE s.FreelancerID = f.FreelancerID) AS Services
     FROM Users u
     LEFT JOIN ClientProfiles c ON c.UserID = u.UserID
     LEFT JOIN FreelancerProfiles f ON f.UserID = u.UserID
     WHERE u.FullName LIKE ? OR u.Email LIKE ?
     ORDER BY u.CreatedAt DESC',
    ["%$search%", "%$search%"]
);

function account_uses(array $row): string
{
    if ($row['IsAdmin']) {
        return 'Admin';
    }
    $uses = array_filter([$row['ClientID'] ? 'Client' : '', $row['FreelancerID'] ? 'Freelancer' : '']);
    return $uses ? implode(' + ', $uses) : 'Not yet';
}

$title = 'Users';
require __DIR__ . '/../../src/layout/header.php';
require __DIR__ . '/../../src/partials/admin-nav.php';
?>
<form class="mb-6 flex gap-3">
    <label class="sr-only" for="q">Search users</label>
    <input class="search w-64" id="q" name="q" type="search" placeholder="Name or email" value="<?= e($search) ?>">
    <?= search_button('Search users', 'btn-light size-10 shrink-0 px-0') ?>
</form>

<table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Uses as</th><th>Projects</th><th>Services</th><th>Joined</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $row): ?>
        <tr>
            <td><?= e($row['FullName']) ?></td>
            <td class="text-steel"><?= e($row['Email']) ?></td>
            <td><?= e(account_uses($row)) ?></td>
            <td><?= $row['Projects'] ?></td>
            <td><?= $row['Services'] ?></td>
            <td><?= nice_date($row['CreatedAt']) ?></td>
            <td><?= status_badge($row['AccountStatus']) ?></td>
            <td class="text-right">
                <?php if (!$row['IsAdmin']): ?>
                    <?php $verb = $row['AccountStatus'] === 'Active' ? 'Suspend' : 'Reactivate'; ?>
                    <form method="post" data-confirm="<?= $verb ?> <?= e($row['FullName']) ?>?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user" value="<?= $row['UserID'] ?>">
                        <input type="hidden" name="q" value="<?= e($search) ?>">
                        <button class="btn-link"><?= $verb ?></button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../../src/layout/footer.php'; ?>
