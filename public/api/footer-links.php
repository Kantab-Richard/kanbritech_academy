<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
require_once dirname(__DIR__) . '/includes/admin-audit.php';
require_once dirname(__DIR__) . '/includes/site-footer.php';
kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($method, ['GET', 'POST'], true)) { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405); }

function kb_footer_revision(): string
{
    $text = file_get_contents(kb_academy_footer_path());
    if ($text === false) throw new RuntimeException('Unable to read the footer settings.');
    return hash('sha256', $text);
}

function kb_footer_save(array $links, string $revision): string
{
    if (!array_is_list($links) || count($links) > 60) throw new InvalidArgumentException('Footer supports up to 60 links.');
    $clean = [];
    foreach ($links as $link) {
        if (!is_array($link)) throw new InvalidArgumentException('Check the footer link fields.');
        $section = trim((string) ($link['section'] ?? ''));
        $label = trim((string) ($link['label'] ?? ''));
        $url = trim((string) ($link['url'] ?? ''));
        if ($section === '' || mb_strlen($section) > 40) throw new InvalidArgumentException('Each link needs a section name up to 40 characters.');
        if ($label === '' || mb_strlen($label) > 70) throw new InvalidArgumentException('Each link needs a label up to 70 characters.');
        if (!preg_match('~^/(?!/)[A-Za-z0-9/_?&=#.%+-]{1,260}$~D', $url)) throw new InvalidArgumentException('Footer links must point to a valid page on this website.');
        $clean[] = ['section' => $section, 'label' => $label, 'url' => $url, 'active' => !empty($link['active'])];
    }
    $path = kb_academy_footer_path();
    kb_ensure_directory(kb_storage_path('cache'));
    $lockPath = kb_storage_path('cache/footer-links.lock');
    $lock = @fopen($lockPath, 'c');
    if ($lock === false) $lock = @fopen(rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'kanbritech-footer-' . hash('sha256', kb_app_root()) . '.lock', 'c');
    if ($lock === false || !flock($lock, LOCK_EX)) { if (is_resource($lock)) fclose($lock); throw new RuntimeException('Unable to lock footer settings for saving.'); }
    $temporary = null;
    try {
        $previous = file_get_contents($path);
        if ($previous === false || !hash_equals(hash('sha256', $previous), $revision)) throw new UnexpectedValueException('Footer settings changed. Reload the page before saving.');
        $next = json_encode(['links' => $clean], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
        kb_ensure_directory(kb_storage_path('backups/footer-links'));
        $backup = kb_storage_path('backups/footer-links/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '.json');
        if (file_put_contents($backup, $previous, LOCK_EX) === false) throw new RuntimeException('Unable to create a backup of the current footer.');
        $temporary = tempnam(dirname($path), '.footer-links-');
        if (!$temporary || file_put_contents($temporary, $next, LOCK_EX) === false) throw new RuntimeException('Unable to prepare the footer settings.');
        $permissions = fileperms($path);
        if ($permissions !== false) chmod($temporary, $permissions & 0777);
        if (!rename($temporary, $path)) throw new RuntimeException('Unable to save the footer settings.');
        $temporary = null;
        return hash('sha256', $next);
    } finally {
        if ($temporary && is_file($temporary)) unlink($temporary);
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

try {
    if ($method === 'GET') kb_json_response(['success' => true, 'links' => kb_academy_footer_data()['links'], 'revision' => kb_footer_revision()]);
    $input = kb_request_input();
    kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);
    if (!is_array($input['links'] ?? null) || !is_string($input['revision'] ?? null)) throw new InvalidArgumentException('Footer links or revision are missing.');
    $path = kb_academy_footer_path();
    kb_audit_watch('files', 'site.update_footer', 'content/footer-links.json', static fn (): ?array => kb_audit_file_snapshot($path));
    $revision = kb_footer_save($input['links'], $input['revision']);
    kb_audit_finish(true);
    kb_json_response(['success' => true, 'links' => kb_academy_footer_data()['links'], 'revision' => $revision, 'message' => 'Footer links saved. A backup was retained.']);
} catch (UnexpectedValueException $error) {
    if (isset($GLOBALS['kb_audit_watch'])) kb_audit_finish(false);
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 409);
} catch (InvalidArgumentException|JsonException|TypeError $error) {
    if (isset($GLOBALS['kb_audit_watch'])) kb_audit_finish(false);
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    if (isset($GLOBALS['kb_audit_watch'])) kb_audit_finish(false);
    error_log('Footer update failed: ' . $error->getMessage());
    kb_json_response(['success' => false, 'message' => 'Unable to update footer links. Check the private PHP error log.'], 500);
}
