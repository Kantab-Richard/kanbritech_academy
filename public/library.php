<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/learning-library.php';

$libraries = [
    'documents' => ['Documents', 'Study notes, guides and downloadable learning documents.'],
    'presentations' => ['Presentations', 'Slide decks and visual learning materials.'],
    'ebooks' => ['Ebooks', 'Digital books for learning, practice and revision.'],
    'audiobooks' => ['Audiobooks', 'Listen to narrated books and learning materials.'],
];
$path = trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: ''), '/');
$category = $libraries[$path] ?? null;
if (!$category) {
    http_response_code(404);
    $category = ['Learning Library', 'Browse documents, presentations, ebooks and audiobooks.'];
}
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$resourceLabel = ['documents' => 'document', 'presentations' => 'presentation', 'ebooks' => 'ebook', 'audiobooks' => 'audiobook'][$path] ?? 'resource';
$resources = isset($libraries[$path]) ? array_values(array_filter(kb_library_resources(), static fn (array $resource): bool => ($resource['category'] ?? '') === $path)) : [];
$resourceFilterOptions = [];
if ($resources) {
    foreach ($resources as $resource) {
        foreach (array_merge([(string) ($resource['subject'] ?? '')], is_array($resource['tags'] ?? null) ? $resource['tags'] : []) as $filter) {
            $filter = trim((string) $filter);
            if ($filter !== '') $resourceFilterOptions[strtolower($filter)] = $filter;
        }
    }
    natcasesort($resourceFilterOptions);
}
$seo = ['title' => $category[0] . ' | Kanbritech Academy', 'description' => $category[1], 'canonical' => kb_app_url($path !== '' ? '/' . $path : '/documents'), 'indexable' => isset($libraries[$path]) && $resources !== []];
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title><?= $escape($seo['title']); ?></title>
    <?php kb_seo_head($seo); ?>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>">
    <link rel="stylesheet" href="/assets/css/tailwind.css">
    <link rel="stylesheet" href="/assets/css/info-pages.css">
    <link rel="stylesheet" href="/assets/css/learning-library.css">
    <link rel="stylesheet" href="/assets/css/library-thumbnails.css">
    <link rel="stylesheet" href="/assets/css/academy-footer.css">
    <script type="module" src="/assets/js/library-thumbnails.js"></script>
