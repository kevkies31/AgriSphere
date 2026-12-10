<?php

/**
 * AgriSphere Connect - authentication and authorization.
 *
 * Session-backed login, role checks and guarded page access.
 * Every protected page must call require_login() or require_role()
 * before producing output.
 */

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Return the signed-in user, or null when no valid session exists.
 *
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}|null
 */
function auth_user(): ?array
{
    static $resolved = false;
    static $user = null;

    if ($resolved) {
        return $user;
    }

    $resolved = true;

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $statement = db()->prepare(
        'SELECT u.id, u.username, u.full_name, u.is_active, r.name AS role_name
           FROM users u
           INNER JOIN roles r ON r.id = u.role_id
          WHERE u.id = :id
          LIMIT 1'
    );
    $statement->execute(['id' => (int) $_SESSION['user_id']]);
    $row = $statement->fetch();

    if ($row === false || (int) $row['is_active'] !== 1) {
        // Account removed or deactivated during the session.
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['login_at']);

        return null;
    }

    $user = [
        'id'         => (int) $row['id'],
        'username'   => (string) $row['username'],
        'full_name'  => (string) $row['full_name'],
        'is_active'  => (int) $row['is_active'],
        'role_name'  => (string) $row['role_name'],
    ];

    return $user;
}

/**
 * Require any signed-in user. Redirects to the login page otherwise.
 *
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}
 */
function require_login(): array
{
    $user = auth_user();

    if ($user === null) {
        flash('warning', 'Please sign in to continue.');
        redirect('index.php');
    }

    return $user;
}

/**
 * Require one of the listed role names. Renders a 403 page otherwise.
 *
 * @param array<int, string> $allowedRoles
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}
 */
function require_role(array $allowedRoles): array
{
    $user = require_login();

    if (!in_array($user['role_name'], $allowedRoles, true)) {
        http_response_code(403);

        $pageTitle    = 'Access denied';
        $pageSubtitle = 'Your role does not allow this action.';
        $activeKey    = '';
        $moduleCode   = '';
        $pageStatus   = '';
        $currentUser  = $user;

        require __DIR__ . '/layout_header.php';
        echo '<div class="card"><div class="card-body">';
        echo '<h2>403 — Access denied</h2>';
        echo '<p class="text-muted">The page <code>' . e(basename($_SERVER['SCRIPT_NAME'] ?? 'requested page')) . '</code> requires a role that is not assigned to your account.</p>';
        echo '<p>Signed in as <strong>' . e($user['full_name']) . '</strong> (' . e($user['role_name']) . ').</p>';
        echo '<div class="actions"><a class="btn btn-secondary" href="' . e(app_url('dashboard.php')) . '">Return to dashboard</a></div>';
        echo '</div></div>';
        require __DIR__ . '/layout_footer.php';
        exit;
    }

    return $user;
}

/**
 * True when the signed-in user holds one of the roles.
 *
 * @param array<int, string> $roles
 */
function user_has_role(array $roles): bool
{
    $user = auth_user();

    return $user !== null && in_array($user['role_name'], $roles, true);
}

/**
 * Start an authenticated session with a fresh session ID.
 */
function login_user(int $userId, string $username): void
{
    session_regenerate_id(true);

    $_SESSION = [
        'user_id'        => $userId,
        'username'       => $username,
        'login_at'       => time(),
        'csrf_token'     => bin2hex(random_bytes(32)),
    ];
}

/**
 * Destroy the session and its cookie.
 */
function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}
