<?php

/**
 * AgriSphere Connect - update an inventory record.
 *
 * Only the on-hand quantity is editable. Reserved quantity is owned by the
 * sales reservation process. The update and its stock movement row are
 * written in one transaction under a row lock.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/inventory_support.php';

$currentUser = require_inventory_write();

$maxQuantity = 1000000;
$rawId       = (string) ($_GET['id'] ?? $_POST['id'] ?? '');
$inventoryId = ctype_digit($rawId) ? (int) $rawId : 0;

if ($inventoryId <= 0) {
    flash('error', 'Invalid inventory record.');
    redirect('modules/inventory/index.php');
}

$record = find_inventory($inventoryId);

if ($record === null) {
    flash('error', 'Inventory record not found.');
    redirect('modules/inventory/index.php');
}

if ($record['is_active'] !== 1) {
    flash('warning', 'Archived records cannot be edited. View the record to see its history.');
    redirect('modules/inventory/view.php?id=' . $inventoryId);
}

$errors      = [];
$inputOnHand = (string) $record['on_hand'];

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'Your session expired. Submit the form again.');
        redirect('modules/inventory/edit.php?id=' . $inventoryId);
    }

    $inputOnHand = post_string('on_hand');
    $newOnHand   = post_uint('on_hand');

    if ($newOnHand === null) {
        $errors[] = 'On-hand quantity must be a whole number, zero or more. Negative, fractional and empty values are rejected.';
    } elseif ($newOnHand > $maxQuantity) {
        $errors[] = 'On-hand quantity cannot exceed ' . number_format($maxQuantity) . '.';
    }

    if ($errors === []) {
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $lock = $pdo->prepare(
                'SELECT on_hand, reserved, is_active
                   FROM inventory
                  WHERE id = :id
                  FOR UPDATE'
            );
            $lock->execute(['id' => $inventoryId]);
            $locked = $lock->fetch();

            if ($locked === false || (int) $locked['is_active'] !== 1) {
                $pdo->rollBack();
                $errors[] = 'This inventory record is no longer active and cannot be edited.';
            } elseif ($newOnHand < (int) $locked['reserved']) {
                $pdo->rollBack();
                $errors[] = 'On-hand quantity cannot be lower than the reserved quantity ('
                    . (int) $locked['reserved'] . '). Reserved stock belongs to active sales orders.';
            } else {
                $oldOnHand = (int) $locked['on_hand'];

                $update = $pdo->prepare(
                    'UPDATE inventory SET on_hand = :on_hand WHERE id = :id'
                );
                $update->execute(['on_hand' => $newOnHand, 'id' => $inventoryId]);

                if ($newOnHand !== $oldOnHand) {
                    record_stock_movement(
                        $inventoryId,
                        'Adjustment',
                        $newOnHand - $oldOnHand,
                        0,
                        'On-hand quantity changed from ' . $oldOnHand . ' to ' . $newOnHand . '.',
                        (int) $currentUser['id'],
                        'Inventory',
                        $inventoryId
                    );
                }

                $pdo->commit();

                flash(
                    'success',
                    $newOnHand === $oldOnHand
                        ? 'No quantity change was saved.'
                        : 'On-hand quantity updated from ' . $oldOnHand . ' to ' . $newOnHand . '.'
                );
                redirect('modules/inventory/view.php?id=' . $inventoryId);
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[AgriSphere] Inventory update failed: ' . $exception->getMessage());
            $errors[] = 'The quantity could not be saved. Check the server log.';
        }
    }

    $record = find_inventory($inventoryId) ?? $record;
}

$available = inventory_available($record);
$status    = inventory_status($record);

$pageTitle    = 'Edit inventory record #' . $inventoryId;
$pageSubtitle = $record['sku'] . ' at ' . $record['location_code'];
$activeKey    = 'wm';
$moduleCode   = 'WM';
$pageStatus   = '';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(app_url('modules/inventory/view.php?id=' . $inventoryId)) ?>">
        Back to record
    </a>
</div>

<section class="card" style="max-width: 640px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Update quantity</h2>
        <span class="badge <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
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

        <dl class="row g-0 mb-4">
            <dt class="col-md-4">Product</dt>
            <dd class="col-md-8"><?= e($record['product_name']) ?> <span class="text-muted">(<?= e($record['sku']) ?>)</span></dd>
            <dt class="col-md-4">Category</dt>
            <dd class="col-md-8"><?= e($record['category_name']) ?></dd>
            <dt class="col-md-4">Location</dt>
            <dd class="col-md-8"><?= e($record['location_code'] . ' - ' . $record['location_name']) ?></dd>
            <dt class="col-md-4">Reserved (read only)</dt>
            <dd class="col-md-8"><?= e((string) $record['reserved']) ?> unit(s)</dd>
        </dl>

        <form method="post" action="<?= e(app_url('modules/inventory/edit.php?id=' . $inventoryId)) ?>"
              data-validate data-stock-form>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $inventoryId) ?>">

            <div class="mb-3">
                <label for="on_hand" class="form-label">On-hand quantity</label>
                <input type="number" id="on_hand" name="on_hand" class="form-control" min="0" max="<?= e((string) $maxQuantity) ?>"
                       step="1" value="<?= e($inputOnHand) ?>" required inputmode="numeric"
                       data-onhand-input data-reserved="<?= e((string) $record['reserved']) ?>">
                <small class="text-muted d-block mt-2">
                    Must stay at or above the reserved quantity. Reserved and available quantities cannot be edited directly.
                </small>
            </div>

            <div class="p-3 bg-light rounded mb-3">
                <small class="text-muted">Available after save: </small>
                <strong data-available-preview><?= e((string) $available) ?></strong>
            </div>

            <div class="alert alert-info d-none" data-stock-feedback role="status"></div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" data-stock-submit>Save quantity</button>
                <a class="btn btn-secondary" href="<?= e(app_url('modules/inventory/view.php?id=' . $inventoryId)) ?>">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
