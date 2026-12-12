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

$currentUser = require_role(['Administrator']);

$roles  = db()->query('SELECT id, name FROM roles ORDER BY id')->fetchAll();
$errors = [];
$input  = ['username' => '', 'full_name' => '', 'role_id' => ''];

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'Your session expired. Submit the form again.');
        redirect('admin/user_create.php');
    }

    $input['username']  = post_string('username');
    $input['full_name'] = post_string('full_name');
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
                'INSERT INTO users (username, password_hash, full_name, role_id, is_active)
                 VALUES (:username, :password_hash, :full_name, :role_id, 1)'
            );
            $statement->execute([
                'username'      => $input['username'],
                'password_hash' => password_hash((string) $password, PASSWORD_BCRYPT, ['cost' => 12]),
                'full_name'     => $input['full_name'],
                'role_id'       => $roleId,
            ]);

            flash('success', 'Account "' . $input['username'] . '" created.');
            redirect('admin/users.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'That username is already in use.';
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
                <input type="password" id="password" name="password" class="form-control" required minlength="8"
                       autocomplete="new-password">
                <small class="text-muted d-block mt-2">Minimum 8 characters, with at least one letter and one digit.</small>
            </div>

            <div class="mb-3">
                <label for="password_confirm" class="form-label">Confirm password</label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" required minlength="8"
                       autocomplete="new-password">
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Create account</button>
                <a class="btn btn-secondary" href="<?= e(app_url('admin/users.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
