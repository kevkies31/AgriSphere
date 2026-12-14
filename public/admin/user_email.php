<?php

/**
 * AgriSphere Connect - administrator email address update.
 *
 * POST only and CSRF-protected. Only the email column is changed, so the
 * username, role, status and password hash stay untouched. The database
 * unique key on users.email is the final guard against duplicates.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/password_reset.php';

$currentUser = require_role(['Administrator']);

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Email changes require the form button.');
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', 'Session expired. The email address was not changed.');
    redirect('admin/users.php');
}

$userId = post_int('user_id');
$email  = password_reset_normalize_email(post_string('email'));

if ($userId === null) {
    flash('error', 'Invalid account reference.');
    redirect('admin/users.php');
}

if (
    $email === ''
    || mb_strlen($email) > 150
    || filter_var($email, FILTER_VALIDATE_EMAIL) === false
) {
    flash('error', 'Enter a valid email address of 150 characters or fewer.');
    redirect('admin/users.php');
}

$statement = db()->prepare('SELECT id, username FROM users WHERE id = :id LIMIT 1');
$statement->execute(['id' => $userId]);
$account = $statement->fetch();

if ($account === false) {
    flash('error', 'Account not found.');
    redirect('admin/users.php');
}

$duplicate = db()->prepare(
    'SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1'
);
$duplicate->execute(['email' => $email, 'id' => $userId]);

if ($duplicate->fetch() !== false) {
    flash('error', 'That email address is already used by another account.');
    redirect('admin/users.php');
}

try {
    $update = db()->prepare('UPDATE users SET email = :email WHERE id = :id');
    $update->execute(['email' => $email, 'id' => $userId]);
} catch (PDOException $exception) {
    if ($exception->getCode() === '23000') {
        flash('error', 'That email address is already used by another account.');
    } else {
        error_log('[AgriSphere] Email update failed: ' . $exception->getMessage());
        flash('error', 'The email address could not be saved. Check the server log.');
    }

    redirect('admin/users.php');
}

flash('success', 'Email address updated for "' . $account['username'] . '".');

redirect('admin/users.php');
