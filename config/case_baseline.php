<?php

/**
 * AgriSphere Connect - case study baseline figures.
 *
 * Values are copied from Case Scenario 3. They are reported company data
 * for the case analysis, NOT live statistics from this system. The
 * dashboard displays them separately from database values.
 */

declare(strict_types=1);

return [
    'source'     => 'Case Scenario 3 - Supporting operational records',
    'note'       => 'Reported during the previous planting season. These are case-study figures, not data produced by this system.',
    'indicators' => [
        ['label' => 'Monthly customer orders during peak season', 'value' => 780],
        ['label' => 'Orders pending fulfillment',                 'value' => 96],
        ['label' => 'Urgent procurement requests',                'value' => 42],
        ['label' => 'Branch inventory transfers awaiting confirmation', 'value' => 35],
        ['label' => 'Agricultural product batches nearing expiration',  'value' => 29],
        ['label' => 'Equipment maintenance activities overdue',   'value' => 18],
        ['label' => 'Customer equipment repair requests',         'value' => 124],
        ['label' => 'Unresolved equipment repair requests',       'value' => 47],
        ['label' => 'Conflicting field technician schedules',     'value' => 21],
        ['label' => 'Product quality complaints',                 'value' => 32],
    ],
];
