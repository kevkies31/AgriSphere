<?php

/**
 * AgriSphere Connect - sales order details.
 *
 * Shows the order, its lines, current availability and reservation state.
 * Sales personnel may cancel an eligible order from this page.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/sales_support.php';

$currentUser = require_sales_read();
$canWrite    = user_has_role(sales_write_roles());

$rawId  = (string) ($_GET['id'] ?? '');
$orderId = ctype_digit($rawId) ? (int) $rawId : 0;

if ($orderId <= 0) {
    flash('error', 'Invalid sales order.');
    redirect('modules/sales/index.php');
}

$order = find_sales_order($orderId);

if ($order === null) {
    flash('error', 'Sales order not found.');
    redirect('modules/sales/index.php');
}

$items      = sales_order_items($orderId);
$movements  = sales_order_movements($orderId);
$totalUnits = 0;
$reservedUnits = 0;

foreach ($items as $item) {
    $totalUnits += $item['quantity'];

    if ($item['reservation_status'] === 'Active') {
        $reservedUnits += $item['reserved_quantity'];
    }
}

$pageTitle    = $order['order_no'];
$pageSubtitle = $order['customer_name'] . ' at ' . $order['location_code'];
$activeKey    = 'sd';
$moduleCode   = 'SD';
$pageStatus   = '';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(app_url('modules/sales/index.php')) ?>">Back to orders</a>

    <?php if ($canWrite && $order['status'] !== 'Cancelled'): ?>
        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelOrderModal">
            Cancel order
        </button>
    <?php endif; ?>
</div>

<!-- Cancel Order Modal -->
<?php if ($canWrite && $order['status'] !== 'Cancelled'): ?>
<div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelOrderLabel">Cancel order <?= e($order['order_no']) ?>?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    You are about to cancel <strong><?= e($order['order_no']) ?></strong>.
                </p>
                <?php if ($order['status'] === 'Reserved'): ?>
                    <div class="alert alert-info mb-0">
                        <strong>Active reservations will be released.</strong> This will return reserved stock to available inventory.
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        No stock is reserved for this order. Cancellation leaves inventory unchanged.
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep order</button>
                <form method="post" class="d-inline"
                      action="<?= e(app_url('modules/sales/cancel.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e((string) $orderId) ?>">
                    <button type="submit" class="btn btn-danger">Cancel order</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($order['status'] === 'Pending'): ?>
    <div class="alert alert-warning" role="status">
        <strong>Pending order.</strong>
        Stock was insufficient when the order was created, so no quantity is reserved.
        Current availability is shown below; cancellation leaves stock unchanged.
    </div>
<?php elseif ($order['status'] === 'Cancelled'): ?>
    <div class="alert alert-info" role="status">
        <strong>Cancelled order.</strong>
        Any active reservations were released and returned to available stock.
    </div>
<?php endif; ?>

<section class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Order details</h2>
        <?= sales_status_badge((string) $order['status']) ?>
    </div>
    <div class="card-body">
        <dl class="row g-0">
            <dt class="col-md-3">Order number</dt>
            <dd class="col-md-9"><?= e($order['order_no']) ?></dd>
            <dt class="col-md-3">Customer</dt>
            <dd class="col-md-9"><?= e($order['customer_name'] . ' (' . $order['customer_type'] . ')') ?></dd>
            <dt class="col-md-3">Fulfilment location</dt>
            <dd class="col-md-9"><?= e($order['location_code'] . ' - ' . $order['location_name'] . ' (' . $order['location_type'] . ')') ?></dd>
            <dt class="col-md-3">Created</dt>
            <dd class="col-md-9"><?= e(substr((string) $order['created_at'], 0, 16)) ?> by <?= e($order['created_by_name']) ?></dd>
            <dt class="col-md-3">Notes</dt>
            <dd class="col-md-9"><?= $order['notes'] !== '' ? e($order['notes']) : '<span class="text-muted">No notes.</span>' ?></dd>
        </dl>
    </div>
</section>

<div class="row mt-4 mb-4">
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Item lines</div>
                <div class="kpi-value"><?= e((string) count($items)) ?></div>
                <div class="text-muted small">Distinct inventory records</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Units requested</div>
                <div class="kpi-value"><?= e((string) $totalUnits) ?></div>
                <div class="text-muted small">Order quantity</div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Units reserved</div>
                <div class="kpi-value"><?= e((string) $reservedUnits) ?></div>
                <div class="text-muted small">Active reservations</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Order items</h2>
            <span class="text-muted small">Availability is read now, after any reservations</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>Product</th>
                    <th class="num">Requested</th>
                    <th class="num">On hand</th>
                    <th class="num">Reserved now</th>
                    <th class="num">Available now</th>
                    <th>Reservation</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <strong><?= e($item['product_name']) ?></strong>
                        <div class="small text-muted"><?= e($item['sku']) ?></div>
                    </td>
                    <td class="num"><?= e((string) $item['quantity']) ?></td>
                    <td class="num"><?= e((string) $item['on_hand']) ?></td>
                    <td class="num"><?= e((string) $item['reserved']) ?></td>
                    <td class="num"><?= e((string) $item['available']) ?></td>
                    <td>
                        <?php if ($item['reservation_status'] === null): ?>
                            <span class="badge bg-secondary">None</span>
                        <?php else: ?>
                            <span class="badge <?= $item['reservation_status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>">
                                <?= e($item['reservation_status']) ?>
                            </span>
                            <div class="small text-muted"><?= e((string) $item['reserved_quantity']) ?> unit(s)</div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Stock movements</h2>
            <span class="text-muted small">Reservation and release records for this order</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Product</th>
                    <th class="num">On-hand change</th>
                    <th class="num">Reserved change</th>
                    <th>Notes</th>
                    <th>Recorded by</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($movements === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No stock movements recorded for this order.</td></tr>
            <?php endif; ?>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td class="small"><?= e(substr((string) $movement['created_at'], 0, 16)) ?></td>
                    <td><?= e($movement['movement_type']) ?></td>
                    <td><?= e($movement['sku']) ?></td>
                    <td class="num"><?= e((string) $movement['qty_change']) ?></td>
                    <td class="num"><?= e((string) $movement['reserved_change']) ?></td>
                    <td><?= e($movement['notes']) ?></td>
                    <td><?= e($movement['created_by_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
