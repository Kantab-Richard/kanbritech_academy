<?php
declare(strict_types=1);
require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/education.php';
require_once __DIR__ . '/includes/exams.php';
require_once __DIR__ . '/includes/learning-library.php';

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$directoryItems = [];
$addItem = static function (string $title, string $url) use (&$directoryItems): void {
    $directoryItems[] = ['title' => $title, 'url' => $url];
};
$courses = array_values(array_filter(kb_file_courses(), static fn (array $course): bool => (int) $course['is_active'] === 1));
$courseOutlines = [];
foreach ($courses as $course) {
    $outline = kb_file_course_outline_payload($course);
    $filterTopics = static function (array $topics) use (&$filterTopics): array {
        $visible = [];
        foreach ($topics as $topic) {
            if (!is_array($topic) || (int) ($topic['is_active'] ?? 1) !== 1) continue;
            $children = $filterTopics(is_array($topic['children'] ?? null) ? $topic['children'] : []);
            $path = $topic['content_path'] ?? null;
            $hasContent = is_string($path) && is_file($path) && filesize($path) > 0;
            if (!$hasContent && !$children) continue;
            $topic['children'] = $children;
            $topic['_directory_has_content'] = $hasContent;
            $visible[] = $topic;
        }
        return $visible;
    };
    $visibleOutline = [];
    foreach ($outline as $section) {
        if ((int) ($section['is_active'] ?? 1) !== 1) continue;
        $section['topics'] = $filterTopics($section['topics'] ?? []);
        if ($section['topics']) $visibleOutline[] = $section;
    }
    $courseOutlines[$course['slug']] = $visibleOutline;
    $courseTopics = kb_course_flatten_topics($visibleOutline);
    $firstContentTopic = null;
    foreach ($courseTopics as $topic) {
        if (!empty($topic['_directory_has_content'])) { $firstContentTopic = $topic; break; }
    }
    $courseUrl = kb_course_paid($course)
        ? kb_seo_course_url($course, $outline)
        : ($firstContentTopic
            ? kb_app_url('/course?course=' . rawurlencode($course['slug']) . '&topic=' . rawurlencode($firstContentTopic['slug']))
            : kb_app_url('/course?course=' . rawurlencode($course['slug'])));
    $addItem($course['title'], $courseUrl);
    foreach ($courseTopics as $topic) {
        if (empty($topic['_directory_has_content'])) continue;
        $addItem($course['title'] . ': ' . $topic['title'], kb_app_url('/course?course=' . rawurlencode($course['slug']) . '&topic=' . rawurlencode($topic['slug'])));
    }
}

$schoolDirectory = [];
foreach (kb_school_groups() as $group) {
    foreach ($group['classes'] as $class) {
        $classSubjects = [];
        foreach (kb_school_subjects($class['slug']) as $subject) {
            $topics = kb_course_flatten_topics(kb_school_subject_outline($class['slug'], $subject['slug']));
            $lessons = [];
            foreach ($topics as $topic) {
                if (trim((string) ($topic['content'] ?? '')) === '') continue;
                $url = kb_app_url('/tutorials?' . http_build_query(['class' => $class['slug'], 'subject' => $subject['slug'], 'topic' => $topic['slug']]));
                $lessons[] = ['title' => $topic['title'], 'url' => $url];
                $addItem($class['title'] . ' ' . $subject['title'] . ': ' . $topic['title'], $url);
            }
            if ($lessons) {
                $classSubjects[] = ['title' => $subject['title'], 'lessons' => $lessons];
                $addItem($class['title'] . ' ' . $subject['title'] . ' syllabus', $lessons[0]['url']);
            }
        }
        if ($classSubjects) {
            $classUrl = kb_app_url('/tutorials?class=' . rawurlencode($class['slug']));
            $schoolDirectory[] = ['title' => $class['title'], 'url' => $classUrl, 'subjects' => $classSubjects];
            $addItem($class['title'] . ' school syllabus', $classUrl);
        }
    }
}

$examDirectory = [];
foreach (kb_exam_catalogue() as $exam) {
    $examRow = ['title' => $exam['title'], 'url' => kb_exam_url($exam['slug']), 'subjects' => []];
    $addItem($exam['title'] . ' past questions', $examRow['url']);
    foreach ($exam['subjects'] as $subject) {
        foreach ($subject['years'] as $year => $papers) {
            foreach ($papers as $version => $versionPapers) foreach ($versionPapers as $type => $_paper) {
                $url = kb_exam_url($exam['slug'], $subject['slug'], (string) $year, $type, $version);
                $title = $subject['title'] . ' ' . kb_exam_version_label($version, (string) $year) . ' ' . ucfirst($type);
                $examRow['subjects'][] = ['title' => $title, 'url' => $url];
                $addItem($exam['title'] . ' ' . $title . ' past questions', $url);
            }
        }
    }
    $examDirectory[] = $examRow;
}

