<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/learning-library.php';
require_once __DIR__ . '/includes/library-engagement.php';

$slug = $_GET['slug'] ?? '';
$resource = is_string($slug) ? kb_library_resource($slug) : null;
if (!$resource) { http_response_code(404); $resource = null; }
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$title = $resource['title'] ?? 'Resource not found';
$description = $resource['description'] ?? 'The requested learning resource could not be found.';
$extension = $resource ? strtolower(pathinfo((string) $resource['original_name'], PATHINFO_EXTENSION)) : '';
$isAudio = in_array($extension, ['mp3', 'm4a', 'ogg', 'wav'], true);
$canPreview = $extension === 'pdf';
$embedMode = isset($_GET['embed']) && $_GET['embed'] === '1';
$contents = is_array($resource['contents'] ?? null) ? $resource['contents'] : [];
$stats = ['views' => 0, 'helpful' => 0, 'not_helpful' => 0];
$currentVote = null;
$feedbackCsrf = '';
if ($resource && $canPreview && !$embedMode) {
    try {
        kb_start_session();
        $feedbackCsrf = kb_csrf_token();
        $visitorKey = kb_library_engagement_visitor_key();
        $stats = kb_library_engagement_record($resource['slug'], $visitorKey, 'view');
        $currentVote = kb_library_engagement_current_vote($resource['slug'], $visitorKey);
    } catch (Throwable $error) {
        error_log('Unable to load library metrics: ' . $error->getMessage());
    }
}
$related = [];
if ($resource) {
    foreach (kb_library_resources() as $candidate) {
        if ($candidate['slug'] === $resource['slug']) continue;
        $sameSubject = trim((string) ($resource['subject'] ?? '')) !== '' && strcasecmp(trim((string) ($candidate['subject'] ?? '')), trim((string) $resource['subject'])) === 0;
        $sharedTags = array_intersect(array_map('strtolower', $resource['tags'] ?? []), array_map('strtolower', $candidate['tags'] ?? []));
        if ($sameSubject || $sharedTags) $related[] = $candidate;
        if (count($related) >= 6) break;
    }
}
$canonical = $resource ? kb_app_url('/resource?slug=' . rawurlencode($resource['slug'])) : kb_app_url('/resource');
$seo = ['title' => $title . ' | Kanbritech Academy', 'description' => $description ?: 'Learning resource from Kanbritech Academy.', 'canonical' => $canonical, 'indexable' => $resource !== null];
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title><?= $escape($seo['title']); ?></title>
    <?php kb_seo_head($seo); ?>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>">
    <link rel="stylesheet" href="/assets/css/tailwind.css"><link rel="stylesheet" href="/assets/css/info-pages.css"><link rel="stylesheet" href="/assets/css/learning-library.css"><link rel="stylesheet" href="/assets/css/library-thumbnails.css"><link rel="stylesheet" href="/assets/css/resource-reader.css"><link rel="stylesheet" href="/assets/css/resource-reader-layout.css"><link rel="stylesheet" href="/assets/css/academy-footer.css">
    <script type="module" src="/assets/js/library-thumbnails.js"></script>
    <?php if ($canPreview): ?><script type="module" src="/assets/js/resource-reader.js"></script><?php endif; ?>
    <?php if (!$embedMode): ?><script src="/assets/js/navigation.js" defer></script><?php endif; ?>
