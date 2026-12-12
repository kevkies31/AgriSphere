<?php

/**
 * AgriSphere Connect - create an inventory record.
 *
 * Warehouse personnel only. One record per product/location pair is
 * enforced by the unique index. The opening quantity is written to the
 * stock movement trail in the same transaction.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/inventory_support.php';

$currentUser = require_inventory_write();

$maxQuantity = 1000000;

$products = db()->query(
    'SELECT p.id, p.sku, p.name, p.unit, c.name AS category_name
       FROM products p
       INNER JOIN categories c ON c.id = p.category_id
      WHERE p.is_active = 1
      ORDER BY p.name'
)->fetchAll();

$locations = db()->query(
    'SELECT id, code, name, type
       FROM locations
      WHERE is_active = 1
      ORDER BY type DESC, code'
)->fetchAll();

$productIds  = array_map(static fn (array $row): int => (int) $row['id'], $products);
$locationIds = array_map(static fn (array $row): int => (int) $row['id'], $locations);

$pairs = db()->query(
    'SELECT product_id, location_id, is_active FROM inventory'
)->fetchAll();

$pairData = [];

foreach ($pairs as $pair) {
    $pairData[] = [
        'p'        => (int) $pair['product_id'],
        'l'        => (int) $pair['location_id'],
        'archived' => (int) $pair['is_active'] === 0,
    ];
}

$errors = [];
$input  = ['product_id' => '', 'location_id' => '', 'on_hand' => '0'];

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'Your session expired. Submit the form again.');
        redirect('modules/inventory/create.php');
    }

    $input['product_id']  = post_string('product_id');
    $input['location_id'] = post_string('location_id');
    $input['on_hand']     = post_string('on_hand');

    $productId  = ctype_digit($input['product_id']) ? (int) $input['product_id'] : 0;
    $locationId = ctype_digit($input['location_id']) ? (int) $input['location_id'] : 0;
    $onHand     = post_uint('on_hand');

    if (!in_array($productId, $productIds, true)) {
        $errors[] = 'Select a valid product from the list.';
    }

    if (!in_array($locationId, $locationIds, true)) {
        $errors[] = 'Select a valid location from the list.';
    }

    if ($onHand === null) {
        $errors[] = 'On-hand quantity must be a whole number, zero or more. Negative, fractional and empty values are rejected.';
    } elseif ($onHand > $maxQuantity) {
        $errors[] = 'On-hand quantity cannot exceed ' . number_format($maxQuantity) . '.';
    }

    if ($errors === []) {
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $check = $pdo->prepare(
                'SELECT id, is_active
                   FROM inventory
                  WHERE product_id = :product_id AND location_id = :location_id
                  FOR UPDATE'
            );
            $check->execute(['product_id' => $productId, 'location_id' => $locationId]);
            $existing = $check->fetch();

            if ($existing !== false) {
                $pdo->rollBack();
                $errors[] = (int) $existing['is_active'] === 0
                    ? 'An archived inventory record already exists for this product and location. Archived rows are retained, so choose a different pair or view the archived record.'
                    : 'An inventory record already exists for this product and location. Open that record and update its quantity instead.';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO inventory (product_id, location_id, on_hand, reserved, is_active)
                     VALUES (:product_id, :location_id, :on_hand, 0, 1)'
                );
                $insert->execute([
                    'product_id'  => $productId,
                    'location_id' => $locationId,
                    'on_hand'     => $onHand,
                ]);

                $inventoryId = (int) $pdo->lastInsertId();

                record_stock_movement(
                    $inventoryId,
                    'Receive',
                    (int) $onHand,
                    0,
                    'Inventory record created with opening quantity.',
                    (int) $currentUser['id'],
                    'Inventory',
                    $inventoryId
                );

                $pdo->commit();

                flash('success', 'Inventory record #' . $inventoryId . ' created with ' . $onHand . ' unit(s) on hand.');
                redirect('modules/inventory/view.php?id=' . $inventoryId);
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($exception->getCode() === '23000') {
                $errors[] = 'An inventory record already exists for this product and location.';
            } else {
                error_log('[AgriSphere] Inventory create failed: ' . $exception->getMessage());
                $errors[] = 'The inventory record could not be saved. Check the server log.';
            }
        }
    }
}

$pageTitle    = 'Create inventory record';
$pageSubtitle = 'Warehouse Management - new product/location stock record';
$activeKey    = 'wm';
$moduleCode   = 'WM';
$pageStatus   = '';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(app_url('modules/inventory/index.php')) ?>">
        Back to inventory
    </a>
</div>

<section class="card" style="max-width: 640px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="mb-0">New stock record</h2>
        <span class="badge bg-secondary">Warehouse only</span>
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

        <form method="post" action="<?= e(app_url('modules/inventory/create.php')) ?>"
              data-validate data-inventory-create
              data-existing-pairs="<?= e(json_encode($pairData)) ?>">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label for="product_id" class="form-label">Product</label>
                <select id="product_id" name="product_id" class="form-select" required>
                    <option value="">Select a product</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= e((string) $product['id']) ?>"
                            <?= $input['product_id'] === (string) $product['id'] ? 'selected' : '' ?>>
                            <?= e($product['sku'] . ' - ' . $product['name'] . ' (' . $product['category_name'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="location_id" class="form-label">Location</label>
                <select id="location_id" name="location_id" class="form-select" required>
                    <option value="">Select a location</option>
                    <?php foreach ($locations as $location): ?>
                        <option value="<?= e((string) $location['id']) ?>"
                            <?= $input['location_id'] === (string) $location['id'] ? 'selected' : '' ?>>
                            <?= e($location['code'] . ' - ' . $location['name'] . ' (' . $location['type'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label for="on_hand" class="form-label">Opening on-hand quantity</label>
                <input type="number" id="on_hand" name="on_hand" class="form-control" min="0" max="<?= e((string) $maxQuantity) ?>"
                       step="1" value="<?= e($input['on_hand']) ?>" required inputmode="numeric">
                <small class="text-muted d-block mt-2">
                    Whole units only. Zero is allowed; reserved stock starts at 0 and is maintained by sales orders.
                </small>
            </div>

            <div class="alert alert-info d-none" data-pair-feedback role="status"></div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" data-create-submit>Create record</button>
                <a class="btn btn-secondary" href="<?= e(app_url('modules/inventory/index.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</section>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
