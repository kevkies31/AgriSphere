<?php

/**
 * AgriSphere Connect - sidebar navigation.
 *
 * Desktop: Fixed left sidebar (280px, dark background, sticky navigation)
 * Mobile: Bootstrap 5 offcanvas drawer triggered by navbar toggler
 */

declare(strict_types=1);

$currentUser = $currentUser ?? null;
$navigation  = require __DIR__ . '/../config/navigation.php';
$publicRoot  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
$currentRole = is_array($currentUser) ? ($currentUser['role_name'] ?? null) : null;
$appName     = (string) app_config()['app']['name'];
?>

<!-- Desktop Fixed Sidebar (lg+: 280px fixed left, z-index above navbar) -->
<nav class="app-sidebar d-none d-lg-flex flex-column border-end text-white" style="width: 280px; min-height: 100vh; position: fixed; left: 0; top: 0; overflow-y: auto; z-index: 1035;">
    <!-- Brand -->
    <div class="p-3 border-bottom border-secondary">
        <div class="d-flex align-items-center gap-2">
            <span class="app-brand-mark d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; border-radius: 6px;">AC</span>
            <div style="min-width: 0;">
                <div style="font-weight: bold; font-size: 0.95rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">AgriSphere</div>
                <div style="font-size: 0.8rem; color: #adb5bd; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">Connect</div>
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <div class="flex-grow-1 p-3">
        <p class="text-secondary mb-3" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Workspace</p>

        <nav class="nav flex-column gap-1">
            <?php foreach ($navigation as $item):
                $allowed = $item['roles'] === null
                    || $currentRole === null
                    || in_array($currentRole, $item['roles'], true);

                if (!$allowed) {
                    continue;
                }

                $target        = $publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $item['url']);
                $pageExists    = is_file($target);
                $isNavActive   = (($activeKey ?? null) === $item['key']);
                $isPrototype   = ($item['status'] === 'prototype');
                $isPlanned     = (!$pageExists || $item['status'] === 'planned');
            ?>
                <?php if ($isPlanned): ?>
                    <span class="nav-link disabled text-secondary d-flex align-items-center justify-content-between" aria-disabled="true" style="cursor: not-allowed; opacity: 0.6;">
                        <span><?= e($item['label']) ?></span>
                        <span class="badge bg-secondary" style="font-size: 0.65rem;">Planned</span>
                    </span>
                <?php else: ?>
                    <a class="nav-link app-nav-link d-flex align-items-center justify-content-between <?= $isNavActive ? 'active' : 'text-white-50' ?>"
                       href="<?= e(app_url($item['url'])) ?>"
                       <?= $isNavActive ? 'aria-current="page"' : '' ?>>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($isPrototype): ?>
                            <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Prototype</span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>

    <!-- Account Section -->
    <div class="p-3 border-top border-secondary">
        <?php if (is_array($currentUser)): ?>
            <div class="mb-2">
                <div style="font-size: 0.9rem; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= e($currentUser['full_name'] ?? '') ?></div>
                <div class="text-secondary" style="font-size: 0.8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= e($currentUser['role_name'] ?? '') ?></div>
            </div>
            <form method="post" action="<?= e(app_url('logout.php')) ?>" class="mb-2">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-light w-100">Sign out</button>
            </form>
        <?php else: ?>
            <div class="text-secondary" style="font-size: 0.85rem;">Not signed in</div>
        <?php endif; ?>
        <p class="mb-0 text-secondary" style="font-size: 0.7rem; line-height: 1.3;">
            <?= e($appName) ?><br>Academic system
        </p>
    </div>
</nav>

<!-- Mobile/Tablet Offcanvas Sidebar -->
<div class="offcanvas offcanvas-start app-sidebar d-lg-none text-white" tabindex="-1" id="app-sidebar-offcanvas" aria-labelledby="app-sidebarLabel">
    <!-- Offcanvas Header -->
    <div class="offcanvas-header border-bottom border-secondary">
        <div id="app-sidebarLabel">
            <div style="font-weight: bold;">AgriSphere Connect</div>
            <div class="text-secondary" style="font-size: 0.85rem;">Navigation</div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>

    <!-- Offcanvas Body -->
    <div class="offcanvas-body p-0">
        <!-- Brand (mini) -->
        <div class="p-3 border-bottom border-secondary">
            <div class="d-flex align-items-center gap-2">
                <span class="app-brand-mark d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; border-radius: 4px; font-size: 0.9rem;">AC</span>
                <div>
                    <div style="font-weight: bold; font-size: 0.9rem;">AgriSphere</div>
                </div>
            </div>
        </div>

        <!-- Navigation Menu (Mobile) -->
        <nav class="nav flex-column p-3 gap-1">
            <p class="text-secondary mb-2" style="font-size: 0.75rem; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Workspace</p>

            <?php foreach ($navigation as $item):
                $allowed = $item['roles'] === null
                    || $currentRole === null
                    || in_array($currentRole, $item['roles'], true);

                if (!$allowed) {
                    continue;
                }

                $target        = $publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $item['url']);
                $pageExists    = is_file($target);
                $isNavActive   = (($activeKey ?? null) === $item['key']);
                $isPrototype   = ($item['status'] === 'prototype');
                $isPlanned     = (!$pageExists || $item['status'] === 'planned');
            ?>
                <?php if ($isPlanned): ?>
                    <span class="nav-link disabled text-secondary d-flex align-items-center justify-content-between" aria-disabled="true" style="cursor: not-allowed; opacity: 0.6;">
                        <span><?= e($item['label']) ?></span>
                        <span class="badge bg-secondary" style="font-size: 0.65rem;">Planned</span>
                    </span>
                <?php else: ?>
                    <a class="nav-link app-nav-link d-flex align-items-center justify-content-between <?= $isNavActive ? 'active' : 'text-white-50' ?>"
                       href="<?= e(app_url($item['url'])) ?>"
                       data-bs-dismiss="offcanvas"
                       <?= $isNavActive ? 'aria-current="page"' : '' ?>>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($isPrototype): ?>
                            <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Prototype</span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <hr class="border-secondary my-2">

        <!-- Account Section (Mobile) -->
        <div class="p-3">
            <?php if (is_array($currentUser)): ?>
                <div class="mb-3">
                    <div style="font-size: 0.9rem; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= e($currentUser['full_name'] ?? '') ?></div>
                    <div class="text-secondary" style="font-size: 0.8rem;"><?= e($currentUser['role_name'] ?? '') ?></div>
                </div>
                <form method="post" action="<?= e(app_url('logout.php')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light w-100">Sign out</button>
                </form>
            <?php else: ?>
                <div class="text-secondary" style="font-size: 0.85rem;">Not signed in</div>
            <?php endif; ?>
        </div>

        <div class="px-3 py-2 text-secondary text-center" style="font-size: 0.7rem; border-top: 1px solid rgba(255,255,255,0.1); margin-top: auto;">
            <p class="mb-0"><?= e($appName) ?></p>
            <p class="mb-0">Academic system</p>
        </div>
    </div>
</div>
