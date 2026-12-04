<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/public/includes/app.php';
$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};
$course = kb_course_find_by_slug(null, 'html');
$check(is_array($course), 'HTML course missing.');
$sections = kb_file_course_outline_payload($course);
$topics = kb_course_flatten_topics($sections);
$check(count($topics) >= 100, 'Expected at least 100 lessons including subtopics.');
$slugs = array_column($topics, 'slug');
$check($slugs[0] === 'introduction' && end($slugs) === 'keyboard-shortcuts', 'Course must run from Introduction to Keyboard Shortcuts.');
$check(count($slugs) === count(array_unique($slugs)), 'Duplicate topic URLs.');
$titles = array_column($topics, 'title');
$normalize = static fn (string $title): string => strtolower(preg_replace('/^HTML /', '', $title));
$normalizedTitles = array_map($normalize, $titles);
$parent = '';
foreach (file(kb_content_path('html-table-of-contents.md'), FILE_IGNORE_NEW_LINES) ?: [] as $line) {
    if (!preg_match('/^(  )?- (.+)$/', $line, $matches)) {
        continue;
    }
    $label = $matches[2];
    if ($matches[1] === '') {
        $parent = $label;
    }
    if (in_array($label, ['HTML HOME', 'Exercises', 'Code Challenge'], true)) {
        continue;
    }
    if ($label === 'HTML Certificate') {
        $check(in_array('certificate', $slugs, true), 'Completion assessment missing.');
        continue;
    }
    $check(in_array($normalize($label), $normalizedTitles, true), 'Missing outline topic: ' . $parent . ' / ' . $label);
}
foreach ($topics as $index => $topic) {
    $check(is_string($topic['content_path']) && is_file($topic['content_path']), 'Missing lesson file: ' . $topic['slug']);
    $activeTopic = $topic;
    $activeSection = kb_course_section_for_topic($sections, $topic['id']);
    $adjacent = kb_course_adjacent_topics($sections, $topic['id']);
    $previousTopic = $adjacent['previous'];
    $nextTopic = $adjacent['next'];
    $check(($previousTopic['slug'] ?? null) === ($topics[$index - 1]['slug'] ?? null), 'Previous navigation broken.');
    $check(($nextTopic['slug'] ?? null) === ($topics[$index + 1]['slug'] ?? null), 'Next navigation broken.');
    ob_start();
    require dirname(__DIR__, 2) . '/public/Views/components/course-lesson.php';
    $html = (string) ob_get_clean();
    $check(str_contains($html, htmlspecialchars($topic['title'], ENT_QUOTES, 'UTF-8')), 'Missing rendered title.');
    $check(!str_contains($html, 'Content Coming Soon'), 'Empty lesson: ' . $topic['slug']);
    $expectsForms = in_array($topic['slug'], ['forms', 'input-attributes', 'quiz', 'px-to-em'], true);
    $check(str_contains($html, 'sandbox="allow-scripts allow-forms"') === $expectsForms, 'Incorrect form sandbox permission: ' . $topic['slug']);
    if (!in_array($topic['slug'], ['document-structure', 'text-and-links', 'images-and-media'], true)) {
        $text = (string) file_get_contents($topic['content_path']);
        $check(str_contains($text, '<details>') && str_contains($text, '<h2>Common mistake</h2>'), 'Practice or guidance missing: ' . $topic['slug']);
    }
}
foreach (['introduction', 'document-structure', 'text-and-links', 'images-and-media', 'forms', 'keyboard-shortcuts'] as $slug) {
    $check(in_array($slug, $slugs, true), 'Required or preserved URL missing: ' . $slug);
}
echo 'PASS: ' . count($topics) . ' lessons render, outline coverage matches, and all previous/next links resolve.' . PHP_EOL;