</head>
<body class="library-page-body">
<?php require __DIR__ . '/Views/components/navbar.php'; ?>
<main class="info-page">
    <p class="info-eyebrow">KANBRITECH ACADEMY LIBRARY</p>
    <h1><?= $escape($category[0]); ?></h1>
    <p class="info-lead"><?= $escape($category[1]); ?></p>
    <?php if ($resources): ?>
    <section class="library-results<?= $path === 'ebooks' ? ' library-results-ebooks' : ''; ?>" aria-label="Available resources">
        <form class="library-search-filters" role="search" onsubmit="return false">
            <label class="library-search-label"><span>Search <?= $escape(strtolower($category[0])); ?></span><div class="library-search-control"><input type="search" data-library-search placeholder="Search by title, author, subject or tag" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="library-search-suggestions"><div class="library-search-suggestions" id="library-search-suggestions" role="listbox" hidden></div></div></label>
            <label><span>Subject or topic</span><select data-library-filter><option value="">All subjects and topics</option><?php foreach ($resourceFilterOptions as $filter): ?><option value="<?= $escape($filter); ?>"><?= $escape($filter); ?></option><?php endforeach; ?></select></label>
            <p class="library-search-count" data-library-count data-singular="<?= $escape($resourceLabel); ?>" data-plural="<?= $escape($category[0]); ?>" aria-live="polite"><?= count($resources); ?> <?= count($resources) === 1 ? $escape($resourceLabel) : $escape(strtolower($category[0])); ?></p>
        </form>
        <div class="library-resource-grid">
        <?php foreach ($resources as $resource): ?>
            <?php $resourceUrl = '/resource?slug=' . rawurlencode($resource['slug']); $searchText = implode(' ', array_filter([(string) ($resource['title'] ?? ''), (string) ($resource['description'] ?? ''), (string) ($resource['author'] ?? ''), (string) ($resource['subject'] ?? ''), (string) ($resource['original_name'] ?? ''), implode(' ', is_array($resource['tags'] ?? null) ? $resource['tags'] : [])])); $resourceFilters = array_merge([(string) ($resource['subject'] ?? '')], is_array($resource['tags'] ?? null) ? $resource['tags'] : []); ?>
            <article class="library-resource" data-library-item data-search="<?= $escape(strtolower($searchText)); ?>" data-filters="<?= $escape(strtolower(implode('|', $resourceFilters))); ?>">
                <?php if (!empty($resource['cover_file'])): ?><a class="library-resource-cover-link" href="<?= $escape($resourceUrl); ?>" aria-label="Open <?= $escape($resource['title']); ?>"><img class="library-resource-cover" src="/resource-cover?slug=<?= rawurlencode($resource['slug']); ?>" alt="" loading="lazy"></a><?php elseif (strtolower(pathinfo((string) $resource['original_name'], PATHINFO_EXTENSION)) === 'pdf'): ?><a class="library-resource-cover-link" href="<?= $escape($resourceUrl); ?>" aria-label="Open <?= $escape($resource['title']); ?>"><div class="library-resource-cover library-resource-pdf-cover" data-pdf-thumbnail data-pdf-url="/resource-file?slug=<?= rawurlencode($resource['slug']); ?>" data-pdf-page="<?= max(1, (int) ($resource['thumbnail_page'] ?? 1)); ?>" role="img" aria-label="PDF page <?= max(1, (int) ($resource['thumbnail_page'] ?? 1)); ?> thumbnail"><span>Loading PDF page…</span></div></a><?php endif; ?>
                <div class="library-resource-copy">
                    <p class="library-resource-type"><?= $escape(strtoupper(pathinfo((string) $resource['original_name'], PATHINFO_EXTENSION))); ?></p>
                    <div class="library-resource-heading">
                        <h2><a href="/resource?slug=<?= rawurlencode($resource['slug']); ?>"><?= $escape($resource['title']); ?></a></h2>
                        <?php if (!empty($resource['description'])): ?>
                            <?php $resourceDescription = trim((string) $resource['description']); ?>
                            <?php if (mb_strlen($resourceDescription) > 150): ?>
                                <details class="library-resource-description">
                                    <summary><span class="library-resource-description-preview"><?= $escape($resourceDescription); ?></span><span class="library-resource-description-more">Read more</span><span class="library-resource-description-less">Show less</span></summary>
                                    <p><?= $escape($resourceDescription); ?></p>
                                </details>
                            <?php else: ?><p class="library-resource-description"><?= $escape($resourceDescription); ?></p><?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <p class="library-resource-meta"><?= $escape(implode(' · ', array_filter([$resource['author'] ?? '', $resource['subject'] ?? '']))); ?></p>
                    <?php if (!empty($resource['tags'])): ?><p class="library-resource-tags"><?= $escape(implode(' · ', $resource['tags'])); ?></p><?php endif; ?>
                    <a class="library-resource-open" href="/resource?slug=<?= rawurlencode($resource['slug']); ?>">Open resource <span aria-hidden="true">&rarr;</span></a>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
        <p class="library-search-empty" data-library-empty hidden>No matching resources. Try another title, author, subject, or tag.</p>
    </section>
    <script src="/assets/js/library-search.js" defer></script>
    <?php else: ?>
    <section aria-live="polite">
        <h2>Resources coming soon</h2>
        <p>There are no published resources in this section yet. Choose another library section from the Ebook menu to explore its collection.</p>
    </section>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/Views/components/academy-footer.php'; ?>
<script src="/assets/js/navigation.js" defer></script>
</body>
</html>
