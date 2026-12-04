<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/learning-library.php';
require_once dirname(__DIR__) . '/includes/admin-audit.php';
kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' && ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405); }
$input = $_SERVER['REQUEST_METHOD'] === 'POST' ? kb_request_input() : $_GET;
if ($_SERVER['REQUEST_METHOD'] === 'POST') kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);

try {
    $catalogue = kb_library_catalogue();
    $catalogueText = kb_library_catalogue_text();
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        kb_json_response(['success' => true, 'categories' => kb_library_categories(), 'resources' => kb_library_resources(true), 'revision' => hash('sha256', $catalogueText)]);
    }
    $action = (string) ($input['action'] ?? 'save');
    if (!in_array($action, ['save', 'delete'], true)) throw new InvalidArgumentException('Unknown library action.');
    if (!is_string($input['revision'] ?? null) || !hash_equals(hash('sha256', $catalogueText), $input['revision'])) throw new UnexpectedValueException('The library changed. Reload it before saving.');
    $slug = trim((string) ($input['original_slug'] ?? ''));
    $index = null;
    foreach ($catalogue['resources'] as $i => $resource) if (($resource['slug'] ?? '') === $slug && $slug !== '') $index = $i;
    if ($slug !== '' && $index === null) throw new InvalidArgumentException('Resource not found. Reload the library.');
    if ($action === 'delete' && $index === null) throw new InvalidArgumentException('Choose a saved resource to remove.');
    $existing = $index === null ? null : $catalogue['resources'][$index];
    $record = $action === 'save' ? kb_library_validate_record($input, $existing) : null;
    if ($record && $existing === null) foreach ($catalogue['resources'] as $resource) if (($resource['slug'] ?? '') === $record['slug']) throw new InvalidArgumentException('A resource with this title already exists.');
    $uploadProvided = isset($_FILES['resource']) && ($_FILES['resource']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $coverProvided = isset($_FILES['cover']) && ($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    if ($action === 'save' && !$uploadProvided && $existing === null) throw new InvalidArgumentException('Choose a file for this new resource.');
    if ($action === 'save' && !$uploadProvided && $existing !== null) {
        $extension = strtolower(pathinfo((string) ($existing['file'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, kb_library_categories()[$record['category']]['extensions'], true)) throw new InvalidArgumentException('Upload a file compatible with the selected category.');
    }
    $targetSlug = $existing['slug'] ?? $record['slug'];
    kb_audit_watch('files', 'library.' . $action, 'library/' . $targetSlug, static fn (): ?array => kb_audit_file_snapshot(kb_library_catalogue_path()));
    if ($action === 'delete') {
        array_splice($catalogue['resources'], $index, 1);
    } else {
        if ($uploadProvided) $record = array_merge($record, kb_library_upload($_FILES['resource'], $record['category']));
        else $record = array_merge($record, ['file' => $existing['file'], 'original_name' => $existing['original_name'], 'bytes' => $existing['bytes']]);
        if ($coverProvided) $record = array_merge($record, kb_library_upload_cover($_FILES['cover']));
        elseif ($existing) $record = array_merge($record, ['cover_file' => $existing['cover_file'] ?? '', 'cover_name' => $existing['cover_name'] ?? '']);
        else $record = array_merge($record, ['cover_file' => '', 'cover_name' => '']);
        $record['created_at'] = $existing['created_at'] ?? gmdate('Y-m-d\TH:i:s\Z');
        $record['updated_at'] = gmdate('Y-m-d\TH:i:s\Z');
        if ($index === null) $catalogue['resources'][] = $record;
        else $catalogue['resources'][$index] = $record;
    }
    kb_library_save_catalogue($catalogue, $input['revision']);
    kb_json_response(['success' => true, 'message' => $action === 'delete' ? 'Resource removed from the library.' : 'Resource saved.', 'resources' => kb_library_resources(true), 'revision' => hash('sha256', kb_library_catalogue_text())]);
} catch (UnexpectedValueException $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 409);
} catch (InvalidArgumentException|JsonException|TypeError $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Library operation failed: ' . $error->getMessage());
    kb_json_response(['success' => false, 'message' => 'Unable to save the library resource. Check the private PHP error log.'], 500);
}
