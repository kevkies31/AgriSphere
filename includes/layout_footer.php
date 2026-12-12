<?php

/**
 * AgriSphere Connect - page footer and shell closing.
 */

declare(strict_types=1);
?>
    </main>

    <footer class="mt-5 py-3 border-top bg-light text-center text-muted small">
        <p class="mb-0">
            <?= e((string) app_config()['app']['name']) ?> &mdash;
            academic prototype for AgriSphere Agricultural Equipment and Farm Supply Corporation.
            All demonstration records are fictional.
        </p>
    </footer>
</div>

<script src="<?= e(asset_url('vendor/bootstrap/bootstrap.bundle.min.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/alerts.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/modals.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/stock-check.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/inventory-guard.js')) ?>" defer></script>
<script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</body>
</html>
