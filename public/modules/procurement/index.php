<?php

/**
 * AgriSphere Connect - Procurement Management prototype.
 *
 * Interactive display of purchase requests, supplier commitments and
 * procurement status. Sample data only; no transactions are recorded.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../../includes/bootstrap.php';
require_once __DIR__ . '/../../../includes/module_support.php';
require_once __DIR__ . '/../../../includes/prototype_data.php';

$currentUser = require_module('mm');

$requests = prototype_procurement_requests();
$statusFilter = (string) ($_GET['status'] ?? 'all');
$allowedStatuses = ['all', 'Pending Review', 'Approved', 'Cancelled'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$filtered = $requests;

if ($statusFilter !== 'all') {
    $filtered = array_filter($filtered, fn($r) => $r['status'] === $statusFilter);
}

$summary = [
    'total' => count($requests),
    'pending' => count(array_filter($requests, fn($r) => $r['status'] === 'Pending Review')),
    'approved' => count(array_filter($requests, fn($r) => $r['status'] === 'Approved')),
    'committed' => count(array_filter($requests, fn($r) => $r['po'] !== null)),
];

$pageTitle = 'Procurement Management';
$pageSubtitle = 'Procurement and supplier commitments';
$activeKey = 'mm';
$moduleCode = 'MM';
$pageStatus = 'prototype';

require __DIR__ . '/../../../includes/layout_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="mb-0">Purchase request tracking</h2>
    <span class="badge bg-warning text-dark">Interactive Prototype</span>
</div>
<p class="text-muted small">
    This interface demonstrates how branch procurement requests move through approval
    to supplier commitment. All data is fictional sample data; requests and commitments
    are not stored. In a full system, approval decisions would update status and trigger
    supplier outreach.
</p>

<div class="row mt-3 mb-4">
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Total requests</div>
                <div class="kpi-value"><?= e((string) $summary['total']) ?></div>
                <div class="text-muted small">Branches and locations</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Pending review</div>
                <div class="kpi-value"><?= e((string) $summary['pending']) ?></div>
                <div class="text-muted small">Awaiting approval</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">Approved</div>
                <div class="kpi-value"><?= e((string) $summary['approved']) ?></div>
                <div class="text-muted small">Ready for purchase</div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <div class="text-muted small">With supplier commitment</div>
                <div class="kpi-value"><?= e((string) $summary['committed']) ?></div>
                <div class="text-muted small">Delivery dates recorded</div>
            </div>
        </div>
    </div>
</div>

<section class="card mt-4">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center">
            <h2 class="mb-0">Procurement requests</h2>
            <span class="text-muted small">From branches across all locations</span>
        </div>
    </div>

    <div class="card-body">
        <form method="get" action="<?= e(app_url('modules/procurement/index.php')) ?>" data-auto-submit class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="status" class="form-label">Filter by status</label>
                <select id="status" name="status" class="form-select form-select-sm">
                    <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All statuses</option>
                    <option value="Pending Review" <?= $statusFilter === 'Pending Review' ? 'selected' : '' ?>>Pending Review</option>
                    <option value="Approved" <?= $statusFilter === 'Approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-8 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-sm btn-secondary">Apply filter</button>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(app_url('modules/procurement/index.php')) ?>">Reset</a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle">
            <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Branch</th>
                    <th>Product</th>
                    <th class="num">Qty</th>
                    <th>Status</th>
                    <th>Purchase Order</th>
                    <th>Supplier</th>
                    <th>Commitment</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No requests match the selected filter.</td></tr>
            <?php endif; ?>

            <?php foreach ($filtered as $request): ?>
                <tr>
                    <td><strong><?= e($request['id']) ?></strong></td>
                    <td><?= e($request['branch']) ?></td>
                    <td><?= e($request['product']) ?></td>
                    <td class="num"><?= e((string) $request['qty']) ?></td>
                    <td><?= prototype_status_badge((string) $request['status']) ?></td>
                    <td><?= $request['po'] !== null ? e($request['po']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $request['supplier'] !== null ? e($request['supplier']) : '<span class="text-muted">—</span>' ?></td>
                    <td><?= $request['commitment'] !== null ? e(substr((string) $request['commitment'], 0, 10)) : '<span class="text-muted">—</span>' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="card mt-4">
    <div class="card-header">
        <h2 class="mb-0">Workflow</h2>
    </div>
    <div class="card-body">
        <ol class="ms-3">
            <li class="mb-2"><strong>Received:</strong> Branch submits a purchase request with quantity and product.</li>
            <li class="mb-2"><strong>Reviewed:</strong> Procurement officer reviews the request and checks available suppliers.</li>
            <li class="mb-2"><strong>Approved or rejected:</strong> Request moves to Approved with a purchase order and supplier, or is Cancelled.</li>
            <li class="mb-2"><strong>Supplier commitment:</strong> A delivery commitment date is recorded from the supplier response.</li>
            <li><strong>Receipt:</strong> When goods arrive, they move into the inventory system (not shown here).</li>
        </ol>
    </div>
</section>

<p class="text-muted small mt-3">
    This interface does not record requests or update supplier commitments. In a full system,
    each action would create an audit trail and trigger notifications to relevant stakeholders.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
