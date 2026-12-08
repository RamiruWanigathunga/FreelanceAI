<?php
require __DIR__ . '/../src/bootstrap.php';

$error = null;

if (is_post()) {
    $name = input('name');
    $email = strtolower(input('email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter your name and a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password needs at least 8 characters.';
    } elseif (fetch_value('SELECT 1 FROM Users WHERE Email = ?', [$email])) {
        $error = 'An account with that email already exists. Try logging in.';
    } else {
        $userId = fetch_value(
            'INSERT INTO Users (Email, PasswordHash, FullName) OUTPUT INSERTED.UserID VALUES (?, ?, ?)',
            [$email, password_hash($password, PASSWORD_DEFAULT), $name]
        );
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $userId;
        flash('Welcome! Post a project or set up a freelancer profile whenever you are ready.');
        redirect('/dashboard.php');
    }
}

$title = 'Sign up';
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mx-auto max-w-sm">
    <h1 class="h1 mb-1">Create your account</h1>
    <p class="muted mb-6">One account to hire and to work.</p>

    <?php if ($error): ?>
        <p class="flash flash-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="label" for="name">Full name</label>
            <input class="field" id="name" name="name" required autocomplete="name" value="<?= e(input('name')) ?>">
        </div>
        <div>
            <label class="label" for="email">Email</label>
            <input class="field" id="email" name="email" type="email" required autocomplete="email" value="<?= e(input('email')) ?>">
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <span class="hint" id="password-hint">At least 8 characters</span>
            <input class="field" id="password" name="password" type="password" required minlength="8" autocomplete="new-password" aria-describedby="password-hint">
        </div>
        <button class="btn w-full">Sign up</button>
    </form>
    <p class="muted mt-6 text-center">Already have an account? <a class="btn-link" href="/login.php">Log in</a></p>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
