<?php
// Small helpers we share across pages for escaping output, redirects, flash messages, and badges.
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function input(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $_GET[$key] ?? $default));
}

function int_input(string $key): int
{
    return (int) input($key, '0');
}

function money(mixed $amount): string
{
    return '$' . number_format((float) $amount, 0);
}

function nice_date(mixed $date): string
{
    if (!$date) {
        return '';
    }
    return date('j M Y', strtotime((string) $date));
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $letters = mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1);
    return mb_strtoupper($letters);
}

function avatar(string $name, string $size = 'size-10 text-sm'): string
{
    return '<span class="avatar ' . $size . '" aria-hidden="true">' . e(initials($name)) . '</span>';
}

function search_button(string $label = 'Search', string $class = 'btn size-10 shrink-0 px-0'): string
{
    return '<button class="' . e($class) . '" aria-label="' . e($label) . '" title="' . e($label) . '">'
        . '<svg class="size-4.5" fill="currentColor" viewBox="0 -0.24 28.423 28.423" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">'
        . '<path d="M14.953,2.547A12.643,12.643,0,1,0,27.6,15.19,12.649,12.649,0,0,0,14.953,2.547Zm0,2A10.643,10.643,0,1,1,4.31,15.19,10.648,10.648,0,0,1,14.953,4.547Z" transform="translate(-2.31 -2.547)" fill-rule="evenodd"/>'
        . '<path d="M30.441,28.789l-6.276-6.276a1,1,0,1,0-1.414,1.414L29.027,30.2a1,1,0,1,0,1.414-1.414Z" transform="translate(-2.31 -2.547)" fill-rule="evenodd"/>'
        . '</svg></button>';
}

function status_badge(string $status): string
{
    $tones = [
        'Open' => 'badge-blue',
        'Submitted' => 'badge-blue',
        'Pending' => 'badge-blue',
        'In Progress' => 'badge-amber',
        'Delivered' => 'badge-amber',
        'Completed' => 'badge-green',
        'Accepted' => 'badge-green',
        'Paid' => 'badge-green',
        'Active' => 'badge-green',
        'Resolved' => 'badge-green',
        'Failed' => 'badge-red',
        'Suspended' => 'badge-red',
    ];
    $tone = $tones[$status] ?? 'badge-grey';
    return '<span class="badge ' . $tone . '">' . e($status) . '</span>';
}

function rating_text(mixed $rating, int $count): string
{
    if ($count === 0 || $rating === null) {
        return 'No reviews yet';
    }
    return number_format((float) $rating, 1) . ' ★ (' . $count . ')';
}

function attempt(callable $work): bool
{
    try {
        $work();
        return true;
    } catch (PDOException $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        flash(db_error_message($e), 'error');
        return false;
    }
}

function transaction(callable $work): bool
{
    return attempt(function () use ($work) {
        db()->beginTransaction();
        $work();
        db()->commit();
    });
}

function not_found(): never
{
    http_response_code(404);
    $title = 'Not found';
    require __DIR__ . '/layout/header.php';
    echo '<p class="text-steel">That page does not exist or you cannot see it.</p>';
    require __DIR__ . '/layout/footer.php';
    exit;
}
