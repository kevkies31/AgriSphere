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

<div class="section-heading">
    <h2>Purchase request tracking</h2>
    <span class="badge badge-prototype">Interactive Prototype</span>
</div>
<p class="section-note">
    This interface demonstrates how branch procurement requests move through approval
    to supplier commitment. All data is fictional sample data; requests and commitments
    are not stored. In a full system, approval decisions would update status and trigger
    supplier outreach.
</p>

<div class="summary-grid">
    <div class="summary-item">
        <span class="summary-label">Total requests</span>
        <span class="summary-value"><?= e((string) $summary['total']) ?></span>
        <span class="summary-note">Branches and locations</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Pending review</span>
        <span class="summary-value"><?= e((string) $summary['pending']) ?></span>
        <span class="summary-note">Awaiting approval</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">Approved</span>
        <span class="summary-value"><?= e((string) $summary['approved']) ?></span>
        <span class="summary-note">Ready for purchase</span>
    </div>
    <div class="summary-item">
        <span class="summary-label">With supplier commitment</span>
        <span class="summary-value"><?= e((string) $summary['committed']) ?></span>
        <span class="summary-note">Delivery dates recorded</span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Procurement requests</h2>
        <span class="text-small text-muted">From branches across all locations</span>
    </div>

    <form class="toolbar" method="get" action="<?= e(app_url('modules/procurement/index.php')) ?>" data-auto-submit>
        <div class="field">
            <label for="status">Filter by status</label>
            <select id="status" name="status">
                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All statuses</option>
                <option value="Pending Review" <?= $statusFilter === 'Pending Review' ? 'selected' : '' ?>>Pending Review</option>
                <option value="Approved" <?= $statusFilter === 'Approved' ? 'selected' : '' ?>>Approved</option>
                <option value="Cancelled" <?= $statusFilter === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="actions">
            <button type="submit" class="btn btn-secondary">Apply filter</button>
            <a class="btn btn-secondary" href="<?= e(app_url('modules/procurement/index.php')) ?>">Reset</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data-table">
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
                <tr><td colspan="8" class="empty-state">No requests match the selected filter.</td></tr>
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

<section class="card">
    <div class="card-header">
        <h2>Workflow</h2>
    </div>
    <div class="card-body">
        <ol class="workflow-list">
            <li><strong>Received:</strong> Branch submits a purchase request with quantity and product.</li>
            <li><strong>Reviewed:</strong> Procurement officer reviews the request and checks available suppliers.</li>
            <li><strong>Approved or rejected:</strong> Request moves to Approved with a purchase order and supplier, or is Cancelled.</li>
            <li><strong>Supplier commitment:</strong> A delivery commitment date is recorded from the supplier response.</li>
            <li><strong>Receipt:</strong> When goods arrive, they move into the inventory system (not shown here).</li>
        </ol>
    </div>
</section>

<p class="text-small text-muted">
    This interface does not record requests or update supplier commitments. In a full system,
    each action would create an audit trail and trigger notifications to relevant stakeholders.
</p>

<?php require __DIR__ . '/../../../includes/layout_footer.php'; ?>
