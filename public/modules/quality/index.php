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

<div class="section-heading">
    <h2>Quality inspection records</h2>
    <span class="badge badge-prototype">Interactive Prototype</span>
</div>
<p class="section-note">
    This interface records incoming product inspections and monitors batch expiration dates
    so quality personnel can track compliance and warehouse can avoid stocking expired stock.
    All data is fictional sample data; inspection findings are not stored. In a full system,
    batches flagged as Hold would trigger a receiving review and expiry alerts would be automated.
</p>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Total inspections</span>
        <span class="summary-value"><?= e((string) $summary['total']) ?></span>
        <span class="summary-note">Batches received</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Passed</span>
        <span class="summary-value"><?= e((string) $summary['pass']) ?></span>
        <span class="summary-note">Released to stock</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">On hold</span>
        <span class="summary-value"><?= e((string) $summary['hold']) ?></span>
        <span class="summary-note">Requires review</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Expiring soon</span>
        <span class="summary-value" style="color: var(--warning-fg);"><?= e((string) $summary['expiring']) ?></span>
        <span class="summary-note">Within 30 days</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Inspection records</h2>
        <span class="text-small text-muted">With expiration and status</span>
    </div>

    <form class="toolbar" method="get" action="<?= e(app_url('modules/quality/index.php')) ?>" data-auto-submit>
        <div class="field">
            <label for="status">Filter by inspection status</label>
            <select id="status" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All batches</option>
                <option value="Pass" <?= $statusFilter === 'Pass' ? 'selected' : '' ?>>Passed</option>
                <option value="Hold" <?= $statusFilter === 'Hold' ? 'selected' : '' ?>>On hold</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-secondary">Apply filter</button>
            <a class="btn btn-secondary" href="<?= e(app_url('modules/quality/index.php')) ?>">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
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
                <tr><td colspan="8" class="empty-state">No batches match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $inspection):
                $expiryTime = strtotime($inspection['expiry']);
                $isExpiring = $expiryTime <= $expiringThreshold && $expiryTime > $today;
                $expiryClass = $isExpiring ? 'style="color: var(--warning-fg);"' : '';
            ?>
                <tr>
                    <td><strong><?= e($inspection['id']) ?></strong></td>
                    <td><?= e($inspection['product']) ?></td>
                    <td><?= e($inspection['batch']) ?></td>
                    <td class="num"><?= e((string) $inspection['quantity']) ?></td>
                    <td><?= e($inspection['received']) ?></td>
                    <td <?= $expiryClass ?>>
                        <strong><?= e($inspection['expiry']) ?></strong>
                        <?php if ($isExpiring): ?>
                            <span class="badge badge-pending">Expiring soon</span>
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

<section class="card">
    <div class="card-header">
        <h2>Inspection workflow</h2>
    </div>
    <div class="card-body">
        <ol class="workflow-list">
            <li><strong>Receive batch:</strong> Incoming products are logged with batch number, quantity and expected shelf life.</li>
            <li><strong>Inspect:</strong> Quality inspector visually checks for defects, packaging and functionality.</li>
            <li><strong>Test:</strong> Samples are tested against specifications; filters, seals and electrical items are checked.</li>
            <li><strong>Record:</strong> Findings are recorded with Pass, Hold or Reject status.</li>
            <li><strong>Release or quarantine:</strong> Passed batches move to inventory; held batches stay in quarantine pending review.</li>
            <li><strong>Monitor expiry:</strong> Batches approaching expiration are flagged for first-out rotation.</li>
        </ol>
    </div>
</section>

<p class="text-small text-muted">
    This interface displays inspection records and expiration dates only. Recording new inspections,
    updating batch status and creating quality complaints are not available here. In a full system,
    batches flagged Hold would automatically prevent stocking and expiry alerts would trigger stock
    rotation or disposal.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
