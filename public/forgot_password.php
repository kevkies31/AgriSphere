<?php

/**
 * AgriSphere Connect - forgot password request.
 *
 * No email is sent. A secure token is stored as a hash and, when the
 * development setting is enabled, the local reset link is displayed.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/password_reset.php';

if (auth_user() !== null) {
    redirect('dashboard.php');
}

if (!headers_sent()) {
    header('Cache-Control: no-store, private');
}

$errors       = [];
$email        = '';
$submitted    = false;
$resetLink    = null;
$appName      = (string) app_config()['app']['name'];
$showLink     = password_reset_display_link();

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your session expired. Reload the page and try again.';
    } else {
        $email = post_string('email');

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Enter a valid email address.';
        }

        if ($errors === []) {
            $submitted = true;
            $account   = password_reset_find_user($email);

            if ($account !== null) {
                $token = password_reset_create_token($account['id']);

                if ($showLink) {
                    $resetLink = app_url('reset_password.php?token=' . rawurlencode($token));
                }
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
    <title>Forgot password &middot; <?= e($appName) ?></title>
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
    </div>

    <div class="card shadow">
        <div class="card-body p-4">
            <h2 class="card-title mb-2">Forgot password</h2>
            <p class="text-muted mb-3 small">
                Enter the email address registered to your account.
            </p>

            <?php if ($errors !== []): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p class="mb-1"><?= e($error) ?></p>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if ($submitted): ?>
                <div class="alert alert-success" role="status">
                    If that email address belongs to an active account, a password reset link has been generated.
                </div>

                <?php if ($resetLink !== null): ?>
                    <div class="alert alert-info" role="note">
                        <p class="mb-2"><strong>Development mode.</strong> No email is sent. Open this local reset link:</p>
                        <a class="d-block text-break" href="<?= e($resetLink) ?>"><?= e($resetLink) ?></a>
                        <p class="small mb-0 mt-2">Link expires in <?= e((string) password_reset_ttl_minutes()) ?> minutes and can be used once.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <form method="post" action="<?= e(app_url('forgot_password.php')) ?>">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="email" class="form-label">Email address</label>
                    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>"
                           autocomplete="email" required maxlength="150" autofocus>
                </div>

                <button type="submit" class="btn btn-primary w-100">Generate reset link</button>
            </form>

            <p class="text-center mt-3 mb-0">
                <a class="small" href="<?= e(app_url('index.php')) ?>">Back to sign in</a>
            </p>
        </div>
    </div>
</main>

<script src="<?= e(asset_url('vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</body>
</html>
