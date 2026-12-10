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

<div class="section-heading">
    <h2>Service request tracking</h2>
    <span class="badge badge-prototype">Interactive Prototype</span>
</div>
<p class="section-note">
    This interface centralises repair requests and warranty information so customer service,
    field technicians and branches work from one ticket. All data is fictional sample data;
    ticket status updates and assignments are not recorded. In a full system, technician
    schedules would integrate with field service and warranty would be verified automatically.
</p>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Total requests</span>
        <span class="summary-value"><?= e((string) $summary['total']) ?></span>
        <span class="summary-note">All tickets</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Received</span>
        <span class="summary-value"><?= e((string) $summary['received']) ?></span>
        <span class="summary-note">Awaiting assignment</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">In progress</span>
        <span class="summary-value"><?= e((string) $summary['in_progress']) ?></span>
        <span class="summary-note">Assigned to technicians</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Resolved</span>
        <span class="summary-value"><?= e((string) $summary['resolved']) ?></span>
        <span class="summary-note">Completed</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Service requests</h2>
        <span class="text-small text-muted">With warranty and technician status</span>
    </div>

    <form class="toolbar" method="get" action="<?= e(app_url('modules/service/index.php')) ?>" data-auto-submit>
        <div class="field">
            <label for="status">Filter by status</label>
            <select id="status" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All requests</option>
                <option value="Received" <?= $statusFilter === 'Received' ? 'selected' : '' ?>>Received</option>
                <option value="In Progress" <?= $statusFilter === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                <option value="Resolved" <?= $statusFilter === 'Resolved' ? 'selected' : '' ?>>Resolved</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-secondary">Apply filter</button>
            <a class="btn btn-secondary" href="<?= e(app_url('modules/service/index.php')) ?>">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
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
                <tr><td colspan="7" class="empty-state">No requests match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $request):
                $warrantyClass = match ($request['warranty_check']) {
                    'Valid' => 'badge-active',
                    'Expired' => 'badge-cancelled',
                    default => 'badge-pending',
                };
                $techText = $request['assigned_to'] !== null ? e($request['assigned_to']) : '<span class="text-muted">Unassigned</span>';
            ?>
                <tr>
                    <td><strong><?= e($request['id']) ?></strong></td>
                    <td><?= e($request['customer']) ?></td>
                    <td>
                        <?= e($request['equipment']) ?>
                        <span class="text-small text-muted block">Ref: <?= e($request['purchase_ref']) ?></span>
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

<section class="card">
    <div class="card-header">
        <h2>Service workflow</h2>
    </div>
    <div class="card-body">
        <ol class="workflow-list">
            <li><strong>Customer reports issue:</strong> Repair request received with equipment and purchase reference for warranty check.</li>
            <li><strong>Warranty verification:</strong> Purchase date is checked against equipment warranty period.</li>
            <li><strong>Technician assignment:</strong> A qualified technician is selected based on skills and availability.</li>
            <li><strong>Field service:</strong> Technician travels to customer, diagnoses and repairs equipment.</li>
            <li><strong>Resolution:</strong> Ticket is closed with repair notes and costs recorded (not shown here).</li>
        </ol>
    </div>
</section>

<p class="text-small text-muted">
    This interface displays requests and warranty status only. Ticket status updates, technician
    assignment and warranty decisions are simulated. In a full system, warranty would be verified
    against a purchase database and technician scheduling would prevent double-booking.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
