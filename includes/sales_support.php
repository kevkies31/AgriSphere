<?php

/**
 * AgriSphere Connect - Sales and Distribution helpers.
 *
 * Read access follows the SD navigation entry. Sales personnel may create
 * and cancel orders; the other approved roles read records only.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Roles allowed to read sales orders.
 *
 * @return array<int, string>
 */
function sales_read_roles(): array
{
    static $roles = null;

    if ($roles === null) {
        $navigation = require __DIR__ . '/../config/navigation.php';

        foreach ($navigation as $item) {
            if ($item['key'] === 'sd') {
                $roles = is_array($item['roles']) ? $item['roles'] : [];
                break;
            }
        }

        if ($roles === null) {
            $roles = ['Administrator', 'Sales', 'Warehouse', 'Management'];
        }
    }

    return $roles;
}

/**
 * Roles allowed to create and cancel sales orders.
 *
 * @return array<int, string>
 */
function sales_write_roles(): array
{
    return ['Sales'];
}

/**
 * Guard a sales page for read access.
 *
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}
 */
function require_sales_read(): array
{
    return require_role(sales_read_roles());
}

/**
 * Guard a sales write page. Sales personnel only.
 *
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}
 */
function require_sales_write(): array
{
    return require_role(sales_write_roles());
}

/**
 * Load one order with customer, location and creator details.
 *
 * @return array<string, mixed>|null
 */
function find_sales_order(int $orderId): ?array
{
    $statement = db()->prepare(
        'SELECT o.id, o.order_no, o.customer_id, o.location_id, o.status, o.notes,
                o.created_by, o.created_at, o.updated_at,
                c.name AS customer_name, c.type AS customer_type,
                l.code AS location_code, l.name AS location_name, l.type AS location_type,
                u.full_name AS created_by_name
           FROM sales_orders o
           INNER JOIN customers c ON c.id = o.customer_id
           INNER JOIN locations l ON l.id = o.location_id
           INNER JOIN users u     ON u.id = o.created_by
          WHERE o.id = :id
          LIMIT 1'
    );
    $statement->execute(['id' => $orderId]);
    $row = $statement->fetch();

    if ($row === false) {
        return null;
    }

    foreach (['id', 'customer_id', 'location_id', 'created_by'] as $key) {
        $row[$key] = (int) $row[$key];
    }

    return $row;
}

/**
 * Order lines with product, current stock and reservation state.
 *
 * @return array<int, array<string, mixed>>
 */
function sales_order_items(int $orderId): array
{
    $statement = db()->prepare(
        'SELECT oi.id, oi.inventory_id, oi.quantity,
                p.sku, p.name AS product_name,
                l.code AS location_code,
                i.on_hand, i.reserved, i.is_active AS inventory_active,
                r.id AS reservation_id, r.quantity AS reserved_quantity,
                r.status AS reservation_status, r.released_at
           FROM sales_order_items oi
           INNER JOIN inventory i  ON i.id = oi.inventory_id
           INNER JOIN products p   ON p.id = i.product_id
           INNER JOIN locations l  ON l.id = i.location_id
           LEFT JOIN stock_reservations r ON r.order_item_id = oi.id
          WHERE oi.order_id = :order_id
          ORDER BY oi.id'
    );
    $statement->execute(['order_id' => $orderId]);
    $rows = $statement->fetchAll();

    foreach ($rows as $index => $row) {
        foreach (['id', 'inventory_id', 'quantity', 'on_hand', 'reserved', 'inventory_active'] as $key) {
            $rows[$index][$key] = (int) $row[$key];
        }

        $rows[$index]['reserved_quantity'] = (int) ($row['reserved_quantity'] ?? 0);
        $rows[$index]['available'] = (int) $row['on_hand'] - (int) $row['reserved'];
    }

    return $rows;
}

/**
 * Stock movements written for one order, newest first.
 *
 * @return array<int, array<string, mixed>>
 */
function sales_order_movements(int $orderId): array
{
    $statement = db()->prepare(
        "SELECT m.id, m.movement_type, m.qty_change, m.reserved_change,
                m.notes, m.created_at, p.sku, u.full_name AS created_by_name
           FROM stock_movements m
           INNER JOIN inventory i ON i.id = m.inventory_id
           INNER JOIN products p  ON p.id = i.product_id
           INNER JOIN users u     ON u.id = m.created_by
          WHERE m.reference_type = 'sales_order' AND m.reference_id = :order_id
          ORDER BY m.created_at DESC, m.id DESC"
    );
    $statement->execute(['order_id' => $orderId]);

    return $statement->fetchAll();
}

/**
 * Render a status badge for an order status value.
 */
function sales_status_badge(string $status): string
{
    $class = match ($status) {
        'Reserved'  => 'badge-active',
        'Pending'   => 'badge-pending',
        'Cancelled' => 'badge-cancelled',
        default     => 'badge-neutral',
    };

    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}
