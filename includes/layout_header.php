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
    <link rel="stylesheet" href="<?= e(asset_url('vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset_url('css/app.css')) ?>">
</head>
<body class="bg-light">
<a class="skip-link" href="#main-content">Skip to content</a>

<!-- Desktop Fixed Sidebar: Position OUTSIDE main flex container to avoid double offset -->
<?php require __DIR__ . '/layout_sidebar.php'; ?>

<!-- Main Layout Container (navbar + content) - NO flex parent for sidebar -->
<div style="min-height: 100vh; display: flex; flex-direction: column;" id="app-main-layout">
    <!-- Top Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom sticky-top" style="z-index: 1020;">
        <div class="container-fluid px-3 px-md-4">
            <!-- Mobile Hamburger Toggle -->
            <button class="navbar-toggler d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#app-sidebar-offcanvas"
                    aria-controls="app-sidebar-offcanvas" aria-expanded="false" aria-label="Open navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <!-- Page Title -->
            <div class="flex-grow-1 ms-2 ms-lg-0">
                <div class="d-flex align-items-center gap-2">
                    <?php if ($moduleCode !== ''): ?>
                        <span class="badge bg-secondary"><?= e($moduleCode) ?></span>
                    <?php endif; ?>
                    <div>
                        <h1 class="mb-0" style="font-size: 1.5rem;"><?= e($pageTitle) ?></h1>
                        <?php if ($pageSubtitle !== ''): ?>
                            <p class="mb-0 text-muted" style="font-size: 0.9rem;"><?= e($pageSubtitle) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- User Info (top right) -->
            <div class="text-end d-none d-sm-block">
                <?php if (is_array($currentUser)): ?>
                    <div class="small"><?= e($currentUser['full_name'] ?? '') ?></div>
                    <div class="text-muted" style="font-size: 0.85rem;"><?= e($currentUser['role_name'] ?? '') ?></div>
                <?php else: ?>
                    <div class="text-muted">Not signed in</div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Content (scrollable, flex-grow) -->
    <main class="flex-grow-1 p-3 p-md-4 overflow-auto" id="main-content">
        <?php if ($pageStatus === 'prototype'): ?>
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <strong>Interactive prototype.</strong>
                Figures and records on this screen are fictional sample data.
                Changes are not saved to the database.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php foreach (take_flashes() as $flashMessage): ?>
            <div class="alert alert-<?= e($flashMessage['type'] === 'error' ? 'danger' : $flashMessage['type']) ?> alert-dismissible fade show" role="alert">
                <?= e($flashMessage['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
