<?php
// Session login checks, profile guards, and CSRF helpers. We sign suspended accounts out on their next request.

function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $user = null;
        if (isset($_SESSION['user_id'])) {
            $user = fetch_one(
                'SELECT u.UserID, u.Email, u.FullName, u.IsAdmin, u.AccountStatus,
                        c.ClientID, f.FreelancerID
                 FROM Users u
                 LEFT JOIN ClientProfiles c ON c.UserID = u.UserID
                 LEFT JOIN FreelancerProfiles f ON f.UserID = u.UserID
                 WHERE u.UserID = ?',
                [$_SESSION['user_id']]
            );
            if (!$user || $user['AccountStatus'] !== 'Active') {
                $_SESSION = [];
                $user = null;
            }
        }
    }

    return $user;
}

function user_id(): ?int
{
    return current_user()['UserID'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if (!$user['IsAdmin']) {
        http_response_code(403);
        exit('Admins only.');
    }
    return $user;
}

function require_profile(string $column, string $setup, string $message): int
{
    $user = require_login();
    if (!$user[$column]) {
        flash($message);
        redirect('/account.php?setup=' . $setup . '&next=' . urlencode($_SERVER['REQUEST_URI']));
    }
    return (int) $user[$column];
}

function require_client(): int
{
    return require_profile('ClientID', 'client', 'Set up your client profile first. It takes a few seconds.');
}

function require_freelancer(): int
{
    return require_profile('FreelancerID', 'freelancer', 'Set up your freelancer profile first.');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Your session expired. Go back and try again.');
    }
}

function safe_next(string $fallback = '/dashboard.php'): string
{
    $next = input('next');
    return str_starts_with($next, '/') && !str_starts_with($next, '//') ? $next : $fallback;
}
