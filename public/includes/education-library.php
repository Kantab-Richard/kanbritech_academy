<?php
declare(strict_types=1);

function kb_education_files(): array
{
    $files = ['school-subjects.json', 'school-outlines.json'];
    $root = kb_content_path('past-questions');
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!$file->isFile() || $file->isLink() || !in_array(strtolower($file->getExtension()), ['json', 'txt'], true)) continue;
        $relative = 'past-questions/' . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (str_contains($relative, '/imports/') || str_contains($relative, 'previous-import')) continue;
        $files[] = $relative;
    }
    sort($files);
    return $files;
}

function kb_education_file(string $relative): string
{
    if (!in_array($relative, kb_education_files(), true)) throw new InvalidArgumentException('Choose an existing educational content file.');
    $root = realpath(kb_content_path());
    $path = realpath(kb_content_path($relative));
    if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || is_link(kb_content_path($relative))) throw new InvalidArgumentException('Invalid content path.');
    return $path;
}

function kb_education_validate(string $relative, string $text): void
{
    if (strlen($text) > 2000000) throw new InvalidArgumentException('Content exceeds 2 MB.');
    if (!str_ends_with($relative, '.json')) return;
    $object = json_decode($text, false, 64, JSON_THROW_ON_ERROR);
    if (!$object instanceof stdClass) throw new InvalidArgumentException('Content must be a JSON object.');
    $data = json_decode($text, true, 64, JSON_THROW_ON_ERROR);
    // Check collection and text fields before allowing them into the shared renderers.
    $walk = static function (array $node) use (&$walk): void {
        foreach ($node as $key => $value) {
            if (in_array($key, ['title', 'slug', 'summary', 'content', 'content_format', 'prompt', 'suggested_answer', 'marking_points', 'text', 'label', 'icon', 'color', 'group', 'file', 'questions_file', 'source_url', 'source_name', 'instructions', 'source_note', 'overview', 'attribution', 'solution', 'note', 'marking_unavailable', 'src', 'alt', 'section', 'context'], true) && !is_string($value)) throw new InvalidArgumentException($key . ' must be text.');
            if ($key === 'answer' && !is_string($value) && !is_int($value)) throw new InvalidArgumentException('answer must be text or a valid choice number.');
            if (in_array($key, ['classes', 'subjects', 'exams', 'years', 'questions', 'topics', 'children', 'parts', 'options', 'sections', 'contexts', 'table', 'headers', 'rows', 'diagram', 'theory'], true) && !is_array($value)) throw new InvalidArgumentException($key . ' must be a collection.');
            if (is_array($value)) $walk($value);
        }
    };
    $walk($data);
    if ($relative === 'school-outlines.json') {
        if (!isset($data['classes']) || !is_array($data['classes'])) throw new InvalidArgumentException('School outlines require classes.');
        require_once __DIR__ . '/education.php';
        $topics = static function (array $items, array &$slugs) use (&$topics): void {
            foreach ($items as $topic) {
                if (!is_array($topic) || empty($topic['title']) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $topic['slug'] ?? '') || isset($slugs[$topic['slug']])) throw new InvalidArgumentException('Each lesson needs a title and unique URL slug.');
                if (isset($topic['content_format']) && !in_array($topic['content_format'], ['plain', 'html'], true)) throw new InvalidArgumentException('Lesson content format is invalid.');
                $slugs[$topic['slug']] = true;
                if (isset($topic['status']) && !in_array($topic['status'], ['draft', 'published'], true)) throw new InvalidArgumentException('Lesson status must be draft or published.');
                if (isset($topic['images'])) {
                    if (!is_array($topic['images']) || count($topic['images']) > 12) throw new InvalidArgumentException('A lesson may contain up to 12 images.');
                    foreach ($topic['images'] as $image) {
                        if (!is_array($image) || !kb_school_image_url($image['src'] ?? null) || !is_string($image['alt'] ?? null) || !is_string($image['caption'] ?? '')) throw new InvalidArgumentException('Choose a valid uploaded lesson image with alternative text.');
                    }
                }
                $topics($topic['children'] ?? [], $slugs);
            }
        };
        foreach ($data['classes'] as $class => $subjects) {
            if (!kb_school_class($class) || !is_array($subjects)) throw new InvalidArgumentException('Unknown school class.');
            foreach ($subjects as $subject => $sections) {
                if (!in_array($subject, array_column(kb_school_subjects($class), 'slug'), true) || !is_array($sections)) throw new InvalidArgumentException('Unknown subject for this class.');
                $slugs = [];
                foreach ($sections as $section) {
                    if (!is_array($section) || empty($section['title']) || !isset($section['topics'])) throw new InvalidArgumentException('Each section needs title and topics.');
                    $topics($section['topics'], $slugs);
                }
            }
        }
    } elseif ($relative === 'school-subjects.json') {
        if (!isset($data['classes'], $data['subjects'])) throw new InvalidArgumentException('Subject catalogue requires classes and subjects.');
        foreach ($data['subjects'] as $subject) {
            if (!is_array($subject) || empty($subject['title']) || !isset($subject['icon'])) throw new InvalidArgumentException('Subjects need a title and icon.');
        }
        foreach ($data['classes'] as $subjects) {
            if (!is_array($subjects)) throw new InvalidArgumentException('Class subjects must be a list.');
            foreach ($subjects as $slug) if (!is_string($slug) || !isset($data['subjects'][$slug])) throw new InvalidArgumentException('Unknown subject in class.');
        }
    } elseif ($relative === 'past-questions/catalogue.json') {
        if (!isset($data['exams']) || !is_array($data['exams'])) throw new InvalidArgumentException('Exam catalogue requires exams.');
        foreach ($data['exams'] as $exam) {
            if (!is_array($exam) || empty($exam['title']) || !isset($exam['subjects'])) throw new InvalidArgumentException('Each exam requires title and subjects.');
            foreach ($exam['subjects'] as $subject) {
                if (!is_array($subject) || empty($subject['title'])) throw new InvalidArgumentException('Each exam subject requires a title.');
                foreach ($subject['years'] ?? [] as $papers) {
                    if (!is_array($papers)) throw new InvalidArgumentException('Year papers must be a collection.');
                    foreach (array_keys($papers) as $paperGroup) if (!in_array($paperGroup, ['school', 'private', 'unspecified', 'objectives', 'theory'], true)) throw new InvalidArgumentException('Use the School or Private version for year papers.');
                    $paperGroups = [];
                    foreach (['school', 'private', 'unspecified'] as $version) {
                        if (isset($papers[$version])) {
                            if (!is_array($papers[$version])) throw new InvalidArgumentException('Paper version groups must be collections.');
                            $paperGroups[] = $papers[$version];
                        }
                    }
                    if (isset($papers['objectives']) || isset($papers['theory'])) $paperGroups[] = array_intersect_key($papers, ['objectives' => true, 'theory' => true]);
                    foreach ($paperGroups as $paperGroup) foreach ($paperGroup as $paper) {
                        if (!is_array($paper)) throw new InvalidArgumentException('Each paper must be an object.');
                        foreach (['questions_file', 'file'] as $field) if (isset($paper[$field])) {
                            if (!is_string($paper[$field]) || str_contains($paper[$field], '..') || str_contains($paper[$field], '\\')) throw new InvalidArgumentException('Paper file paths must be safe relative paths.');
                            kb_education_file('past-questions/' . $paper[$field]);
                        }
                    }
                }
            }
        }
    } else {
        if (empty($data['questions']) || !is_array($data['questions'])) throw new InvalidArgumentException('A paper requires questions.');
        $numbers = [];
        foreach ($data['questions'] as $question) {
            if (!is_array($question) || !is_int($question['number'] ?? null) || $question['number'] < 1 || isset($numbers[$question['number']]) || !is_string($question['prompt'] ?? null)) throw new InvalidArgumentException('Questions need unique positive numbers and prompt text.');
            $numbers[$question['number']] = true;
            foreach ($question['options'] ?? [] as $option) if (!is_string($option)) throw new InvalidArgumentException('Answer options must be text.');
        }
    }
}