</head>
<body class="resource-page-body<?= $embedMode ? ' resource-embed-mode' : ''; ?>">
<?php if (!$embedMode) require __DIR__ . '/Views/components/navbar.php'; ?>
<main class="info-page resource-page" id="page-top">
<?php if ($resource): ?>
    <a class="resource-back" href="/<?= $escape($resource['category']); ?>">&larr; Back to <?= $escape(kb_library_categories()[$resource['category']]['label']); ?></a>
    <?php $fileUrl = '/resource-file?slug=' . rawurlencode($resource['slug']); ?>
    <?php if ($canPreview): ?>
    <?php $addedAt = strtotime((string) ($resource['created_at'] ?? '')); ?>
    <header class="resource-overview">
        <div><p class="info-eyebrow"><?= $escape(kb_library_categories()[$resource['category']]['label']); ?></p><h1><?= $escape($resource['title']); ?></h1>
            <?php if ($description !== ''): ?><p class="info-lead"><?= $escape(mb_strimwidth($description, 0, 140, '…')); ?></p><?php if (mb_strlen($description) > 140): ?><details class="resource-description-full"><summary>Read full description</summary><p><?= $escape($description); ?></p></details><?php endif; ?><?php endif; ?>
            <p class="resource-meta"><?= $escape(implode(' · ', array_filter([!empty($resource['author']) ? 'Source: ' . $resource['author'] : '', $resource['subject'] ?? '', 'PDF', $addedAt ? 'Added ' . date('M j, Y', $addedAt) : '']))); ?></p>
            <?php if (!empty($resource['tags'])): ?><p class="library-resource-tags"><?= $escape(implode(' · ', $resource['tags'])); ?></p><?php endif; ?>
        </div>
    </header>
    <div class="resource-action-bar" id="resource-actions" data-feedback-api="/api/library-feedback.php" data-resource-slug="<?= $escape($resource['slug']); ?>" data-csrf="<?= $escape($feedbackCsrf); ?>" data-embed-url="<?= $escape(kb_app_url('/resource?slug=' . rawurlencode($resource['slug']) . '&embed=1')); ?>" data-helpful="<?= $stats['helpful']; ?>" data-not-helpful="<?= $stats['not_helpful']; ?>">
        <?php $ratingTotal = $stats['helpful'] + $stats['not_helpful']; $ratingPercent = $ratingTotal ? (int) round($stats['helpful'] * 100 / $ratingTotal) : 0; ?>
        <p class="resource-rating-summary"><strong data-rating-percent><?= $ratingPercent; ?>%</strong> found this useful (<span data-rating-total><?= $ratingTotal; ?></span> ratings) <span aria-hidden="true">·</span> <strong data-view-total><?= number_format($stats['views']); ?></strong> views</p>
        <div class="resource-action-buttons"><button type="button" data-vote="helpful" aria-label="Mark this document helpful" aria-pressed="<?= $currentVote === 'helpful' ? 'true' : 'false'; ?>">&#128077; <span data-helpful-count><?= $stats['helpful']; ?></span></button><button type="button" data-vote="not_helpful" aria-label="Mark this document not helpful" aria-pressed="<?= $currentVote === 'not_helpful' ? 'true' : 'false'; ?>">&#128078; <span data-not-helpful-count><?= $stats['not_helpful']; ?></span></button><button type="button" data-resource-print>Print</button><button type="button" data-resource-embed>Embed</button><button type="button" data-resource-report>Report</button></div>
    </div>
    <section class="resource-reader" id="resource-reader" data-file-url="<?= $escape($fileUrl); ?>" data-page-count="<?= (int) ($resource['page_count'] ?? 0); ?>" aria-label="PDF reader">
        <div class="resource-reader-actions" aria-label="Document actions">
            <details class="resource-download-menu"><summary>Download</summary><div><a href="<?= $escape($fileUrl); ?>" download>PDF file</a><a href="<?= $escape($fileUrl); ?>" target="_blank" rel="noopener">Open PDF in a new tab</a></div></details>
            <button class="resource-save" type="button" data-save-resource aria-pressed="false">Save</button>
            <button class="resource-share" type="button" data-share-resource data-share-url="<?= $escape(kb_app_url('/resource?slug=' . rawurlencode($resource['slug']))); ?>">Share</button>
            <button class="resource-reader-fullscreen" type="button" data-reader-fullscreen aria-label="Enter full screen" title="Full screen">&#9974;</button>
        </div>
        <aside class="resource-reader-sidebar" aria-label="PDF controls">
            <button type="button" data-page-step="-1" aria-label="Previous page" title="Previous page">&#8593;</button>
            <label><span class="sr-only">Current page</span><input type="number" min="1" value="1" data-current-page></label>
            <span class="resource-page-total">of <span data-total-pages><?= (int) ($resource['page_count'] ?? 0) ?: '?'; ?></span></span>
            <button type="button" data-page-step="1" aria-label="Next page" title="Next page">&#8595;</button>
            <div class="resource-zoom-controls"><button type="button" data-zoom-step="-10" aria-label="Zoom out" title="Zoom out">&minus;</button><span data-zoom-value>100%</span><button type="button" data-zoom-step="10" aria-label="Zoom in" title="Zoom in">+</button></div>
        </aside>
        <div class="resource-reader-main">
            <div class="resource-pdf-stage" data-pdf-stage aria-label="PDF page viewer">
                <p class="resource-pdf-status" data-pdf-status role="status">Loading document…</p>
                <div class="resource-pdf-pages" data-pdf-pages aria-label="PDF pages"></div>
            </div>
        </div>
        <aside class="resource-recommendations" aria-label="Related documents"><h2>You might also like</h2><?php if ($related): foreach ($related as $item): try { $relatedStats = kb_library_engagement_summary($item['slug']); } catch (Throwable) { $relatedStats = ['views' => 0, 'helpful' => 0, 'not_helpful' => 0]; } $relatedRatings = $relatedStats['helpful'] + $relatedStats['not_helpful']; ?>
            <a class="resource-recommendation" href="/resource?slug=<?= rawurlencode($item['slug']); ?>">
                <?php if (!empty($item['cover_file'])): ?><img src="/resource-cover?slug=<?= rawurlencode($item['slug']); ?>" alt="" loading="lazy"><?php elseif (strtolower(pathinfo((string) $item['original_name'], PATHINFO_EXTENSION)) === 'pdf'): ?><span class="resource-recommendation-placeholder resource-pdf-thumbnail" data-pdf-thumbnail data-pdf-url="/resource-file?slug=<?= rawurlencode($item['slug']); ?>" data-pdf-page="<?= max(1, (int) ($item['thumbnail_page'] ?? 1)); ?>" role="img" aria-label="PDF page <?= max(1, (int) ($item['thumbnail_page'] ?? 1)); ?> thumbnail">PDF</span><?php else: ?><span class="resource-recommendation-placeholder"><?= $escape(strtoupper(pathinfo((string) $item['original_name'], PATHINFO_EXTENSION))); ?></span><?php endif; ?>
                <span class="resource-recommendation-copy"><strong><?= $escape($item['title']); ?></strong><small><?= $relatedRatings ? (int) round($relatedStats['helpful'] * 100 / $relatedRatings) . '% helpful (' . $relatedRatings . ')' : 'No ratings yet'; ?></small></span>
            </a>
        <?php endforeach; else: ?><p class="resource-recommendations-empty">Related resources will appear here as more materials are published for this subject.</p><?php endif; ?></aside>
    </section>
    <dialog class="resource-dialog resource-share-dialog" data-share-dialog><form method="dialog"><button class="resource-dialog-close" type="button" data-close-share aria-label="Close">&times;</button><h2>Share this resource</h2><p>Copy this link or open it to share the resource.</p><label class="resource-share-link-label">Share link<span class="resource-share-link-row"><input type="url" readonly data-share-link value="<?= $escape(kb_app_url('/resource?slug=' . rawurlencode($resource['slug']))); ?>"><button type="button" data-copy-resource-link>Copy link</button></span></label><div class="resource-share-dialog-actions"><a href="<?= $escape(kb_app_url('/resource?slug=' . rawurlencode($resource['slug']))); ?>" target="_blank" rel="noopener" data-open-share-link>Open link</a><button type="button" data-native-share>Share using your device</button></div><p data-share-status role="status" aria-live="polite"></p></form></dialog>
    <dialog class="resource-dialog" data-embed-dialog><form method="dialog"><button class="resource-dialog-close" aria-label="Close">&times;</button><h2>Embed this document</h2><p>Copy this code to display the reader on another site.</p><textarea readonly data-embed-code rows="4"></textarea><button type="button" data-copy-embed>Copy embed code</button></form></dialog>
    <dialog class="resource-dialog" data-report-dialog><form data-report-form><button class="resource-dialog-close" type="button" data-close-report aria-label="Close">&times;</button><h2>Report this document</h2><label>Reason<select name="reason" required><option value="">Choose a reason</option><option value="incorrect">Incorrect information</option><option value="copyright">Copyright concern</option><option value="inappropriate">Inappropriate content</option><option value="broken">File or reader problem</option><option value="other">Other</option></select></label><label>Details<textarea name="message" maxlength="1000" rows="4" placeholder="Optional details"></textarea></label><p data-report-status role="status"></p><button type="submit">Send report</button></form></dialog>
    <?php elseif ($isAudio): ?><audio class="resource-audio" controls preload="metadata"><source src="<?= $escape($fileUrl); ?>" type="<?= $escape(['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav'][$extension]); ?>">Your browser does not support audio playback.</audio><p><a class="resource-download" href="<?= $escape($fileUrl); ?>" download>Download audio</a></p>
    <?php else: ?><?php if (!empty($resource['cover_file'])): ?><img class="resource-cover" src="/resource-cover?slug=<?= rawurlencode($resource['slug']); ?>" alt="" loading="lazy"><?php endif; ?><p class="resource-download-note">This format can be downloaded. Upload a PDF reading copy to display it in the in-page reader.</p><p><a class="resource-download" href="<?= $escape($fileUrl); ?>" download>Download <?= $escape($resource['original_name']); ?></a></p><?php endif; ?>
<?php else: ?>
    <p class="info-eyebrow">KANBRITECH ACADEMY LIBRARY</p><h1>Resource not found</h1><p class="info-lead">This resource may have been removed or is not published.</p><p><a href="/documents">Browse the library</a></p>
<?php endif; ?>
</main>
<?php if (!$embedMode) require __DIR__ . '/Views/components/academy-footer.php'; ?>
</body>
</html>
