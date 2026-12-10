<?php

/**
 * AgriSphere Connect - archive an inventory record.
 *
 * POST with CSRF token only. A record may be archived only when it holds no
 * on-hand stock and no active reservations. The row is retained with
 * is_active = 0 so history and movements stay intact.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/inventory_support.php';

$currentUser = require_inventory_write();

$rawId       = (string) ($_POST['id'] ?? $_GET['id'] ?? '');
$inventoryId = ctype_digit($rawId) ? (int) $rawId : 0;

if ($inventoryId <= 0) {
    flash('error', 'Invalid inventory record.');
    redirect('modules/inventory/index.php');
}

if (!is_post()) {
    flash('info', 'Archive requests must be submitted with the confirmation form.');
    redirect('modules/inventory/view.php?id=' . $inventoryId);
}

if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    flash('error', 'Your session expired. Submit the archive request again.');
    redirect('modules/inventory/view.php?id=' . $inventoryId);
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $lock = $pdo->prepare(
        'SELECT on_hand, reserved, is_active
           FROM inventory
          WHERE id = :id
          FOR UPDATE'
    );
    $lock->execute(['id' => $inventoryId]);
    $record = $lock->fetch();

    if ($record === false) {
        $pdo->rollBack();
        flash('error', 'Inventory record not found.');
        redirect('modules/inventory/index.php');
    }

    if ((int) $record['is_active'] !== 1) {
        $pdo->rollBack();
        flash('warning', 'That inventory record is already archived.');
        redirect('modules/inventory/view.php?id=' . $inventoryId);
    }

    $reservationCheck = $pdo->prepare(
        "SELECT COUNT(*) FROM stock_reservations
          WHERE inventory_id = :inventory_id AND status = 'Active'"
    );
    $reservationCheck->execute(['inventory_id' => $inventoryId]);
    $activeReservations = (int) $reservationCheck->fetchColumn();

    if ($activeReservations > 0 || (int) $record['reserved'] > 0) {
        $pdo->rollBack();
        flash(
            'error',
            'This record cannot be archived: it still holds active reservations. '
            . 'Cancel or complete the related sales orders first.'
        );
        redirect('modules/inventory/view.php?id=' . $inventoryId);
    }

    if ((int) $record['on_hand'] !== 0) {
        $pdo->rollBack();
        flash(
            'error',
            'This record cannot be archived: it still holds ' . (int) $record['on_hand']
            . ' unit(s) of on-hand stock. Reduce the quantity to zero first.'
        );
        redirect('modules/inventory/view.php?id=' . $inventoryId);
    }

    $archive = $pdo->prepare(
        'UPDATE inventory SET is_active = 0 WHERE id = :id'
    );
    $archive->execute(['id' => $inventoryId]);

    $pdo->commit();

    flash('success', 'Inventory record #' . $inventoryId . ' archived. The row and its movement history are retained.');
    redirect('modules/inventory/view.php?id=' . $inventoryId);
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('[AgriSphere] Inventory archive failed: ' . $exception->getMessage());
    flash('error', 'The record could not be archived. Check the server log.');
    redirect('modules/inventory/view.php?id=' . $inventoryId);
}
