<?php

/**
 * AgriSphere Connect - create a sales order.
 *
 * Sales personnel only. Every line is checked against active inventory for
 * the selected location. Inventory rows are locked in ID order, availability
 * is revalidated after locking, and reservation writes are atomic. If any
 * line is short, the whole order is saved as Pending with no reservations.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/inventory_support.php';
require_once __DIR__ . '/../../../includes/sales_support.php';

$currentUser = require_sales_write();

$maxLines    = 10;
$maxQuantity = 1000000;

$customers = db()->query(
    'SELECT id, name, type FROM customers WHERE is_active = 1 ORDER BY name'
)->fetchAll();

$locations = db()->query(
    'SELECT id, code, name, type FROM locations WHERE is_active = 1 ORDER BY type DESC, code'
)->fetchAll();

$inventoryRows = db()->query(
    'SELECT i.id, i.location_id, i.on_hand, i.reserved,
            p.sku, p.name AS product_name,
            l.code AS location_code
       FROM inventory i
       INNER JOIN products p  ON p.id = i.product_id
       INNER JOIN locations l ON l.id = i.location_id
      WHERE i.is_active = 1
        AND p.is_active = 1
        AND l.is_active = 1
      ORDER BY l.code, p.name'
)->fetchAll();

$inventoryById = [];
$inventoryForJs = [];

foreach ($inventoryRows as $inventoryRow) {
    $available = (int) $inventoryRow['on_hand'] - (int) $inventoryRow['reserved'];
    $inventoryRow['id'] = (int) $inventoryRow['id'];
    $inventoryRow['location_id'] = (int) $inventoryRow['location_id'];
    $inventoryRow['on_hand'] = (int) $inventoryRow['on_hand'];
    $inventoryRow['reserved'] = (int) $inventoryRow['reserved'];
    $inventoryRow['available'] = $available;

    $inventoryById[$inventoryRow['id']] = $inventoryRow;
    $inventoryForJs[] = [
        'id'          => $inventoryRow['id'],
        'location'    => $inventoryRow['location_id'],
        'sku'         => $inventoryRow['sku'],
        'name'        => $inventoryRow['product_name'],
        'locationCode' => $inventoryRow['location_code'],
        'available'   => $available,
    ];
}

$customerIds = array_map(static fn (array $row): int => (int) $row['id'], $customers);
$locationIds = array_map(static fn (array $row): int => (int) $row['id'], $locations);

$errors = [];
$input  = ['customer_id' => '', 'location_id' => '', 'notes' => ''];
$inputRows = [];

if (is_post()) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'Your session expired. Submit the order again.');
        redirect('modules/sales/create.php');
    }

    $input['customer_id'] = post_string('customer_id');
    $input['location_id'] = post_string('location_id');
    $input['notes']       = post_string('notes');

    $customerId = ctype_digit($input['customer_id']) ? (int) $input['customer_id'] : 0;
    $locationId = ctype_digit($input['location_id']) ? (int) $input['location_id'] : 0;

    if (!in_array($customerId, $customerIds, true)) {
        $errors[] = 'Select a valid active customer.';
    }

    if (!in_array($locationId, $locationIds, true)) {
        $errors[] = 'Select a valid active location.';
    }

    if (mb_strlen($input['notes']) > 255) {
        $errors[] = 'Notes cannot exceed 255 characters.';
    }

    $rawInventory = $_POST['inventory_id'] ?? [];
    $rawQuantity  = $_POST['quantity'] ?? [];

    if (!is_array($rawInventory) || !is_array($rawQuantity)) {
        $errors[] = 'Order item rows must be submitted as a list.';
        $rawInventory = [];
        $rawQuantity = [];
    }

    $rowTotal = max(count($rawInventory), count($rawQuantity));

    if ($rowTotal > $maxLines) {
        $errors[] = 'An order cannot contain more than ' . $maxLines . ' item lines.';
    }

    $lines = [];
    $seenInventory = [];

    for ($index = 0; $index < $rowTotal; $index++) {
        $inventoryRaw = $rawInventory[$index] ?? '';
        $quantityRaw  = $rawQuantity[$index] ?? '';
        $inventoryRaw = is_string($inventoryRaw) ? trim($inventoryRaw) : '';
        $quantityRaw  = is_string($quantityRaw) ? trim($quantityRaw) : '';

        if ($inventoryRaw === '' && $quantityRaw === '') {
            continue;
        }

        $inputRows[] = ['inventory_id' => $inventoryRaw, 'quantity' => $quantityRaw];

        if ($index >= $maxLines) {
            continue;
        }

        if ($inventoryRaw === '' || $quantityRaw === '') {
            $errors[] = 'Each item row needs both an inventory record and a quantity.';
            continue;
        }

        $inventoryId = ctype_digit($inventoryRaw) ? (int) $inventoryRaw : 0;

        if ($inventoryId <= 0) {
            $errors[] = 'Select a valid inventory record for every item row.';
            continue;
        }

        if (!preg_match('/^\d+$/', $quantityRaw)) {
            $errors[] = 'Item quantities must be whole numbers greater than zero.';
            continue;
        }

        $quantity = (int) $quantityRaw;

        if ($quantity < 1) {
            $errors[] = 'Item quantities must be greater than zero.';
            continue;
        }

        if ($quantity > $maxQuantity) {
            $errors[] = 'Item quantities cannot exceed ' . number_format($maxQuantity) . '.';
            continue;
        }

        if (isset($seenInventory[$inventoryId])) {
            $errors[] = 'The same inventory record appears on more than one line. Combine the quantities into one line.';
            continue;
        }

        $seenInventory[$inventoryId] = true;
        $lines[] = ['inventory_id' => $inventoryId, 'quantity' => $quantity];
    }

    if ($lines === [] && !in_array('Each item row needs both an inventory record and a quantity.', $errors, true)) {
        $errors[] = 'Add at least one item line to the order.';
    }

    if ($errors === []) {
        $pdo = db();

        try {
            $pdo->beginTransaction();

            $temporaryNumber = 'TMP-' . bin2hex(random_bytes(6));

            $insertOrder = $pdo->prepare(
                "INSERT INTO sales_orders (order_no, customer_id, location_id, status, notes, created_by)
                 VALUES (:order_no, :customer_id, :location_id, 'Pending', :notes, :created_by)"
            );
            $insertOrder->execute([
                'order_no'    => $temporaryNumber,
                'customer_id' => $customerId,
                'location_id' => $locationId,
                'notes'       => $input['notes'],
                'created_by'  => (int) $currentUser['id'],
            ]);

            $orderId = (int) $pdo->lastInsertId();
            $orderNo = 'SO-' . date('Y') . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);

            $updateNumber = $pdo->prepare(
                'UPDATE sales_orders SET order_no = :order_no WHERE id = :id'
            );
            $updateNumber->execute(['order_no' => $orderNo, 'id' => $orderId]);

            $insertItem = $pdo->prepare(
                'INSERT INTO sales_order_items (order_id, inventory_id, quantity)
                 VALUES (:order_id, :inventory_id, :quantity)'
            );

            $itemIds = [];

            foreach ($lines as $line) {
                $insertItem->execute([
                    'order_id'     => $orderId,
                    'inventory_id' => $line['inventory_id'],
                    'quantity'     => $line['quantity'],
                ]);
                $itemIds[$line['inventory_id']] = (int) $pdo->lastInsertId();
            }

            // Lock affected inventory rows in consistent ID order.
            $lockIds = array_column($lines, 'inventory_id');
            sort($lockIds, SORT_NUMERIC);
            $placeholders = implode(', ', array_fill(0, count($lockIds), '?'));
            $lockStatement = $pdo->prepare(
                'SELECT i.id, i.location_id, i.on_hand, i.reserved, i.is_active,
                        p.is_active AS product_active, l.is_active AS location_active
                   FROM inventory i
                   INNER JOIN products p  ON p.id = i.product_id
                   INNER JOIN locations l ON l.id = i.location_id
                  WHERE i.id IN (' . $placeholders . ')
                  ORDER BY i.id
                    FOR UPDATE'
            );

            foreach ($lockIds as $position => $lockId) {
                $lockStatement->bindValue($position + 1, $lockId, PDO::PARAM_INT);
            }

            $lockStatement->execute();
            $lockedRows = [];

            foreach ($lockStatement->fetchAll() as $lockedRow) {
                $lockedRows[(int) $lockedRow['id']] = $lockedRow;
            }

            $inventoryErrors = [];
            $shortages = [];
            $reservable = true;

            foreach ($lines as $line) {
                $inventoryId = $line['inventory_id'];
                $locked = $lockedRows[$inventoryId] ?? null;

                if ($locked === null) {
                    $inventoryErrors[] = 'Inventory record #' . $inventoryId . ' does not exist.';
                    continue;
                }

                if ((int) $locked['is_active'] !== 1
                    || (int) $locked['product_active'] !== 1
                    || (int) $locked['location_active'] !== 1) {
                    $inventoryErrors[] = 'Inventory record #' . $inventoryId . ' is no longer active.';
                    continue;
                }

                if ((int) $locked['location_id'] !== $locationId) {
                    $inventoryErrors[] = 'Every inventory record must belong to the selected location.';
                    continue;
                }

                $available = (int) $locked['on_hand'] - (int) $locked['reserved'];

                if ($available < $line['quantity']) {
                    $reservable = false;
                    $shortages[] = 'Inventory #' . $inventoryId . ': requested ' . $line['quantity']
                        . ', available ' . $available . '.';
                }
            }

            if ($inventoryErrors !== []) {
                $pdo->rollBack();
                $errors = array_merge($errors, array_unique($inventoryErrors));
            } else {
                $reservedUnits = 0;

                if ($reservable) {
                    $addReserved = $pdo->prepare(
                        'UPDATE inventory SET reserved = reserved + :quantity WHERE id = :id'
                    );
                    $insertReservation = $pdo->prepare(
                        "INSERT INTO stock_reservations (order_item_id, inventory_id, quantity, status)
                         VALUES (:order_item_id, :inventory_id, :quantity, 'Active')"
                    );

                    foreach ($lines as $line) {
                        $addReserved->execute([
                            'quantity' => $line['quantity'],
                            'id'       => $line['inventory_id'],
                        ]);

                        $insertReservation->execute([
                            'order_item_id' => $itemIds[$line['inventory_id']],
                            'inventory_id'  => $line['inventory_id'],
                            'quantity'      => $line['quantity'],
                        ]);

                        record_stock_movement(
                            $line['inventory_id'],
                            'Reservation',
                            0,
                            $line['quantity'],
                            'Reserved for ' . $orderNo,
                            (int) $currentUser['id'],
                            'sales_order',
                            $orderId
                        );

                        $reservedUnits += $line['quantity'];
                    }

                    $pdo->prepare("UPDATE sales_orders SET status = 'Reserved' WHERE id = :id")
                        ->execute(['id' => $orderId]);
                }

                $pdo->commit();

                if ($reservable) {
                    flash('success', 'Order ' . $orderNo . ' created and Reserved. ' . $reservedUnits . ' unit(s) held.');
                } else {
                    flash(
                        'warning',
                        'Order ' . $orderNo . ' saved as Pending. No stock was reserved. Shortages: '
                        . implode(' ', array_slice($shortages, 0, 5))
                    );
                }

                redirect('modules/sales/view.php?id=' . $orderId);
            }
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[AgriSphere] Sales order create failed: ' . $exception->getMessage());
            $errors[] = 'The order could not be saved. Check the server log.';
        }
    }
}

$renderRows = $inputRows;

while (count($renderRows) < 1) {
    $renderRows[] = ['inventory_id' => '', 'quantity' => ''];
}

$renderRows = array_slice($renderRows, 0, $maxLines);

$pageTitle    = 'Create sales order';
$pageSubtitle = 'Sales and Distribution - stock verification and reservation';
$activeKey    = 'sd';
$moduleCode   = 'SD';
$pageStatus   = '';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex gap-2 mb-4">
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(app_url('modules/sales/index.php')) ?>">Back to orders</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php foreach ($errors as $error): ?>
            <p class="mb-1"><?= e($error) ?></p>
        <?php endforeach; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header d-flex align-items-center justify-content-between">
        <h2 class="mb-0">New sales order</h2>
        <span class="badge bg-secondary">Sales only</span>
    </div>

    <div class="card-body">
        <form method="post" action="<?= e(app_url('modules/sales/create.php')) ?>"
              data-order-form
              data-inventory="<?= e(json_encode($inventoryForJs)) ?>">
            <?= csrf_field() ?>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="customer_id" class="form-label">Customer</label>
                    <select class="form-select" id="customer_id" name="customer_id" required>
                        <option value="">Select a customer</option>
                        <?php foreach ($customers as $customer): ?>
                            <option value="<?= e((string) $customer['id']) ?>"
                                <?= $input['customer_id'] === (string) $customer['id'] ? 'selected' : '' ?>>
                                <?= e($customer['name'] . ' (' . $customer['type'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label for="location_id" class="form-label">Fulfilment location</label>
                    <select class="form-select" id="location_id" name="location_id" required data-order-location>
                        <option value="">Select a location</option>
                        <?php foreach ($locations as $location): ?>
                            <option value="<?= e((string) $location['id']) ?>"
                                <?= $input['location_id'] === (string) $location['id'] ? 'selected' : '' ?>>
                                <?= e($location['code'] . ' - ' . $location['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label for="notes" class="form-label">Notes <span class="text-muted">(optional)</span></label>
                <input type="text" class="form-control" id="notes" name="notes" maxlength="255" value="<?= e($input['notes']) ?>" placeholder="Special instructions...">
            </div>

            <div class="mb-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h3 class="mb-0">Order items</h3>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-add-item>+ Add item</button>
                </div>
                <p class="text-muted small">
                    Selecting a location filters the item list to inventory held there. The same inventory record
                    cannot appear twice. Insufficient stock saves the entire order as Pending.
                </p>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-sm align-middle" data-order-items>
                    <thead class="table-light">
                        <tr>
                            <th>Inventory item</th>
                            <th class="text-end" style="width: 120px;">Available</th>
                            <th class="text-end" style="width: 100px;">Quantity</th>
                            <th style="width: 80px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($renderRows as $rowIndex => $row): ?>
                        <tr data-item-row>
                            <td>
                                <select class="form-select form-select-sm" data-item-inventory name="inventory_id[]">
                                    <option value="">Select inventory</option>
                                    <?php foreach ($inventoryRows as $inventoryRow): ?>
                                        <option value="<?= e((string) $inventoryRow['id']) ?>"
                                                data-location="<?= e((string) $inventoryRow['location_id']) ?>"
                                                data-available="<?= e((string) $inventoryById[(int) $inventoryRow['id']]['available']) ?>"
                                            <?= (string) $row['inventory_id'] === (string) $inventoryRow['id'] ? 'selected' : '' ?>>
                                            <?= e($inventoryRow['sku'] . ' - ' . $inventoryRow['product_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="small text-muted mt-1" data-item-feedback>
                                    Select a product to see available stock.
                                </div>
                            </td>
                            <td class="text-end">
                                <span class="badge bg-info text-dark" data-item-available>—</span>
                            </td>
                            <td class="text-end">
                                <input type="number" class="form-control form-control-sm text-end" min="1" max="<?= e((string) $maxQuantity) ?>" step="1"
                                       inputmode="numeric" value="<?= e($row['quantity']) ?>"
                                       data-item-quantity
                                       name="quantity[]"
                                       placeholder="0" style="width: 100%;">
                            </td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-danger" data-remove-item title="Remove this item">Remove</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="alert alert-info d-none" role="status" data-order-feedback></div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary" data-order-submit>Create order</button>
                <a class="btn btn-outline-secondary" href="<?= e(app_url('modules/sales/index.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
