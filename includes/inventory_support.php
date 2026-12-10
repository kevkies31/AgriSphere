<?php

/**
 * AgriSphere Connect - Warehouse Management inventory helpers.
 *
 * Read access follows the WM navigation entry so the sidebar and the
 * server guard cannot drift. Write access is limited to Warehouse
 * personnel; the approved matrix grants every other role read-only use.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Roles allowed to read inventory records.
 *
 * @return array<int, string>
 */
function inventory_read_roles(): array
{
    static $roles = null;

    if ($roles === null) {
        $navigation = require __DIR__ . '/../config/navigation.php';

        foreach ($navigation as $item) {
            if ($item['key'] === 'wm') {
                $roles = is_array($item['roles']) ? $item['roles'] : [];
                break;
            }
        }

        if ($roles === null) {
            $roles = ['Administrator', 'Warehouse', 'Sales', 'Quality Inspector', 'Management'];
        }
    }

    return $roles;
}

/**
 * Roles allowed to create, update and archive inventory records.
 *
 * @return array<int, string>
 */
function inventory_write_roles(): array
{
    return ['Warehouse'];
}

/**
 * Guard an inventory page for read access.
 *
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}
 */
function require_inventory_read(): array
{
    return require_role(inventory_read_roles());
}

/**
 * Guard an inventory write page. Warehouse personnel only.
 *
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}
 */
function require_inventory_write(): array
{
    return require_role(inventory_write_roles());
}

/**
 * Available stock is always on-hand minus reserved. Never stored.
 *
 * @param array<string, mixed> $row
 */
function inventory_available(array $row): int
{
    return (int) $row['on_hand'] - (int) $row['reserved'];
}

/**
 * Status label, badge class and explanation for a record.
 *
 * @param array<string, mixed> $row
 * @return array{label: string, class: string}
 */
function inventory_status(array $row): array
{
    if ((int) $row['is_active'] !== 1) {
        return ['label' => 'Archived', 'class' => 'badge-neutral'];
    }

    $available = inventory_available($row);

    if ($available <= 0) {
        return ['label' => 'Out of stock', 'class' => 'badge-cancelled'];
    }

    if ($available <= (int) $row['reorder_level']) {
        return ['label' => 'Low stock', 'class' => 'badge-pending'];
    }

    return ['label' => 'In stock', 'class' => 'badge-active'];
}

/**
 * Load one inventory record with product, category and location details.
 *
 * Archived rows are returned so history stays visible; callers decide
 * whether the record may be changed.
 *
 * @return array<string, mixed>|null
 */
function find_inventory(int $inventoryId): ?array
{
    $statement = db()->prepare(
        'SELECT i.id, i.product_id, i.location_id, i.on_hand, i.reserved, i.is_active,
                i.updated_at,
                p.sku, p.name AS product_name, p.unit, p.reorder_level,
                p.is_active AS product_active,
                c.id AS category_id, c.name AS category_name,
                l.code AS location_code, l.name AS location_name,
                l.type AS location_type, l.is_active AS location_active
           FROM inventory i
           INNER JOIN products p   ON p.id = i.product_id
           INNER JOIN categories c ON c.id = p.category_id
           INNER JOIN locations l  ON l.id = i.location_id
          WHERE i.id = :id
          LIMIT 1'
    );
    $statement->execute(['id' => $inventoryId]);
    $row = $statement->fetch();

    if ($row === false) {
        return null;
    }

    foreach (['id', 'product_id', 'location_id', 'on_hand', 'reserved', 'is_active',
              'reorder_level', 'product_active', 'category_id', 'location_active'] as $key) {
        $row[$key] = (int) $row[$key];
    }

    return $row;
}

/**
 * Append one stock movement row. Caller owns the surrounding transaction.
 */
function record_stock_movement(
    int $inventoryId,
    string $movementType,
    int $qtyChange,
    int $reservedChange,
    string $notes,
    int $userId,
    ?string $referenceType = null,
    ?int $referenceId = null
): void {
    $allowed = ['Reservation', 'Release', 'Adjustment', 'Receive'];

    if (!in_array($movementType, $allowed, true)) {
        throw new InvalidArgumentException('Unsupported movement type: ' . $movementType);
    }

    $statement = db()->prepare(
        'INSERT INTO stock_movements
             (inventory_id, movement_type, qty_change, reserved_change,
              reference_type, reference_id, notes, created_by)
         VALUES
             (:inventory_id, :movement_type, :qty_change, :reserved_change,
              :reference_type, :reference_id, :notes, :created_by)'
    );
    $statement->execute([
        'inventory_id'    => $inventoryId,
        'movement_type'   => $movementType,
        'qty_change'      => $qtyChange,
        'reserved_change' => $reservedChange,
        'reference_type'  => $referenceType,
        'reference_id'    => $referenceId,
        'notes'           => $notes,
        'created_by'      => $userId,
    ]);
}

/**
 * Recent stock movements for one record, newest first.
 *
 * @return array<int, array<string, mixed>>
 */
function inventory_movements(int $inventoryId, int $limit = 25): array
{
    $limit = max(1, min(100, $limit));

    $statement = db()->prepare(
        'SELECT m.id, m.movement_type, m.qty_change, m.reserved_change,
                m.reference_type, m.reference_id, m.notes, m.created_at,
                u.full_name AS created_by_name
           FROM stock_movements m
           INNER JOIN users u ON u.id = m.created_by
          WHERE m.inventory_id = :inventory_id
          ORDER BY m.created_at DESC, m.id DESC
          LIMIT ' . $limit
    );
    $statement->execute(['inventory_id' => $inventoryId]);

    return $statement->fetchAll();
}

/**
 * Reservations recorded against one inventory record, newest first.
 *
 * @return array<int, array<string, mixed>>
 */
function inventory_reservations(int $inventoryId): array
{
    $statement = db()->prepare(
        'SELECT r.id, r.quantity, r.status, r.created_at, r.released_at,
                o.order_no, o.status AS order_status, c.name AS customer_name
           FROM stock_reservations r
           INNER JOIN sales_order_items oi ON oi.id = r.order_item_id
           INNER JOIN sales_orders o       ON o.id = oi.order_id
           INNER JOIN customers c          ON c.id = o.customer_id
          WHERE r.inventory_id = :inventory_id
          ORDER BY r.created_at DESC, r.id DESC'
    );
    $statement->execute(['inventory_id' => $inventoryId]);

    return $statement->fetchAll();
}
