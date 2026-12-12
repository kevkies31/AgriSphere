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

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Equipment maintenance tracking</h2>
    <span class="badge bg-warning text-dark">Interactive Prototype</span>
</div>
<p class="text-muted small">
    This interface tracks company-owned assets and their maintenance schedules so asset personnel
    can prioritize overdue maintenance and plan preventive service. All data is fictional sample data;
    maintenance history is not recorded. In a full system, work orders would be created and equipment
    downtime would be tracked.
</p>

<div class="row mt-3 mb-4">
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Total assets</div>
                <div class="kpi-value"><?= e((string) $summary['total']) ?></div>
                <div class="text-muted small">Company equipment</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Overdue</div>
                <div class="kpi-value text-danger"><?= e((string) $summary['overdue']) ?></div>
                <div class="text-muted small">Requires immediate attention</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Due soon</div>
                <div class="kpi-value text-warning"><?= e((string) $summary['due_soon']) ?></div>
                <div class="text-muted small">Within 7 days</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Scheduled</div>
                <div class="kpi-value"><?= e((string) $summary['scheduled']) ?></div>
                <div class="text-muted small">Maintenance planned</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Asset register</h2>
            <span class="text-muted small">With maintenance schedules</span>
        </div>
    </div>

    <div class="card-body">
        <form method="get" action="<?= e(app_url('modules/assets/index.php')) ?>" data-auto-submit class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by maintenance status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All assets</option>
                    <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                    <option value="due" <?= $statusFilter === 'due' ? 'selected' : '' ?>>Due within 7 days</option>
                    <option value="scheduled" <?= $statusFilter === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">Apply filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(app_url('modules/assets/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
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
                <tr><td colspan="7" class="text-center text-muted py-4">No assets match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $asset):
                $days = floor((strtotime($asset['next_maintenance']) - strtotime('2026-12-10')) / 86400);
                if ($days < 0) {
                    $badgeClass = 'bg-danger';
                    $statusText = 'Overdue by ' . abs($days) . ' day(s)';
                } elseif ($days <= 7) {
                    $badgeClass = 'bg-warning text-dark';
                    $statusText = 'Due in ' . $days . ' day(s)';
                } else {
                    $badgeClass = 'bg-success';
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

<section class="card mt-4">
    <div class="card-header">
        <h2 class="mb-0">Maintenance workflow</h2>
    </div>
    <div class="card-body">
        <ol class="ms-3">
            <li class="mb-2"><strong>Schedule:</strong> Assets are due for preventive maintenance on a fixed schedule based on hours or time.</li>
            <li class="mb-2"><strong>Alert:</strong> Overdue and near-due assets are highlighted for immediate scheduling.</li>
            <li class="mb-2"><strong>Assign:</strong> A work order is created and assigned to qualified maintenance technicians.</li>
            <li class="mb-2"><strong>Execute:</strong> Maintenance is performed and recorded with parts used and technician notes.</li>
            <li><strong>Update:</strong> Next maintenance date is calculated from the service record.</li>
        </ol>
    </div>
</section>

<p class="text-muted small mt-3">
    This interface displays maintenance schedules only. Recording maintenance work orders and
    updating next-due dates is not available here. In a full system, completed maintenance would
    automatically recalculate the next service date and reduce unplanned downtime.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
