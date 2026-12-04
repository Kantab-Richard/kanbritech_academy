<?php
declare(strict_types=1);
require_once __DIR__ . '/education.php';
require_once __DIR__ . '/education-library.php';

function kb_school_editor_rows(array $sections): array
{
    $rows = [];
    $walk = static function (array $topics, array $path, int $section, int $depth) use (&$walk, &$rows): void {
        foreach ($topics as $index => $topic) {
            $topicPath = array_merge($path, [$index]);
            $rows[] = ['topic' => $topic, 'path' => $topicPath, 'section' => $section, 'position' => $index + 1, 'depth' => $depth];
            $walk($topic['children'] ?? [], array_merge($topicPath, ['children']), $section, $depth + 1);
        }
    };
    foreach ($sections as $index => $section) $walk($section['topics'] ?? [], [$index, 'topics'], $index, 0);
    return $rows;
}

function kb_school_editor_snapshot(string $class, string $subject): array
{
    if (!kb_school_class($class) || !in_array($subject, array_column(kb_school_subjects($class), 'slug'), true)) throw new InvalidArgumentException('Choose a valid class and subject.');
    $text = file_get_contents(kb_education_file('school-outlines.json'));
    if ($text === false) throw new RuntimeException('Unable to read school lessons.');
    $data = json_decode($text, true, 64, JSON_THROW_ON_ERROR);
    $sections = $data['classes'][$class][$subject] ?? [];
    $rows = kb_school_editor_rows($sections);
    foreach ($rows as &$row) {
        if (($row['topic']['content_format'] ?? '') === 'html') $row['topic']['content'] = kb_school_rich_text_html((string) ($row['topic']['content'] ?? ''), $row['topic']['images'] ?? []);
    }
    unset($row);
    return ['data' => $data, 'sections' => $sections, 'rows' => $rows, 'revision' => hash('sha256', $text)];
}

function kb_school_editor_text(array $input, string $field, int $limit, bool $required = false): string
{
    if (!is_string($input[$field] ?? '')) throw new InvalidArgumentException('Invalid ' . $field . '.');
    $value = trim($input[$field] ?? '');
    if (($required && $value === '') || mb_strlen($value) > $limit) throw new InvalidArgumentException('Check ' . str_replace('_', ' ', $field) . '.');
    return $value;
}

