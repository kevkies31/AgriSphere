<?php

/**
 * AgriSphere Connect - shared helper functions.
 *
 * Output escaping, redirects, flash messages and CSRF helpers.
 * Authentication and role checks are introduced in Phase 3.
 */

declare(strict_types=1);

/**
 * Escape a value for HTML output. Use for every dynamic value.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an absolute application URL from a path relative to public/.
 */
function app_url(string $path = ''): string
{
    $base = rtrim((string) app_config()['app']['base_url'], '/');

    return $path === '' ? $base . '/' : $base . '/' . ltrim($path, '/');
}

/**
 * Build an absolute URL for static assets (CSS, JS) in project root.
 */
function asset_url(string $path = ''): string
{
    $base = rtrim((string) app_config()['app']['base_url'], '/');
    // Remove /public suffix to reference project root assets
    $base = preg_replace('#/public$#', '', $base);
    
    return $path === '' ? $base . '/assets/' : $base . '/assets/' . ltrim($path, '/');
}

/**
 * Redirect to a path relative to public/ and stop execution.
 */
function redirect(string $path = 'index.php'): never
{
    header('Location: ' . app_url($path));
    exit;
}

/**
 * Store a one-time flash message.
 *
 * @param string $type one of success, error, warning, info
 */
function flash(string $type, string $message): void
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }

    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Read and clear all flash messages.
 *
 * @return array<int, array{type: string, message: string}>
 */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($messages) ? $messages : [];
}

/**
 * Return the current CSRF token, creating one when needed.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Hidden CSRF input for forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify a submitted CSRF token in constant time.
 */
function csrf_verify(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        return false;
    }

    return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * True when the request method is POST.
 */
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Read a trimmed string from POST, defaulting to an empty string.
 */
function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

/**
 * Read a non-negative integer from POST, or null when invalid.
 *
 * Zero is accepted; negative, fractional and empty values are rejected.
 */
function post_uint(string $key): ?int
{
    $value = post_string($key);

    if ($value === '' || !preg_match('/^\d+$/', $value)) {
        return null;
    }

    return (int) $value;
}

/**
 * Read a positive integer from POST, or null when invalid.
 */
function post_int(string $key): ?int
{
    $value = post_string($key);

    if ($value === '' || !preg_match('/^\d+$/', $value)) {
        return null;
    }

    $number = (int) $value;

    return $number > 0 ? $number : null;
}
