<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
require dirname(__DIR__) . '/includes/homepage-slides.php';
require dirname(__DIR__) . '/includes/admin-audit.php';
kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($method, ['GET', 'POST'], true)) { header('Allow: GET, POST'); kb_json_response(['success' => false, 'message' => 'Method not allowed.'], 405); }

function kb_homepage_slide_clean(array $input, ?array $existing): array
{
    $fields = [];
    foreach (['eyebrow' => 80, 'title' => 100, 'description' => 360, 'button_label' => 40, 'button_url' => 260] as $key => $max) {
        $value = trim((string) ($input[$key] ?? ''));
        if ($value === '' || mb_strlen($value) > $max) throw new InvalidArgumentException('Complete every slide field within its character limit.');
        $fields[$key] = $value;
    }
    if (!preg_match('~^/(?!/)[A-Za-z0-9/_?&=#.%+-]{1,259}$~D', $fields['button_url'])) throw new InvalidArgumentException('Button destination must be a page on this website, starting with /.');
    return ['id' => $existing['id'] ?? bin2hex(random_bytes(12))] + $fields + ['image' => (string) ($existing['image'] ?? '/assets/images/home-hero/bece-bg.svg'), 'subject_image' => (string) ($existing['subject_image'] ?? ''), 'subject_image_mode' => (string) ($existing['subject_image_mode'] ?? 'cutout'), 'active' => !empty($input['active'])];
}

function kb_homepage_png_has_transparency(string $path): bool
{
    $handle = @fopen($path, 'rb');
    if ($handle === false) return false;
    try {
        if (fread($handle, 8) !== "\x89PNG\r\n\x1a\n") return false;
        for ($i = 0; $i < 256 && !feof($handle); $i++) {
            $lengthBytes = fread($handle, 4);
            $type = fread($handle, 4);
            if (strlen($lengthBytes) !== 4 || strlen($type) !== 4) return false;
            $length = unpack('Nlength', $lengthBytes)['length'];
            if ($length > 8 * 1024 * 1024) return false;
            if ($type === 'tRNS') return true;
            if ($type === 'IHDR') {
                $header = fread($handle, 13);
                if (strlen($header) !== 13) return false;
                $colorType = ord($header[9]);
                if (in_array($colorType, [4, 6], true)) return true;
                if (fseek($handle, $length - 13 + 4, SEEK_CUR) !== 0) return false;
                continue;
            }
            if ($type === 'IEND') return false;
            if (fseek($handle, $length + 4, SEEK_CUR) !== 0) return false;
        }
        return false;
    } finally {
        fclose($handle);
    }
}

