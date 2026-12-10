<?php

/**
 * AgriSphere Connect - prototype sample data generators.
 *
 * Reusable data structures for interactive module prototypes.
 * All data is fictional and generated on-the-fly; nothing is persisted.
 */

declare(strict_types=1);

/**
 * Procurement Management prototype data.
 *
 * @return array<int, array<string, mixed>>
 */
function prototype_procurement_requests(): array
{
    return [
        ['id' => 'PR-2026-001', 'branch' => 'WH-NORTH', 'product' => 'Hand Tractor 8HP', 'qty' => 5, 'status' => 'Approved', 'po' => 'PO-2026-001', 'supplier' => 'TechAgri Supply', 'commitment' => '2026-12-20'],
        ['id' => 'PR-2026-002', 'branch' => 'WH-CENTRAL', 'product' => 'Drip Irrigation Kit 100 m', 'qty' => 12, 'status' => 'Pending Review', 'po' => null, 'supplier' => null, 'commitment' => null],
        ['id' => 'PR-2026-003', 'branch' => 'BR-BCD', 'product' => 'Tractor Oil Filter', 'qty' => 50, 'status' => 'Approved', 'po' => 'PO-2026-002', 'supplier' => 'Parts Direct Ltd', 'commitment' => '2026-12-15'],
        ['id' => 'PR-2026-004', 'branch' => 'WH-NORTH', 'product' => 'Insecticide Respirator', 'qty' => 8, 'status' => 'Pending Review', 'po' => null, 'supplier' => null, 'commitment' => null],
        ['id' => 'PR-2026-005', 'branch' => 'BR-BCD', 'product' => 'Hand Sprayer 5L', 'qty' => 20, 'status' => 'Cancelled', 'po' => 'PO-2026-003', 'supplier' => 'TechAgri Supply', 'commitment' => '2026-12-18'],
    ];
}

/**
 * HR and Technician Management prototype data.
 *
 * @return array<int, array<string, mixed>>
 */
function prototype_employees(): array
{
    return [
        ['id' => 'E-001', 'name' => 'Juan Dela Cruz', 'role' => 'Field Technician', 'qualifications' => 'Electrical, Hydraulics', 'leave_until' => null],
        ['id' => 'E-002', 'name' => 'Maria Santos', 'role' => 'Field Technician', 'qualifications' => 'Mechanical, Engine Repair', 'leave_until' => '2026-12-15'],
        ['id' => 'E-003', 'name' => 'Antonio Reyes', 'role' => 'Branch Manager', 'qualifications' => 'Management, Logistics', 'leave_until' => null],
        ['id' => 'E-004', 'name' => 'Rosa Mendoza', 'role' => 'Field Technician', 'qualifications' => 'Welding, Fabrication', 'leave_until' => null],
        ['id' => 'E-005', 'name' => 'Carlos Morales', 'role' => 'Field Technician', 'qualifications' => 'Electrical, Engine Repair', 'leave_until' => '2026-12-20'],
    ];
}

/**
 * Asset Maintenance prototype data.
 *
 * @return array<int, array<string, mixed>>
 */
function prototype_assets(): array
{
    $today = strtotime('2026-12-10');

    return [
        ['id' => 'A-001', 'type' => 'Tractor', 'model' => 'Case IH Farmall 95C', 'location' => 'WH-NORTH', 'next_maintenance' => date('Y-m-d', $today + 86400 * 15), 'last_maintenance' => '2026-11-15', 'hours' => 450],
        ['id' => 'A-002', 'type' => 'Forklift', 'model' => 'Toyota 2FG25', 'location' => 'WH-CENTRAL', 'next_maintenance' => date('Y-m-d', $today - 86400 * 5), 'last_maintenance' => '2026-10-20', 'hours' => 220],
        ['id' => 'A-003', 'type' => 'Service Vehicle', 'model' => 'Ford Transit 350', 'location' => 'BR-BCD', 'next_maintenance' => date('Y-m-d', $today + 86400 * 2), 'last_maintenance' => '2026-11-01', 'hours' => 180],
        ['id' => 'A-004', 'type' => 'Generator', 'model' => 'Diesel 50kVA', 'location' => 'WH-NORTH', 'next_maintenance' => date('Y-m-d', $today + 86400 * 30), 'last_maintenance' => '2026-09-15', 'hours' => 80],
        ['id' => 'A-005', 'type' => 'Diagnostic Equipment', 'model' => 'Bosch KTS 540', 'location' => 'BR-BCD', 'next_maintenance' => date('Y-m-d', $today - 86400 * 10), 'last_maintenance' => '2026-08-20', 'hours' => 0],
    ];
}

/**
 * Customer Service prototype data.
 *
 * @return array<int, array<string, mixed>>
 */
