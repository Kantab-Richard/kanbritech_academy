<?php
declare(strict_types=1);
require __DIR__ . '/includes/app.php';
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$courses = array_values(array_filter(kb_file_courses(), static fn (array $course): bool => (int) $course['is_active'] === 1));
$items = [];
foreach ($courses as $position => $course) $items[] = ['@type' => 'ListItem', 'position' => $position + 1, 'item' => ['@type' => 'Course', 'name' => $course['title'], 'description' => $course['description'], 'url' => kb_seo_course_url($course, kb_file_course_outline_payload($course)), 'provider' => ['@type' => 'Organization', 'name' => 'Kanbritech Academy', 'sameAs' => kb_app_url('/')]]];
$seo = ['title' => 'Courses and Lesson Directory | Kanbritech Academy', 'description' => 'Browse published Kanbritech Academy coding courses and find lessons by topic, including HTML, CSS, JavaScript, Python, PHP and databases.', 'canonical' => kb_app_url('/site-map'), 'schema' => ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $items]];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script><title><?= $escape($seo['title']); ?></title><?php kb_seo_head($seo); ?>
<?php require __DIR__ . '/Views/components/analytics.php'; ?>
<style>
*{box-sizing:border-box}body{margin:0;background:#f8fafb;color:#202a30;font-family:system-ui,sans-serif;line-height:1.6}a{color:#056d63;text-underline-offset:3px}a:hover{color:#a12455}a:focus-visible{outline:2px solid #a12455;outline-offset:4px}header,main,footer{max-width:1100px;margin:auto;padding:24px}header{display:flex;align-items:center;justify-content:space-between;gap:20px;border-bottom:1px solid #dce2e8}header>a{display:flex;align-items:center;gap:12px;color:#202a30;font-weight:700;text-decoration:none}header img{width:40px;height:40px}h1{font-size:30px;margin:16px 0}h2{font-size:23px;margin:0 0 6px}h3{font-size:17px;margin:0 0 8px}p{max-width:760px}section{padding:28px 0;border-bottom:1px solid #dce2e8}.jump-links{display:flex;flex-wrap:wrap;gap:12px 22px;padding:20px 0}.sections{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:24px;margin-top:22px}.sections ul{padding-left:20px;margin:0}.sections li{margin:7px 0;overflow-wrap:anywhere}.sections ul ul{margin-left:8px}.access{color:#66747d;font-size:14px}footer{font-size:14px}@media(max-width:700px){.sections{grid-template-columns:minmax(0,1fr)}header,main,footer{padding:18px}header{align-items:flex-start}h1{font-size:26px}}
</style><style>
html{color-scheme:light;--map-bg:#eef4fb;--map-surface:#fff;--map-text:#13233d;--map-muted:#5e7291;--map-line:#d6e1ee;--map-link:#1d4ed8}
html.dark{color-scheme:dark;--map-bg:#050b14;--map-surface:#091527;--map-text:#eef4ff;--map-muted:#a9bad7;--map-line:rgba(255,255,255,.12);--map-link:#5dc7ff}
body{background:var(--map-bg);color:var(--map-text)}a{color:var(--map-link)}a:hover{color:#d4af37}header,section{border-color:var(--map-line)}header>a{color:var(--map-text)}.access{color:var(--map-muted)}
.map-theme-toggle{padding:9px 13px;border:1px solid var(--map-line);border-radius:999px;background:var(--map-surface);color:var(--map-text);font:inherit;cursor:pointer}.map-theme-toggle:focus-visible{outline:3px solid #5dc7ff;outline-offset:3px}
</style></head><body><header><a href="/"><img src="<?= $escape(kb_brand_icon_url()); ?>" alt="">Kanbritech Academy</a><div><button class="map-theme-toggle" type="button" data-theme-toggle aria-label="Toggle light and dark theme">◐ Theme</button> <a href="/login">Sign in</a></div></header>
<main><h1>Academy Learning Directory</h1><nav class="jump-links" aria-label="Learning areas"><a href="/coding">Coding</a><a href="/tutorials">School Syllabuses</a><a href="/past-questions">Past Questions</a><a href="/tuition">Tuition</a></nav><p>Explore coding courses and go directly to the topic you want to study.</p><nav class="jump-links" aria-label="Courses"><?php foreach ($courses as $course): ?><a href="#<?= $escape($course['slug']); ?>"><?= $escape($course['title']); ?></a><?php endforeach; ?></nav>
<?php
$renderTopics = function (array $topics, array $course) use (&$renderTopics, $escape): void {
    echo '<ul>';
    foreach ($topics as $topic) {
        echo '<li><a href="' . $escape(kb_app_url('/course?course=' . rawurlencode($course['slug']) . '&topic=' . rawurlencode($topic['slug']))) . '">' . $escape($topic['title']) . '</a>';
        if (!empty($topic['children'])) $renderTopics($topic['children'], $course);
        echo '</li>';
    }
    echo '</ul>';
};
foreach ($courses as $course): $sections = kb_file_course_outline_payload($course); ?>
<section id="<?= $escape($course['slug']); ?>"><h2><a href="<?= $escape(kb_seo_course_url($course, $sections)); ?>"><?= $escape($course['title']); ?></a></h2><p><?= $escape($course['description']); ?></p><p class="access"><?= kb_course_paid($course) ? 'Paid course - ' . $escape($course['currency'] . ' ' . $course['price']) . '. Enrollment required.' : 'Free course'; ?> &middot; <?= $escape($course['difficulty']); ?></p>
<?php if (!kb_course_paid($course)): ?><div class="sections"><?php foreach ($sections as $section): ?><div><h3><?= $escape($section['title']); ?></h3><?php $renderTopics($section['topics'], $course); ?></div><?php endforeach; ?></div><?php endif; ?></section><?php endforeach; ?></main><footer><a href="/">Home</a> &middot; <a href="/sitemap.xml">XML Sitemap</a></footer><script src="/assets/js/navigation.js" defer></script></body></html>
