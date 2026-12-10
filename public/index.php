<?php

/**
 * AgriSphere Connect - sign in.
 *
 * Entry point of the application. Authenticates active accounts only and
 * starts a new session ID after successful verification.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';

if (auth_user() !== null) {
    redirect('dashboard.php');
}

$errors       = [];
$username     = '';
$loggedOut    = isset($_GET['logged_out']);
$appName      = (string) app_config()['app']['name'];

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Reload the page and try again.';
    } else {
        $username = post_string('username');
        $password = $_POST['password'] ?? '';

        if ($username === '') {
            $errors[] = 'Enter your username.';
        }

        if (!is_string($password) || $password === '') {
            $errors[] = 'Enter your password.';
        }

        if ($errors === []) {
            $statement = db()->prepare(
                'SELECT id, username, password_hash, is_active
                   FROM users
                  WHERE username = :username
                  LIMIT 1'
            );
            $statement->execute(['username' => $username]);
            $account = $statement->fetch();

            if ($account === false || !password_verify($password, (string) $account['password_hash'])) {
                $errors[] = 'Invalid username or password.';
            } elseif ((int) $account['is_active'] !== 1) {
                $errors[] = 'This account is inactive. Ask an administrator to restore access.';
            } else {
                login_user((int) $account['id'], (string) $account['username']);
                flash('success', 'Signed in as ' . $account['username'] . '.');
                redirect('dashboard.php');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in &middot; <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
</head>
<body class="auth-body">
<main class="auth-shell">
    <section class="auth-brand">
        <span class="brand-mark brand-mark-lg">AC</span>
        <h1>AgriSphere Connect</h1>
        <p class="auth-tagline">
            Integrated Agricultural Supply, Inventory, and Equipment Service
            Management System
        </p>
        <p class="auth-note">
            Academic prototype. Accounts are created by an administrator.
            All records in this system are fictional.
        </p>
    </section>

    <section class="auth-card" aria-labelledby="signin-heading">
        <h2 id="signin-heading">Sign in</h2>
        <p class="text-small text-muted">Use the account issued by your administrator.</p>

        <?php if ($loggedOut): ?>
            <div class="notice notice-success" role="status">You have been signed out.</div>
        <?php endif; ?>

        <?php foreach (take_flashes() as $flashMessage): ?>
            <div class="notice notice-<?= e($flashMessage['type']) ?>" role="alert">
                <?= e($flashMessage['message']) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($errors !== []): ?>
            <div class="notice notice-error" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p><?= e($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('index.php')) ?>" data-validate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>"
                       autocomplete="username" required maxlength="50" autofocus>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>

        <p class="text-small text-muted auth-footnote">
            No public registration. Contact the system administrator for an account.
        </p>
    </section>
</main>

<script src="<?= e(app_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