function prototype_service_requests(): array
{
    return [
        ['id' => 'SR-2026-0001', 'customer' => 'Riverside Farmers Association', 'equipment' => 'Case IH Farmall 95C Tractor', 'issue' => 'Hydraulic leak in left cylinder', 'purchase_ref' => 'SO-2025-0145', 'status' => 'In Progress', 'assigned_to' => 'Juan Dela Cruz', 'warranty_check' => 'Valid'],
        ['id' => 'SR-2026-0002', 'customer' => 'Bacolod Farmers Cooperative', 'equipment' => 'Drip Irrigation Kit', 'issue' => 'Nozzle clogging and pressure loss', 'purchase_ref' => 'SO-2026-0001', 'status' => 'Received', 'assigned_to' => null, 'warranty_check' => 'Pending'],
        ['id' => 'SR-2026-0003', 'customer' => 'North Negros Commercial Farm', 'equipment' => 'Ford Transit Service Vehicle', 'issue' => 'Engine overheating', 'purchase_ref' => 'SO-2025-0089', 'status' => 'Resolved', 'assigned_to' => 'Antonio Reyes', 'warranty_check' => 'Expired'],
        ['id' => 'SR-2026-0004', 'customer' => 'Bago Agri Retailers', 'equipment' => 'Hand Sprayer 5L', 'issue' => 'Pump seal failure', 'purchase_ref' => 'SO-2026-0002', 'status' => 'Received', 'assigned_to' => null, 'warranty_check' => 'Valid'],
    ];
}

/**
 * Quality Inspection prototype data.
 *
 * @return array<int, array<string, mixed>>
 */
function prototype_quality_inspections(): array
{
    $today = strtotime('2026-12-10');

    return [
        ['id' => 'QI-2026-001', 'product' => 'Tractor Oil Filter', 'batch' => 'LOT-2026-0450', 'quantity' => 100, 'received' => '2026-12-05', 'expiry' => date('Y-m-d', $today + 86400 * 365), 'status' => 'Pass', 'findings' => 'All units meet specification'],
        ['id' => 'QI-2026-002', 'product' => 'Hand Tractor 8HP', 'batch' => 'LOT-2026-0451', 'quantity' => 5, 'received' => '2026-12-08', 'expiry' => date('Y-m-d', $today + 86400 * 730), 'status' => 'Pass', 'findings' => 'Engine starts and runs correctly'],
        ['id' => 'QI-2026-003', 'product' => 'Insecticide Respirator', 'batch' => 'LOT-2026-0449', 'quantity' => 48, 'received' => '2026-12-02', 'expiry' => date('Y-m-d', $today + 86400 * 180), 'status' => 'Hold', 'findings' => '3 units with damaged packaging; filters tested OK'],
        ['id' => 'QI-2026-004', 'product' => 'Drip Irrigation Kit 100 m', 'batch' => 'LOT-2026-0452', 'quantity' => 12, 'received' => '2026-12-09', 'expiry' => date('Y-m-d', $today + 86400 * 365), 'status' => 'Pass', 'findings' => 'All connectors and tubing intact'],
    ];
}

/**
 * Branch Transfer prototype data.
 *
 * @return array<int, array<string, mixed>>
 */
function prototype_transfers(): array
{
    return [
        ['id' => 'XFR-2026-001', 'product' => 'Tractor Oil Filter', 'from' => 'WH-NORTH', 'to' => 'BR-BCD', 'qty' => 10, 'status' => 'Pending Confirmation', 'requested' => '2026-12-08'],
        ['id' => 'XFR-2026-002', 'product' => 'Hand Sprayer 5L', 'from' => 'BR-BCD', 'to' => 'WH-CENTRAL', 'qty' => 5, 'status' => 'Confirmed', 'requested' => '2026-12-07'],
        ['id' => 'XFR-2026-003', 'product' => 'Insecticide Respirator', 'from' => 'WH-CENTRAL', 'to' => 'WH-NORTH', 'qty' => 8, 'status' => 'Pending Confirmation', 'requested' => '2026-12-09'],
        ['id' => 'XFR-2026-004', 'product' => 'Drip Irrigation Kit 100 m', 'from' => 'WH-NORTH', 'to' => 'BR-BCD', 'qty' => 2, 'status' => 'Confirmed', 'requested' => '2026-12-05'],
    ];
}

/**
 * Render a status badge for a request or ticket status.
 *
 * @param string $status
 * @return string
 */
function prototype_status_badge(string $status): string
{
    $class = match ($status) {
        'Approved', 'Pass', 'Valid', 'In Progress', 'Confirmed', 'Resolved' => 'badge-active',
        'Pending Review', 'Received', 'Pending Confirmation', 'Hold' => 'badge-pending',
        'Cancelled', 'Expired' => 'badge-cancelled',
        default => 'badge-neutral',
    };

    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

/**
 * Calculate maintenance urgency for an asset.
 *
 * @param string $nextMaintenance
 * @return string
 */
function prototype_maintenance_status(string $nextMaintenance): string
{
    $next = strtotime($nextMaintenance);
    $today = strtotime('2026-12-10');
    $days = floor(($next - $today) / 86400);

    if ($days < 0) {
        return 'Overdue by ' . abs($days) . ' day(s)';
    } elseif ($days <= 7) {
        return 'Due in ' . $days . ' day(s)';
    } else {
        return 'Scheduled';
    }
}