function kb_school_editor_topic(array $input): array
{
    $topic = ['slug' => kb_school_editor_text($input, 'slug', 100, true), 'title' => kb_school_editor_text($input, 'title', 180, true), 'summary' => kb_school_editor_text($input, 'summary', 1000), 'content' => '', 'content_format' => 'html', 'status' => $input['status'] ?? 'draft'];
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $topic['slug'])) throw new InvalidArgumentException('Use lowercase letters, numbers and hyphens for the URL name.');
    if (!in_array($topic['status'], ['draft', 'published'], true)) throw new InvalidArgumentException('Choose draft or published.');
    $images = $input['images'] ?? [];
    if (!is_array($images) || !array_is_list($images) || count($images) > 12) throw new InvalidArgumentException('A lesson may contain up to 12 images.');
    $topic['images'] = [];
    foreach ($images as $image) {
        if (!is_array($image) || !kb_school_image_url($image['src'] ?? null)) throw new InvalidArgumentException('Choose an uploaded lesson image.');
        $wrap = in_array($image['wrap'] ?? 'inline', ['inline', 'left', 'right', 'top-bottom'], true) ? ($image['wrap'] ?? 'inline') : 'inline';
        $align = in_array($image['align'] ?? 'center', ['left', 'center', 'right'], true) ? ($image['align'] ?? 'center') : 'center';
        $width = filter_var($image['width'] ?? 70, FILTER_VALIDATE_INT);
        if ($width === false || $width < 20 || $width > 100 || $width % 10 !== 0) $width = 70;
        $position = ($image['position'] ?? 'flow') === 'pinned' ? 'pinned' : 'flow';
        $topic['images'][] = ['src' => $image['src'], 'alt' => kb_school_editor_text($image, 'alt', 300, true), 'caption' => kb_school_editor_text($image, 'caption', 500), 'wrap' => $wrap, 'align' => $align, 'width' => $width, 'position' => $position];
    }
    $topic['content'] = kb_school_rich_text_html(kb_school_editor_text($input, 'content', 100000), $topic['images']);
    $practice = $input['practice'] ?? [];
    if (!is_array($practice) || !array_is_list($practice) || count($practice) > 20) throw new InvalidArgumentException('Add up to 20 practice questions per lesson.');
    $topic['practice'] = [];
    foreach ($practice as $item) {
        if (!is_array($item)) throw new InvalidArgumentException('Check the lesson practice questions.');
        $prompt = kb_school_editor_text($item, 'prompt', 600, true);
        $choices = $item['choices'] ?? [];
        if (!is_array($choices) || !array_is_list($choices) || count($choices) > 4) throw new InvalidArgumentException('Each practice question can have up to four answer choices.');
        $cleanChoices = [];
        foreach ($choices as $choice) {
            if (!is_string($choice)) throw new InvalidArgumentException('Check the answer choices.');
            $cleanChoices[] = trim($choice);
        }
        while ($cleanChoices && end($cleanChoices) === '') array_pop($cleanChoices);
        if (count($cleanChoices) < 2 || in_array('', $cleanChoices, true)) throw new InvalidArgumentException('Each practice question needs at least two complete answer choices.');
        $answer = filter_var($item['answer'] ?? null, FILTER_VALIDATE_INT);
        if ($answer === false || $answer < 0 || $answer >= count($cleanChoices)) throw new InvalidArgumentException('Choose a correct answer that has an option.');
        $topic['practice'][] = ['prompt' => $prompt, 'choices' => $cleanChoices, 'answer' => $answer, 'explanation' => kb_school_editor_text($item, 'explanation', 700)];
    }
    $theory = $input['theory'] ?? [];
    if (!is_array($theory) || !array_is_list($theory) || count($theory) > 20) throw new InvalidArgumentException('Add up to 20 theory questions per lesson.');
    $topic['theory'] = [];
    foreach ($theory as $item) {
        if (!is_array($item)) throw new InvalidArgumentException('Check the theory questions.');
        $prompt = kb_school_editor_text($item, 'prompt', 600, true);
        $answer = kb_school_editor_text($item, 'answer', 4000, true);
        $marks = filter_var($item['marks'] ?? 0, FILTER_VALIDATE_INT);
        if ($marks === false || $marks < 0 || $marks > 20) throw new InvalidArgumentException('Marks must be a whole number from 0 to 20.');
        $topic['theory'][] = ['prompt' => $prompt, 'answer' => $answer, 'marking_points' => kb_school_editor_text($item, 'marking_points', 1500), 'marks' => $marks];
    }
    if ($topic['status'] === 'published' && trim(html_entity_decode(strip_tags($topic['content']), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') throw new InvalidArgumentException('Add lesson content before publishing.');
    return $topic;
}

function kb_school_editor_update(array $snapshot, array $input): array
{
    $class = $input['class']; $subject = $input['subject'];
    $sections = $snapshot['sections'];
    $original = kb_school_editor_text($input, 'original_slug', 100);
    $existing = null;
    foreach ($snapshot['rows'] as $row) if ($row['topic']['slug'] === $original) $existing = $row;
    if ($original !== '' && !$existing) throw new InvalidArgumentException('Lesson not found. Reload the subject.');
    if (($input['action'] ?? '') === 'delete') {
        if (!$existing) throw new InvalidArgumentException('Choose a saved lesson to remove.');
        if (!empty($existing['topic']['children'])) throw new InvalidArgumentException('Remove or move the child lessons first.');
        $container =& $sections;
        foreach (array_slice($existing['path'], 0, -1) as $part) $container =& $container[$part];
        array_splice($container, end($existing['path']), 1);
    } else {
        $topic = kb_school_editor_topic($input);
        if ($existing && $original !== $topic['slug']) throw new InvalidArgumentException('The URL name of an existing lesson cannot change.');
        foreach ($snapshot['rows'] as $row) if ($row['topic']['slug'] === $topic['slug'] && $row['topic']['slug'] !== $original) throw new InvalidArgumentException('This URL name is already used in this subject.');
        $section = $input['section'] ?? null;
        if ($section === 'new') {
            $title = kb_school_editor_text($input, 'section_title', 180, true);
            foreach ($sections as $candidate) if ($candidate['title'] === $title) throw new InvalidArgumentException('A section with this title already exists.');
            $sections[] = ['title' => $title, 'topics' => []];
            $section = count($sections) - 1;
        } elseif (!is_int($section) || !isset($sections[$section])) throw new InvalidArgumentException('Choose a section or create a new one.');
        if (!is_int($input['position'] ?? null) || $input['position'] < 1 || $input['position'] > 10000) throw new InvalidArgumentException('Choose a positive lesson position.');
        if ($existing) {
            $container =& $sections;
            foreach (array_slice($existing['path'], 0, -1) as $part) $container =& $container[$part];
            array_splice($container, end($existing['path']), 1);
            $topic = array_replace($existing['topic'], $topic);
        }
        if (!$existing || $section !== $existing['section']) $container =& $sections[$section]['topics'];
        array_splice($container, min($input['position'] - 1, count($container)), 0, [$topic]);
    }
    $data = $snapshot['data'];
    $data['classes'][$class][$subject] = $sections;
    return $data;
}

function kb_school_editor_upload(array $upload): array
{
    if (in_array($upload['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new InvalidArgumentException('The image exceeds the server upload limit. Choose a smaller image.');
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) throw new InvalidArgumentException('Choose an image to upload.');
    if (filesize($upload['tmp_name']) > 4 * 1024 * 1024) throw new InvalidArgumentException('Choose an image smaller than 4 MB.');
    $image = @getimagesize($upload['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$image || !isset($extensions[$mime]) || ($image['mime'] ?? '') !== $mime || $image[0] > 8000 || $image[1] > 8000 || $image[0] * $image[1] > 25000000) throw new InvalidArgumentException('Upload a valid JPG, PNG or WebP image up to 8000 pixels per side and 25 megapixels.');
    $relative = '/assets/images/school/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $directory = dirname(__DIR__) . '/assets/images/school';
    kb_ensure_directory($directory);
    $destination = dirname(__DIR__) . $relative;
    kb_audit_watch('files', 'school.upload_image', $relative, static fn (): ?array => kb_audit_file_snapshot($destination));
    if (!move_uploaded_file($upload['tmp_name'], $destination)) throw new RuntimeException('Unable to store the image.');
    if (!chmod($destination, 0644)) throw new RuntimeException('Unable to set public image permissions.');
    return ['src' => $relative, 'alt' => '', 'caption' => ''];
}
