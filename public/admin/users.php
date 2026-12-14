<?php

/**
 * AgriSphere Connect - administrator account list.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../includes/auth.php';

$currentUser = require_role(['Administrator']);

$accounts = db()->query(
    'SELECT u.id, u.username, u.full_name, u.email, u.is_active, u.created_at, r.name AS role_name
       FROM users u
       INNER JOIN roles r ON r.id = u.role_id
      ORDER BY u.id'
)->fetchAll();

$placeholderEmails = 0;

foreach ($accounts as $account) {
    if ($account['email'] !== null && str_ends_with((string) $account['email'], '@agrisphere.local')) {
        $placeholderEmails++;
    }
}

$pageTitle    = 'Users & Roles';
$pageSubtitle = 'Administrator-controlled accounts';
$activeKey    = 'admin';
$pageStatus   = '';

require __DIR__ . '/../../includes/layout_header.php';
?>

<section class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">System accounts</h2>
        <a class="btn btn-primary btn-sm" href="<?= e(app_url('admin/user_create.php')) ?>">Create account</a>
    </div>

    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="account-search" class="form-label">Search accounts</label>
                <input type="search" id="account-search" class="form-control form-control-sm" placeholder="Username, name, email or role"
                       data-table-search="#accounts-table" data-row-count="#account-count">
            </div>
            <div class="col-md-6">
                <p class="text-muted small mt-4">
                    <span id="account-count"><?= count($accounts) ?></span> account(s) listed.
                </p>
            </div>
        </div>

        <?php if ($placeholderEmails > 0): ?>
            <div class="alert alert-info" role="note">
                <?= e((string) $placeholderEmails) ?> seeded account(s) still use an
                <code>@agrisphere.local</code> placeholder address. Use <strong>Edit email</strong>
                to store a real address for the local forgot-password flow. No address is invented
                automatically.
            </div>
        <?php endif; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle" id="accounts-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full name</th>
                    <th>Email</th>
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
                    <td class="small"><?= e($account['email'] ?? 'Not set') ?></td>
                    <td><?= e($account['role_name']) ?></td>
                    <td>
                        <?php if ((int) $account['is_active'] === 1): ?>
                            <span class="badge bg-success">Active</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td class="small"><?= e(substr((string) $account['created_at'], 0, 10)) ?></td>
                    <td>
                        <div class="d-flex flex-wrap gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#emailModal<?= e((string) $account['id']) ?>">
                                Edit email
                            </button>
                            <?php if ((int) $account['id'] === $currentUser['id']): ?>
                                <span class="text-muted small align-self-center">Current account</span>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm <?= (int) $account['is_active'] === 1 ? 'btn-danger' : 'btn-secondary' ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#statusModal<?= e((string) $account['id']) ?>">
                                    <?= (int) $account['is_active'] === 1 ? 'Deactivate' : 'Restore' ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Status change modals -->
<?php foreach ($accounts as $account): ?>
    <?php if ((int) $account['id'] !== $currentUser['id']): ?>
    <div class="modal fade" id="statusModal<?= e((string) $account['id']) ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <?= (int) $account['is_active'] === 1 ? 'Deactivate' : 'Restore' ?>
                        <?= e($account['username']) ?>?
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ((int) $account['is_active'] === 1): ?>
                        <p>Deactivating this account will block sign-in immediately.</p>
                    <?php else: ?>
                        <p>Restoring this account will allow sign-in.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <form method="post" class="d-inline"
                          action="<?= e(app_url('admin/user_status.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= e((string) $account['id']) ?>">
                        <button type="submit" class="btn btn-sm <?= (int) $account['is_active'] === 1 ? 'btn-danger' : 'btn-secondary' ?>">
                            <?= (int) $account['is_active'] === 1 ? 'Deactivate' : 'Restore' ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<!-- Email change modals -->
<?php foreach ($accounts as $account): ?>
    <div class="modal fade" id="emailModal<?= e((string) $account['id']) ?>" tabindex="-1"
         aria-labelledby="emailModalLabel<?= e((string) $account['id']) ?>" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" action="<?= e(app_url('admin/user_email.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="user_id" value="<?= e((string) $account['id']) ?>">
                    <div class="modal-header">
                        <h5 class="modal-title" id="emailModalLabel<?= e((string) $account['id']) ?>">
                            Edit email for <?= e($account['username']) ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <label for="email<?= e((string) $account['id']) ?>" class="form-label">Email address</label>
                        <input type="email" id="email<?= e((string) $account['id']) ?>" name="email"
                               class="form-control" maxlength="150" required autocomplete="email"
                               value="<?= e($account['email'] ?? '') ?>">
                        <small class="text-muted d-block mt-2">
                            Only the email address changes. Username, role, account status and password stay the same.
                            The address must not already belong to another account.
                        </small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary btn-sm">Save email</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<p class="text-muted small mt-3">
    Accounts are created only by an administrator. There is no public registration.
    Deactivating an account blocks sign-in immediately.
</p>

<?php require __DIR__ . '/../../includes/layout_footer.php'; ?>
