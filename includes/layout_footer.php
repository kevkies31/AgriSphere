<?php

/**
 * AgriSphere Connect - page footer and shell closing.
 */

declare(strict_types=1);
?>
        </main>

        <footer class="app-footer">
            <p>
                <?= e((string) app_config()['app']['name']) ?> &mdash;
                academic prototype for AgriSphere Agricultural Equipment and Farm Supply Corporation.
                All demonstration records are fictional.
            </p>
        </footer>
    </div>
</div>

<script src="<?= e(app_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
