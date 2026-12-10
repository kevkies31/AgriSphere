<?php

/**
 * AgriSphere Connect - cancel a sales order.
 *
 * POST with CSRF token only. Each active reservation is released exactly
 * once, the inventory reserved counter is reduced with a non-negative guard,
 * and a Release movement is written. Pending orders cancel without stock
 * changes. The order row is locked so duplicate cancellations cannot repeat
 * the release.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/inventory_support.php';
require_once __DIR__ . '/../../../includes/sales_support.php';

$currentUser = require_sales_write();

$rawId   = (string) ($_POST['id'] ?? $_GET['id'] ?? '');
$orderId = ctype_digit($rawId) ? (int) $rawId : 0;

if ($orderId <= 0) {
    flash('error', 'Invalid sales order.');
    redirect('modules/sales/index.php');
}

if (!is_post()) {
    flash('info', 'Cancellation requests must be submitted with the confirmation form.');
    redirect('modules/sales/view.php?id=' . $orderId);
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', 'Your session expired. Submit the cancellation again.');
    redirect('modules/sales/view.php?id=' . $orderId);
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $lockOrder = $pdo->prepare(
        'SELECT id, order_no, status
           FROM sales_orders
          WHERE id = :id
          FOR UPDATE'
    );
    $lockOrder->execute(['id' => $orderId]);
    $order = $lockOrder->fetch();

    if ($order === false) {
        $pdo->rollBack();
        flash('error', 'Sales order not found.');
        redirect('modules/sales/index.php');
    }

    if ($order['status'] === 'Cancelled') {
        $pdo->rollBack();
        flash('warning', 'That sales order is already cancelled.');
        redirect('modules/sales/view.php?id=' . $orderId);
    }

    $orderNo = (string) $order['order_no'];
    $releasedLines = 0;
    $releasedUnits = 0;

    if ($order['status'] === 'Reserved') {
        $reservationQuery = $pdo->prepare(
            "SELECT r.id, r.inventory_id, r.quantity
               FROM stock_reservations r
               INNER JOIN sales_order_items oi ON oi.id = r.order_item_id
              WHERE oi.order_id = :order_id AND r.status = 'Active'
              ORDER BY r.id
                FOR UPDATE"
        );
        $reservationQuery->execute(['order_id' => $orderId]);
        $reservations = $reservationQuery->fetchAll();

        $releaseReservation = $pdo->prepare(
            "UPDATE stock_reservations
                SET status = 'Released', released_at = NOW(), released_by = :released_by
              WHERE id = :id AND status = 'Active'"
        );
        $reduceReserved = $pdo->prepare(
            'UPDATE inventory
                SET reserved = reserved - :quantity
              WHERE id = :id AND reserved >= :guard_quantity'
        );

        foreach ($reservations as $reservation) {
            $quantity = (int) $reservation['quantity'];

            $releaseReservation->execute([
                'released_by' => (int) $currentUser['id'],
                'id'          => (int) $reservation['id'],
            ]);

            if ($releaseReservation->rowCount() !== 1) {
                throw new RuntimeException('Reservation was already released.');
            }

            $reduceReserved->execute([
                'quantity'       => $quantity,
                'id'             => (int) $reservation['inventory_id'],
                'guard_quantity' => $quantity,
            ]);

            if ($reduceReserved->rowCount() !== 1) {
                throw new RuntimeException('Reserved counter would become negative.');
            }

            record_stock_movement(
                (int) $reservation['inventory_id'],
                'Release',
                0,
                -$quantity,
                'Released on cancellation of ' . $orderNo,
                (int) $currentUser['id'],
                'sales_order',
                $orderId
            );

            $releasedLines++;
            $releasedUnits += $quantity;
        }
    }

    $pdo->prepare("UPDATE sales_orders SET status = 'Cancelled' WHERE id = :id")
        ->execute(['id' => $orderId]);

    $pdo->commit();

    if ($releasedLines > 0) {
        flash(
            'success',
            'Order ' . $orderNo . ' cancelled. Released ' . $releasedUnits
            . ' unit(s) across ' . $releasedLines . ' reservation(s).'
        );
    } else {
        flash('success', 'Order ' . $orderNo . ' cancelled. No stock was reserved, so inventory is unchanged.');
    }

    redirect('modules/sales/view.php?id=' . $orderId);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('[AgriSphere] Sales order cancellation failed: ' . $exception->getMessage());
    flash('error', 'The order could not be cancelled. No changes were saved. Check the server log.');
    redirect('modules/sales/view.php?id=' . $orderId);
}
