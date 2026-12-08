<?php
// One account can hold both a client and a freelancer profile, so we let users manage both here.
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$userId = $user['UserID'];
if (is_post()) {
    $action = input('action');

    if ($action === 'details') {
        $name = input('name');
        if ($name !== '') {
            query('UPDATE Users SET FullName = ? WHERE UserID = ?', [$name, $userId]);
            flash('Saved.');
        }
        redirect('/account.php');
    } elseif ($action === 'password') {
        $hash = fetch_value('SELECT PasswordHash FROM Users WHERE UserID = ?', [$userId]);
        $new = (string) ($_POST['new_password'] ?? '');

        if (!password_verify((string) ($_POST['current_password'] ?? ''), $hash)) {
            flash('Your current password is wrong.', 'error');
        } elseif (strlen($new) < 8) {
            flash('New password needs at least 8 characters.', 'error');
        } else {
            query('UPDATE Users SET PasswordHash = ? WHERE UserID = ?', [password_hash($new, PASSWORD_DEFAULT), $userId]);
            flash('Password changed.');
        }
        redirect('/account.php');
    } elseif ($action === 'client') {
        $values = [input('display_name'), input('bio') ?: null, input('website') ?: null];
        if ($values[0] === '') {
            flash('Give your client profile a name.', 'error');
            redirect('/account.php?setup=client');
        }
        if ($user['ClientID']) {
            query('UPDATE ClientProfiles SET DisplayName = ?, Bio = ?, Website = ? WHERE UserID = ?', [...$values, $userId]);
        } else {
            query('INSERT INTO ClientProfiles (DisplayName, Bio, Website, UserID) VALUES (?, ?, ?, ?)', [...$values, $userId]);
        }
        flash('Client profile saved.');
        redirect(safe_next('/account.php'));
    } elseif ($action === 'freelancer') {
        $values = [input('headline'), input('bio'), input('portfolio') ?: null];
        $skillIds = array_map('intval', (array) ($_POST['skills'] ?? []));

        if ($values[0] === '' || $values[1] === '') {
            flash('Add a headline and a short bio.', 'error');
            redirect('/account.php?setup=freelancer');
        }

        transaction(function () use ($user, $values, $userId, $skillIds) {
            if ($user['FreelancerID']) {
                query('UPDATE FreelancerProfiles SET Headline = ?, Bio = ?, PortfolioUrl = ? WHERE UserID = ?', [...$values, $userId]);
                $freelancerId = $user['FreelancerID'];
            } else {
                $freelancerId = fetch_value(
                    'INSERT INTO FreelancerProfiles (Headline, Bio, PortfolioUrl, UserID) OUTPUT INSERTED.FreelancerID VALUES (?, ?, ?, ?)',
                    [...$values, $userId]
                );
            }
            query('DELETE FROM FreelancerSkills WHERE FreelancerID = ?', [$freelancerId]);
            foreach ($skillIds as $skillId) {
                query('INSERT INTO FreelancerSkills (FreelancerID, SkillID) SELECT ?, SkillID FROM Skills WHERE SkillID = ? AND IsActive = 1', [$freelancerId, $skillId]);
            }
            flash('Freelancer profile saved.');
        });

        redirect(safe_next('/account.php'));
    }
}

$client = fetch_one('SELECT * FROM ClientProfiles WHERE UserID = ?', [$userId]);
$freelancer = fetch_one('SELECT * FROM FreelancerProfiles WHERE UserID = ?', [$userId]);
$skills = fetch_all('SELECT SkillID, SkillName FROM Skills WHERE IsActive = 1 ORDER BY SkillName');
$mySkills = $freelancer
    ? array_column(fetch_all('SELECT SkillID FROM FreelancerSkills WHERE FreelancerID = ?', [$freelancer['FreelancerID']]), 'SkillID')
    : [];
$setup = input('setup');
$next = e(input('next'));