$libraryLabels = ['documents' => 'Documents', 'presentations' => 'Presentations', 'ebooks' => 'Ebooks', 'audiobooks' => 'Audiobooks'];
$libraryDirectory = [];
foreach (kb_library_resources() as $resource) {
    try { kb_library_media_path($resource); } catch (Throwable) { continue; }
    $category = (string) ($resource['category'] ?? '');
    if (!isset($libraryLabels[$category])) continue;
    $url = kb_app_url('/resource?slug=' . rawurlencode($resource['slug']));
    $libraryDirectory[$category]['title'] = $libraryLabels[$category];
    $libraryDirectory[$category]['url'] = kb_app_url('/' . $category);
    $libraryDirectory[$category]['resources'][] = ['title' => $resource['title'], 'url' => $url];
    $addItem($resource['title'], $url);
}
foreach ($libraryDirectory as $section) $addItem($section['title'], $section['url']);

$listItems = [];
foreach ($directoryItems as $position => $item) {
    $listItems[] = ['@type' => 'ListItem', 'position' => $position + 1, 'name' => $item['title'], 'url' => $item['url']];
}
$seo = [
    'title' => 'Learning Directory | Kanbritech Academy',
    'description' => 'Find coding lessons, school syllabuses, BECE and WAEC past questions, and published learning resources at Kanbritech Academy.',
    'canonical' => kb_app_url('/site-map'),
    'schema' => ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Kanbritech Academy learning directory', 'itemListElement' => $listItems],
];
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
<title><?= $escape($seo['title']); ?></title><?php kb_seo_head($seo); ?>
<?php require __DIR__ . '/Views/components/analytics.php'; ?>
<style>
*{box-sizing:border-box}html{color-scheme:light;--map-bg:#eef4fb;--map-surface:#fff;--map-text:#13233d;--map-muted:#5e7291;--map-line:#d6e1ee;--map-link:#1d4ed8}html.dark{color-scheme:dark;--map-bg:#050b14;--map-surface:#091527;--map-text:#eef4ff;--map-muted:#a9bad7;--map-line:rgba(255,255,255,.12);--map-link:#5dc7ff}
body{margin:0;background:var(--map-bg);color:var(--map-text);font-family:system-ui,sans-serif;line-height:1.6}a{color:var(--map-link);text-underline-offset:3px}a:hover{color:#d4af37}a:focus-visible{outline:2px solid #d4af37;outline-offset:4px}header,main,footer{max-width:1180px;margin:auto;padding:24px}header{display:flex;align-items:center;justify-content:space-between;gap:20px;border-bottom:1px solid var(--map-line)}header>a{display:flex;align-items:center;gap:12px;color:var(--map-text);font-weight:700;text-decoration:none}header img{width:40px;height:40px}h1{font-size:clamp(28px,4vw,42px);line-height:1.15;margin:20px 0 8px}h2{font-size:23px;margin:0 0 6px}h3{font-size:17px;margin:0 0 8px}.lead{max-width:760px;color:var(--map-muted)}.map-nav{display:flex;flex-wrap:wrap;gap:10px;margin:22px 0}.map-nav a{padding:8px 12px;border:1px solid var(--map-line);border-radius:999px;text-decoration:none;background:var(--map-surface)}section{padding:26px 0;border-bottom:1px solid var(--map-line)}.map-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px;margin-top:18px}.map-card{min-width:0;padding:18px;border:1px solid var(--map-line);border-radius:14px;background:var(--map-surface)}.map-card ul{padding-left:20px;margin:10px 0 0}.map-card li{margin:6px 0;overflow-wrap:anywhere}.map-card ul ul{margin:4px 0}.map-theme-toggle{padding:9px 13px;border:1px solid var(--map-line);border-radius:999px;background:var(--map-surface);color:var(--map-text);font:inherit;cursor:pointer}.map-theme-toggle:focus-visible{outline:3px solid #5dc7ff;outline-offset:3px}.map-muted{color:var(--map-muted)}footer{font-size:14px}
@media(max-width:760px){.map-grid{grid-template-columns:repeat(2,minmax(0,1fr))}header,main,footer{padding:18px}}@media(max-width:520px){.map-grid{grid-template-columns:minmax(0,1fr)}header{align-items:flex-start}}
</style></head><body>
<header><a href="/"><img src="<?= $escape(kb_brand_icon_url()); ?>" alt="">Kanbritech Academy</a><div><button class="map-theme-toggle" type="button" data-theme-toggle aria-label="Toggle light and dark theme">◐ Theme</button> <a href="/login">Sign in</a></div></header>
<main><h1>Learning Directory</h1><p class="lead">Browse published lessons and learning materials by area, class, subject, exam, and resource type.</p>
<nav class="map-nav" aria-label="Learning areas"><a href="/coding">Coding</a><a href="/tutorials">School Syllabuses</a><a href="/past-questions">Past Questions</a><a href="/documents">Documents</a><a href="/presentations">Presentations</a><a href="/ebooks">Ebooks</a><a href="/audiobooks">Audiobooks</a><a href="/tuition">Tuition</a></nav>
<section id="coding"><h2>Coding courses</h2><p class="map-muted">Choose a course, then open a published lesson.</p><div class="map-grid">
<?php foreach ($courses as $course): $sections = $courseOutlines[$course['slug']] ?? []; $courseTopics = kb_course_flatten_topics($sections); $firstContentTopic = null; foreach ($courseTopics as $topic) if (!empty($topic['_directory_has_content'])) { $firstContentTopic = $topic; break; } $courseUrl = kb_course_paid($course) ? kb_seo_course_url($course, kb_file_course_outline_payload($course)) : ($firstContentTopic ? kb_app_url('/course?course=' . rawurlencode($course['slug']) . '&topic=' . rawurlencode($firstContentTopic['slug'])) : kb_app_url('/course?course=' . rawurlencode($course['slug']))); ?>
<article class="map-card"><h3><a href="<?= $escape($courseUrl); ?>"><?= $escape($course['title']); ?></a></h3><p class="map-muted"><?= $escape($course['description']); ?></p>
<?php $renderTopics = static function (array $topics) use (&$renderTopics, $escape, $course): void { if (!$topics) return; echo '<ul>'; foreach ($topics as $topic) { echo '<li>'; if (!empty($topic['_directory_has_content'])) echo '<a href="' . $escape(kb_app_url('/course?course=' . rawurlencode($course['slug']) . '&topic=' . rawurlencode($topic['slug']))) . '">' . $escape($topic['title']) . '</a>'; else echo $escape($topic['title']); if (!empty($topic['children'])) $renderTopics($topic['children']); echo '</li>'; } echo '</ul>'; }; ?>
<?php foreach ($sections as $section): ?><h3><?= $escape($section['title']); ?></h3><?php $renderTopics($section['topics']); ?><?php endforeach; ?></article><?php endforeach; ?>
</div></section>
<section id="school-syllabuses"><h2>School syllabuses</h2><div class="map-grid"><?php foreach ($schoolDirectory as $class): ?><article class="map-card"><h3><a href="<?= $escape($class['url']); ?>"><?= $escape($class['title']); ?></a></h3><?php foreach ($class['subjects'] as $subject): ?><h3><?= $escape($subject['title']); ?></h3><ul><?php foreach ($subject['lessons'] as $lesson): ?><li><a href="<?= $escape($lesson['url']); ?>"><?= $escape($lesson['title']); ?></a></li><?php endforeach; ?></ul><?php endforeach; ?></article><?php endforeach; ?></div></section>
<section id="past-questions"><h2>Past questions</h2><div class="map-grid"><?php foreach ($examDirectory as $exam): ?><article class="map-card"><h3><a href="<?= $escape($exam['url']); ?>"><?= $escape($exam['title']); ?></a></h3><?php if ($exam['subjects']): ?><ul><?php foreach ($exam['subjects'] as $paper): ?><li><a href="<?= $escape($paper['url']); ?>"><?= $escape($paper['title']); ?></a></li><?php endforeach; ?></ul><?php else: ?><p class="map-muted">Published subject papers will appear here.</p><?php endif; ?></article><?php endforeach; ?></div></section>
<section id="library"><h2>Learning library</h2><div class="map-grid"><?php foreach ($libraryDirectory as $section): ?><article class="map-card"><h3><a href="<?= $escape($section['url']); ?>"><?= $escape($section['title']); ?></a></h3><ul><?php foreach ($section['resources'] as $resource): ?><li><a href="<?= $escape($resource['url']); ?>"><?= $escape($resource['title']); ?></a></li><?php endforeach; ?></ul></article><?php endforeach; ?></div></section>
</main><footer><a href="/">Home</a> &middot; <a href="/sitemap.xml">XML Sitemap</a> &middot; <a href="/about">About</a> &middot; <a href="/contact">Contact</a></footer><script src="/assets/js/navigation.js" defer></script></body></html>
