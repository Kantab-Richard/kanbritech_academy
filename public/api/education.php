<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/education-library.php';
kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!in_array($method, ['GET', 'POST'], true)) { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405); }
$input = $method === 'POST' ? kb_request_input() : $_GET;
if ($method === 'POST') kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);
try {
    if ($method === 'GET' && !isset($input['file'])) kb_json_response(['success' => true, 'files' => kb_education_files()]);
    if (!is_string($input['file'] ?? null)) throw new InvalidArgumentException('Select a file.');
    $path = kb_education_file($input['file']);
    if ($method === 'POST') {
        if (!is_string($input['content'] ?? null) || !is_string($input['revision'] ?? null)) throw new InvalidArgumentException('Missing content or revision.');
        kb_audit_watch('files', 'education.save_file', 'content/' . $input['file'], static fn (): ?array => kb_audit_file_snapshot($path));
        $revision = kb_education_save($input['file'], $input['content'], $input['revision']);
        kb_json_response(['success' => true, 'revision' => $revision, 'message' => 'Saved. A backup of the previous file was retained.']);
    }
    $content = (string) file_get_contents($path);
    kb_json_response(['success' => true, 'content' => $content, 'revision' => hash('sha256', $content)]);
} catch (UnexpectedValueException $exception) {
    kb_json_response(['success' => false, 'message' => $exception->getMessage()], 409);
} catch (InvalidArgumentException|JsonException|TypeError $exception) {
    kb_json_response(['success' => false, 'message' => $exception->getMessage()], 422);
}
