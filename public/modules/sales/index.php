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

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Live sales orders</h2>
    <span class="badge bg-info">Partial functionality</span>
</div>
<p class="text-muted small">
    Creating an order verifies available stock (on hand minus reserved). Sufficient stock is reserved
    atomically; insufficient stock saves the whole order as Pending with no reservation.
    Dispatch, delivery and billing are not included.
</p>

<div class="row mt-3 mb-4">
    <div class="col-6 col-md-4 col-lg mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Orders</div>
                <div class="kpi-value"><?= e((string) $summary['total']) ?></div>
                <div class="text-muted small">All recorded</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Pending</div>
                <div class="kpi-value"><?= e((string) $summary['pending']) ?></div>
                <div class="text-muted small">No stock reserved</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Reserved</div>
                <div class="kpi-value"><?= e((string) $summary['reserved']) ?></div>
                <div class="text-muted small">Stock held</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Cancelled</div>
                <div class="kpi-value"><?= e((string) $summary['cancelled']) ?></div>
                <div class="text-muted small">Released</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Active reservations</div>
                <div class="kpi-value"><?= e((string) $activeReservations) ?></div>
                <div class="text-muted small">Holding stock</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">Order records</h2>
        <?php if ($canWrite): ?>
            <a class="btn btn-primary btn-sm" href="<?= e(app_url('modules/sales/create.php')) ?>">Create sales order</a>
        <?php else: ?>
            <span class="badge bg-secondary">Read-only role</span>
        <?php endif; ?>
    </div>

    <div class="card-body">
        <form method="get" action="<?= e(app_url('modules/sales/index.php')) ?>" data-auto-submit class="row g-2 mb-3">
            <div class="col-md-3">
                <label for="q" class="form-label">Search</label>
                <input type="search" id="q" name="q" class="form-control form-control-sm" value="<?= e($filters['q']) ?>"
                       placeholder="Order number or customer">
            </div>

            <div class="col-md-2">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <?php foreach (['all' => 'All statuses', 'Pending' => 'Pending', 'Reserved' => 'Reserved', 'Cancelled' => 'Cancelled'] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="location" class="form-label">Location</label>
                <select id="location" name="location" class="form-select form-select-sm">
                    <option value="">All locations</option>
                    <?php foreach ($locations as $location): ?>
                        <option value="<?= e((string) $location['id']) ?>"
                            <?= $locationId === (int) $location['id'] ? 'selected' : '' ?>>
                            <?= e($location['code'] . ' - ' . $location['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">Apply filters</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(app_url('modules/sales/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead class="table-light">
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
                <tr><td colspan="8" class="text-center text-muted py-4">No sales orders match the selected filters.</td></tr>
            <?php endif; ?>

            <?php foreach ($orders as $order):
                $viewUrl = app_url('modules/sales/view.php?id=' . (int) $order['id']);
            ?>
                <tr>
                    <td><strong><?= e($order['order_no']) ?></strong></td>
                    <td><?= e($order['customer_name']) ?></td>
                    <td>
                        <?= e($order['location_code']) ?>
                        <div class="small text-muted"><?= e($order['location_name']) ?></div>
                    </td>
                    <td class="num"><?= e((string) $order['line_count']) ?></td>
                    <td class="num"><?= e((string) $order['total_quantity']) ?></td>
                    <td><?= sales_status_badge((string) $order['status']) ?></td>
                    <td class="small"><?= e(substr((string) $order['created_at'], 0, 16)) ?></td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <a class="btn btn-outline-secondary" href="<?= e($viewUrl) ?>">View</a>
                            <?php if ($canWrite && $order['status'] !== 'Cancelled'): ?>
                                <button type="button" class="btn btn-danger" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#cancelModal<?= e((string) $order['id']) ?>">Cancel</button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Cancel modals for each order -->
<?php foreach ($orders as $order): ?>
    <?php if ($canWrite && $order['status'] !== 'Cancelled'): ?>
    <div class="modal fade" id="cancelModal<?= e((string) $order['id']) ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cancel <?= e($order['order_no']) ?>?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($order['status'] === 'Reserved'): ?>
                        <p>Active reservations will be released and returned to available stock.</p>
                    <?php else: ?>
                        <p>No stock is reserved for this order. Cancellation leaves inventory unchanged.</p>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Keep</button>
                    <form method="post" class="d-inline"
                          action="<?= e(app_url('modules/sales/cancel.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= e((string) $order['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Cancel order</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endforeach; ?>

<p class="text-muted small mt-3">
    Reserved orders hold stock without reducing physical on-hand quantity. Cancelling a Reserved order
    releases each active reservation once and returns the quantity to available stock.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
