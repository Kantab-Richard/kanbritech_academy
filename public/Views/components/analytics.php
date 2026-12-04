<?php
declare(strict_types=1);

$analyticsId = trim((string) kb_app_env('GA_MEASUREMENT_ID', ''));
$adsEnabled = function_exists('kb_should_show_ads')
    ? kb_should_show_ads()
    : filter_var((string) kb_app_env('ADS_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN);
$adClientId = trim((string) kb_app_env('AD_CLIENT_ID', ''));
$validAnalyticsId = preg_match('/^G-[A-Z0-9]+$/i', $analyticsId) === 1;
$validAdClientId = preg_match('/^ca-pub-[0-9]+$/i', $adClientId) === 1;
?>
<?php if ($adsEnabled && $validAdClientId): ?>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?= rawurlencode($adClientId); ?>" crossorigin="anonymous"></script>
<?php endif; ?>
<?php if ($validAnalyticsId): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= rawurlencode($analyticsId); ?>"></script>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
gtag('config', <?= json_encode($analyticsId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
</script>
<?php endif; ?>
