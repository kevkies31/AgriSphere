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
                    <div class="password-field">
                        <input type="password" class="form-control" id="password" name="password"
                               autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password"
                                aria-controls="password" aria-pressed="false" aria-label="Show password"
                                title="Show password">
                            <svg class="password-icon password-icon-show" xmlns="http://www.w3.org/2000/svg"
                                 viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">
                                <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                            </svg>
                            <svg class="password-icon password-icon-hide" xmlns="http://www.w3.org/2000/svg"
                                 viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false" hidden>
                                <path d="M13.359 11.238C15.06 9.72 16 8 16 8s-3-5.5-8-5.5a7.03 7.03 0 0 0-2.79.588l.77.771A6 6 0 0 1 8 3.5c2.12 0 3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755q-.247.248-.517.486z"/>
                                <path d="M11.297 9.176a3.5 3.5 0 0 0-4.474-4.474l.823.823a2.5 2.5 0 0 1 2.829 2.829zm-2.943 1.299.822.822a3.5 3.5 0 0 1-4.474-4.474l.823.823a2.5 2.5 0 0 0 2.829 2.829"/>
                                <path d="M3.35 5.47q-.27.24-.518.487A13 13 0 0 0 1.172 8l.195.288c.335.48.83 1.12 1.465 1.755C4.121 11.332 5.881 12.5 8 12.5c.716 0 1.39-.133 2.02-.36l.77.772A7 7 0 0 1 8 13.5C3 13.5 0 8 0 8s.939-1.721 2.641-3.238l.708.709zm10.296 8.884-12-12 .708-.708 12 12z"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-end mb-3">
                    <a class="small" href="<?= e(app_url('forgot_password.php')) ?>">Forgot password?</a>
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
