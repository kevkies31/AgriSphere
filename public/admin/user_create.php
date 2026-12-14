<?php

/**
 * AgriSphere Connect - administrator account creation.
 *
 * Validates every field on the server, hashes the password and stores it.
 * Role assignment is limited to roles that exist in the roles table.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/password_reset.php';

$currentUser = require_role(['Administrator']);

$roles  = db()->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();
$errors = [];
$input  = ['username' => '', 'full_name' => '', 'email' => '', 'role_id' => ''];

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'Your session expired. Submit the form again.');
        redirect('admin/user_create.php');
    }

    $input['username']  = post_string('username');
    $input['full_name'] = post_string('full_name');
    $input['email']     = password_reset_normalize_email(post_string('email'));
    $input['role_id']   = post_string('role_id');
    $password           = $_POST['password'] ?? '';
    $confirm            = $_POST['password_confirm'] ?? '';

    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $input['username'])) {
        $errors[] = 'Username must be 3-50 characters using letters, digits, dot, underscore or hyphen.';
    }

    $nameLength = mb_strlen($input['full_name']);

    if ($nameLength < 2 || $nameLength > 100) {
        $errors[] = 'Full name must be between 2 and 100 characters.';
    }

    if (
        $input['email'] === ''
        || mb_strlen($input['email']) > 150
        || filter_var($input['email'], FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors[] = 'Enter a valid email address of 150 characters or fewer.';
    }

    $roleId = ctype_digit($input['role_id']) ? (int) $input['role_id'] : 0;
    $roleExists = false;

    foreach ($roles as $role) {
        if ((int) $role['id'] === $roleId) {
            $roleExists = true;
            break;
        }
    }

    if (!$roleExists) {
        $errors[] = 'Select a valid role from the list.';
    }

    if (!is_string($password) || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must contain at least one letter and one digit.';
    }

    if (!is_string($confirm) || $password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if ($errors === []) {
        try {
            $statement = db()->prepare(
                'INSERT INTO users (username, password_hash, full_name, email, role_id, is_active)
                 VALUES (:username, :password_hash, :full_name, :email, :role_id, 1)'
            );
            $statement->execute([
                'username'      => $input['username'],
                'password_hash' => password_hash((string) $password, PASSWORD_BCRYPT, ['cost' => 12]),
                'full_name'     => $input['full_name'],
                'email'         => $input['email'],
                'role_id'       => $roleId,
            ]);

            flash('success', 'Account "' . $input['username'] . '" created.');
            redirect('admin/users.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'That username or email address is already in use.';
            } else {
                error_log('[AgriSphere] Account creation failed: ' . $exception->getMessage());
                $errors[] = 'The account could not be saved. Check the server log.';
            }
        }
    }
}

$pageTitle    = 'Create account';
$pageSubtitle = 'Administrator-only account creation';
$activeKey    = 'admin';
$pageStatus   = '';

require __DIR__ . '/../../includes/layout_header.php';
?>

<section class="card" style="max-width: 640px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">New user account</h2>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(app_url('admin/users.php')) ?>">Back to accounts</a>
    </div>

    <div class="card-body">
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php foreach ($errors as $error): ?>
                    <p class="mb-2"><?= e($error) ?></p>
                <?php endforeach; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(app_url('admin/user_create.php')) ?>" data-validate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" id="username" name="username" class="form-control" maxlength="50"
                       value="<?= e($input['username']) ?>" required
                       pattern="[A-Za-z0-9._-]{3,50}"
                       title="3-50 characters: letters, digits, dot, underscore or hyphen">
            </div>

            <div class="mb-3">
                <label for="full_name" class="form-label">Full name</label>
                <input type="text" id="full_name" name="full_name" class="form-control" maxlength="100"
                       value="<?= e($input['full_name']) ?>" required minlength="2">
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email address</label>
                <input type="email" id="email" name="email" class="form-control" maxlength="150"
                       value="<?= e($input['email']) ?>" required autocomplete="email">
                <small class="text-muted d-block mt-2">Used for the local forgot-password flow. No email is sent.</small>
            </div>

            <div class="mb-3">
                <label for="role_id" class="form-label">Role</label>
                <select id="role_id" name="role_id" class="form-select" required>
                    <option value="">Select a role</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= e((string) $role['id']) ?>"
                            <?= $input['role_id'] === (string) $role['id'] ? 'selected' : '' ?>>
                            <?= e($role['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="password-field">
                    <input type="password" id="password" name="password" class="form-control" required minlength="8"
                           autocomplete="new-password">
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
                <small class="text-muted d-block mt-2">Minimum 8 characters, with at least one letter and one digit.</small>
            </div>

            <div class="mb-3">
                <label for="password_confirm" class="form-label">Confirm password</label>
                <div class="password-field">
                    <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="8"
                           autocomplete="new-password">
                    <button type="button" class="password-toggle" data-password-toggle="password_confirm"
                            aria-controls="password_confirm" aria-pressed="false" aria-label="Show password"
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

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Create account</button>
                <a class="btn btn-secondary" href="<?= e(app_url('admin/users.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
