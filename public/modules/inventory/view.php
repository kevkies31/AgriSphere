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

<div class="d-flex gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(app_url('modules/inventory/index.php')) ?>">
        Back to inventory
    </a>
    <?php if ($canWrite && $isActive): ?>
        <a class="btn btn-primary btn-sm"
           href="<?= e(app_url('modules/inventory/edit.php?id=' . $inventoryId)) ?>">Edit quantity</a>
    <?php endif; ?>

    <?php if ($canArchive): ?>
        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#archiveModal">
            Archive record
        </button>
    <?php elseif ($canWrite && $isActive): ?>
        <button type="button" class="btn btn-danger btn-sm" disabled
                title="Archive requires zero on-hand stock and no active reservations.">
            Archive record
        </button>
    <?php endif; ?>
</div>

<!-- Archive Modal -->
<?php if ($canArchive): ?>
<div class="modal fade" id="archiveModal" tabindex="-1" aria-labelledby="archiveLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="archiveLabel">Archive this record?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>This record stays stored as history and disappears from the active list.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Keep</button>
                <form method="post" class="d-inline"
                      action="<?= e(app_url('modules/inventory/archive.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e((string) $inventoryId) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Archive record</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!$isActive): ?>
    <div class="alert alert-warning" role="status">
        <strong>Archived record.</strong>
        This row is retained for history. It is excluded from active stock totals and cannot be edited or archived again.
    </div>
<?php endif; ?>

<section class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Record details</h2>
        <span class="badge <?= e($status['class']) ?>"><?= e($status['label']) ?></span>
    </div>
    <div class="card-body">
        <dl class="row g-0">
            <dt class="col-md-3">SKU</dt>
            <dd class="col-md-9"><?= e($record['sku']) ?></dd>
            <dt class="col-md-3">Product</dt>
            <dd class="col-md-9"><?= e($record['product_name']) ?></dd>
            <dt class="col-md-3">Category</dt>
            <dd class="col-md-9"><?= e($record['category_name']) ?></dd>
            <dt class="col-md-3">Location</dt>
            <dd class="col-md-9"><?= e($record['location_code'] . ' - ' . $record['location_name'] . ' (' . $record['location_type'] . ')') ?></dd>
            <dt class="col-md-3">Reorder level</dt>
            <dd class="col-md-9"><?= e((string) $record['reorder_level']) ?> unit(s)</dd>
            <dt class="col-md-3">Last updated</dt>
            <dd class="col-md-9"><?= e(substr((string) $record['updated_at'], 0, 16)) ?></dd>
        </dl>
    </div>
</section>

<div class="row mt-4 mb-4">
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">On hand</div>
                <div class="kpi-value"><?= e((string) $record['on_hand']) ?></div>
                <div class="text-muted small">Physical stock</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Reserved</div>
                <div class="kpi-value"><?= e((string) $record['reserved']) ?></div>
                <div class="text-muted small">Held by active orders</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Available</div>
                <div class="kpi-value"><?= e((string) $available) ?></div>
                <div class="text-muted small">On hand minus reserved</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Reservations</h2>
        <span class="text-muted small"><?= count($reservations) ?> recorded</span>
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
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
                <tr><td colspan="6" class="text-center text-muted py-4">No reservations recorded for this record.</td></tr>
            <?php endif; ?>
            <?php foreach ($reservations as $reservation): ?>
                <tr>
                    <td><?= e($reservation['order_no']) ?></td>
                    <td><?= e($reservation['customer_name']) ?></td>
                    <td class="num"><?= e((string) $reservation['quantity']) ?></td>
                    <td>
                        <span class="badge <?= $reservation['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                            <?= e($reservation['status']) ?>
                        </span>
                    </td>
                    <td><?= e($reservation['order_status']) ?></td>
                    <td class="small"><?= e(substr((string) $reservation['created_at'], 0, 16)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Stock movement history</h2>
        <span class="text-muted small">Newest first, maximum 25 rows</span>
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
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
                <tr><td colspan="6" class="text-center text-muted py-4">No stock movements recorded.</td></tr>
            <?php endif; ?>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td class="small"><?= e(substr((string) $movement['created_at'], 0, 16)) ?></td>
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
