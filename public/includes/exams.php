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
                $versionGroups = [];
                foreach (['school', 'private'] as $version) {
                    if (is_array($yearPapers[$version] ?? null)) $versionGroups[$version] = $yearPapers[$version];
                }
                // Older catalogue entries were regular school papers stored directly under the year.
                if (isset($yearPapers['objectives']) || isset($yearPapers['theory'])) {
                    $versionGroups['school'] = array_replace($versionGroups['school'] ?? [], array_intersect_key($yearPapers, ['objectives' => true, 'theory' => true]));
                }
                if (is_array($yearPapers['unspecified'] ?? null)) $versionGroups['school'] = array_replace($versionGroups['school'] ?? [], $yearPapers['unspecified']);
                foreach ($versionGroups as $version => $papersForVersion) foreach (['objectives', 'theory'] as $paperType) {
                    $paper = $papersForVersion[$paperType] ?? null;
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
                        $papers[(string) $year][$version][$paperType] = [
                            'version' => $version,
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

function kb_exam_editions(array $exam, ?array $subject = null): array
{
    $editions = [];
    $subjects = $subject ? [$subject] : ($exam['subjects'] ?? []);
    foreach ($subjects as $item) foreach ($item['years'] ?? [] as $year => $yearPapers) foreach (kb_exam_versions($yearPapers) as $version) {
        $key = (string) $year . '|' . $version;
        $editions[$key] = ['year' => (string) $year, 'version' => $version, 'label' => kb_exam_version_label($version, (string) $year)];
    }
    uasort($editions, static function (array $left, array $right): int {
        $yearOrder = (int) $right['year'] <=> (int) $left['year'];
        return $yearOrder !== 0 ? $yearOrder : strcmp($left['version'], $right['version']);
    });
    return array_values($editions);
}

function kb_exam_version_label(string $version, string $year): string
{
    return $year . ' ' . ($version === 'private' ? 'Private' : 'School');
}

function kb_exam_versions(array $yearPapers): array
{
    $types = [];
    foreach (['school', 'private'] as $version) {
        if (is_array($yearPapers[$version] ?? null) && array_intersect(['objectives', 'theory'], array_keys($yearPapers[$version]))) $types[] = $version;
    }
    if (array_intersect(['objectives', 'theory'], array_keys($yearPapers))) array_unshift($types, 'school');
    return array_values(array_unique($types));
}

function kb_exam_default_version(array $yearPapers): ?string
{
    return kb_exam_versions($yearPapers)[0] ?? null;
}

function kb_exam_url(string $exam, ?string $subject = null, ?string $year = null, ?string $paper = null, ?string $version = null): string
{
    return kb_app_url('/past-questions?' . http_build_query(array_filter(['exam' => $exam, 'subject' => $subject, 'year' => $year, 'paper' => $paper, 'version' => $version], static fn ($value) => $value !== null)));
}

function kb_exam_subject_url(array $exam, array $subject, ?string $preferredYear = null, ?string $preferredVersion = null): string
{
    $years = kb_exam_years($exam, $subject);
    $year = in_array($preferredYear, $years, true) ? $preferredYear : ($years[0] ?? null);
    $version = $year ? (in_array($preferredVersion, kb_exam_versions($subject['years'][$year]), true) ? $preferredVersion : kb_exam_default_version($subject['years'][$year])) : null;
    return kb_exam_url($exam['slug'], $subject['slug'], $year, null, $version);
}

function kb_exam_resolve(array $catalogue, array $query): array
{
    $state = ['exam' => null, 'subject' => null, 'year' => null, 'paper' => null, 'version' => null, 'versions' => [], 'years' => [], 'error' => null];
    foreach (['exam', 'subject', 'year', 'paper', 'version', 'candidate', 'edition'] as $key) {
        if (isset($query[$key]) && !is_string($query[$key])) { $state['error'] = 'Invalid exam selection'; return $state; }
    }
    if (!isset($query['exam'])) {
        if (array_intersect(['subject', 'year', 'paper', 'version', 'candidate', 'edition'], array_keys($query))) $state['error'] = 'Choose an exam first';
        return $state;
    }
    $state['exam'] = $catalogue[$query['exam']] ?? null;
    if (!$state['exam']) { $state['error'] = 'Exam not found'; return $state; }
    if (isset($query['subject'])) {
        $state['subject'] = $state['exam']['subjects'][$query['subject']] ?? null;
        if (!$state['subject']) { $state['error'] = 'Subject not found'; return $state; }
    }
    $editionYear = null; $editionVersion = null;
    if (isset($query['edition'])) {
        if (!preg_match('/^(\d{4})\|(school|private)$/D', $query['edition'], $match)) { $state['error'] = 'Choose a valid paper version.'; return $state; }
        $editionYear = $match[1]; $editionVersion = $match[2];
    }
    $state['years'] = kb_exam_years($state['exam'], $state['subject']);
    $state['year'] = $editionYear ?? ($query['year'] ?? ($state['years'][0] ?? null));
    if (isset($query['year']) && !in_array($query['year'], $state['years'], true)) { $state['error'] = 'Exam year not found'; return $state; }
    if ($editionYear !== null && !in_array($editionYear, $state['years'], true)) { $state['error'] = 'Exam year not found'; return $state; }
    if (isset($query['paper']) && (!in_array($query['paper'], ['objectives', 'theory'], true) || !$state['subject'] || !$state['year'])) { $state['error'] = 'Paper not found'; return $state; }
    if (isset($query['version']) && isset($query['candidate']) && $query['version'] !== $query['candidate']) { $state['error'] = 'Choose one paper version.'; return $state; }
    $requestedVersion = $query['version'] ?? $query['candidate'] ?? $editionVersion;
    if ($requestedVersion === 'unspecified') $requestedVersion = 'school';
    if ($requestedVersion !== null && !in_array($requestedVersion, ['school', 'private'], true)) { $state['error'] = 'Paper version not found'; return $state; }
    $state['version'] = $requestedVersion;
    if ($state['subject'] && $state['year']) {
        $yearPapers = $state['subject']['years'][$state['year']];
        $state['versions'] = kb_exam_versions($yearPapers);
        $state['version'] = $state['version'] ?? kb_exam_default_version($yearPapers);
        if (!$state['version'] || !in_array($state['version'], $state['versions'], true)) { $state['error'] = 'This paper version is not available for the selected year.'; return $state; }
        $available = $yearPapers[$state['version']] ?? $yearPapers;
        $state['paper'] = $query['paper'] ?? (isset($available['objectives']) ? 'objectives' : 'theory');
    } elseif ($editionVersion !== null) {
        $state['version'] = $editionVersion;
    }
    return $state;
}

function kb_exam_outline(array $subject): array
{
    $topics = [];
    $years = array_keys($subject['years']);
    rsort($years, SORT_NUMERIC);
    foreach ($years as $year) {
        $yearPapers = $subject['years'][$year];
        foreach (kb_exam_versions($yearPapers) as $version) {
            $versionPapers = $yearPapers[$version] ?? $yearPapers;
            $paperTopics = [];
            foreach (['objectives' => 'Objectives', 'theory' => 'Theory'] as $type => $title) {
                if (isset($versionPapers[$type])) $paperTopics[] = ['title' => $title, 'slug' => $year . '-' . $version . '-' . $type];
            }
            $topics[] = ['title' => kb_exam_version_label($version, (string) $year), 'slug' => $year . '-' . $version, 'children' => $paperTopics];
        }
    }
    return [['title' => $subject['title'] . ' Past Questions', 'topics' => $topics]];
}
