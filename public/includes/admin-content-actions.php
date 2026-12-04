<?php
declare(strict_types=1);

// Loaded only by the authenticated, CSRF-checked content API.
if ($action === 'create_course') {
    $title = trim((string) ($input['title'] ?? ''));
    $slug = kb_slugify((string) ($input['slug'] ?? $title));
    if ($title === '' || trim((string) ($input['slug'] ?? $title)) === '') kb_json_response(['success' => false, 'message' => 'Course title and URL name are required.'], 422);
    $directory = kb_content_path('courses/' . $slug);
    if (file_exists($directory)) kb_json_response(['success' => false, 'message' => 'That course folder already exists.'], 409);
    $course = ['title' => $title, 'slug' => $slug, 'category' => trim((string) ($input['category'] ?? 'Courses')), 'description' => trim((string) ($input['description'] ?? '')), 'difficulty' => 'Beginner', 'estimated_hours' => 0, 'is_active' => 0, 'manual_content' => true, 'position' => count(kb_file_api_courses()) + 1, 'sections' => []];
    kb_ensure_directory($directory);
    if (file_put_contents($directory . '/course.json', json_encode($course, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL, LOCK_EX) === false) kb_json_response(['success' => false, 'message' => 'Unable to create course.'], 500);
    kb_json_response(['success' => true, 'course_slug' => $slug, 'message' => 'Draft course created.'], 201);
}

if (!in_array($action, ['save_course', 'save_lesson'], true)) return;
$editLock = fopen(kb_storage_path('cache/course-edit-' . kb_slugify($courseSlug) . '.lock'), 'c');
if ($editLock === false || !flock($editLock, LOCK_EX)) kb_json_response(['success' => false, 'message' => 'Unable to lock course for editing.'], 500);
$manifest = kb_file_api_manifest($courseSlug);
if ($manifest === null) kb_json_response(['success' => false, 'message' => 'Course not found.'], 404);

if ($action === 'save_course') {
    $access = (string) ($input['access'] ?? $manifest['access'] ?? 'free');
    $price = (string) ($input['price'] ?? $manifest['price'] ?? '0');
    $currency = strtoupper(trim((string) ($input['currency'] ?? $manifest['currency'] ?? 'GHS')));
    if (!in_array($access, ['free', 'paid'], true) || !preg_match('/^\d{1,7}(?:\.\d{1,2})?$/', $price) || !preg_match('/^[A-Z]{3}$/', $currency) || ($access === 'paid' && (float) $price <= 0)) kb_json_response(['success' => false, 'message' => 'Choose Free or Paid, a valid price (greater than zero for paid courses), and a three-letter currency.'], 422);
    $manifest['access'] = $access;
    $manifest['price'] = number_format((float) $price, 2, '.', '');
    $manifest['currency'] = $currency;
    if (trim((string) ($input['title'] ?? '')) === '') kb_json_response(['success' => false, 'message' => 'A course title is required.'], 422);
    foreach (['title', 'description', 'category', 'difficulty'] as $key) $manifest[$key] = trim((string) ($input[$key] ?? $manifest[$key] ?? ''));
    $manifest['estimated_hours'] = max(0, (int) ($input['estimated_hours'] ?? 0));
    $manifest['is_active'] = !empty($input['is_active']) ? 1 : 0;
    $manifest['manual_content'] = true;
    kb_file_api_save_manifest($courseSlug, $manifest);
    kb_json_response(['success' => true, 'message' => 'Course settings saved.']);
}

$topicSlug = (string) ($input['topic'] ?? '');
$flat = kb_file_api_flatten_topics($manifest['sections'] ?? []);
$existing = null;
foreach ($flat as $candidate) if ($candidate['slug'] === $topicSlug) $existing = $candidate;
if ($existing === null) kb_json_response(['success' => false, 'message' => 'Lesson not found.'], 404);
foreach (['lesson_content' => ['lesson', ['php', 'html']], 'example_html' => ['html', ['html']], 'example_css' => ['css', ['css']], 'example_js' => ['js', ['js']]] as $field => [$key, $extensions]) {
    $existing[$field] = kb_file_api_read_relative($courseSlug, $existing[$key] ?? '', $extensions);
}
$revision = hash('sha256', json_encode([$manifest, $existing], JSON_THROW_ON_ERROR));
if (!hash_equals($revision, (string) ($input['revision'] ?? ''))) kb_json_response(['success' => false, 'message' => 'This lesson changed since you opened it. Reload before saving.'], 409);
$title = trim((string) ($input['title'] ?? ''));
$slug = kb_slugify((string) ($input['slug'] ?? ''));
if ($title === '' || trim((string) ($input['slug'] ?? '')) === '') kb_json_response(['success' => false, 'message' => 'Lesson title and URL name are required.'], 422);
foreach ($flat as $candidate) if ($candidate['slug'] === $slug && $slug !== $topicSlug) kb_json_response(['success' => false, 'message' => 'That lesson URL already exists.'], 409);
$found = null;
foreach ($manifest['sections'] as &$section) {
    $found =& kb_file_api_find_topic_ref($section['topics'], $topicSlug);
    if ($found !== null) break;
}
unset($section);
$found['title'] = $title;
$found['slug'] = $slug;
$found['summary'] = trim((string) ($input['summary'] ?? ''));
$found['position'] = max(1, (int) ($input['position'] ?? 1));
$found['lesson'] = $found['lesson'] ?? $found['content_file'] ?? $topicSlug . '/lesson.php';
$writes = [[$found['lesson'], (string) ($input['lesson_content'] ?? ''), ['php', 'html']]];
if (!empty($input['has_example'])) {
    $folder = dirname($found['lesson']);
    $prefix = $folder === '.' ? '' : $folder . '/';
    $htmlKey = !empty($found['example']) ? 'example' : 'html';
    foreach ([$htmlKey => ['example_html', 'html'], 'css' => ['example_css', 'css'], 'js' => ['example_js', 'js']] as $key => [$field, $extension]) {
        $found[$key] = $found[$key] ?? $prefix . 'example.' . $extension;
        $writes[] = [$found[$key], (string) ($input[$field] ?? ''), [$extension]];
    }
    $found['example_allow_forms'] = !empty($input['example_allow_forms']);
} else {
    unset($found['example'], $found['html'], $found['css'], $found['js'], $found['example_allow_forms']);
}
$manifest['manual_content'] = true;
$sort = function (array &$topics) use (&$sort): void {
    usort($topics, static fn (array $a, array $b): int => ($a['position'] ?? 0) <=> ($b['position'] ?? 0));
    foreach ($topics as &$topic) if (isset($topic['topics'])) $sort($topic['topics']);
};
foreach ($manifest['sections'] as &$section) $sort($section['topics']);
unset($section);
// Validate every destination before changing any content.
$courseDir = dirname(kb_file_course_manifest_path($courseSlug));
$previousFiles = [kb_file_course_manifest_path($courseSlug) => (string) file_get_contents(kb_file_course_manifest_path($courseSlug))];
foreach ($writes as [$relative, $content, $extensions]) {
    if (preg_match('~^(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_.-]+$~', $relative) !== 1 || str_contains($relative, '..') || !in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), $extensions, true)) kb_json_response(['success' => false, 'message' => 'Invalid lesson file path.'], 422);
    $parentPath = dirname($courseDir . '/' . $relative);
    while (!is_dir($parentPath) && $parentPath !== dirname($parentPath)) $parentPath = dirname($parentPath);
    $resolved = realpath($parentPath);
    $base = realpath($courseDir);
    if ($resolved !== false && $resolved !== $base && !str_starts_with($resolved, $base . DIRECTORY_SEPARATOR)) kb_json_response(['success' => false, 'message' => 'Invalid lesson file path.'], 422);
    $file = $courseDir . '/' . $relative;
    $resolvedFile = realpath($file);
    if ($resolvedFile !== false && !str_starts_with($resolvedFile, $base . DIRECTORY_SEPARATOR)) kb_json_response(['success' => false, 'message' => 'Invalid lesson file path.'], 422);
    $previousFiles[$file] = is_file($file) ? (string) file_get_contents($file) : null;
}
try {
    foreach ($writes as [$relative, $content, $extensions]) kb_file_api_write_relative($courseSlug, $relative, $content, $extensions);
    kb_file_api_save_manifest($courseSlug, $manifest);
} catch (Throwable $error) {
    foreach ($previousFiles as $file => $previous) {
        if ($previous === null) { if (is_file($file)) unlink($file); }
        else file_put_contents($file, $previous, LOCK_EX);
    }
    kb_json_response(['success' => false, 'message' => 'Unable to save. Previous versions are in the content backups.'], 500);
}
kb_json_response(['success' => true, 'topic_slug' => $slug, 'message' => 'Lesson and example saved.']);
