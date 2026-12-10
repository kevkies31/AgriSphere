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
