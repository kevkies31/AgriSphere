<?php

/**
 * AgriSphere Connect - shared module landing view.
 *
 * Expects $module (definition array) and $currentUser before inclusion.
 * Renders layout plus purpose, users, planned functionality and boundary.
 */

declare(strict_types=1);

if (!isset($module) || !is_array($module)) {
    throw new RuntimeException('Module definition missing.');
}

$statusLabel = $module['status'] === 'prototype' ? 'Interactive Prototype' : 'Planned';

$navigation = require __DIR__ . '/../config/navigation.php';
$publicRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';

$pageTitle    = $module['title'];
$pageSubtitle = $module['tagline'];
$activeKey    = $module['key'];
$moduleCode   = $module['code'];
$pageStatus   = $module['status'] === 'prototype' ? 'prototype' : '';

require __DIR__ . '/layout_header.php';
?>

<div class="module-head">
    <div>
        <span class="badge <?= $module['status'] === 'prototype' ? 'badge-prototype' : 'badge-neutral' ?>">
            <?= e($statusLabel) ?>
        </span>
        <span class="badge badge-neutral"><?= e($module['code']) ?></span>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Purpose</h2>
    </div>
    <div class="card-body">
        <p><?= e($module['purpose']) ?></p>
        <p class="text-small text-muted">
            This page describes the approved scope. Business records are not created here yet.
        </p>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Intended users</h2>
    </div>
    <div class="card-body">
        <ul class="tag-list">
            <?php foreach ($module['users'] as $userGroup): ?>
                <li><?= e($userGroup) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Planned functionality</h2>
        <span class="badge <?= $module['status'] === 'prototype' ? 'badge-prototype' : 'badge-neutral' ?>">
            <?= e($statusLabel) ?>
        </span>
    </div>
    <div class="card-body">
        <ol class="planned-list">
            <?php foreach ($module['planned'] as $feature): ?>
                <li>
                    <span><?= e($feature) ?></span>
                    <span class="badge badge-neutral">Planned</span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Implementation boundary</h2>
    </div>
    <div class="card-body">
        <p class="text-muted"><?= e($module['boundary']) ?></p>
    </div>
</section>

<?php if (!empty($module['related'])): ?>
    <section class="card">
        <div class="card-header">
            <h2>Related modules</h2>
        </div>
        <div class="card-body">
            <ul class="module-list">
                <?php foreach ($module['related'] as $relatedKey):
                    $relatedEntry = null;

                    foreach ($navigation as $navItem) {
                        if ($navItem['key'] === $relatedKey) {
                            $relatedEntry = $navItem;
                            break;
                        }
                    }

                    if ($relatedEntry === null) {
                        continue;
                    }

                    $target = $publicRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relatedEntry['url']);
                ?>
                    <li>
                        <?php if (is_file($target)): ?>
                            <a href="<?= e(app_url($relatedEntry['url'])) ?>"><?= e($relatedEntry['label']) ?></a>
                        <?php else: ?>
                            <span class="text-muted"><?= e($relatedEntry['label']) ?></span>
                        <?php endif; ?>
                        <span class="badge badge-neutral"><?= e($relatedEntry['code']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/layout_footer.php'; ?>
