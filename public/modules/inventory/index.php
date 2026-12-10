<?php

/**
 * AgriSphere Connect - Warehouse Management inventory list.
 *
 * Live records from the inventory table. Warehouse personnel can create,
 * update and archive; every other approved role reads and searches only.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/inventory_support.php';

$currentUser = require_inventory_read();
$canWrite    = user_has_role(inventory_write_roles());

$filters = [
    'q'        => trim((string) ($_GET['q'] ?? '')),
    'category' => (string) ($_GET['category'] ?? ''),
    'location' => (string) ($_GET['location'] ?? ''),
    'status'   => (string) ($_GET['status'] ?? 'active'),
];

$allowedStatuses = ['active', 'low', 'out', 'archived', 'all'];

if (!in_array($filters['status'], $allowedStatuses, true)) {
    $filters['status'] = 'active';
}

$categoryId = ctype_digit($filters['category']) ? (int) $filters['category'] : 0;
$locationId = ctype_digit($filters['location']) ? (int) $filters['location'] : 0;

$categories = db()->query(
    'SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name'
)->fetchAll();

$locations = db()->query(
    'SELECT id, code, name, type FROM locations WHERE is_active = 1 ORDER BY type DESC, code'
)->fetchAll();

$conditions = [];
$parameters = [];

if ($filters['status'] === 'archived') {
    $conditions[] = 'i.is_active = 0';
} elseif ($filters['status'] !== 'all') {
    $conditions[] = 'i.is_active = 1';

    if ($filters['status'] === 'low') {
        $conditions[] = '(i.on_hand - i.reserved) > 0 AND (i.on_hand - i.reserved) <= p.reorder_level';
    } elseif ($filters['status'] === 'out') {
        $conditions[] = '(i.on_hand - i.reserved) <= 0';
    }
}

if ($filters['q'] !== '') {
    $conditions[] = '(p.sku LIKE :q1 OR p.name LIKE :q2 OR c.name LIKE :q3'
        . ' OR l.code LIKE :q4 OR l.name LIKE :q5)';
    $term = '%' . $filters['q'] . '%';

    foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $key) {
        $parameters[$key] = $term;
    }
}

if ($categoryId > 0) {
    $conditions[] = 'p.category_id = :category_id';
    $parameters['category_id'] = $categoryId;
}

if ($locationId > 0) {
    $conditions[] = 'i.location_id = :location_id';
    $parameters['location_id'] = $locationId;
}

$sql = 'SELECT i.id, i.product_id, i.location_id, i.on_hand, i.reserved, i.is_active,
               i.updated_at,
               p.sku, p.name AS product_name, p.unit, p.reorder_level,
               c.name AS category_name,
               l.code AS location_code, l.name AS location_name
          FROM inventory i
          INNER JOIN products p   ON p.id = i.product_id
          INNER JOIN categories c ON c.id = p.category_id
          INNER JOIN locations l  ON l.id = i.location_id';

if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}

$sql .= ' ORDER BY i.is_active DESC, l.code, p.name';

$statement = db()->prepare($sql);
$statement->execute($parameters);
$records = $statement->fetchAll();

$summary = db()->query(
    'SELECT COUNT(*) AS records,
            COALESCE(SUM(i.on_hand), 0)  AS on_hand,
            COALESCE(SUM(i.reserved), 0) AS reserved,
            COALESCE(SUM(CASE WHEN i.on_hand - i.reserved > 0
                               AND i.on_hand - i.reserved <= p.reorder_level
                              THEN 1 ELSE 0 END), 0) AS low_stock,
            COALESCE(SUM(CASE WHEN i.on_hand - i.reserved <= 0
                              THEN 1 ELSE 0 END), 0) AS out_of_stock
       FROM inventory i
       INNER JOIN products p ON p.id = i.product_id
      WHERE i.is_active = 1'
)->fetch();

$archivedCount = (int) db()->query(
    'SELECT COUNT(*) FROM inventory WHERE is_active = 0'
)->fetchColumn();

$pageTitle    = 'Inventory records';
$pageSubtitle = 'Warehouse Management - live stock by product and location';
$activeKey    = 'wm';
$moduleCode   = 'WM';
$pageStatus   = '';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="section-heading">
    <h2>Live inventory</h2>
    <span class="badge badge-active">Functional CRUD</span>
</div>
<p class="section-note">
    Available quantity is calculated as on-hand minus reserved stock. Records are stored in the
    <code>inventory</code> table; quantity changes are written to <code>stock_movements</code>.
</p>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Active records</span>
        <span class="summary-value"><?= e((string) $summary['records']) ?></span>
        <span class="summary-note"><?= e((string) $archivedCount) ?> archived</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Units on hand</span>
        <span class="summary-value"><?= e((string) $summary['on_hand']) ?></span>
        <span class="summary-note">Physical stock</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Units reserved</span>
        <span class="summary-value"><?= e((string) $summary['reserved']) ?></span>
        <span class="summary-note">Held by sales orders</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Available</span>
        <span class="summary-value"><?= e((string) ((int) $summary['on_hand'] - (int) $summary['reserved'])) ?></span>
        <span class="summary-note">On hand minus reserved</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Low stock</span>
        <span class="summary-value"><?= e((string) $summary['low_stock']) ?></span>
        <span class="summary-note">At or below reorder level</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Out of stock</span>
        <span class="summary-value"><?= e((string) $summary['out_of_stock']) ?></span>
        <span class="summary-note">No available quantity</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Stock records</h2>
        <?php if ($canWrite): ?>
            <a class="btn btn-primary" href="<?= e(app_url('modules/inventory/create.php')) ?>">
                Create inventory record
            </a>
        <?php else: ?>
            <span class="badge badge-neutral">Read-only role</span>
        <?php endif; ?>
    </div>

    <form class="toolbar" method="get" action="<?= e(app_url('modules/inventory/index.php')) ?>"
          data-auto-submit>
        <div class="field">
            <label for="q">Search</label>
            <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>"
                   placeholder="SKU, product, category or location">
        </div>

        <div class="field">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All categories</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e((string) $category['id']) ?>"
                        <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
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

        <div class="field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active"   <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Active records</option>
                <option value="low"      <?= $filters['status'] === 'low' ? 'selected' : '' ?>>Low stock</option>
                <option value="out"      <?= $filters['status'] === 'out' ? 'selected' : '' ?>>Out of stock</option>
                <option value="archived" <?= $filters['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                <option value="all"      <?= $filters['status'] === 'all' ? 'selected' : '' ?>>All records</option>
            </select>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-secondary">Apply filters</button>
            <a class="btn btn-secondary" href="<?= e(app_url('modules/inventory/index.php')) ?>">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Location</th>
                    <th class="num">On hand</th>
                    <th class="num">Reserved</th>
                    <th class="num">Available</th>
                    <th class="num">Reorder</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($records === []): ?>
                <tr>
                    <td colspan="9" class="empty-state">
                        No inventory records match the selected filters.
                    </td>
                </tr>
            <?php endif; ?>

            <?php foreach ($records as $row):
                $available = inventory_available($row);
                $status    = inventory_status($row);
                $isActive  = (int) $row['is_active'] === 1;
                $canArchive = $canWrite && $isActive
                    && (int) $row['reserved'] === 0
                    && (int) $row['on_hand'] === 0;
                $viewUrl = app_url('modules/inventory/view.php?id=' . (int) $row['id']);
            ?>
                <tr>
                    <td>
                        <strong><?= e($row['product_name']) ?></strong>
                        <span class="text-small text-muted block"><?= e($row['sku']) ?></span>
                    </td>
                    <td><?= e($row['category_name']) ?></td>
                    <td>
                        <?= e($row['location_code']) ?>
                        <span class="text-small text-muted block"><?= e($row['location_name']) ?></span>
                    </td>
                    <td class="num"><?= e((string) $row['on_hand']) ?></td>
                    <td class="num"><?= e((string) $row['reserved']) ?></td>
                    <td class="num"><?= e((string) $available) ?></td>
                    <td class="num"><?= e((string) $row['reorder_level']) ?></td>
                    <td><span class="badge <?= e($status['class']) ?>"><?= e($status['label']) ?></span></td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-secondary btn-sm" href="<?= e($viewUrl) ?>">View</a>

                            <?php if ($canWrite && $isActive): ?>
                                <a class="btn btn-secondary btn-sm"
                                   href="<?= e(app_url('modules/inventory/edit.php?id=' . (int) $row['id'])) ?>">Edit</a>

                                <?php if ($canArchive): ?>
                                    <form method="post" class="inline-form"
                                          action="<?= e(app_url('modules/inventory/archive.php')) ?>"
                                          data-confirm="Archive <?= e($row['sku']) ?> at <?= e($row['location_code']) ?>? The record stays stored as history.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Archive</button>
                                    </form>
                                <?php else: ?>
                                    <button type="button" class="btn btn-danger btn-sm" disabled
                                            title="Archive requires zero on-hand stock and no active reservations.">
                                        Archive
                                    </button>
                                <?php endif; ?>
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
    Archived records are retained and remain visible through the Archived filter.
    Reserved quantities are maintained by the sales reservation process and are not editable here.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
