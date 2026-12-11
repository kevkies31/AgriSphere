<?php

/**
 * AgriSphere Connect - sidebar navigation.
 *
 * Renders every proposed feature. An entry becomes a link only when its
 * page file exists, so no dead button is shown. Prototype screens carry a
 * visible label.
 */

declare(strict_types=1);

$currentUser = $currentUser ?? null;
$navigation  = require __DIR__ . '/../config/navigation.php';
$publicRoot  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
$currentRole = is_array($currentUser) ? ($currentUser['role_name'] ?? null) : null;
$appName     = (string) app_config()['app']['name'];
?>
<aside class="app-sidebar" id="app-sidebar">
    <div class="sidebar-brand">
        <span class="brand-mark">AC</span>
        <span class="brand-text">
            <strong>AgriSphere</strong>
            <small>Connect</small>
        </span>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
        <p class="sidebar-label">Workspace</p>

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

            $classes = ['nav-item'];
            if ($isNavActive) {
                $classes[] = 'is-active';
            }
            if ($isPlanned) {
                $classes[] = 'is-planned';
            }
            if (!empty($item['parent'])) {
                $classes[] = 'nav-item-sub';
            }
        ?>
            <?php if ($isPlanned): ?>
                <span class="<?= e(implode(' ', $classes)) ?>" aria-disabled="true">
                    <span class="nav-text"><?= e($item['label']) ?></span>
                    <span class="nav-tag">Planned</span>
                </span>
            <?php else: ?>
                <a class="<?= e(implode(' ', $classes)) ?>"
                   href="<?= e(app_url($item['url'])) ?>"
                   <?= $isNavActive ? 'aria-current="page"' : '' ?>>
                    <span class="nav-text"><?= e($item['label']) ?></span>
                    <?php if ($isPrototype): ?>
                        <span class="nav-tag nav-tag-prototype">Prototype</span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-account">
        <?php if (is_array($currentUser)): ?>
            <p class="sidebar-account-name"><?= e($currentUser['full_name'] ?? '') ?></p>
            <p class="sidebar-account-role"><?= e($currentUser['role_name'] ?? '') ?></p>
            <form method="post" action="<?= e(app_url('logout.php')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sidebar">Sign out</button>
            </form>
        <?php else: ?>
            <p class="sidebar-account-role">Not signed in</p>
        <?php endif; ?>
    </div>

    <div class="sidebar-footer">
        <p class="sidebar-note">Academic demonstration system</p>
        <p class="sidebar-version"><?= e($appName) ?></p>
    </div>
</aside>
