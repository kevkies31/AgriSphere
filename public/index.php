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
    <link rel="stylesheet" href="<?= e(asset_url('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
</head>
<body class="app-auth-page d-flex align-items-center justify-content-center">
<main class="container" style="max-width: 450px;">
    <div class="text-center mb-4">
        <div class="mb-3 d-flex justify-content-center">
            <span class="app-brand-mark d-flex align-items-center justify-content-center" style="width: 60px; height: 60px; border-radius: 10px; font-size: 1.5rem; background-color: #174D35;">AC</span>
        </div>
        <h1 class="mb-2" style="font-size: 2rem; font-weight: bold;">AgriSphere Connect</h1>
        <p class="text-muted mb-1">
            Integrated Agricultural Supply, Inventory, and Equipment Service Management System
        </p>
        <p class="text-muted small">
            Academic prototype. Accounts are created by an administrator.
            All records in this system are fictional.
        </p>
    </div>

    <div class="card shadow">
        <div class="card-body p-4">
            <h2 id="signin-heading" class="card-title mb-2">Sign in</h2>
            <p class="text-muted mb-3 small">Use the account issued by your administrator.</p>

            <?php if ($loggedOut): ?>
                <div class="alert alert-success alert-dismissible fade show" role="status">
                    You have been signed out.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php foreach (take_flashes() as $flashMessage): ?>
                <div class="alert alert-<?= e($flashMessage['type'] === 'error' ? 'danger' : $flashMessage['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flashMessage['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>

            <?php if ($errors !== []): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p class="mb-1"><?= e($error) ?></p>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(app_url('index.php')) ?>">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>"
                           autocomplete="username" required maxlength="50" autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Sign in</button>
            </form>

            <p class="text-muted small text-center mt-3 mb-0">
                No public registration. Contact the system administrator for an account.
            </p>
        </div>
    </div>
</main>

<script src="<?= e(asset_url('vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</body>
</html>