try {
    $currentText = kb_homepage_slide_text();
    $slides = kb_homepage_slide_data();
    $revision = hash('sha256', $currentText);
    if ($method === 'GET') kb_json_response(['success' => true, 'slides' => $slides, 'revision' => $revision]);
    $input = kb_request_input();
    kb_require_csrf(is_string($input['_csrf'] ?? null) ? $input['_csrf'] : null, true);
    if (!hash_equals($revision, (string) ($input['revision'] ?? ''))) throw new UnexpectedValueException('Banner slides changed. Reload the page before saving.');
    $action = (string) ($input['action'] ?? 'save');
    $index = null;
    foreach ($slides as $i => $slide) if (($slide['id'] ?? '') === ($input['id'] ?? '')) $index = $i;
    $oldImages = $index !== null ? ['image' => (string) ($slides[$index]['image'] ?? ''), 'subject_image' => (string) ($slides[$index]['subject_image'] ?? '')] : [];
    kb_audit_watch('files', 'homepage.slides.' . $action, 'homepage-slides', static fn (): ?array => kb_audit_file_snapshot(kb_homepage_slides_path()));
    $updatedImageKeys = [];
    if ($action === 'save') {
        $existing = $index === null ? null : $slides[$index];
        $record = kb_homepage_slide_clean($input, $existing);
        if ($index === null && count($slides) >= 20) throw new InvalidArgumentException('You can have up to 20 banner slides.');
        foreach (['image' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'], 'subject_image' => ['image/png' => 'png']] as $field => $allowedTypes) {
            $upload = $_FILES[$field] ?? null;
            if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || (int) ($upload['size'] ?? 0) > 8 * 1024 * 1024) throw new InvalidArgumentException('Image upload failed or is larger than 8 MB.');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file((string) $upload['tmp_name']);
            if (!isset($allowedTypes[$mime]) || @getimagesize((string) $upload['tmp_name']) === false) throw new InvalidArgumentException($field === 'subject_image' ? 'Use a valid transparent PNG for the foreground cutout.' : 'Use a valid JPG, PNG or WebP background image.');
            if ($field === 'subject_image' && !kb_homepage_png_has_transparency((string) $upload['tmp_name'])) throw new InvalidArgumentException('The foreground PNG must include a transparency channel or transparent palette.');
            kb_ensure_directory(kb_homepage_slide_image_dir());
            $name = bin2hex(random_bytes(12)) . '.' . $allowedTypes[$mime];
            $newImagePath = kb_homepage_slide_image_dir() . DIRECTORY_SEPARATOR . $name;
            if (!move_uploaded_file((string) $upload['tmp_name'], $newImagePath)) throw new RuntimeException('Unable to store the banner image.');
            $record[$field] = kb_homepage_slide_image_url($name);
            if ($field === 'subject_image') $record['subject_image_mode'] = 'cutout';
            $updatedImageKeys[] = $field;
        }
        if ($index === null) $slides[] = $record; else $slides[$index] = $record;
    } elseif ($action === 'delete') {
        if ($index === null) throw new InvalidArgumentException('Choose a saved slide to delete.');
        array_splice($slides, $index, 1);
    } elseif ($action === 'toggle') {
        if ($index === null) throw new InvalidArgumentException('Choose a saved slide to update.');
        $slides[$index]['active'] = empty($slides[$index]['active']);
    } elseif ($action === 'move') {
        if ($index === null) throw new InvalidArgumentException('Choose a saved slide to move.');
        $target = $index + ((string) ($input['direction'] ?? '') === 'up' ? -1 : 1);
        if ($target >= 0 && $target < count($slides)) [$slides[$index], $slides[$target]] = [$slides[$target], $slides[$index]];
    } else throw new InvalidArgumentException('Unknown slide action.');
    $path = kb_homepage_slides_path();
    kb_ensure_directory(dirname($path));
    kb_ensure_directory(kb_storage_path('backups/homepage-slides'));
    if (is_file($path) && file_put_contents(kb_storage_path('backups/homepage-slides/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.json'), $currentText, LOCK_EX) === false) throw new RuntimeException('Unable to back up the current banner settings.');
    $nextText = json_encode(['slides' => array_values($slides)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    $temp = tempnam(dirname($path), '.homepage-slides-');
    if ($temp === false || file_put_contents($temp, $nextText, LOCK_EX) === false || !rename($temp, $path)) { if (is_string($temp) && is_file($temp)) @unlink($temp); throw new RuntimeException('Unable to save banner settings.'); }
    foreach ($oldImages as $key => $oldImage) {
        if ($action !== 'delete' && !in_array($key, $updatedImageKeys, true)) continue;
        kb_homepage_backup_slide_image($oldImage);
        if (preg_match('~/hero-slide-image\?file=([a-f0-9]{24}\.(?:jpg|png|webp))$~', $oldImage, $match)) @unlink(kb_homepage_slide_image_dir() . DIRECTORY_SEPARATOR . $match[1]);
    }
    kb_audit_finish(true);
    kb_json_response(['success' => true, 'message' => 'Banner slides saved.', 'slides' => kb_homepage_slide_data(), 'revision' => hash('sha256', (string) file_get_contents($path))]);
} catch (UnexpectedValueException $error) {
    if (isset($GLOBALS['kb_audit_watch'])) kb_audit_finish(false);
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 409);
} catch (InvalidArgumentException|JsonException|TypeError $error) {
    if (isset($GLOBALS['kb_audit_watch'])) kb_audit_finish(false);
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    if (isset($GLOBALS['kb_audit_watch'])) kb_audit_finish(false);
    error_log('Homepage slide operation failed: ' . $error->getMessage());
    kb_json_response(['success' => false, 'message' => 'Unable to update the home banner. Check the private PHP error log.'], 500);
}
