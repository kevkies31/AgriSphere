<?php

/**
 * AgriSphere Connect - Asset Maintenance prototype.
 *
 * Equipment register with maintenance schedules, overdue status and
 * maintenance history. Sample data only; maintenance records are not stored.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/module_support.php';
require_once __DIR__ . '/../../../includes/prototype_data.php';

$currentUser = require_module('eam');

$assets = prototype_assets();
$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'due', 'overdue', 'scheduled'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$filtered = $assets;

if ($statusFilter === 'overdue') {
    $filtered = array_filter($filtered, function($a) {
        return (strtotime($a['next_maintenance']) - strtotime('2026-12-10')) / 86400 < 0;
    });
} elseif ($statusFilter === 'due') {
    $filtered = array_filter($filtered, function($a) {
        $days = (strtotime($a['next_maintenance']) - strtotime('2026-12-10')) / 86400;
        return $days >= 0 && $days <= 7;
    });
} elseif ($statusFilter === 'scheduled') {
    $filtered = array_filter($filtered, function($a) {
        return (strtotime($a['next_maintenance']) - strtotime('2026-12-10')) / 86400 > 7;
    });
}

$summary = [
    'total' => count($assets),
    'overdue' => count(array_filter($assets, function($a) {
        return (strtotime($a['next_maintenance']) - strtotime('2026-12-10')) / 86400 < 0;
    })),
    'due_soon' => count(array_filter($assets, function($a) {
        $days = (strtotime($a['next_maintenance']) - strtotime('2026-12-10')) / 86400;
        return $days >= 0 && $days <= 7;
    })),
    'scheduled' => count(array_filter($assets, function($a) {
        return (strtotime($a['next_maintenance']) - strtotime('2026-12-10')) / 86400 > 7;
    })),
];

$pageTitle = 'Asset Maintenance';
$pageSubtitle = 'Company equipment register and maintenance schedule';
$activeKey = 'eam';
$moduleCode = 'EAM';
$pageStatus = 'prototype';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="section-heading">
    <h2>Equipment maintenance tracking</h2>
    <span class="badge badge-prototype">Interactive Prototype</span>
</div>
<p class="section-note">
    This interface tracks company-owned assets and their maintenance schedules so asset personnel
    can prioritize overdue maintenance and plan preventive service. All data is fictional sample data;
    maintenance history is not recorded. In a full system, work orders would be created and equipment
    downtime would be tracked.
</p>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Total assets</span>
        <span class="summary-value"><?= e((string) $summary['total']) ?></span>
        <span class="summary-note">Company equipment</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Overdue</span>
        <span class="summary-value" style="color: var(--danger-fg);"><?= e((string) $summary['overdue']) ?></span>
        <span class="summary-note">Requires immediate attention</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Due soon</span>
        <span class="summary-value" style="color: var(--warning-fg);"><?= e((string) $summary['due_soon']) ?></span>
        <span class="summary-note">Within 7 days</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Scheduled</span>
        <span class="summary-value"><?= e((string) $summary['scheduled']) ?></span>
        <span class="summary-note">Maintenance planned</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Asset register</h2>
        <span class="text-small text-muted">With maintenance schedules</span>
    </div>

    <form class="toolbar" method="get" action="<?= e(app_url('modules/assets/index.php')) ?>" data-auto-submit>
        <div class="field">
            <label for="status">Filter by maintenance status</label>
            <select id="status" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All assets</option>
                <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                <option value="due" <?= $statusFilter === 'due' ? 'selected' : '' ?>>Due within 7 days</option>
                <option value="scheduled" <?= $statusFilter === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-secondary">Apply filter</button>
            <a class="btn btn-secondary" href="<?= e(app_url('modules/assets/index.php')) ?>">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Asset ID</th>
                    <th>Type</th>
                    <th>Model</th>
                    <th>Location</th>
                    <th>Last maintenance</th>
                    <th>Next maintenance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="7" class="empty-state">No assets match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $asset):
                $days = floor((strtotime($asset['next_maintenance']) - strtotime('2026-12-10')) / 86400);
                if ($days < 0) {
                    $badgeClass = 'badge-danger';
                    $statusText = 'Overdue by ' . abs($days) . ' day(s)';
                } elseif ($days <= 7) {
                    $badgeClass = 'badge-pending';
                    $statusText = 'Due in ' . $days . ' day(s)';
                } else {
                    $badgeClass = 'badge-active';
                    $statusText = 'Scheduled';
                }
            ?>
                <tr>
                    <td><strong><?= e($asset['id']) ?></strong></td>
                    <td><?= e($asset['type']) ?></td>
                    <td><?= e($asset['model']) ?></td>
                    <td><?= e($asset['location']) ?></td>
                    <td><?= e($asset['last_maintenance']) ?></td>
                    <td><strong><?= e($asset['next_maintenance']) ?></strong></td>
                    <td><span class="badge <?= $badgeClass ?>"><?= e($statusText) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Maintenance workflow</h2>
    </div>
    <div class="card-body">
        <ol class="workflow-list">
            <li><strong>Schedule:</strong> Assets are due for preventive maintenance on a fixed schedule based on hours or time.</li>
            <li><strong>Alert:</strong> Overdue and near-due assets are highlighted for immediate scheduling.</li>
            <li><strong>Assign:</strong> A work order is created and assigned to qualified maintenance technicians.</li>
            <li><strong>Execute:</strong> Maintenance is performed and recorded with parts used and technician notes.</li>
            <li><strong>Update:</strong> Next maintenance date is calculated from the service record.</li>
        </ol>
    </div>
</section>

<p class="text-small text-muted">
    This interface displays maintenance schedules only. Recording maintenance work orders and
    updating next-due dates is not available here. In a full system, completed maintenance would
    automatically recalculate the next service date and reduce unplanned downtime.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