function kb_education_save(string $relative, string $text, string $revision): string
{
    kb_education_validate($relative, $text);
    $path = kb_education_file($relative);
    kb_ensure_directory(kb_storage_path('cache'));
    $lockPath = kb_storage_path('cache/education-write.lock');
    $lock = @fopen($lockPath, 'c');
    if ($lock === false) {
        // Some hosting and Windows PHP configurations deny locks inside the site tree.
        $lockPath = rtrim(sys_get_temp_dir(), '\/') . DIRECTORY_SEPARATOR . 'kanbritech-education-' . hash('sha256', kb_app_root()) . '.lock';
        $lock = @fopen($lockPath, 'c');
    }
    if ($lock === false) throw new RuntimeException('Unable to open the content lock. Check storage/cache and temporary folder permissions.');
    if (!flock($lock, LOCK_EX)) { fclose($lock); throw new RuntimeException('Unable to lock content. Check PHP file-lock support and folder permissions.'); }
    $temporary = null;
    try {
        $previous = file_get_contents($path);
        if ($previous === false || !hash_equals(hash('sha256', $previous), $revision)) throw new UnexpectedValueException('This file changed. Reload it before saving.');
        kb_ensure_directory(kb_storage_path('backups/education'));
        $backup = kb_storage_path('backups/education/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '-' . basename($path));
        if (file_put_contents($backup, $previous, LOCK_EX) === false) throw new RuntimeException('Unable to create backup.');
        $temporary = tempnam(dirname($path), '.education-');
        if (!$temporary || file_put_contents($temporary, $text, LOCK_EX) === false) throw new RuntimeException('Unable to save content.');
        chmod($temporary, fileperms($path) & 0777);
        if (!rename($temporary, $path)) throw new RuntimeException('Unable to replace content file.');
        return hash('sha256', $text);
    } finally {
        if ($temporary && is_file($temporary)) unlink($temporary);
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}
