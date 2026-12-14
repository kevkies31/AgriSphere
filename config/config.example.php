<?php

/**
 * AgriSphere Connect - configuration example.
 *
 * Copy this file to config.local.php and adjust the values for your
 * machine. config.local.php is the file the application actually reads.
 *
 * Local development defaults below match a stock XAMPP installation.
 * Never reuse these values on a public server.
 */

declare(strict_types=1);

return [
    'app' => [
        'name'         => 'AgriSphere Connect',
        'base_url'     => '/AgriSphere/public',
        'timezone'     => 'Asia/Manila',
        'debug'        => false,
        'session_name' => 'agrisphere_session',

        // Local forgot-password flow. No email is sent. When this is true,
        // the generated reset URL is displayed on the request page for
        // development and testing. Set it to true only on a local machine
        // and keep it false for any shared or production deployment so
        // reset tokens are never shown.
        'password_reset_display_link' => false,
        'password_reset_ttl_minutes'  => 30,
    ],

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'database' => 'agrisphere_connect',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],
];
