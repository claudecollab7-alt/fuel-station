<?php
/** Shared footer. The global modal is included once by the topbar. */
declare(strict_types=1);
require_once __DIR__ . '/web-config.php';
?>
<footer class="app-footer">
    <div class="app-footer-copy">
        &copy; <?= date('Y'); ?> <?= web_h(app_name()); ?>. All rights reserved.
    </div>
    <div class="app-footer-meta">Powered by Ecommer</div>
</footer>
<?php require_once __DIR__ . '/modal.php'; ?>
<script src="assets/js/validation.js" data-numeric-only></script>

<script>
/* Hide decorative images whose file is missing so no broken-image icon shows. */
(function () {
    'use strict';
    function hideIfBroken(img) {
        if (img && img.tagName === 'IMG' && (img.getAttribute('alt') || '') === '') {
            img.style.visibility = 'hidden';
        }
    }
    document.addEventListener('error', function (e) { hideIfBroken(e.target); }, true);
    document.querySelectorAll('img').forEach(function (img) {
        if (img.complete && img.naturalWidth === 0 && img.getAttribute('src')) { hideIfBroken(img); }
    });
})();
</script>
