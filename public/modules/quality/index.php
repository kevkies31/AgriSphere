<?php

/**
 * AgriSphere Connect - Quality Inspection prototype.
 *
 * Product batch inspection records with pass/hold status and expiration
 * monitoring. Sample data only; inspection findings are not stored.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/module_support.php';
require_once __DIR__ . '/../../../includes/prototype_data.php';

$currentUser = require_module('qm');

$inspections = prototype_quality_inspections();
$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'Pass', 'Hold'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$filtered = $inspections;

if ($statusFilter !== 'all') {
    $filtered = array_filter($filtered, fn($i) => $i['status'] === $statusFilter);
}

$today = strtotime('2026-12-10');
$expiringThreshold = $today + (86400 * 30);

$summary = [
    'total' => count($inspections),
    'pass' => count(array_filter($inspections, fn($i) => $i['status'] === 'Pass')),
    'hold' => count(array_filter($inspections, fn($i) => $i['status'] === 'Hold')),
    'expiring' => count(array_filter($inspections, fn($i) => strtotime($i['expiry']) <= $expiringThreshold && strtotime($i['expiry']) > $today)),
];

$pageTitle = 'Quality Inspection';
$pageSubtitle = 'Incoming product inspection and batch expiration monitoring';
$activeKey = 'qm';
$moduleCode = 'QM';
$pageStatus = 'prototype';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Quality inspection records</h2>
    <span class="badge bg-warning text-dark">Interactive Prototype</span>
</div>
<p class="text-muted small">
    This interface records incoming product inspections and monitors batch expiration dates
    so quality personnel can track compliance and warehouse can avoid stocking expired stock.
    All data is fictional sample data; inspection findings are not stored. In a full system,
    batches flagged as Hold would trigger a receiving review and expiry alerts would be automated.
</p>

<div class="row mt-3 mb-4">
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Total inspections</div>
                <div class="kpi-value"><?= e((string) $summary['total']) ?></div>
                <div class="text-muted small">Batches received</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Passed</div>
                <div class="kpi-value"><?= e((string) $summary['pass']) ?></div>
                <div class="text-muted small">Released to stock</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">On hold</div>
                <div class="kpi-value"><?= e((string) $summary['hold']) ?></div>
                <div class="text-muted small">Requires review</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Expiring soon</div>
                <div class="kpi-value text-warning"><?= e((string) $summary['expiring']) ?></div>
                <div class="text-muted small">Within 30 days</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Inspection records</h2>
            <span class="text-muted small">With expiration and status</span>
        </div>
    </div>

    <div class="card-body">
        <form method="get" action="<?= e(app_url('modules/quality/index.php')) ?>" data-auto-submit class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by inspection status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All batches</option>
                    <option value="Pass" <?= $statusFilter === 'Pass' ? 'selected' : '' ?>>Passed</option>
                    <option value="Hold" <?= $statusFilter === 'Hold' ? 'selected' : '' ?>>On hold</option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">Apply filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(app_url('modules/quality/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>Inspection ID</th>
                    <th>Product</th>
                    <th>Batch</th>
                    <th class="num">Qty</th>
                    <th>Received</th>
                    <th>Expiry</th>
                    <th>Status</th>
                    <th>Findings</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No batches match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $inspection):
                $expiryTime = strtotime($inspection['expiry']);
                $isExpiring = $expiryTime <= $expiringThreshold && $expiryTime > $today;
                $expiryClass = $isExpiring ? 'text-warning' : '';
            ?>
                <tr>
                    <td><strong><?= e($inspection['id']) ?></strong></td>
                    <td><?= e($inspection['product']) ?></td>
                    <td><?= e($inspection['batch']) ?></td>
                    <td class="num"><?= e((string) $inspection['quantity']) ?></td>
                    <td><?= e($inspection['received']) ?></td>
                    <td class="<?= $expiryClass ?>">
                        <strong><?= e($inspection['expiry']) ?></strong>
                        <?php if ($isExpiring): ?>
                            <span class="badge bg-warning text-dark ms-2">Expiring soon</span>
                        <?php endif; ?>
                    </td>
                    <td><?= prototype_status_badge((string) $inspection['status']) ?></td>
                    <td><?= e($inspection['findings']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mt-4">
    <div class="card-header">
        <h2 class="mb-0">Inspection workflow</h2>
    </div>
    <div class="card-body">
        <ol class="ms-3">
            <li class="mb-2"><strong>Receive batch:</strong> Incoming products are logged with batch number, quantity and expected shelf life.</li>
            <li class="mb-2"><strong>Inspect:</strong> Quality inspector visually checks for defects, packaging and functionality.</li>
            <li class="mb-2"><strong>Test:</strong> Samples are tested against specifications; filters, seals and electrical items are checked.</li>
            <li class="mb-2"><strong>Record:</strong> Findings are recorded with Pass, Hold or Reject status.</li>
            <li class="mb-2"><strong>Release or quarantine:</strong> Passed batches move to inventory; held batches stay in quarantine pending review.</li>
            <li><strong>Monitor expiry:</strong> Batches approaching expiration are flagged for first-out rotation.</li>
        </ol>
    </div>
</section>

<p class="text-muted small mt-3">
    This interface displays inspection records and expiration dates only. Recording new inspections,
    updating batch status and creating quality complaints are not available here. In a full system,
    batches flagged Hold would automatically prevent stocking and expiry alerts would trigger stock
    rotation or disposal.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
