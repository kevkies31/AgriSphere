<?php

/**
 * AgriSphere Connect - navigation definition.
 *
 * One entry per proposed feature. The sidebar renders an entry as a link
 * only when its target page exists; otherwise it is shown as planned so
 * the interface never offers a dead button.
 *
 * status values:
 *   functional - backed by database records (approved Phase 2 coverage)
 *   prototype  - interactive interface with clearly labelled sample data
 *   planned    - page not built yet
 */

declare(strict_types=1);

return [
    [
        'key'    => 'dashboard',
        'label'  => 'Dashboard',
        'code'   => '',
        'url'    => 'dashboard.php',
        'status' => 'functional',
        'roles'  => null,
    ],
    [
        'key'    => 'sd',
        'label'  => 'Sales Orders',
        'code'   => 'SD',
        'url'    => 'modules/sales/index.php',
        'status' => 'functional',
        'roles'  => ['Administrator', 'Sales', 'Warehouse', 'Management'],
    ],
    [
        'key'    => 'wm',
        'label'  => 'Inventory',
        'code'   => 'WM',
        'url'    => 'modules/inventory/index.php',
        'status' => 'functional',
        'roles'  => ['Administrator', 'Warehouse', 'Sales', 'Quality Inspector', 'Management'],
    ],
    [
        'key'    => 'mm',
        'label'  => 'Procurement',
        'code'   => 'MM',
        'url'    => 'modules/procurement/index.php',
        'status' => 'prototype',
        'roles'  => ['Administrator', 'Procurement', 'Management'],
    ],
    [
        'key'    => 'hcm',
        'label'  => 'Employees & Scheduling',
        'code'   => 'HCM',
        'url'    => 'modules/hr/index.php',
        'status' => 'prototype',
        'roles'  => ['Administrator', 'HR / Branch Manager', 'Customer Service / Technician', 'Management'],
    ],
    [
        'key'    => 'eam',
        'label'  => 'Asset Maintenance',
        'code'   => 'EAM',
        'url'    => 'modules/assets/index.php',
        'status' => 'prototype',
        'roles'  => ['Administrator', 'Asset Personnel', 'Management'],
    ],
    [
        'key'    => 'cs',
        'label'  => 'Customer Service',
        'code'   => 'CS',
        'url'    => 'modules/service/index.php',
        'status' => 'prototype',
        'roles'  => ['Administrator', 'Customer Service / Technician', 'Sales', 'Management'],
    ],
    [
        'key'    => 'qm',
        'label'  => 'Quality Inspection',
        'code'   => 'QM',
        'url'    => 'modules/quality/index.php',
        'status' => 'prototype',
        'roles'  => ['Administrator', 'Quality Inspector', 'Warehouse', 'Management'],
    ],
    [
        'key'    => 'transfer',
        'label'  => 'Branch Transfers',
        'code'   => 'WM',
        'url'    => 'modules/transfers/index.php',
        'status' => 'prototype',
        'roles'  => ['Administrator', 'Warehouse', 'Quality Inspector', 'Management'],
        'parent' => 'wm',
    ],
    [
        'key'    => 'admin',
        'label'  => 'Users & Roles',
        'code'   => '',
        'url'    => 'admin/users.php',
        'status' => 'functional',
        'roles'  => ['Administrator'],
    ],
];
