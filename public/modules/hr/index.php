<?php

/**
 * AgriSphere Connect - HR and Technician Management prototype.
 *
 * Employee records with qualifications, leave status and technician
 * availability for field assignments. Sample data only; leave records
 * and assignments are not stored.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/module_support.php';
require_once __DIR__ . '/../../../includes/prototype_data.php';

$currentUser = require_module('hcm');

$employees = prototype_employees();
$roleFilter = (string) ($_GET['role'] ?? 'all');
$availabilityFilter = (string) ($_GET['available'] ?? 'all');

$filtered = $employees;

if ($roleFilter !== 'all' && $roleFilter !== '') {
    $filtered = array_filter($filtered, fn($e) => $e['role'] === $roleFilter);
}

if ($availabilityFilter === 'available') {
    $filtered = array_filter($filtered, fn($e) => $e['leave_until'] === null);
} elseif ($availabilityFilter === 'on_leave') {
    $filtered = array_filter($filtered, fn($e) => $e['leave_until'] !== null);
}

$summary = [
    'total' => count($employees),
    'technicians' => count(array_filter($employees, fn($e) => strpos($e['role'], 'Technician') !== false)),
    'available' => count(array_filter($employees, fn($e) => $e['leave_until'] === null)),
    'on_leave' => count(array_filter($employees, fn($e) => $e['leave_until'] !== null)),
];

$roles = array_unique(array_column($employees, 'role'));

$pageTitle = 'Employees & Scheduling';
$pageSubtitle = 'Technician qualifications and leave status';
$activeKey = 'hcm';
$moduleCode = 'HCM';
$pageStatus = 'prototype';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="section-heading">
    <h2>Employee and technician scheduling</h2>
    <span class="badge badge-prototype">Interactive Prototype</span>
</div>
<p class="section-note">
    This interface shows employee records, qualifications and leave status so branch managers
    can verify technician availability before scheduling service assignments. All data is fictional
    sample data; leave records are not stored. In a full system, leave requests would be tracked
    and assignments would be recorded with conflict detection.
</p>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Total staff</span>
        <span class="summary-value"><?= e((string) $summary['total']) ?></span>
        <span class="summary-note">All employees</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Field technicians</span>
        <span class="summary-value"><?= e((string) $summary['technicians']) ?></span>
        <span class="summary-note">Mobile service roles</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Available</span>
        <span class="summary-value"><?= e((string) $summary['available']) ?></span>
        <span class="summary-note">Not on leave</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">On leave</span>
        <span class="summary-value"><?= e((string) $summary['on_leave']) ?></span>
        <span class="summary-note">Temporarily unavailable</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Employee records</h2>
        <span class="text-small text-muted">With qualifications and current status</span>
    </div>

    <form class="toolbar" method="get" action="<?= e(app_url('modules/hr/index.php')) ?>" data-auto-submit>
        <div class="field">
            <label for="role">Filter by role</label>
            <select id="role" name="role">
                <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>All roles</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= e($role) ?>" <?= $roleFilter === $role ? 'selected' : '' ?>>
                        <?= e($role) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="available">Availability</label>
            <select id="available" name="available">
                <option value="all" <?= $availabilityFilter === 'all' ? 'selected' : '' ?>>All staff</option>
                <option value="available" <?= $availabilityFilter === 'available' ? 'selected' : '' ?>>Available now</option>
                <option value="on_leave" <?= $availabilityFilter === 'on_leave' ? 'selected' : '' ?>>On leave</option>
            </select>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-secondary">Apply filters</button>
            <a class="btn btn-secondary" href="<?= e(app_url('modules/hr/index.php')) ?>">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Employee ID</th>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Qualifications</th>
                    <th>Status</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="6" class="empty-state">No employees match the selected filters.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $emp): 
                $isAvailable = $emp['leave_until'] === null;
                $statusClass = $isAvailable ? 'badge-active' : 'badge-pending';
                $statusText = $isAvailable ? 'Available' : 'On leave until ' . $emp['leave_until'];
            ?>
                <tr>
                    <td><strong><?= e($emp['id']) ?></strong></td>
                    <td><?= e($emp['name']) ?></td>
                    <td><?= e($emp['role']) ?></td>
                    <td>
                        <span class="text-small">
                            <?php foreach (explode(', ', $emp['qualifications']) as $qual): ?>
                                <span class="badge badge-neutral"><?= e($qual) ?></span>
                            <?php endforeach; ?>
                        </span>
                    </td>
                    <td><span class="badge <?= $statusClass ?>"><?= e($statusText) ?></span></td>
                    <td>
                        <?php if (!$isAvailable): ?>
                            <span class="text-small text-warning">⚠ Unavailable</span>
                        <?php else: ?>
                            <span class="text-small text-muted">Available for assignment</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Scheduling considerations</h2>
    </div>
    <div class="card-body">
        <ul class="workflow-list">
            <li><strong>Qualification matching:</strong> Assign technicians whose qualifications match the required service.</li>
            <li><strong>Leave verification:</strong> Always check availability status before confirming an assignment.</li>
            <li><strong>Conflict detection:</strong> Multiple overlapping assignments to the same technician trigger a warning (not automated here).</li>
            <li><strong>Coverage planning:</strong> Plan around leave periods to maintain service coverage at each location.</li>
        </ul>
    </div>
</section>

<p class="text-small text-muted">
    This interface does not record leave requests or create assignments. In a full system,
    HR would submit and approve leave, and customer service would book technicians with
    real-time conflict checking.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
