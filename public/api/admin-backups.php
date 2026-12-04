<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/admin-backups.php';
kb_start_session();
$actor = kb_require_admin_user(true);
$pdo = kb_audit_database();
$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = strtolower((string) ($_GET['action'] ?? 'list'));

if ($method === 'GET' && $action === 'download') {
    try {
        $path = kb_backup_archive_path((string) ($_GET['id'] ?? ''));
        header('Content-Type: application/zip');
        header('Content-Length: ' . filesize($path));
        header('Content-Disposition: attachment; filename="kanbritech-backup-' . basename($path) . '"');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    } catch (Throwable) { http_response_code(404); exit('Backup not found.'); }
}
if ($method === 'GET') {
    try { kb_json_response(['success' => true, 'backups' => kb_backup_list()]); }
    catch (Throwable $error) { error_log('Backup listing failed: ' . $error->getMessage()); kb_json_response(['success' => false, 'message' => 'Unable to read backups.'], 500); }
}
if ($method !== 'POST') { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Unsupported request method.'], 405); }
$input = kb_request_input();
kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);
kb_require_rate_limit('admin:backups:' . (int) $actor['id'] . ':' . kb_client_ip(), 10, 300, true);
kb_consume_rate_limit('admin:backups:' . (int) $actor['id'] . ':' . kb_client_ip(), 10, 300);
$action = strtolower((string) ($input['action'] ?? ''));

try {
    if ($action === 'create') {
        $backup = kb_backup_create($pdo, $actor);
        kb_audit_insert($pdo, $actor, 'database', 'backup.create', $backup['id'], 'success', ['fields' => [['field' => 'archive_bytes', 'before' => null, 'after' => $backup['bytes']], ['field' => 'content_files', 'before' => null, 'after' => count($backup['manifest']['files'])]], 'omitted' => 0]);
        kb_json_response(['success' => true, 'message' => 'Backup created.', 'backup' => ['id' => $backup['id'], 'bytes' => $backup['bytes'], 'created_at' => $backup['manifest']['created_at']]], 201);
    }
    if ($action === 'delete') {
        $path = kb_backup_archive_path((string) ($input['id'] ?? ''));
        $id = basename($path, '.zip');
        if (!unlink($path)) throw new RuntimeException('Unable to delete the selected backup.');
        kb_audit_insert($pdo, $actor, 'database', 'backup.delete', $id, 'success', ['fields' => [['field' => 'archive', 'before' => 'present', 'after' => 'deleted']], 'omitted' => 0]);
        kb_json_response(['success' => true, 'message' => 'Backup deleted.']);
    }
    if (in_array($action, ['restore', 'restore_upload'], true)) {
        if (($input['confirmation'] ?? '') !== 'RESTORE') throw new InvalidArgumentException('Type RESTORE to confirm replacement of current data.');
        $uploaded = false;
        if ($action === 'restore_upload') {
            $file = $_FILES['backup_file'] ?? [];
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) throw new InvalidArgumentException('Choose a valid ZIP backup file.');
            if ((int) ($file['size'] ?? 0) > 2147483648) throw new InvalidArgumentException('The backup archive exceeds the 2 GB upload limit.');
            kb_ensure_directory(kb_backup_root());
            $path = kb_backup_root() . DIRECTORY_SEPARATOR . '.upload-' . bin2hex(random_bytes(8)) . '.zip';
            if (!move_uploaded_file($file['tmp_name'], $path)) throw new RuntimeException('Unable to stage the uploaded backup.');
            $uploaded = true;
        } else {
            $path = kb_backup_archive_path((string) ($input['id'] ?? ''));
        }
        try { $result = kb_backup_restore_archive($pdo, $path, $actor); }
        finally { if ($uploaded && is_file($path)) unlink($path); }
        kb_json_response(['success' => true, 'message' => 'Backup restored. A safety backup of the previous state was created.', 'restore' => $result]);
    }
    kb_json_response(['success' => false, 'message' => 'Unknown backup action.'], 422);
} catch (InvalidArgumentException $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Admin backup operation failed: ' . $error->getMessage());
    kb_json_response(['success' => false, 'message' => 'The backup operation could not be completed. Check the private PHP error log.'], 500);
}
