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

<div class="actions page-actions">
    <a class="btn btn-secondary btn-sm" href="<?= e(app_url('modules/sales/index.php')) ?>">Back to orders</a>

    <?php if ($canWrite && $order['status'] !== 'Cancelled'): ?>
        <form method="post" class="inline-form"
              action="<?= e(app_url('modules/sales/cancel.php')) ?>"
              data-confirm="Cancel <?= e($order['order_no']) ?>? <?= $order['status'] === 'Reserved' ? 'Active reservations will be released.' : 'No stock is reserved for this order.' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e((string) $orderId) ?>">
            <button type="submit" class="btn btn-danger btn-sm">Cancel order</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($order['status'] === 'Pending'): ?>
    <div class="notice notice-warning" role="status">
        <strong>Pending order.</strong>
        Stock was insufficient when the order was created, so no quantity is reserved.
        Current availability is shown below; cancellation leaves stock unchanged.
    </div>
<?php elseif ($order['status'] === 'Cancelled'): ?>
    <div class="notice notice-info" role="status">
        <strong>Cancelled order.</strong>
        Any active reservations were released and returned to available stock.
    </div>
<?php endif; ?>

<section class="card">
    <div class="card-header">
        <h2>Order details</h2>
        <?= sales_status_badge((string) $order['status']) ?>
    </div>
    <div class="card-body">
        <dl class="definition-list">
            <dt>Order number</dt>
            <dd><?= e($order['order_no']) ?></dd>
            <dt>Customer</dt>
            <dd><?= e($order['customer_name'] . ' (' . $order['customer_type'] . ')') ?></dd>
            <dt>Fulfilment location</dt>
            <dd><?= e($order['location_code'] . ' - ' . $order['location_name'] . ' (' . $order['location_type'] . ')') ?></dd>
            <dt>Created</dt>
            <dd><?= e(substr((string) $order['created_at'], 0, 16)) ?> by <?= e($order['created_by_name']) ?></dd>
            <dt>Notes</dt>
            <dd><?= $order['notes'] !== '' ? e($order['notes']) : '<span class="text-muted">No notes.</span>' ?></dd>
        </dl>
    </div>
</section>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Item lines</span>
        <span class="summary-value"><?= e((string) count($items)) ?></span>
        <span class="summary-note">Distinct inventory records</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Units requested</span>
        <span class="summary-value"><?= e((string) $totalUnits) ?></span>
        <span class="summary-note">Order quantity</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Units reserved</span>
        <span class="summary-value"><?= e((string) $reservedUnits) ?></span>
        <span class="summary-note">Active reservations</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Order items</h2>
        <span class="text-small text-muted">Availability is read now, after any reservations</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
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
                        <span class="text-small text-muted block"><?= e($item['sku']) ?></span>
                    </td>
                    <td class="num"><?= e((string) $item['quantity']) ?></td>
                    <td class="num"><?= e((string) $item['on_hand']) ?></td>
                    <td class="num"><?= e((string) $item['reserved']) ?></td>
                    <td class="num"><?= e((string) $item['available']) ?></td>
                    <td>
                        <?php if ($item['reservation_status'] === null): ?>
                            <span class="badge badge-pending">None</span>
                        <?php else: ?>
                            <span class="badge <?= $item['reservation_status'] === 'Active' ? 'badge-active' : 'badge-neutral' ?>">
                                <?= e($item['reservation_status']) ?>
                            </span>
                            <span class="text-small text-muted block"><?= e((string) $item['reserved_quantity']) ?> unit(s)</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Stock movements</h2>
        <span class="text-small text-muted">Reservation and release records for this order</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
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
                <tr><td colspan="7" class="empty-state">No stock movements recorded for this order.</td></tr>
            <?php endif; ?>
            <?php foreach ($movements as $movement): ?>
                <tr>
                    <td class="text-small"><?= e(substr((string) $movement['created_at'], 0, 16)) ?></td>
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
