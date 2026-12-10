<?php

/**
 * AgriSphere Connect - module definitions for landing pages.
 *
 * One entry per approved feature. Content follows the approved scope and
 * delimitations: it describes intended functionality, not delivered
 * functionality. Nothing on these pages writes business records.
 */

declare(strict_types=1);

return [
    'sd' => [
        'key'      => 'sd',
        'code'     => 'SD',
        'title'    => 'Sales Order Management',
        'tagline'  => 'Customer orders, stock verification and reservation',
        'status'   => 'functional',
        'purpose'  => 'Record customer orders against a warehouse location, check available stock from the shared inventory record, and reserve stock for confirmed orders without overselling.',
        'users'    => ['Sales personnel', 'Warehouse personnel', 'Management (read only)'],
        'planned'  => [
            'Record a customer order with customer, product, location and quantity.',
            'Verify available stock from the live inventory record.',
            'Confirm an order and reserve stock inside one database transaction.',
            'Save an order as Pending with a clear warning when stock is insufficient.',
            'View order details and cancel a reserved order once, releasing the reservation.',
        ],
        'boundary' => 'No dispatch, delivery tracking, billing, invoicing or payment processing is included.',
        'related'  => ['wm', 'transfer'],
    ],

    'wm' => [
        'key'      => 'wm',
        'code'     => 'WM',
        'title'    => 'Inventory Management',
        'tagline'  => 'Product stock records by warehouse and branch location',
        'status'   => 'functional',
        'purpose'  => 'Maintain one stock record per product and location so that sales, warehouse and management users read the same quantity. Available stock is always on-hand minus reserved.',
        'users'    => ['Warehouse personnel', 'Sales personnel (read only)', 'Quality inspectors (read only)', 'Management (read only)'],
        'planned'  => [
            'Create, view, update and archive inventory records.',
            'Search and filter records by SKU, product, category and location.',
            'Monitor on-hand, reserved and available quantities per location.',
            'Prevent archiving a record that still holds stock or active reservations.',
            'Show branch transfer status as an interactive prototype under this module.',
        ],
        'boundary' => 'No barcode hardware, automated stock counts, batch release enforcement or live warehouse feeds.',
        'related'  => ['transfer', 'sd', 'qm'],
    ],

    'mm' => [
        'key'      => 'mm',
        'code'     => 'MM',
        'title'    => 'Procurement Management',
        'tagline'  => 'Branch requests, supplier commitments and purchase order status',
        'status'   => 'prototype',
        'purpose'  => 'Illustrate how consolidated branch requirements move to procurement review and supplier commitment, replacing separate spreadsheets with one visible status list.',
        'users'    => ['Procurement officers', 'Management (read only)'],
        'planned'  => [
            'Review consolidated purchase requests from branches.',
            'Filter requests and purchase orders by status.',
            'Record supplier commitment dates in the prototype view.',
            'Show shortage information produced by pending sales orders.',
        ],
        'boundary' => 'Sample data only. No supplier integration, automated replenishment or real purchasing transaction.',
        'related'  => ['wm', 'sd'],
    ],

    'hcm' => [
        'key'      => 'hcm',
        'code'     => 'HCM',
        'title'    => 'Employee and Technician Management',
        'tagline'  => 'Qualifications, approved leave and field assignments',
        'status'   => 'prototype',
        'purpose'  => 'Represent employee qualifications, approved leave and technician assignments in one view so branch managers can see scheduling conflicts before committing a service visit.',
        'users'    => ['HR personnel', 'Branch managers', 'Customer service / technicians'],
        'planned'  => [
            'View employee records with role and qualification.',
            'Record approved leave in the prototype view.',
            'Show an overlap and leave warning when an assignment conflicts.',
            'Display technician availability for service scheduling.',
        ],
        'boundary' => 'Sample data only. No payroll, biometric attendance, live HR integration or stored assignment engine.',
        'related'  => ['cs', 'eam'],
    ],

    'eam' => [
        'key'      => 'eam',
        'code'     => 'EAM',
        'title'    => 'Asset Maintenance',
        'tagline'  => 'Company equipment register and maintenance schedule',
        'status'   => 'prototype',
        'purpose'  => 'Track company-owned tractors, forklifts, service vehicles and diagnostic equipment against due and overdue maintenance dates instead of separate logbooks.',
        'users'    => ['Asset personnel'],
        'planned'  => [
            'View the company asset register with asset type and identifier.',
            'Show next maintenance date and overdue status.',
            'Filter assets by due, overdue and completed state.',
            'Record illustrative maintenance history in the prototype.',
        ],
        'boundary' => 'Sample data only. No work-order execution, sensor feed, predictive model or real maintenance history.',
        'related'  => ['hcm', 'cs'],
    ],

    'cs' => [
        'key'      => 'cs',
        'code'     => 'CS',
        'title'    => 'Customer Service',
        'tagline'  => 'Repair requests, service status and warranty checks',
        'status'   => 'prototype',
        'purpose'  => 'Centralise repair requests and the purchase references needed for warranty verification so customer service, technicians and branches work from the same ticket.',
        'users'    => ['Customer service representatives', 'Field technicians', 'Sales (read only)', 'Management (read only)'],
        'planned'  => [
            'Log a customer repair request with equipment and purchase reference.',
            'Show verification checklist for warranty documents.',
            'Display ticket status from received to resolved.',
            'Show technician availability from the scheduling module.',
        ],
        'boundary' => 'Sample data only. No automated warranty eligibility decision, customer portal or persisted ticket workflow.',
        'related'  => ['hcm', 'sd', 'qm'],
    ],

    'qm' => [
        'key'      => 'qm',
        'code'     => 'QM',
        'title'    => 'Quality Inspection',
        'tagline'  => 'Incoming inspection findings and batch expiration monitoring',
        'status'   => 'prototype',
        'purpose'  => 'Record inspection findings for incoming agricultural products and highlight batches approaching expiration, without claiming a cause for recorded quality complaints.',
        'users'    => ['Quality inspectors', 'Warehouse personnel (read only)'],
        'planned'  => [
            'Record inspection findings for a product batch.',
            'Set an illustrative pass or hold status.',
            'Filter batches by approaching expiration.',
            'Link inspection results to the receiving record in the prototype.',
        ],
        'boundary' => 'Sample data only. No laboratory testing, quality release enforcement or live expiry alerts.',
        'related'  => ['wm', 'mm'],
    ],

    'transfer' => [
        'key'      => 'transfer',
        'code'     => 'WM',
        'title'    => 'Branch Transfer Monitoring',
        'tagline'  => 'Interbranch stock transfers awaiting confirmation',
        'status'   => 'prototype',
        'purpose'  => 'Replace printed transfer forms with a visible list of transfers between branches, including those awaiting confirmation, without changing live stock quantities.',
        'users'    => ['Warehouse personnel', 'Quality inspectors (read only)'],
        'planned'  => [
            'View transfers by origin, destination and status.',
            'Filter transfers awaiting confirmation.',
            'Simulate a confirmation step in the prototype.',
            'Explain that confirmed transfers would update stock in a later phase.',
        ],
        'boundary' => 'Sample data only. No live stock mutation, printed form replacement or receiving adjustment.',
        'related'  => ['wm', 'qm'],
    ],
];
