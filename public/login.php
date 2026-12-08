<?php
require __DIR__ . '/../src/bootstrap.php';

$error = null;

if (is_post()) {
    $user = fetch_one(
        'SELECT UserID, PasswordHash, AccountStatus FROM Users WHERE Email = ?',
        [strtolower(input('email'))]
    );

    if (!$user || !password_verify((string) ($_POST['password'] ?? ''), $user['PasswordHash'])) {
        $error = 'Wrong email or password.';
    } elseif ($user['AccountStatus'] !== 'Active') {
        $error = 'This account is suspended. Contact the platform admin.';
    } else {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['UserID'];
        redirect(safe_next());
    }
}

$title = 'Log in';
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mx-auto max-w-sm">
    <h1 class="h1 mb-6">Log in</h1>

    <?php if ($error): ?>
        <p class="flash flash-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e(input('next')) ?>">
        <div>
            <label class="label" for="email">Email</label>
            <input class="field" id="email" name="email" type="email" required autocomplete="username" value="<?= e(input('email')) ?>">
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input class="field" id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn w-full">Log in</button>
    </form>
    <p class="muted mt-6 text-center">New here? <a class="btn-link" href="/register.php">Create an account</a></p>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
