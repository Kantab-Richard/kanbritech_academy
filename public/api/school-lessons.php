<?php
declare(strict_types=1);
// PHP warnings must never be printed into this JSON endpoint's response body.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/school-editor.php';
kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405); }
$input = $method === 'POST' ? kb_request_input() : $_GET;
if ($method === 'POST') kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);
try {
    if ($method === 'GET' && ($input['action'] ?? '') === 'export') {
        if (!is_string($input['class'] ?? null) || !is_string($input['subject'] ?? null) || !is_string($input['topic'] ?? null)) throw new InvalidArgumentException('Choose a saved lesson to export.');
        $snapshot = kb_school_editor_snapshot($input['class'], $input['subject']);
        foreach ($snapshot['rows'] as $row) {
            if ($row['topic']['slug'] === $input['topic']) {
                require_once dirname(__DIR__) . '/includes/school-word-export.php';
                kb_school_word_export($row['topic'], $input['class'], $input['subject']);
            }
        }
        throw new InvalidArgumentException('Lesson not found. Reload the subject and try again.');
    }
    if ($method === 'GET' && !isset($input['class'])) {
        $groups = kb_school_groups();
        foreach ($groups as &$group) foreach ($group['classes'] as &$class) $class['subjects'] = kb_school_subjects($class['slug']);
        unset($group, $class);
        kb_json_response(['success' => true, 'groups' => $groups]);
    }
    if ($method === 'POST' && ($input['action'] ?? '') === 'upload') kb_json_response(['success' => true, 'image' => kb_school_editor_upload($_FILES['image'] ?? [])]);
    if (!is_string($input['class'] ?? null) || !is_string($input['subject'] ?? null)) throw new InvalidArgumentException('Choose a class and subject.');
    $snapshot = kb_school_editor_snapshot($input['class'], $input['subject']);
    if ($method === 'GET') {
        unset($snapshot['data']);
        kb_json_response(['success' => true] + $snapshot);
    }
    if (($input['action'] ?? '') === 'preview') {
        $topic = kb_school_editor_topic($input);
        kb_json_response(['success' => true, 'html' => kb_school_lesson_html($topic) . kb_school_practice_html($topic) . kb_school_theory_html($topic)]);
    }
    if (!in_array($input['action'] ?? '', ['save', 'delete'], true)) throw new InvalidArgumentException('Unknown lesson action.');
    if (!is_string($input['revision'] ?? null)) throw new InvalidArgumentException('Reload the subject before saving.');
    kb_audit_watch('files', 'school.' . $input['action'], 'school/' . $input['class'] . '/' . $input['subject'] . '/' . (is_string($input['original_slug'] ?? null) && $input['original_slug'] !== '' ? $input['original_slug'] : (is_string($input['slug'] ?? null) ? $input['slug'] : 'lesson')), static fn (): array => kb_school_editor_snapshot($input['class'], $input['subject'])['sections']);
    $data = kb_school_editor_update($snapshot, $input);
    $text = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    $revision = kb_education_save('school-outlines.json', $text, $input['revision']);
    kb_json_response(['success' => true, 'revision' => $revision, 'message' => $input['action'] === 'delete' ? 'Lesson removed. A backup was retained.' : 'Lesson saved. A backup was retained.']);
} catch (UnexpectedValueException $exception) {
    kb_json_response(['success' => false, 'message' => $exception->getMessage()], 409);
} catch (InvalidArgumentException|JsonException|TypeError $exception) {
    kb_json_response(['success' => false, 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    $action = $input['action'] ?? '';
    $message = kb_is_production()
        ? ($action === 'export' ? 'The Word document could not be created. Please try again.' : ($action === 'upload' ? 'The image could not be uploaded. Check image storage permissions and try again.' : 'The lesson could not be saved. Check file storage permissions and try again.'))
        : $exception->getMessage();
    kb_json_response(['success' => false, 'message' => $message], 500);
}
