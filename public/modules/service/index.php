<?php

/**
 * AgriSphere Connect - Customer Service prototype.
 *
 * Service request tickets with customer equipment, warranty status and
 * technician assignment. Sample data only; ticket workflow and assignments
 * are not stored.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/module_support.php';
require_once __DIR__ . '/../../../includes/prototype_data.php';

$currentUser = require_module('cs');

$requests = prototype_service_requests();
$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'Received', 'In Progress', 'Resolved'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$filtered = $requests;

if ($statusFilter !== 'all') {
    $filtered = array_filter($filtered, fn($r) => $r['status'] === $statusFilter);
}

$summary = [
    'total' => count($requests),
    'received' => count(array_filter($requests, fn($r) => $r['status'] === 'Received')),
    'in_progress' => count(array_filter($requests, fn($r) => $r['status'] === 'In Progress')),
    'resolved' => count(array_filter($requests, fn($r) => $r['status'] === 'Resolved')),
];

$pageTitle = 'Customer Service';
$pageSubtitle = 'Equipment repair requests and warranty status';
$activeKey = 'cs';
$moduleCode = 'CS';
$pageStatus = 'prototype';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Service request tracking</h2>
    <span class="badge bg-warning text-dark">Interactive Prototype</span>
</div>
<p class="text-muted small">
    This interface centralises repair requests and warranty information so customer service,
    field technicians and branches work from one ticket. All data is fictional sample data;
    ticket status updates and assignments are not recorded. In a full system, technician
    schedules would integrate with field service and warranty would be verified automatically.
</p>

<div class="row mt-3 mb-4">
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Total requests</div>
                <div class="kpi-value"><?= e((string) $summary['total']) ?></div>
                <div class="text-muted small">All tickets</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Received</div>
                <div class="kpi-value"><?= e((string) $summary['received']) ?></div>
                <div class="text-muted small">Awaiting assignment</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">In progress</div>
                <div class="kpi-value"><?= e((string) $summary['in_progress']) ?></div>
                <div class="text-muted small">Assigned to technicians</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Resolved</div>
                <div class="kpi-value"><?= e((string) $summary['resolved']) ?></div>
                <div class="text-muted small">Completed</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Service requests</h2>
            <span class="text-muted small">With warranty and technician status</span>
        </div>
    </div>

    <div class="card-body">
        <form method="get" action="<?= e(app_url('modules/service/index.php')) ?>" data-auto-submit class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All requests</option>
                    <option value="Received" <?= $statusFilter === 'Received' ? 'selected' : '' ?>>Received</option>
                    <option value="In Progress" <?= $statusFilter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Resolved" <?= $statusFilter === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">Apply filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(app_url('modules/service/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>Ticket ID</th>
                    <th>Customer</th>
                    <th>Equipment</th>
                    <th>Issue</th>
                    <th>Warranty</th>
                    <th>Assigned to</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No requests match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $request):
                $warrantyClass = match ($request['warranty_check']) {
                    'Valid' => 'bg-success',
                    'Expired' => 'bg-danger',
                    default => 'bg-warning text-dark',
                };
                $techText = $request['assigned_to'] !== null ? e($request['assigned_to']) : '<span class="text-muted">Unassigned</span>';
            ?>
                <tr>
                    <td><strong><?= e($request['id']) ?></strong></td>
                    <td><?= e($request['customer']) ?></td>
                    <td>
                        <?= e($request['equipment']) ?>
                        <div class="small text-muted">Ref: <?= e($request['purchase_ref']) ?></div>
                    </td>
                    <td><?= e($request['issue']) ?></td>
                    <td><span class="badge <?= $warrantyClass ?>"><?= e($request['warranty_check']) ?></span></td>
                    <td><?= $techText ?></td>
                    <td><?= prototype_status_badge((string) $request['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mt-4">
    <div class="card-header">
        <h2 class="mb-0">Service workflow</h2>
    </div>
    <div class="card-body">
        <ol class="ms-3">
            <li class="mb-2"><strong>Customer reports issue:</strong> Repair request received with equipment and purchase reference for warranty check.</li>
            <li class="mb-2"><strong>Warranty verification:</strong> Purchase date is checked against equipment warranty period.</li>
            <li class="mb-2"><strong>Technician assignment:</strong> A qualified technician is selected based on skills and availability.</li>
            <li class="mb-2"><strong>Field service:</strong> Technician travels to customer, diagnoses and repairs equipment.</li>
            <li><strong>Resolution:</strong> Ticket is closed with repair notes and costs recorded (not shown here).</li>
        </ol>
    </div>
</section>

<p class="text-muted small mt-3">
    This interface displays requests and warranty status only. Ticket status updates, technician
    assignment and warranty decisions are simulated. In a full system, warranty would be verified
    against a purchase database and technician scheduling would prevent double-booking.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
