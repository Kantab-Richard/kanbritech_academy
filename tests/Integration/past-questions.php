<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/public/includes/app.php';
require_once dirname(__DIR__, 2) . '/public/includes/exams.php';

$check = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
$data = ['exams' => [
    'bece' => ['title' => 'BECE', 'subjects' => [
        'mathematics' => ['title' => 'Mathematics', 'years' => [
            '2022' => ['theory' => ['content' => 'TEST ONLY: earlier paper']],
            '2023' => ['objectives' => ['content' => 'TEST ONLY: objectives <escaped>'], 'theory' => ['content' => 'TEST ONLY: theory']],
            '2024' => ['objectives' => ['content' => 'Draft', 'is_active' => false]],
            '2025' => ['theory' => ['content' => 'Draft', 'is_active' => 0]],
            '2021' => ['objectives' => ['content' => '   ']],
        ]],
        'english' => ['title' => 'English', 'years' => ['2022' => ['objectives' => ['content' => 'TEST ONLY: English']]]],
    ]],
    'waec' => ['title' => 'WAEC', 'subjects' => ['mathematics' => ['title' => 'Mathematics', 'years' => ['2023' => ['theory' => ['content' => 'TEST ONLY: separate exam']]]]]],
]];
$catalogue = kb_exam_normalize($data);
$check(kb_exam_years($catalogue['bece']) === ['2023', '2022'], 'Years must be descending, published, and unique.');
$state = kb_exam_resolve($catalogue, ['exam' => 'bece', 'subject' => 'mathematics']);
$check($state['error'] === null && $state['year'] === '2023' && $state['paper'] === 'objectives', 'Default to the latest available paper.');
$state = kb_exam_resolve($catalogue, ['exam' => 'bece', 'subject' => 'mathematics', 'year' => '2022']);
$check($state['paper'] === 'theory', 'Use Theory when Objectives is unavailable.');
$state = kb_exam_resolve($catalogue, ['exam' => 'waec', 'subject' => 'mathematics', 'year' => '2023', 'paper' => 'theory']);
$check($state['subject']['years']['2023']['theory']['content'] === 'TEST ONLY: separate exam', 'Exam collections must stay separate.');
$check(str_contains(kb_exam_subject_url($catalogue['bece'], $catalogue['bece']['subjects']['english'], '2023'), 'year=2022'), 'Switch to the latest available year when changing subjects.');
$check(str_contains(kb_exam_subject_url($catalogue['bece'], $catalogue['bece']['subjects']['mathematics'], '2022'), 'year=2022'), 'Keep an available selected year.');
foreach ([['exam' => []], ['exam' => 'unknown'], ['exam' => 'bece', 'subject' => 'unknown'], ['exam' => 'bece', 'year' => '1900'], ['exam' => 'bece', 'subject' => 'english', 'year' => '2023'], ['exam' => 'bece', 'subject' => 'mathematics', 'paper' => 'bad'], ['exam' => 'bece', 'year' => []], ['paper' => 'theory']] as $query) {
    $check(kb_exam_resolve($catalogue, $query)['error'] !== null, 'Reject invalid or mismatched selections.');
}
$subject = $catalogue['bece']['subjects']['mathematics'];
$courseSections = kb_exam_outline($subject);
$check($courseSections[0]['topics'][0]['slug'] === '2023', 'Sidebar years must be descending.');
$check(array_column($courseSections[0]['topics'][0]['children'], 'title') === ['Objectives', 'Theory'], 'Each year has Objectives and Theory.');
$course = ['slug' => 'bece-mathematics'];
$activeTopic = ['slug' => '2023-theory'];
$sidebarTopicUrl = static function (string $slug): string {
    [$year, $paper] = array_pad(explode('-', $slug, 2), 2, null);
    return kb_exam_url('bece', 'mathematics', $year, $paper);
};
ob_start();
require dirname(__DIR__, 2) . '/public/Views/components/course-sidebar.php';
$sidebar = (string) ob_get_clean();
$check(str_contains($sidebar, 'year=2023&amp;paper=theory'), 'Sidebar links retain exam, subject, year, and paper.');
$check(str_contains($sidebar, 'kb-course-topic-link is-active'), 'Selected paper uses the original active styling.');
$check(str_contains($sidebar, 'kb-course-topic-children'), 'Year papers are nested in the shared sidebar.');
$collapsibleSidebar = kb_render_course_sidebar_topics($courseSections[0]['topics'], (string) $course['slug'], '2023-theory', 0, $sidebarTopicUrl, true);
$check(str_contains($collapsibleSidebar, 'data-course-topic-toggle aria-expanded="true"'), 'The selected paper year starts expanded.');
$check(str_contains($collapsibleSidebar, '<button type="button"'), 'Collapsible year headings are keyboard-operable buttons.');
$check(str_contains($collapsibleSidebar, 'year=2023&amp;paper=theory'), 'Collapsing years preserves paper navigation links.');
$closedSidebar = kb_render_course_sidebar_topics($courseSections[0]['topics'], (string) $course['slug'], '', 0, $sidebarTopicUrl, true);
$check(str_contains($closedSidebar, 'aria-expanded="false"') && str_contains($closedSidebar, ' hidden>'), 'Years without an active paper start collapsed.');

$testFile = 'test-paper-' . bin2hex(random_bytes(6)) . '.txt';
$path = dirname(__DIR__, 2) . '/content/past-questions/' . $testFile;
try {
    file_put_contents($path, 'TEST ONLY: file-based paper');
    $fixture = ['exams' => ['bece' => ['subjects' => ['math' => ['years' => ['2020' => ['theory' => ['file' => $testFile]], '2021' => ['theory' => ['file' => '../school-subjects.json']]]]]]]];
    $loaded = kb_exam_normalize($fixture);
    $check(kb_exam_years($loaded['bece']) === ['2020'], 'Load supported text files and reject paths outside the archive.');
    $check($loaded['bece']['subjects']['math']['years']['2020']['theory']['content'] === 'TEST ONLY: file-based paper', 'Read actual file content.');
} finally {
    if (is_file($path)) unlink($path);
}
echo "PASS: archive filtering, year order, context selection, exam isolation, invalid requests, nested sidebar links, and file-based papers.\n";
$linked = kb_exam_normalize(['exams' => ['waec' => ['subjects' => ['math' => ['years' => [
    '2025' => ['objectives' => ['source_url' => 'https://example.com/paper/', 'source_name' => 'Example']],
    '2024' => ['theory' => ['source_url' => 'javascript:alert(1)']],
    '2023' => ['theory' => ['source_url' => 'https://user:password@example.com/']],
]]]]]]);
$check(kb_exam_years($linked['waec']) === ['2025'], 'Only safe external sources should publish a linked year.');
$check($linked['waec']['subjects']['math']['years']['2025']['objectives']['content'] === '', 'Source links must not pretend to contain imported questions.');
echo "PASS: external source links and unsafe URL rejection.\n";
