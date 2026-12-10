<?php

/**
 * AgriSphere Connect - page header and shell opening.
 *
 * Expected variables before including this file:
 *   $pageTitle    string  document title and heading
 *   $pageSubtitle string  optional supporting line
 *   $activeKey    string  navigation key to highlight
 *   $moduleCode   string  optional SAP module label, e.g. WM
 *   $pageStatus   string  optional: functional | prototype | planned
 *   $currentUser  array   optional: id, full_name, username, role_name
 */

declare(strict_types=1);

$pageTitle    = $pageTitle    ?? 'Dashboard';
$pageSubtitle = $pageSubtitle ?? '';
$activeKey    = $activeKey    ?? 'dashboard';
$moduleCode   = $moduleCode   ?? '';
$pageStatus   = $pageStatus   ?? '';
$currentUser  = $currentUser  ?? null;

$appName = (string) app_config()['app']['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(app_url('assets/css/app.css')) ?>">
</head>
<body class="app-body">
<a class="skip-link" href="#main-content">Skip to content</a>

<div class="app-layout">
    <?php require __DIR__ . '/layout_sidebar.php'; ?>

    <div class="sidebar-backdrop" data-sidebar-close hidden></div>

    <div class="app-shell">
        <header class="app-topbar">
            <button type="button" class="menu-toggle"
                    data-sidebar-toggle
                    aria-controls="app-sidebar"
                    aria-expanded="false"
                    aria-label="Open navigation">
                <span class="menu-toggle-icon" aria-hidden="true"></span>
                <span>Menu</span>
            </button>

            <div class="topbar-heading">
                <?php if ($moduleCode !== ''): ?>
                    <span class="module-chip"><?= e($moduleCode) ?></span>
                <?php endif; ?>
                <div>
                    <h1 class="page-title"><?= e($pageTitle) ?></h1>
                    <?php if ($pageSubtitle !== ''): ?>
                        <p class="page-subtitle"><?= e($pageSubtitle) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="topbar-user">
                <?php if (is_array($currentUser)): ?>
                    <span class="user-name"><?= e($currentUser['full_name'] ?? '') ?></span>
                    <span class="user-role"><?= e($currentUser['role_name'] ?? '') ?></span>
                <?php else: ?>
                    <span class="user-role">Not signed in</span>
                <?php endif; ?>
            </div>
        </header>

        <main class="app-content" id="main-content">
            <?php if ($pageStatus === 'prototype'): ?>
                <div class="notice notice-prototype" role="status">
                    <strong>Interactive prototype.</strong>
                    Figures and records on this screen are fictional sample data.
                    Changes are not saved to the database.
                </div>
            <?php endif; ?>

            <?php foreach (take_flashes() as $flashMessage): ?>
                <div class="notice notice-<?= e($flashMessage['type']) ?>" role="alert">
                    <?= e($flashMessage['message']) ?>
                </div>
            <?php endforeach; ?>
