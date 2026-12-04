<?php
declare(strict_types=1);
function kb_content_path(string $path = ''): string {
    return ($GLOBALS['seo_test_content_root'] ?? dirname(__DIR__, 2) . '/content') . ($path !== '' ? '/' . $path : '');
}
require dirname(__DIR__, 2) . '/public/includes/app.php';
$assert = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
putenv('APP_URL=https://kanbritech.com');
putenv('APP_ENV=production');
$entries = kb_sitemap_entries();
$assert(count($entries) >= 111, 'Real published lessons are discoverable');
$assert(isset($entries['https://kanbritech.com/course?course=html&topic=hex']), 'Nested HTML HEX lesson included');
$html = kb_file_course_find_by_slug('html');
$outline = kb_file_course_outline_payload($html);
$topic = kb_course_find_topic_by_slug($outline, 'hex');
$seo = kb_lesson_seo($html, $outline, $topic);
$assert(str_contains($seo['title'], 'HEX') && str_ends_with($seo['canonical'], 'topic=hex'), 'Specific title and canonical');
$assert(kb_lesson_seo($html, $outline, $topic, true)['indexable'] === false, 'Invalid URLs noindex');
$temp = kb_storage_path('qa/seo-fixture-' . bin2hex(random_bytes(5)));
$files = [];
try {
    $GLOBALS['seo_test_content_root'] = $temp;
    foreach (['free', 'paid', 'draft'] as $slug) {
        $dir = $temp . '/courses/' . $slug; kb_ensure_directory($dir);
        $manifest = ['slug' => $slug, 'title' => ucfirst($slug), 'is_active' => $slug === 'draft' ? 0 : 1, 'access' => $slug === 'paid' ? 'paid' : 'free', 'sections' => [['slug' => 'start', 'title' => 'Start', 'topics' => [['slug' => 'one', 'title' => 'One', 'lesson' => 'one.html'], ['slug' => 'empty', 'title' => 'Empty', 'lesson' => 'empty.html']]]]];
        foreach (['course.json' => json_encode($manifest), 'one.html' => '<h2>Lesson one</h2>', 'empty.html' => ''] as $file => $content) {
            $files[] = $dir . '/' . $file; file_put_contents($dir . '/' . $file, $content); touch($dir . '/' . $file, 1609459200);
        }
        touch($dir . '/one.html', 1640995200);
    }
    clearstatcache();
    $entries = kb_sitemap_entries();
    $assert(count($entries) === 11, 'Public directories, policy pages, one free lesson and paid entry');
    foreach (['about', 'contact', 'privacy'] as $page) $assert((bool) array_filter(array_keys($entries), static fn (string $url): bool => str_ends_with($url, '/' . $page)), 'Public ' . $page . ' page included');
    $assert($entries['https://kanbritech.com/course?course=free&topic=one'] === 1640995200, 'Real modification date');
    $assert(isset($entries['https://kanbritech.com/course?course=paid']), 'Paid landing included');
    foreach (array_keys($entries) as $url) $assert(!str_contains($url, 'draft') && !str_contains($url, 'empty') && !str_contains($url, 'course=paid&topic'), 'No drafts, empty files or locked lessons');
    $_GET['topic'] = 'one';
    $paid = kb_file_course_find_by_slug('paid');
    $assert(!kb_lesson_seo($paid, kb_file_course_outline_payload($paid), null)['indexable'], 'Paid topic URLs noindex');
    ob_start(); kb_seo_head(['title' => '"></script><img src=x>', 'description' => 'A & B', 'canonical' => 'https://kanbritech.com/', 'schema' => ['name' => '</script><img src=x>']]); $head = ob_get_clean();
    $assert(!str_contains($head, '</script><img'), 'Metadata and JSON-LD escaped');
    echo "PASS: real lesson discovery, canonical metadata, dates, draft/paid/empty exclusions and safe structured data.\n";
} finally {
    foreach ($files as $file) if (is_file($file)) unlink($file);
    foreach (['free', 'paid', 'draft'] as $slug) if (is_dir($temp . '/courses/' . $slug)) rmdir($temp . '/courses/' . $slug);
    if (is_dir($temp . '/courses')) rmdir($temp . '/courses');
    if (is_dir($temp)) rmdir($temp);
}
