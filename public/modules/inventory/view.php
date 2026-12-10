<?php

/**
 * AgriSphere Connect - inventory record details.
 *
 * Shows quantities, reservations and the stock movement trail. Archived
 * records stay readable so their history remains available.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/inventory_support.php';

$currentUser = require_inventory_read();
$canWrite    = user_has_role(inventory_write_roles());

$rawId       = (string) ($_GET['id'] ?? '');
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

$available    = inventory_available($record);
$status       = inventory_status($record);
$isActive     = (int) $record['is_active'] === 1;
$movements    = inventory_movements($inventoryId);
$reservations = inventory_reservations($inventoryId);
$canArchive   = $canWrite && $isActive
    && $record['reserved'] === 0
    && $record['on_hand'] === 0;

$formatChange = static function (int $value): string {
    return $value > 0 ? '+' . $value : (string) $value;
};

$pageTitle    = $record['product_name'];
$pageSubtitle = $record['sku'] . ' at ' . $record['location_code'] . ' - ' . $record['location_name'];
$activeKey    = 'wm';
$moduleCode   = 'WM';
$pageStatus   = '';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="actions page-actions">
    <a class="btn btn-secondary btn-sm" href="<?= e(app_url('modules/inventory/index.php')) ?>">
        Back to inventory
    </a>
    <?php if ($canWrite && $isActive): ?>
        <a class="btn btn-primary btn-sm"
           href="<?= e(app_url('modules/inventory/edit.php?id=' . $inventoryId)) ?>">Edit quantity</a>
    <?php endif; ?>

    <?php if ($canArchive): ?>
        <form method="post" class="inline-form"
              action="<?= e(app_url('modules/inventory/archive.php')) ?>"
              data-confirm="Archive this record? It stays stored as history and disappears from the active list.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $inventoryId) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Archive record</button>
        </form>
    <?php elseif ($canWrite && $isActive): ?>
        <button type="button" class="btn btn-danger btn-sm" disabled
                title="Archive requires zero on-hand stock and no active reservations.">
            Archive record
        </button>
    <?php endif; ?>
</div>

<?php if (!$isActive): ?>
    <div class="notice notice-warning" role="status">
        <strong>Archived record.</strong>
        This row is retained for history. It is excluded from active stock totals and cannot be edited or archived again.
    </div>
<?php endif; ?>

<section class="card">
    <div class="card-header">
        <h2>Record details</h2>
        <span class="badge <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
    </div>
    <div class="card-body">
        <dl class="definition-list">
            <dt>SKU</dt>
            <dd><?= e($record['sku']) ?></dd>
            <dt>Product</dt>
            <dd><?= e($record['product_name']) ?></dd>
            <dt>Category</dt>
            <dd><?= e($record['category_name']) ?></dd>
            <dt>Location</dt>
            <dd><?= e($record['location_code'] . ' - ' . $record['location_name'] . ' (' . $record['location_type'] . ')') ?></dd>
            <dt>Reorder level</dt>
            <dd><?= e((string) $record['reorder_level']) ?> unit(s)</dd>
            <dt>Last updated</dt>
            <dd><?= e(substr((string) $record['updated_at'], 0, 16)) ?></dd>
        </dl>
    </div>
</section>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">On hand</span>
        <span class="summary-value"><?= e((string) $record['on_hand']) ?></span>
        <span class="summary-note">Physical stock</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Reserved</span>
        <span class="summary-value"><?= e((string) $record['reserved']) ?></span>
        <span class="summary-note">Held by active orders</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Available</span>
        <span class="summary-value"><?= e((string) $available) ?></span>
        <span class="summary-note">On hand minus reserved</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Reservations</h2>
        <span class="text-small text-muted"><?= count($reservations) ?> recorded</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th class="num">Quantity</th>
                    <th>Reservation</th>
                    <th>Order status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($reservations === []): ?>
                <tr><td colspan="6" class="empty-state">No reservations recorded for this record.</td></tr>
            <?php endif; ?>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= e($reservation['order_no']) ?></td>
                    <td><?= e($reservation['customer_name']) ?></td>
                    <td class="num"><?= e((string) $reservation['quantity']) ?></td>
                    <td>
                        <span class="badge <?= $reservation['status'] === 'Active' ? 'badge-active' : 'badge-neutral' ?>">
                            <?= e($reservation['status']) ?>
                        </span>
                    </td>
                    <td><?= e($reservation['order_status']) ?></td>
                    <td class="text-small"><?= e(substr((string) $reservation['created_at'], 0, 16)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Stock movement history</h2>
        <span class="text-small text-muted">Newest first, maximum 25 rows</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th class="num">Quantity change</th>
                    <th class="num">Reserved change</th>
                    <th>Notes</th>
                    <th>Recorded by</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($movements === []): ?>
                <tr><td colspan="6" class="empty-state">No stock movements recorded.</td></tr>
            <?php endif; ?>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td class="text-small"><?= e(substr((string) $movement['created_at'], 0, 16)) ?></td>
                    <td><?= e($movement['movement_type']) ?></td>
                    <td class="num"><?= e($formatChange((int) $movement['qty_change'])) ?></td>
                    <td class="num"><?= e($formatChange((int) $movement['reserved_change'])) ?></td>
                    <td><?= e($movement['notes']) ?></td>
                    <td><?= e($movement['created_by_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
