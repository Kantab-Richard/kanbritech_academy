<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/public/includes/app.php';
require_once dirname(__DIR__, 2) . '/public/includes/education.php';
require_once dirname(__DIR__, 2) . '/public/includes/exams.php';
require_once dirname(__DIR__, 2) . '/public/includes/education-library.php';
require_once dirname(__DIR__, 2) . '/public/includes/learning-library.php';
require_once dirname(__DIR__, 2) . '/public/includes/library-engagement.php';
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$reject = static function (callable $work) use ($check): void {
    $rejected = false;
    try { $work(); } catch (InvalidArgumentException|JsonException|UnexpectedValueException|TypeError $error) { $rejected = true; }
    $check($rejected, 'Invalid input must be rejected.');
};
foreach (kb_education_files() as $file) kb_education_validate($file, (string) file_get_contents(kb_education_file($file)));
$check(count(kb_file_courses()) === 10, 'Preserve all ten coding courses.');
$check(count(array_merge(...array_column(kb_school_groups(), 'classes'))) === 12, 'Preserve all school classes.');
$questionCount = 0;
foreach (kb_exam_catalogue() as $exam) foreach ($exam['subjects'] as $subject) foreach ($subject['years'] as $papers) foreach ($papers as $paper) $questionCount += count($paper['question_paper']['questions'] ?? []);
$check($questionCount === 358, 'Preserve all active question entries.');
foreach (['/coding', '/tutorials', '/past-questions', '/tuition', '/documents', '/presentations', '/ebooks', '/audiobooks', '/resource', '/resource-file', '/resource-cover', '/admin/library', '/admin/education'] as $route) $check(isset(kb_page_routes()[$route]), 'Missing clean route: ' . $route);
$check(is_file(dirname(__DIR__, 2) . '/public/api/library.php'), 'Include the protected library management API.');
$check(array_keys(kb_library_categories()) === ['documents', 'presentations', 'ebooks', 'audiobooks'], 'Keep all four library sections in order.');
$libraryDraft = kb_library_validate_record(['title' => 'Reading Notes', 'category' => 'documents', 'status' => 'draft'], null);
$check($libraryDraft['slug'] === 'reading-notes' && $libraryDraft['status'] === 'draft', 'Validate library metadata and create stable URL slugs.');
$libraryWithContents = kb_library_validate_record(['title' => 'Reading Guide', 'category' => 'ebooks', 'status' => 'draft', 'contents' => "Introduction | 1\nChapter One | 4"], null);
$check($libraryWithContents['contents'] === [['title' => 'Introduction', 'page' => 1], ['title' => 'Chapter One', 'page' => 4]], 'Validate PDF reader table-of-contents entries.');
$libraryWithPages = kb_library_validate_record(['title' => 'Page Guide', 'category' => 'documents', 'page_count' => '9'], null);
$check($libraryWithPages['page_count'] === 9, 'Store optional PDF page counts for the reader controls.');
$seed = kb_library_seed_resources()[0];
$check($seed['status'] === 'published' && count($seed['contents']) === 6 && is_file(kb_library_media_path($seed)), 'Publish the supplied order-block PDF with its page-linked contents.');
$check(kb_library_engagement_summary_from_item(['views' => 4, 'votes' => ['a' => 'helpful', 'b' => 'not_helpful']]) === ['views' => 4, 'helpful' => 1, 'not_helpful' => 1], 'Summarize document views and usefulness feedback.');
$check(is_file(dirname(__DIR__, 2) . '/public/api/library-feedback.php'), 'Provide a protected document feedback and report endpoint.');
try { kb_library_validate_record(['title' => 'Bad Contents', 'category' => 'documents', 'contents' => 'Unsafe | 0'], null); throw new RuntimeException('Invalid PDF page numbers must be rejected.'); } catch (InvalidArgumentException) {}
try { kb_library_media_path(['file' => '../.env']); throw new RuntimeException('Library media traversal must be rejected.'); } catch (InvalidArgumentException) {}
$entries = kb_sitemap_entries();
$check(isset($entries[kb_exam_url('waec', 'mathematics', '2026', 'objectives')]), 'Include published exam papers in sitemap.');
$check(!array_key_exists(kb_app_url('/tutorials?class=basic-9&subject=mathematics'), $entries), 'Do not index empty subject pages.');
$check(array_key_exists(kb_app_url('/course?course=html&topic=elements'), $entries), 'Preserve coding topic URLs.');
$reject(static fn () => kb_education_file('../.env'));
$reject(static fn () => kb_education_file('courses/html/course.json'));
$reject(static fn () => kb_education_validate('school-outlines.json', '{"classes":[]} broken'));
$reject(static fn () => kb_education_validate('school-outlines.json', '{"classes":{"invalid":{}}}'));
$reject(static fn () => kb_education_validate('school-outlines.json', '{"classes":{"basic-9":{"mathematics":[{"title":"Test","topics":[{"title":"Bad","slug":"../oops"}]}]}}}'));
$fixture = 'past-questions/combine-test-' . bin2hex(random_bytes(6)) . '.txt';
$path = kb_content_path($fixture);
try {
    file_put_contents($path, 'before');
    $revision = kb_education_save($fixture, 'after', hash('sha256', 'before'));
    $check(file_get_contents($path) === 'after' && $revision === hash('sha256', 'after'), 'Persist changes atomically.');
    $reject(static fn () => kb_education_save($fixture, 'stale', hash('sha256', 'before')));
    $check(file_get_contents($path) === 'after', 'Stale saves must not overwrite content.');
} finally { if (is_file($path)) unlink($path); }
echo 'PASS: combined routes, 10 courses, 12 classes, 358 questions, SEO, educational content validation, save backups and revision conflicts.' . PHP_EOL;
