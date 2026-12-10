<?php

/**
 * AgriSphere Connect - module access helpers.
 *
 * Route protection for module landing pages. Role lists are read from
 * config/navigation.php so the sidebar and the server guard cannot drift.
 */

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

/**
 * Return one module definition from config/modules.php.
 *
 * @return array<string, mixed>
 */
function module_definition(string $key): array
{
    static $definitions = null;

    if ($definitions === null) {
        $definitions = require __DIR__ . '/../config/modules.php';
    }

    if (!isset($definitions[$key])) {
        throw new RuntimeException('Unknown module: ' . $key);
    }

    return $definitions[$key];
}

/**
 * Return the navigation entry for a module key.
 *
 * @return array<string, mixed>
 */
function navigation_entry(string $key): array
{
    static $navigation = null;

    if ($navigation === null) {
        $navigation = require __DIR__ . '/../config/navigation.php';
    }

    foreach ($navigation as $item) {
        if ($item['key'] === $key) {
            return $item;
        }
    }

    throw new RuntimeException('Unknown navigation entry: ' . $key);
}

/**
 * Guard a module page with the roles declared for its navigation entry.
 *
 * @return array{id: int, username: string, full_name: string, is_active: int, role_name: string}
 */
function require_module(string $key): array
{
    $entry = navigation_entry($key);
    $roles = $entry['roles'];

    if ($roles === null || $roles === []) {
        return require_login();
    }

    return require_role($roles);
}
