<?php

/**
 * AgriSphere Connect - authenticated dashboard.
 *
 * Live statistics come from the agrisphere_connect database. Case-study
 * baseline figures are presented separately and labelled as such.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/module_support.php';

$currentUser = require_login();
$role        = $currentUser['role_name'];

$inventoryRoles = ['Administrator', 'Warehouse', 'Sales', 'Quality Inspector', 'Management'];
$orderRoles     = ['Administrator', 'Sales', 'Warehouse', 'Management'];

$inventorySummary = null;
$inventoryByLocation = [];
$orderSummary = null;
$recentOrders = [];
$activeUsers = null;
$generatedAt = null;

if (in_array($role, $inventoryRoles, true)) {
    $inventorySummary = db()->query(
        'SELECT COUNT(*) AS records,
                COALESCE(SUM(on_hand), 0)  AS on_hand,
                COALESCE(SUM(reserved), 0) AS reserved
           FROM inventory
          WHERE is_active = 1'
    )->fetch();

    $inventoryByLocation = db()->query(
        'SELECT l.code, l.name, l.type,
                COUNT(i.id) AS records,
                COALESCE(SUM(i.on_hand), 0)  AS on_hand,
                COALESCE(SUM(i.reserved), 0) AS reserved,
                COALESCE(SUM(i.on_hand - i.reserved), 0) AS available
           FROM locations l
           LEFT JOIN inventory i ON i.location_id = l.id AND i.is_active = 1
          WHERE l.is_active = 1
          GROUP BY l.id, l.code, l.name, l.type
          ORDER BY l.type DESC, l.code'
    )->fetchAll();
}

if (in_array($role, $orderRoles, true)) {
    $orderSummary = db()->query(
        "SELECT COUNT(*) AS total,
                SUM(status = 'Pending')   AS pending,
                SUM(status = 'Reserved')  AS reserved,
                SUM(status = 'Cancelled') AS cancelled
           FROM sales_orders"
    )->fetch();

    $recentOrders = db()->query(
        'SELECT o.order_no, o.status, o.created_at,
                c.name AS customer_name,
                l.code AS location_code
           FROM sales_orders o
           INNER JOIN customers c ON c.id = o.customer_id
           INNER JOIN locations l ON l.id = o.location_id
          ORDER BY o.created_at DESC, o.id DESC
          LIMIT 5'
    )->fetchAll();

    $generatedAt = db()->query('SELECT NOW()')->fetchColumn();
}

if ($role === 'Administrator') {
    $activeUsers = (int) db()->query('SELECT COUNT(*) FROM users WHERE is_active = 1')->fetchColumn();
}

$navigation    = require __DIR__ . '/../config/navigation.php';
$modules       = require __DIR__ . '/../config/modules.php';
$caseBaseline  = require __DIR__ . '/../config/case_baseline.php';

$allowedModules = [];

foreach (['sd', 'wm', 'transfer', 'mm', 'hcm', 'eam', 'cs', 'qm'] as $moduleKey) {
    $entry = navigation_entry($moduleKey);

    if ($entry['roles'] !== null && !in_array($role, $entry['roles'], true)) {
        continue;
    }

    $allowedModules[$moduleKey] = [
        'entry'      => $entry,
        'definition' => $modules[$moduleKey] ?? null,
    ];
}

$pageTitle    = 'Dashboard';
$pageSubtitle = 'Signed in as ' . $currentUser['full_name'] . ' — ' . $role;
$activeKey    = 'dashboard';
$pageStatus   = '';

require __DIR__ . '/../includes/layout_header.php';
?>

<div class="card mb-4">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h2 class="mb-0">Your access</h2>
        <span class="badge bg-secondary"><?= e($role) ?></span>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Account</dt>
            <dd class="col-sm-9"><?= e($currentUser['username']) ?></dd>
            <dt class="col-sm-3">Full name</dt>
            <dd class="col-sm-9"><?= e($currentUser['full_name']) ?></dd>
            <dt class="col-sm-3">Role permissions</dt>
            <dd class="col-sm-9"><?= e(dashboard_permission_note($role)) ?></dd>
        </dl>
    </div>
</div>

<?php if ($inventorySummary !== null): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value"><?= e((string) $inventorySummary['records']) ?></div>
                    <div class="small">Inventory records</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Active product/location rows</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value"><?= e((string) $inventorySummary['on_hand']) ?></div>
                    <div class="small">Units on hand</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Physical stock</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value"><?= e((string) $inventorySummary['reserved']) ?></div>
                    <div class="small">Units reserved</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Held by reserved orders</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value"><?= e((string) ((int) $inventorySummary['on_hand'] - (int) $inventorySummary['reserved'])) ?></div>
                    <div class="small">Available</div>
                    <div class="text-muted" style="font-size: 0.8rem;">On hand minus reserved</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h3 class="mb-0">Stock by location</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th class="text-end">Records</th>
                        <th class="text-end">On hand</th>
                        <th class="text-end">Reserved</th>
                        <th class="text-end">Available</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($inventoryByLocation as $row): ?>
                    <tr>
                        <td><?= e($row['code']) ?></td>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['type']) ?></td>
                        <td class="text-end"><?= e((string) $row['records']) ?></td>
                        <td class="text-end"><?= e((string) $row['on_hand']) ?></td>
                        <td class="text-end"><?= e((string) $row['reserved']) ?></td>
                        <td class="text-end"><?= e((string) $row['available']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        Your role does not include inventory statistics. Module pages remain available where your role allows.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($orderSummary !== null): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value"><?= e((string) $orderSummary['total']) ?></div>
                    <div class="small">Orders total</div>
                    <div class="text-muted" style="font-size: 0.8rem;">All recorded orders</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value text-warning"><?= e((string) ($orderSummary['pending'] ?? 0)) ?></div>
                    <div class="small">Pending</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Saved without reservation</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value text-success"><?= e((string) ($orderSummary['reserved'] ?? 0)) ?></div>
                    <div class="small">Reserved</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Stock held</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value text-secondary"><?= e((string) ($orderSummary['cancelled'] ?? 0)) ?></div>
                    <div class="small">Cancelled</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Reservation released</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <h3 class="mb-0">Recent sales orders</h3>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($recentOrders === []): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">No sales orders recorded.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentOrders as $order): ?>
                    <tr>
                        <td><?= e($order['order_no']) ?></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e($order['location_code']) ?></td>
                        <td><?= order_status_badge((string) $order['status']) ?></td>
                        <td class="small"><?= e(substr((string) $order['created_at'], 0, 16)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php if ($activeUsers !== null): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card text-center">
                <div class="card-body">
                    <div class="kpi-value"><?= e((string) $activeUsers) ?></div>
                    <div class="small">Active accounts</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Administrator view</div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<h2 class="mb-3 mt-4">Case study baseline figures</h2>
<p class="text-muted small"><?= e($caseBaseline['note']) ?> Source: <?= e($caseBaseline['source']) ?>.</p>

<div class="card">
    <div class="table-responsive">
        <table class="table table-striped align-middle mb-0">
            <caption class="caption-top text-muted small">Reported values, not live system data.</caption>
            <thead class="table-light">
                <tr>
                    <th>Operational indicator</th>
                    <th class="text-end">Recorded value</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($caseBaseline['indicators'] as $indicator): ?>
                <tr>
                    <td><?= e($indicator['label']) ?></td>
                    <td class="text-end"><?= e((string) $indicator['value']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>


<h2 class="mb-3 mt-4">Modules</h2>
<p class="text-muted small">
    Inventory management and sales orders are live. Every other module page lists its approved
    functionality and implementation status. Prototype screens are labelled.
</p>

<div class="row g-3 mb-4">
    <?php foreach ($allowedModules as $moduleKey => $info):
        $entry = $info['entry'];
        $definition = $info['definition'];
        $statusKey = (string) $entry['status'];
        $isPrototype = $statusKey === 'prototype';
        $isFunctional = $statusKey === 'functional';
        $statusBg = $isFunctional ? 'bg-success' : ($isPrototype ? 'bg-warning text-dark' : 'bg-secondary');
        $statusLabel = $isFunctional
            ? ($moduleKey === 'wm' ? 'Functional CRUD' : ($moduleKey === 'sd' ? 'Partial functionality' : 'Functional'))
            : ($isPrototype ? 'Interactive prototype' : 'Planned');
    ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 <?= $isPrototype ? 'border-info' : '' ?>">
                <div class="card-header bg-light d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><a href="<?= e(app_url($entry['url'])) ?>" class="text-decoration-none"><?= e($entry['label']) ?></a></h5>
                    <span class="badge bg-secondary"><?= e($entry['code']) ?></span>
                </div>
                <div class="card-body">
                    <p class="mb-3"><?= e($definition['tagline'] ?? '') ?></p>
                    <?php if ($isPrototype): ?>
                        <div class="alert alert-info py-2 px-3 small mb-0" role="status">
                            <strong>Prototype:</strong> Sample data, no database writes.
                        </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-light d-flex align-items-center justify-content-between">
                    <span class="badge <?= e($statusBg) ?>"><?= e($statusLabel) ?></span>
                    <?php if ($moduleKey === 'wm'): ?>
                        <a href="<?= e(app_url('modules/transfers/index.php')) ?>" class="small">Branch transfers →</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if ($role === 'Administrator'): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-header bg-light d-flex align-items-center justify-content-between">
                    <h5 class="mb-0"><a href="<?= e(app_url('admin/users.php')) ?>" class="text-decoration-none">Users &amp; Roles</a></h5>
                    <span class="badge bg-secondary">Admin</span>
                </div>
                <div class="card-body">
                    <p class="mb-0">Create accounts, assign one of the nine approved roles and deactivate access.</p>
                </div>
                <div class="card-footer bg-light">
                    <span class="badge bg-success">Functional</span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<p class="text-muted small">
    Inventory management is live and writes business records. Prototype module pages use fictional
    sample data when their interfaces are built in a later phase. All demonstration records in this system are fictional.
</p>

<?php
require __DIR__ . '/../includes/layout_footer.php';

/**
 * Short permission sentence shown on the dashboard.
 */
function dashboard_permission_note(string $role): string
{
    return match ($role) {
        'Administrator'                 => 'Full module access; reads inventory records; creates accounts and assigns roles.',
        'Sales'                         => 'Creates and cancels sales orders; reads inventory and stock.',
        'Warehouse'                     => 'Maintains inventory records; reads sales orders and stock.',
        'Procurement'                   => 'Reviews procurement prototype screens only.',
        'HR / Branch Manager'           => 'Reviews employee and scheduling prototype screens only.',
        'Asset Personnel'               => 'Reviews asset maintenance prototype screens only.',
        'Customer Service / Technician' => 'Reviews service and warranty prototype screens only.',
        'Quality Inspector'             => 'Reviews inspection and expiry prototype screens; reads inventory.',
        'Management'                    => 'Read-only view of inventory, orders and module status.',
        default                         => 'Role permissions are not configured.',
    };
}

/**
 * Render a status badge for an order status value.
 */
function order_status_badge(string $status): string
{
    $class = match ($status) {
        'Reserved'  => 'badge-active',
        'Pending'   => 'badge-pending',
        'Cancelled' => 'badge-cancelled',
        default     => 'badge-neutral',
    };

    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}
