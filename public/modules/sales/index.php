<?php

/**
 * AgriSphere Connect - sales order list.
 *
 * Live records from sales_orders. Sales personnel create and cancel orders;
 * the other approved roles read and search only.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/sales_support.php';

$currentUser = require_sales_read();
$canWrite    = user_has_role(sales_write_roles());

$filters = [
    'q'        => trim((string) ($_GET['q'] ?? '')),
    'status'   => (string) ($_GET['status'] ?? 'all'),
    'location' => (string) ($_GET['location'] ?? ''),
];

$allowedStatuses = ['all', 'Pending', 'Reserved', 'Cancelled'];

if (!in_array($filters['status'], $allowedStatuses, true)) {
    $filters['status'] = 'all';
}

$locationId = ctype_digit($filters['location']) ? (int) $filters['location'] : 0;

$locations = db()->query(
    'SELECT id, code, name, type FROM locations WHERE is_active = 1 ORDER BY type DESC, code'
)->fetchAll();

$conditions = [];
$parameters = [];

if ($filters['status'] !== 'all') {
    $conditions[] = 'o.status = :status';
    $parameters['status'] = $filters['status'];
}

if ($filters['q'] !== '') {
    $conditions[] = '(o.order_no LIKE :q1 OR c.name LIKE :q2)';
    $parameters['q1'] = '%' . $filters['q'] . '%';
    $parameters['q2'] = '%' . $filters['q'] . '%';
}

if ($locationId > 0) {
    $conditions[] = 'o.location_id = :location_id';
    $parameters['location_id'] = $locationId;
}

$sql = 'SELECT o.id, o.order_no, o.status, o.created_at, o.notes,
               c.name AS customer_name,
               l.code AS location_code, l.name AS location_name,
               COUNT(oi.id) AS line_count,
               COALESCE(SUM(oi.quantity), 0) AS total_quantity
          FROM sales_orders o
          INNER JOIN customers c ON c.id = o.customer_id
          INNER JOIN locations l ON l.id = o.location_id
          LEFT JOIN sales_order_items oi ON oi.order_id = o.id';

if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' GROUP BY o.id, o.order_no, o.status, o.created_at, o.notes,
                   c.name, l.code, l.name
          ORDER BY o.created_at DESC, o.id DESC';

$statement = db()->prepare($sql);
$statement->execute($parameters);
$orders = $statement->fetchAll();

$summary = db()->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'Pending'), 0)   AS pending,
            COALESCE(SUM(status = 'Reserved'), 0)  AS reserved,
            COALESCE(SUM(status = 'Cancelled'), 0) AS cancelled
       FROM sales_orders"
)->fetch();

$activeReservations = (int) db()->query(
    "SELECT COUNT(*) FROM stock_reservations WHERE status = 'Active'"
)->fetchColumn();

$pageTitle    = 'Sales orders';
$pageSubtitle = 'Sales and Distribution - orders, stock verification and reservations';
$activeKey    = 'sd';
$moduleCode   = 'SD';
$pageStatus   = '';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="section-heading">
    <h2>Live sales orders</h2>
    <span class="badge badge-active">Partial functionality</span>
</div>
<p class="section-note">
    Creating an order verifies available stock (on hand minus reserved). Sufficient stock is reserved
    atomically; insufficient stock saves the whole order as Pending with no reservation.
    Dispatch, delivery and billing are not included.
</p>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Orders</span>
        <span class="summary-value"><?= e((string) $summary['total']) ?></span>
        <span class="summary-note">All recorded orders</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Pending</span>
        <span class="summary-value"><?= e((string) $summary['pending']) ?></span>
        <span class="summary-note">No stock reserved</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Reserved</span>
        <span class="summary-value"><?= e((string) $summary['reserved']) ?></span>
        <span class="summary-note">Stock held</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Cancelled</span>
        <span class="summary-value"><?= e((string) $summary['cancelled']) ?></span>
        <span class="summary-note">Reservations released</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Active reservations</span>
        <span class="summary-value"><?= e((string) $activeReservations) ?></span>
        <span class="summary-note">Rows holding stock</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Order records</h2>
        <?php if ($canWrite): ?>
            <a class="btn btn-primary" href="<?= e(app_url('modules/sales/create.php')) ?>">Create sales order</a>
        <?php else: ?>
            <span class="badge badge-neutral">Read-only role</span>
        <?php endif; ?>
    </div>

    <form class="toolbar" method="get" action="<?= e(app_url('modules/sales/index.php')) ?>" data-auto-submit>
        <div class="field">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>"
                   placeholder="Order number or customer">
        </div>

        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['all' => 'All statuses', 'Pending' => 'Pending', 'Reserved' => 'Reserved', 'Cancelled' => 'Cancelled'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="location">Location</label>
            <select id="location" name="location">
                <option value="">All locations</option>
                <?php foreach ($locations as $location): ?>
                    <option value="<?= e((string) $location['id']) ?>"
                        <?= $locationId === (int) $location['id'] ? 'selected' : '' ?>>
                        <?= e($location['code'] . ' - ' . $location['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-secondary">Apply filters</button>
            <a class="btn btn-secondary" href="<?= e(app_url('modules/sales/index.php')) ?>">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Location</th>
                    <th class="num">Lines</th>
                    <th class="num">Units</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($orders === []): ?>
                <tr><td colspan="8" class="empty-state">No sales orders match the selected filters.</td></tr>
            <?php endif; ?>

            <?php foreach ($orders as $order):
                $viewUrl = app_url('modules/sales/view.php?id=' . (int) $order['id']);
            ?>
                <tr>
                    <td><strong><?= e($order['order_no']) ?></strong></td>
                    <td><?= e($order['customer_name']) ?></td>
                    <td>
                        <?= e($order['location_code']) ?>
                        <span class="text-small text-muted block"><?= e($order['location_name']) ?></span>
                    </td>
                    <td class="num"><?= e((string) $order['line_count']) ?></td>
                    <td class="num"><?= e((string) $order['total_quantity']) ?></td>
                    <td><?= sales_status_badge((string) $order['status']) ?></td>
                    <td class="text-small"><?= e(substr((string) $order['created_at'], 0, 16)) ?></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-secondary btn-sm" href="<?= e($viewUrl) ?>">View</a>
                            <?php if ($canWrite && $order['status'] !== 'Cancelled'): ?>
                                <form method="post" class="inline-form"
                                      action="<?= e(app_url('modules/sales/cancel.php')) ?>"
                                      data-confirm="Cancel <?= e($order['order_no']) ?>? <?= $order['status'] === 'Reserved' ? 'Active reservations will be released.' : 'No stock is reserved for this order.' ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= e((string) $order['id']) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<p class="text-small text-muted">
    Reserved orders hold stock without reducing physical on-hand quantity. Cancelling a Reserved order
    releases each active reservation once and returns the quantity to available stock.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
