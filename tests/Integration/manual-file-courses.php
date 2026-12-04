<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/public/includes/app.php';

$slug = 'manual-check-' . bin2hex(random_bytes(4));
$directory = kb_content_path('courses/' . $slug);
$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
mkdir($directory);
try {
    $manifest = json_decode((string) file_get_contents(kb_content_path('templates/course/course.json')), true, 512, JSON_THROW_ON_ERROR);
    $manifest['slug'] = $slug;
    $manifest['sections'][0]['topics'][0]['lesson'] = 'lesson.php';
    copy(kb_content_path('templates/course/01-introduction/lesson.php'), $directory . '/lesson.php');
    file_put_contents($directory . '/course.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    $course = kb_course_find_by_slug(null, $slug);
    $check(is_array($course), 'New manual course was not discovered.');
    $check(in_array($slug, array_column(kb_merge_file_courses([]), 'slug'), true), 'New manual course missing from menu.');
    $sections = kb_file_course_outline_payload($course);
    $topic = kb_course_find_topic_by_slug($sections, 'introduction');
    $check(is_array($topic) && is_file($topic['content_path']), 'Template lesson did not resolve.');
    $activeTopic = $topic;
    $activeSection = $sections[0];
    ob_start();
    require dirname(__DIR__, 2) . '/public/Views/components/course-lesson.php';
    $html = (string) ob_get_clean();
    $check(str_contains($html, '<h2>Welcome</h2>'), 'Lesson text did not render.');
    $check(!str_contains($html, '<iframe'), 'Text-only lesson unexpectedly rendered an iframe.');
    $manifest['is_active'] = 0;
    file_put_contents($directory . '/course.json', json_encode($manifest, JSON_THROW_ON_ERROR));
    $check(kb_course_find_by_slug(null, $slug) === null, 'Draft course remained accessible.');
    $check(!in_array($slug, array_column(kb_merge_file_courses([$course]), 'slug'), true), 'Draft course remained in menu.');
    echo 'PASS: manual discovery, menu, lesson rendering, and draft visibility.' . PHP_EOL;
} finally {
    foreach (['course.json', 'lesson.php'] as $file) {
        if (is_file($directory . '/' . $file)) {
            unlink($directory . '/' . $file);
        }
    }
    rmdir($directory);
}
