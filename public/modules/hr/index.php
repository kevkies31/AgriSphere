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

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Employee and technician scheduling</h2>
    <span class="badge bg-warning text-dark">Interactive Prototype</span>
</div>
<p class="text-muted small">
    This interface shows employee records, qualifications and leave status so branch managers
    can verify technician availability before scheduling service assignments. All data is fictional
    sample data; leave records are not stored. In a full system, leave requests would be tracked
    and assignments would be recorded with conflict detection.
</p>

<div class="row mt-3 mb-4">
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Total staff</div>
                <div class="kpi-value"><?= e((string) $summary['total']) ?></div>
                <div class="text-muted small">All employees</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Field technicians</div>
                <div class="kpi-value"><?= e((string) $summary['technicians']) ?></div>
                <div class="text-muted small">Mobile service roles</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Available</div>
                <div class="kpi-value"><?= e((string) $summary['available']) ?></div>
                <div class="text-muted small">Not on leave</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">On leave</div>
                <div class="kpi-value"><?= e((string) $summary['on_leave']) ?></div>
                <div class="text-muted small">Temporarily unavailable</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Employee records</h2>
            <span class="text-muted small">With qualifications and current status</span>
        </div>
    </div>

    <div class="card-body">
        <form method="get" action="<?= e(app_url('modules/hr/index.php')) ?>" data-auto-submit class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="role" class="form-label">Filter by role</label>
                <select id="role" name="role" class="form-select form-select-sm">
                    <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>All roles</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= e($role) ?>" <?= $roleFilter === $role ? 'selected' : '' ?>>
                            <?= e($role) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4">
                <label for="available" class="form-label">Availability</label>
                <select id="available" name="available" class="form-select form-select-sm">
                    <option value="all" <?= $availabilityFilter === 'all' ? 'selected' : '' ?>>All staff</option>
                    <option value="available" <?= $availabilityFilter === 'available' ? 'selected' : '' ?>>Available now</option>
                    <option value="on_leave" <?= $availabilityFilter === 'on_leave' ? 'selected' : '' ?>>On leave</option>
                </select>
            </div>

            <div class="col-md-4 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">Apply filters</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(app_url('modules/hr/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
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
                <tr><td colspan="6" class="text-center text-muted py-4">No employees match the selected filters.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $emp): 
                $isAvailable = $emp['leave_until'] === null;
                $statusClass = $isAvailable ? 'bg-success' : 'bg-warning text-dark';
                $statusText = $isAvailable ? 'Available' : 'On leave until ' . $emp['leave_until'];
            ?>
                <tr>
                    <td><strong><?= e($emp['id']) ?></strong></td>
                    <td><?= e($emp['name']) ?></td>
                    <td><?= e($emp['role']) ?></td>
                    <td>
                        <div>
                            <?php foreach (explode(', ', $emp['qualifications']) as $qual): ?>
                                <span class="badge bg-secondary me-1 mb-1"><?= e($qual) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td><span class="badge <?= $statusClass ?>"><?= e($statusText) ?></span></td>
                    <td>
                        <?php if (!$isAvailable): ?>
                            <span class="text-warning small">⚠ Unavailable</span>
                        <?php else: ?>
                            <span class="text-muted small">Available for assignment</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mt-4">
    <div class="card-header">
        <h2 class="mb-0">Scheduling considerations</h2>
    </div>
    <div class="card-body">
        <ul class="ms-3">
            <li class="mb-2"><strong>Qualification matching:</strong> Assign technicians whose qualifications match the required service.</li>
            <li class="mb-2"><strong>Leave verification:</strong> Always check availability status before confirming an assignment.</li>
            <li class="mb-2"><strong>Conflict detection:</strong> Multiple overlapping assignments to the same technician trigger a warning (not automated here).</li>
            <li><strong>Coverage planning:</strong> Plan around leave periods to maintain service coverage at each location.</li>
        </ul>
    </div>
</section>

<p class="text-muted small mt-3">
    This interface does not record leave requests or create assignments. In a full system,
    HR would submit and approve leave, and customer service would book technicians with
    real-time conflict checking.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
