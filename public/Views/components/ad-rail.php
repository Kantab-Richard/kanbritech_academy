<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/app.php';
$showAds = kb_should_show_ads();
$adClientId = trim((string) kb_app_env('AD_CLIENT_ID', ''));
$adSidebarSlotId = trim((string) kb_app_env('AD_SIDEBAR_SLOT_ID', ''));
$adScriptEnabled = $showAds && preg_match('/^ca-pub-[0-9]+$/i', $adClientId) === 1 && $adSidebarSlotId !== '';
?>
<aside class="kb-course-rail" aria-label="Advertisement">
    <div class="kb-course-rail-inner">
        <div class="kb-course-ad-shell">
            <div class="kb-course-ad-slot-wrapper">
                <?php if ($adScriptEnabled): ?>
                    <ins class="adsbygoogle"
                         style="display:block"
                         data-ad-client="<?= htmlspecialchars($adClientId, ENT_QUOTES, 'UTF-8'); ?>"
                         data-ad-slot="<?= htmlspecialchars($adSidebarSlotId, ENT_QUOTES, 'UTF-8'); ?>"
                         data-ad-format="auto"
                         data-full-width-responsive="true"></ins>
                    <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
                <?php else: ?>
                    <div class="kb-course-ad-placeholder" aria-hidden="true"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</aside>
