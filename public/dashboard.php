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

<section class="card">
    <div class="card-header">
        <h2>Your access</h2>
        <span class="badge badge-neutral"><?= e($role) ?></span>
    </div>
    <div class="card-body">
        <dl class="definition-list">
            <dt>Account</dt>
            <dd><?= e($currentUser['username']) ?></dd>
            <dt>Full name</dt>
            <dd><?= e($currentUser['full_name']) ?></dd>
            <dt>Role permissions</dt>
            <dd><?= e(dashboard_permission_note($role)) ?></dd>
        </dl>
    </div>
</section>

<div class="section-heading">
    <h2>Live database statistics</h2>
    <span class="badge badge-active">Live data</span>
</div>
<p class="section-note">
    Read directly from the <code>agrisphere_connect</code> database when this page loaded<?= $generatedAt !== null ? ' (server time ' . e((string) $generatedAt) . ')' : '' ?>.
    These values change only when records change.
</p>

<?php if ($inventorySummary !== null): ?>
    <div class="summary-grid">
        <div class="summary-item">
            <span class="summary-label">Inventory records</span>
            <span class="summary-value"><?= e((string) $inventorySummary['records']) ?></span>
            <span class="summary-note">Active product/location rows</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Units on hand</span>
            <span class="summary-value"><?= e((string) $inventorySummary['on_hand']) ?></span>
            <span class="summary-note">Physical stock</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Units reserved</span>
            <span class="summary-value"><?= e((string) $inventorySummary['reserved']) ?></span>
            <span class="summary-note">Held by reserved orders</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Available</span>
            <span class="summary-value"><?= e((string) ((int) $inventorySummary['on_hand'] - (int) $inventorySummary['reserved'])) ?></span>
            <span class="summary-note">On hand minus reserved</span>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <h2>Stock by location</h2>
            <span class="text-small text-muted">From locations and inventory tables</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Location</th>
                        <th>Type</th>
                        <th class="num">Records</th>
                        <th class="num">On hand</th>
                        <th class="num">Reserved</th>
                        <th class="num">Available</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($inventoryByLocation as $row): ?>
                    <tr>
                        <td><?= e($row['code']) ?></td>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['type']) ?></td>
                        <td class="num"><?= e((string) $row['records']) ?></td>
                        <td class="num"><?= e((string) $row['on_hand']) ?></td>
                        <td class="num"><?= e((string) $row['reserved']) ?></td>
                        <td class="num"><?= e((string) $row['available']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php else: ?>
    <div class="notice notice-info" role="status">
        Your role does not include inventory statistics. Module pages remain available where your role allows.
    </div>
<?php endif; ?>

<?php if ($orderSummary !== null): ?>
    <div class="summary-grid">
        <div class="summary-item">
            <span class="summary-label">Orders total</span>
            <span class="summary-value"><?= e((string) $orderSummary['total']) ?></span>
            <span class="summary-note">All recorded orders</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Pending</span>
            <span class="summary-value"><?= e((string) ($orderSummary['pending'] ?? 0)) ?></span>
            <span class="summary-note">Saved without reservation</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Reserved</span>
            <span class="summary-value"><?= e((string) ($orderSummary['reserved'] ?? 0)) ?></span>
            <span class="summary-note">Stock held</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Cancelled</span>
            <span class="summary-value"><?= e((string) ($orderSummary['cancelled'] ?? 0)) ?></span>
            <span class="summary-note">Reservation released</span>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <h2>Recent sales orders</h2>
            <span class="text-small text-muted">Five most recent records</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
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
                    <tr><td colspan="5" class="empty-state">No sales orders recorded.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentOrders as $order): ?>
                    <tr>
                        <td><?= e($order['order_no']) ?></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e($order['location_code']) ?></td>
                        <td><?= order_status_badge((string) $order['status']) ?></td>
                        <td class="text-small"><?= e(substr((string) $order['created_at'], 0, 16)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<?php if ($activeUsers !== null): ?>
    <div class="summary-grid">
        <div class="summary-item">
            <span class="summary-label">Active accounts</span>
            <span class="summary-value"><?= e((string) $activeUsers) ?></span>
            <span class="summary-note">Administrator view</span>
        </div>
    </div>
<?php endif; ?>

<div class="section-heading">
    <h2>Case study baseline figures</h2>
    <span class="badge badge-neutral">Case study</span>
</div>
<p class="section-note"><?= e($caseBaseline['note']) ?> Source: <?= e($caseBaseline['source']) ?>.</p>

<section class="card">
    <div class="table-wrap">
        <table class="data-table baseline-table">
            <caption>Reported values, not live system data.</caption>
            <thead>
                <tr>
                    <th>Operational indicator</th>
                    <th class="num">Recorded value</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($caseBaseline['indicators'] as $indicator): ?>
                <tr>
                    <td><?= e($indicator['label']) ?></td>
                    <td class="num"><?= e((string) $indicator['value']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="section-heading">
    <h2>Modules</h2>
    <span class="badge badge-neutral"><?= count($allowedModules) ?> available to your role</span>
</div>
<p class="section-note">
    Inventory management and sales orders are live. Every other module page lists its approved
    functionality and implementation status. Prototype screens are labelled.
</p>

<div class="module-grid">
    <?php foreach ($allowedModules as $moduleKey => $info):
        $entry = $info['entry'];
        $definition = $info['definition'];
        $statusKey = (string) $entry['status'];
        $isPrototype = $statusKey === 'prototype';
        $isFunctional = $statusKey === 'functional';
        $statusClass = $isFunctional ? 'badge-active' : ($isPrototype ? 'badge-prototype' : 'badge-neutral');
        $statusLabel = $isFunctional
            ? ($moduleKey === 'wm' ? 'Functional CRUD' : ($moduleKey === 'sd' ? 'Partial functionality' : 'Functional'))
            : ($isPrototype ? 'Interactive prototype' : 'Planned');
    ?>
        <article class="module-card <?= $isPrototype ? 'is-prototype' : '' ?>">
            <div class="module-card-header">
                <h3><a href="<?= e(app_url($entry['url'])) ?>"><?= e($entry['label']) ?></a></h3>
                <span class="badge badge-neutral"><?= e($entry['code']) ?></span>
            </div>
            <p><?= e($definition['tagline'] ?? '') ?></p>
            <div class="module-card-footer">
                <span class="badge <?= e($statusClass) ?>"><?= e($statusLabel) ?></span>
                <?php if ($moduleKey === 'wm'): ?>
                    <a href="<?= e(app_url('modules/transfers/index.php')) ?>">Branch transfers</a>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>

    <?php if ($role === 'Administrator'): ?>
        <article class="module-card">
            <div class="module-card-header">
                <h3><a href="<?= e(app_url('admin/users.php')) ?>">Users &amp; Roles</a></h3>
                <span class="badge badge-neutral">Admin</span>
            </div>
            <p>Create accounts, assign one of the nine approved roles and deactivate access.</p>
            <div class="module-card-footer">
                <span class="badge badge-active">Functional</span>
            </div>
        </article>
    <?php endif; ?>
</div>

<p class="text-small text-muted">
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
