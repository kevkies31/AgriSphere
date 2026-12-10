<?php

/**
 * AgriSphere Connect - activate or deactivate an account.
 *
 * POST only and CSRF-protected. An administrator cannot deactivate the
 * account currently in use.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';

$currentUser = require_role(['Administrator']);

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Account status changes require the form button.');
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', 'Session expired. The account status was not changed.');
    redirect('admin/users.php');
}

$userId = post_int('user_id');

if ($userId === null) {
    flash('error', 'Invalid account reference.');
    redirect('admin/users.php');
}

if ($userId === $currentUser['id']) {
    flash('error', 'You cannot change the status of the account you are using.');
    redirect('admin/users.php');
}

$statement = db()->prepare('SELECT id, is_active FROM users WHERE id = :id LIMIT 1');
$statement->execute(['id' => $userId]);
$account = $statement->fetch();

if ($account === false) {
    flash('error', 'Account not found.');
    redirect('admin/users.php');
}

$newStatus = (int) $account['is_active'] === 1 ? 0 : 1;

$update = db()->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
$update->execute(['is_active' => $newStatus, 'id' => $userId]);

flash(
    'success',
    $newStatus === 1 ? 'Account restored.' : 'Account deactivated. Sign-in is now blocked.'
);

redirect('admin/users.php');
