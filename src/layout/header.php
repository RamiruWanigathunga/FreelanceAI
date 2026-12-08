<?php
$user = current_user();
$flash = take_flash();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

function nav_link(string $href, string $label, string $path): string
{
    $active = str_starts_with($path, rtrim($href, '.php')) ? ' text-ink' : ' text-steel';
    return '<a href="' . $href . '" class="transition-colors duration-150 hover:text-ink' . $active . '">' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($title ?? '') ?: 'FreelanceAI') ?></title>
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
</head>
<body class="min-h-screen antialiased">
<header class="sticky top-0 z-10 border-b border-hairline-soft bg-white">
    <nav class="mx-auto flex h-16 max-w-7xl items-center gap-10 px-8 text-sm font-medium">
        <a href="/" class="text-base text-ink">freelanceai</a>
        <div class="hidden gap-8 md:flex">
            <?= nav_link('/projects.php', 'Find work', $path) ?>
            <?= nav_link('/services.php', 'Services', $path) ?>
            <?= nav_link('/freelancers.php', 'Talent', $path) ?>
        </div>
        <div class="ml-auto flex items-center gap-6">
            <?php if ($user): ?>
                <?php if ($user['IsAdmin']): ?>
                    <?= nav_link('/admin/', 'Admin', $path) ?>
                <?php endif; ?>
                <?= nav_link('/dashboard.php', 'Dashboard', $path) ?>
                <a href="/project-new.php" class="btn h-10">Post a project</a>
                <a href="/account.php" title="Account" class="transition-opacity duration-150 hover:opacity-85"><?= avatar($user['FullName'], 'size-9 text-xs') ?></a>
            <?php else: ?>
                <a href="/login.php" class="text-steel transition-colors duration-150 hover:text-ink">Log in</a>
                <a href="/register.php" class="btn h-10">Sign up</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main class="mx-auto max-w-7xl px-8 py-12">
<?php if ($flash): ?>
    <p role="status" class="flash <?= $flash['type'] === 'error' ? 'flash-error' : '' ?>"><?= e($flash['message']) ?></p>
<?php endif; ?>
