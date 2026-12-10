<?php

/**
 * AgriSphere Connect - administrator account list.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';

$currentUser = require_role(['Administrator']);

$accounts = db()->query(
    'SELECT u.id, u.username, u.full_name, u.is_active, u.created_at, r.name AS role_name
       FROM users u
       INNER JOIN roles r ON r.id = u.role_id
      ORDER BY u.id'
)->fetchAll();

$pageTitle    = 'Users & Roles';
$pageSubtitle = 'Administrator-controlled accounts';
$activeKey    = 'admin';
$pageStatus   = '';

require __DIR__ . '/../../includes/layout_header.php';
?>

<section class="card">
    <div class="card-header">
        <h2>System accounts</h2>
        <a class="btn btn-primary btn-sm" href="<?= e(app_url('admin/user_create.php')) ?>">Create account</a>
    </div>

    <div class="toolbar">
        <div class="field">
            <label for="account-search">Search accounts</label>
            <input type="search" id="account-search" placeholder="Username, name or role"
                   data-table-search="#accounts-table" data-row-count="#account-count">
        </div>
        <p class="text-small text-muted">
            <span id="account-count"><?= count($accounts) ?></span> account(s) listed.
        </p>
    </div>

    <div class="table-wrap">
        <table class="data-table" id="accounts-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full name</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($accounts as $account): ?>
                <tr>
                    <td class="num"><?= e((string) $account['id']) ?></td>
                    <td><?= e($account['username']) ?></td>
                    <td><?= e($account['full_name']) ?></td>
                    <td><?= e($account['role_name']) ?></td>
                    <td>
                        <?php if ((int) $account['is_active'] === 1): ?>
                            <span class="badge badge-active">Active</span>
                        <?php else: ?>
                            <span class="badge badge-cancelled">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-small"><?= e(substr((string) $account['created_at'], 0, 10)) ?></td>
                    <td>
                        <?php if ((int) $account['id'] === $currentUser['id']): ?>
                            <span class="text-small text-muted">Current account</span>
                        <?php else: ?>
                            <form method="post"
                                  action="<?= e(app_url('admin/user_status.php')) ?>"
                                  data-confirm="<?= (int) $account['is_active'] === 1 ? 'Deactivate this account?' : 'Restore this account?' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= e((string) $account['id']) ?>">
                                <button type="submit" class="btn btn-sm <?= (int) $account['is_active'] === 1 ? 'btn-danger' : 'btn-secondary' ?>">
                                    <?= (int) $account['is_active'] === 1 ? 'Deactivate' : 'Restore' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<p class="text-small text-muted">
    Accounts are created only by an administrator. There is no public registration.
    Deactivating an account blocks sign-in immediately.
</p>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
