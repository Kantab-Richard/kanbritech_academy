<?php
declare(strict_types=1);
function kb_content_path(string $path = ''): string { return ($GLOBALS['school_test_root'] ?? dirname(__DIR__, 2) . '/content') . ($path !== '' ? '/' . $path : ''); }
require dirname(__DIR__, 2) . '/public/includes/app.php';
require_once dirname(__DIR__, 2) . '/public/includes/school-editor.php';
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$reject = static function (callable $work) use ($check): void { $failed = false; try { $work(); } catch (InvalidArgumentException|UnexpectedValueException|JsonException $error) { $failed = true; } $check($failed, 'Invalid mutation must be rejected.'); };
$temp = kb_storage_path('qa/school-editor-' . bin2hex(random_bytes(6)));
kb_ensure_directory($temp . '/past-questions');
copy(kb_content_path('school-subjects.json'), $temp . '/school-subjects.json');
file_put_contents($temp . '/school-outlines.json', '{"classes":{}}');
$GLOBALS['school_test_root'] = $temp;
$input = ['action' => 'save', 'class' => 'basic-9', 'subject' => 'mathematics', 'original_slug' => '', 'slug' => 'place-value', 'title' => 'Place Value', 'summary' => 'Read digits.', 'content' => "Line one.\nLine two <script>unsafe()</script>", 'section' => 'new', 'section_title' => 'Numbers', 'position' => 1, 'status' => 'draft', 'images' => []];
$save = static function (array $input): array {
    $snapshot = kb_school_editor_snapshot($input['class'], $input['subject']);
    $data = kb_school_editor_update($snapshot, $input);
    kb_education_save('school-outlines.json', json_encode($data, JSON_THROW_ON_ERROR), $snapshot['revision']);
    return kb_school_editor_snapshot($input['class'], $input['subject']);
};
try {
    $snapshot = $save($input);
    $check(count($snapshot['rows']) === 1, 'Create a lesson without JSON input.');
    $check(kb_school_subject_outline('basic-9', 'mathematics') === [], 'Draft sections must not be public.');
    $check(!str_contains(kb_school_lesson_html($snapshot['rows'][0]['topic']), '<script>'), 'Preview and public renderer must escape HTML.');
    $reject(static fn () => $save($input));
    $input['original_slug'] = 'place-value'; $input['section'] = 0; $input['status'] = 'published';
    $snapshot = $save($input);
    $check(count(kb_school_subject_outline('basic-9', 'mathematics')) === 1, 'Published lessons must be public.');
    $reject(static fn () => kb_school_editor_snapshot('basic-1', 'integrated-science'));
    $bad = $input; $bad['slug'] = 'renamed'; $reject(static fn () => $save($bad));
    $bad = $input; $bad['content'] = ''; $reject(static fn () => $save($bad));
    $bad = $input; $bad['images'] = [['src' => '/../../.env', 'alt' => 'Bad']]; $reject(static fn () => $save($bad));
    $input['section'] = 'new'; $input['section_title'] = 'More Numbers';
    $snapshot = $save($input);
    $check($snapshot['rows'][0]['section'] === 1, 'Move a lesson into a new section.');
    $second = $input; $second['original_slug'] = ''; $second['slug'] = 'fractions'; $second['title'] = 'Fractions'; $second['section'] = 1;
    $snapshot = $save($second);
    $check(array_column(array_column($snapshot['rows'], 'topic'), 'slug') === ['fractions', 'place-value'], 'Respect lesson position.');
    $nested = ['title' => 'Section', 'topics' => [['slug' => 'parent', 'title' => 'Parent', 'status' => 'draft', 'children' => [['slug' => 'child', 'title' => 'Child', 'content' => 'Nested', 'status' => 'published']]]]];
    $check(kb_school_published_sections([$nested]) === [], 'Draft parent must hide published descendants.');
    $nested['topics'][0]['status'] = 'published'; unset($nested['topics'][0]['children'][0]['status']);
    $check(count(kb_school_published_sections([$nested])[0]['topics'][0]['children']) === 1, 'Keep legacy lessons published.');
    $data = $snapshot['data']; $data['classes']['basic-9']['mathematics'] = [$nested];
    kb_education_save('school-outlines.json', json_encode($data, JSON_THROW_ON_ERROR), $snapshot['revision']);
    $delete = ['action' => 'delete', 'class' => 'basic-9', 'subject' => 'mathematics', 'original_slug' => 'parent'];
    $reject(static fn () => $save($delete));
    $child = $input; $child['original_slug'] = 'child'; $child['slug'] = 'child'; $child['section'] = 0; $child['title'] = 'Updated child';
    $snapshot = $save($child);
    $check($snapshot['sections'][0]['topics'][0]['children'][0]['title'] === 'Updated child', 'Editing preserves nested lessons.');
    $delete['original_slug'] = 'child'; $save($delete); $delete['original_slug'] = 'parent'; $snapshot = $save($delete);
    $check($snapshot['rows'] === [], 'Remove a lesson safely.');
    $reject(static fn () => kb_education_save('school-outlines.json', '{"classes":{}}', 'stale'));
    echo "PASS: create, edit, ordering, section moves, nested lessons, safe removal, draft visibility, legacy compatibility, validation, escaping and revision checks.\n";
} finally {
    foreach (['school-outlines.json', 'school-subjects.json'] as $name) if (is_file($temp . '/' . $name)) unlink($temp . '/' . $name);
    rmdir($temp . '/past-questions'); rmdir($temp);
    unset($GLOBALS['school_test_root']);
}
