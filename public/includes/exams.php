<?php
declare(strict_types=1);
require_once __DIR__ . '/exam-content.php';

function kb_exam_normalize(array $data): array
{
    $exams = [];
    foreach ($data['exams'] ?? [] as $slug => $exam) {
        if (!is_string($slug) || !preg_match('/^[a-z0-9-]+$/', $slug) || !is_array($exam)) continue;
        $subjects = [];
        foreach ($exam['subjects'] ?? [] as $subjectSlug => $subject) {
            if (!is_string($subjectSlug) || !preg_match('/^[a-z0-9-]+$/', $subjectSlug) || !is_array($subject)) continue;
            $papers = [];
            foreach ($subject['years'] ?? [] as $year => $yearPapers) {
                if (!preg_match('/^\d{4}$/', (string) $year) || !is_array($yearPapers)) continue;
                foreach (['objectives', 'theory'] as $paperType) {
                    $paper = $yearPapers[$paperType] ?? null;
                    if (!is_array($paper) || (array_key_exists('is_active', $paper) && !$paper['is_active'])) continue;
                    $content = is_string($paper['content'] ?? null) ? trim($paper['content']) : '';
                    $questionPaper = kb_exam_question_file($paper['questions_file'] ?? null);
                    if ($content === '' && is_string($paper['file'] ?? null)) {
                        $root = realpath(kb_content_path('past-questions'));
                        $file = $root ? realpath($root . DIRECTORY_SEPARATOR . $paper['file']) : false;
                        if ($file && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'txt' && is_file($file)) {
                            $content = trim((string) file_get_contents($file));
                        }
                    }
                    $sourceUrl = is_string($paper['source_url'] ?? null) ? trim($paper['source_url']) : '';
                    $sourceParts = parse_url($sourceUrl);
                    $validSource = filter_var($sourceUrl, FILTER_VALIDATE_URL) && ($sourceParts['scheme'] ?? '') === 'https' && !isset($sourceParts['user']) && !isset($sourceParts['pass']);
                    if ($content !== '' || $validSource || $questionPaper) {
                        $papers[(string) $year][$paperType] = [
                            'content' => $content,
                            'source_url' => $validSource ? $sourceUrl : '',
                            'source_name' => $validSource ? (string) ($paper['source_name'] ?? $sourceParts['host']) : '',
                            'question_paper' => $questionPaper,
                        ];
                    }
                }
            }
            krsort($papers, SORT_NUMERIC);
            $subjects[$subjectSlug] = ['slug' => $subjectSlug, 'title' => (string) ($subject['title'] ?? $subjectSlug), 'icon' => (string) ($subject['icon'] ?? 'PQ'), 'color' => preg_match('/^#[a-f0-9]{6}$/i', $subject['color'] ?? '') ? $subject['color'] : '#2563eb', 'group' => (string) ($subject['group'] ?? 'Subjects'), 'years' => $papers];
        }
        $exams[$slug] = ['slug' => $slug, 'title' => (string) ($exam['title'] ?? strtoupper($slug)), 'subjects' => $subjects];
    }
    return $exams;
}

function kb_exam_catalogue(): array
{
    static $cache = [];
    $path = kb_content_path('past-questions/catalogue.json');
    if (!isset($cache[$path])) {
        $contents = is_file($path) ? file_get_contents($path) : '';
        $cache[$path] = kb_exam_normalize(json_decode((string) $contents, true) ?? []);
    }
    return $cache[$path];
}

function kb_exam_years(array $exam, ?array $subject = null): array
{
    $years = [];
    foreach ($subject ? [$subject] : $exam['subjects'] as $item) {
        foreach (array_keys($item['years']) as $year) $years[(string) $year] = (string) $year;
    }
    rsort($years, SORT_NUMERIC);
    return array_values($years);
}

function kb_exam_url(string $exam, ?string $subject = null, ?string $year = null, ?string $paper = null): string
{
    return kb_app_url('/past-questions?' . http_build_query(array_filter(['exam' => $exam, 'subject' => $subject, 'year' => $year, 'paper' => $paper], static fn ($value): bool => $value !== null)));
}

function kb_exam_subject_url(array $exam, array $subject, ?string $preferredYear = null): string
{
    $years = kb_exam_years($exam, $subject);
    $year = in_array($preferredYear, $years, true) ? $preferredYear : ($years[0] ?? null);
    return kb_exam_url($exam['slug'], $subject['slug'], $year);
}

function kb_exam_resolve(array $catalogue, array $query): array
{
    $state = ['exam' => null, 'subject' => null, 'year' => null, 'paper' => null, 'years' => [], 'error' => null];
    foreach (['exam', 'subject', 'year', 'paper'] as $key) {
        if (isset($query[$key]) && !is_string($query[$key])) { $state['error'] = 'Invalid exam selection'; return $state; }
    }
    if (!isset($query['exam'])) {
        if (array_intersect(['subject', 'year', 'paper'], array_keys($query))) $state['error'] = 'Choose an exam first';
        return $state;
    }
    $state['exam'] = $catalogue[$query['exam']] ?? null;
    if (!$state['exam']) { $state['error'] = 'Exam not found'; return $state; }
    if (isset($query['subject'])) {
        $state['subject'] = $state['exam']['subjects'][$query['subject']] ?? null;
        if (!$state['subject']) { $state['error'] = 'Subject not found'; return $state; }
    }
    $state['years'] = kb_exam_years($state['exam'], $state['subject']);
    $state['year'] = $query['year'] ?? ($state['years'][0] ?? null);
    if (isset($query['year']) && !in_array($query['year'], $state['years'], true)) { $state['error'] = 'Exam year not found'; return $state; }
    if (isset($query['paper']) && (!in_array($query['paper'], ['objectives', 'theory'], true) || !$state['subject'] || !$state['year'])) { $state['error'] = 'Paper not found'; return $state; }
    if ($state['subject'] && $state['year']) {
        $available = $state['subject']['years'][$state['year']];
        $state['paper'] = $query['paper'] ?? (isset($available['objectives']) ? 'objectives' : 'theory');
    }
    return $state;
}

function kb_exam_outline(array $subject): array
{
    $topics = [];
    foreach (array_keys($subject['years']) as $year) {
        $topics[] = ['title' => (string) $year, 'slug' => (string) $year, 'children' => [
            ['title' => 'Objectives', 'slug' => $year . '-objectives'],
            ['title' => 'Theory', 'slug' => $year . '-theory'],
        ]];
    }
    return [['title' => $subject['title'] . ' Past Questions', 'topics' => $topics]];
}
