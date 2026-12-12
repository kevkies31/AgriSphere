<?php

/**
 * AgriSphere Connect - Branch Transfer Monitoring prototype.
 *
 * Interbranch stock transfers with source, destination, quantity and
 * confirmation status. Sample data only; transfers do not affect live stock.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/module_support.php';
require_once __DIR__ . '/../../../includes/prototype_data.php';

$currentUser = require_module('transfer');

$transfers = prototype_transfers();
$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'Pending Confirmation', 'Confirmed'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$filtered = $transfers;

if ($statusFilter !== 'all') {
    $filtered = array_filter($filtered, fn($t) => $t['status'] === $statusFilter);
}

$summary = [
    'total' => count($transfers),
    'pending' => count(array_filter($transfers, fn($t) => $t['status'] === 'Pending Confirmation')),
    'confirmed' => count(array_filter($transfers, fn($t) => $t['status'] === 'Confirmed')),
];

$pageTitle = 'Branch Transfers';
$pageSubtitle = 'Interbranch stock transfers and confirmation status';
$activeKey = 'transfer';
$moduleCode = 'WM';
$pageStatus = 'prototype';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Transfer monitoring</h2>
    <span class="badge bg-warning text-dark">Interactive Prototype</span>
</div>
<p class="text-muted small">
    This interface tracks stock transfers between warehouse and branch locations so warehouse personnel
    can confirm transfers and monitor inter-location movements. All data is fictional sample data; transfer
    confirmations do not update live inventory. In a full system, confirmed transfers would adjust stock
    at both source and destination locations.
</p>

<div class="row mt-3 mb-4">
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Total transfers</div>
                <div class="kpi-value"><?= e((string) $summary['total']) ?></div>
                <div class="text-muted small">All records</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Pending confirmation</div>
                <div class="kpi-value"><?= e((string) $summary['pending']) ?></div>
                <div class="text-muted small">Awaiting destination receipt</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Confirmed</div>
                <div class="kpi-value"><?= e((string) $summary['confirmed']) ?></div>
                <div class="text-muted small">Received and updated</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Transfer records</h2>
            <span class="text-muted small">Between warehouse and branch locations</span>
        </div>
    </div>

    <div class="card-body">
        <form method="get" action="<?= e(app_url('modules/transfers/index.php')) ?>" data-auto-submit class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All transfers</option>
                    <option value="Pending Confirmation" <?= $statusFilter === 'Pending Confirmation' ? 'selected' : '' ?>>Pending confirmation</option>
                    <option value="Confirmed" <?= $statusFilter === 'Confirmed' ? 'selected' : '' ?>>Confirmed</option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">Apply filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(app_url('modules/transfers/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>Transfer ID</th>
                    <th>Product</th>
                    <th>From</th>
                    <th>To</th>
                    <th class="num">Qty</th>
                    <th>Requested</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No transfers match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $transfer): ?>
                <tr>
                    <td><strong><?= e($transfer['id']) ?></strong></td>
                    <td><?= e($transfer['product']) ?></td>
                    <td><?= e($transfer['from']) ?></td>
                    <td><?= e($transfer['to']) ?></td>
                    <td class="num"><?= e((string) $transfer['qty']) ?></td>
                    <td><?= e($transfer['requested']) ?></td>
                    <td><?= prototype_status_badge((string) $transfer['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mt-4">
    <div class="card-header">
        <h2 class="mb-0">Transfer workflow</h2>
    </div>
    <div class="card-body">
        <ol class="ms-3">
            <li class="mb-2"><strong>Request:</strong> A source location requests to transfer stock to another location.</li>
            <li class="mb-2"><strong>Approval:</strong> The request is logged with product, quantity, source and destination.</li>
            <li class="mb-2"><strong>Shipment:</strong> Stock is physically moved from source to destination.</li>
            <li class="mb-2"><strong>Receipt:</strong> Destination warehouse receives and verifies the quantity.</li>
            <li class="mb-2"><strong>Confirmation:</strong> Receipt is confirmed, and both locations' stock is updated atomically.</li>
            <li><strong>Completion:</strong> Source loses stock, destination gains stock, and the transfer is closed.</li>
        </ol>
    </div>
</section>

<p class="text-muted small mt-3">
    This interface displays transfers and their status only. Confirming a transfer does not update
    live inventory on this prototype. In a full system, confirmed transfers would immediately adjust
    on-hand quantities at both locations to reflect the movement.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