$title = 'Account';
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mx-auto max-w-2xl space-y-10">
    <div class="flex items-center gap-4">
        <?= avatar($user['FullName'], 'size-14 text-lg') ?>
        <div>
            <h1 class="h1"><?= e($user['FullName']) ?></h1>
            <p class="muted"><?= e($user['Email']) ?></p>
        </div>
        <form method="post" action="/logout.php" class="ml-auto">
            <?= csrf_field() ?>
            <button class="btn-light">Log out</button>
        </form>
    </div>

    <section id="client" class="card <?= $setup === 'client' ? 'border-brand' : '' ?>">
        <h2 class="h2">Client profile</h2>
        <p class="muted mb-4"><?= $client ? 'Shown on your projects.' : 'Needed to post projects or order services.' ?></p>
        <form method="post" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="client">
            <input type="hidden" name="next" value="<?= $next ?>">
            <div>
                <label class="label" for="display_name">Name or company</label>
                <input class="field" id="display_name" name="display_name" required autocomplete="organization" value="<?= e($client['DisplayName'] ?? $user['FullName']) ?>">
            </div>
            <div>
                <label class="label" for="cbio">About (optional)</label>
                <textarea class="field" id="cbio" name="bio" rows="2"><?= e($client['Bio'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="label" for="website">Website (optional)</label>
                <input class="field" id="website" name="website" type="url" autocomplete="url" value="<?= e($client['Website'] ?? '') ?>">
            </div>
            <button class="btn"><?= $client ? 'Save' : 'Create client profile' ?></button>
        </form>
    </section>

    <section id="freelancer" class="card <?= $setup === 'freelancer' ? 'border-brand' : '' ?>">
        <h2 class="h2">Freelancer profile</h2>
        <p class="muted mb-4"><?= $freelancer ? 'This is what clients see.' : 'Needed to send proposals or list services.' ?></p>
        <form method="post" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="freelancer">
            <input type="hidden" name="next" value="<?= $next ?>">
            <div>
                <label class="label" for="headline">Headline</label>
                <input class="field" id="headline" name="headline" required maxlength="150" placeholder="e.g. NLP engineer for Sinhala and English" value="<?= e($freelancer['Headline'] ?? '') ?>">
            </div>
            <div>
                <label class="label" for="fbio">Bio</label>
                <textarea class="field" id="fbio" name="bio" rows="4" required><?= e($freelancer['Bio'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="label" for="portfolio">Portfolio link (optional)</label>
                <input class="field" id="portfolio" name="portfolio" type="url" value="<?= e($freelancer['PortfolioUrl'] ?? '') ?>">
            </div>
            <fieldset>
                <legend class="label">Skills</legend>
                <div class="flex flex-wrap gap-2">
                    <?php foreach ($skills as $skill): ?>
                        <label class="chip cursor-pointer">
                            <input type="checkbox" class="sr-only" name="skills[]" value="<?= $skill['SkillID'] ?>" <?= in_array((int) $skill['SkillID'], array_map('intval', $mySkills)) ? 'checked' : '' ?>>
                            <?= e($skill['SkillName']) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <button class="btn"><?= $freelancer ? 'Save' : 'Create freelancer profile' ?></button>
        </form>
    </section>

    <section class="card">
        <h2 class="h2 mb-4">Your details</h2>
        <form method="post" class="flex gap-3">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="details">
            <label class="sr-only" for="name">Full name</label>
            <input class="field" id="name" name="name" required autocomplete="name" value="<?= e($user['FullName']) ?>">
            <button class="btn-light">Save</button>
        </form>
    </section>

    <section class="card">
        <h2 class="h2 mb-4">Change password</h2>
        <form method="post" class="space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <input type="text" name="username" value="<?= e($user['Email']) ?>" autocomplete="username" hidden>
            <div>
                <label class="label" for="current_password">Current password</label>
                <input class="field" id="current_password" name="current_password" type="password" required autocomplete="current-password">
            </div>
            <div>
                <label class="label" for="new_password">New password</label>
                <span class="hint">At least 8 characters</span>
                <input class="field" id="new_password" name="new_password" type="password" required minlength="8" autocomplete="new-password">
            </div>
            <button class="btn-light">Change password</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
