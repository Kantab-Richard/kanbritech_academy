<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';

// API responses must remain valid JSON even when PHP emits a recoverable
// warning (for example, on a local Windows/XAMPP filesystem).
ini_set('display_errors', '0');
ini_set('html_errors', '0');
ini_set('log_errors', '1');

kb_start_session();
kb_require_admin_user(true);

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = kb_request_input();

if (!function_exists('kb_file_api_course_dirs')) {
    function kb_file_api_course_dirs(): array
    {
        $base = kb_content_path('courses');

        if (!is_dir($base)) {
            return [];
        }

        $items = scandir($base) ?: [];
        $dirs = [];

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $base . DIRECTORY_SEPARATOR . $item;

            if (is_dir($path) && is_file($path . DIRECTORY_SEPARATOR . 'course.json')) {
                $dirs[] = $path;
            }
        }

        sort($dirs);

        return $dirs;
    }
}

if (!function_exists('kb_file_api_manifest')) {
    function kb_file_api_manifest(string $courseSlug): ?array
    {
        $manifest = kb_file_course_manifest($courseSlug);

        if (!is_array($manifest)) {
            return null;
        }

        unset($manifest['_manifest_path'], $manifest['_course_dir']);

        return $manifest;
    }
}

if (!function_exists('kb_file_api_courses')) {
    function kb_file_api_courses(): array
    {
        $courses = [];

        foreach (kb_file_api_course_dirs() as $dir) {
            $payload = json_decode((string) file_get_contents($dir . DIRECTORY_SEPARATOR . 'course.json'), true);

            if (!is_array($payload)) {
                continue;
            }

            $slug = kb_slugify((string) ($payload['slug'] ?? basename($dir)));
            $sections = is_array($payload['sections'] ?? null) ? $payload['sections'] : [];
            $topicCount = 0;

            $countTopics = function (array $topics) use (&$countTopics, &$topicCount): void {
                foreach ($topics as $topic) {
                    if (!is_array($topic)) {
                        continue;
                    }

                    $topicCount++;

                    if (is_array($topic['topics'] ?? null)) {
                        $countTopics($topic['topics']);
                    }
                }
            };

            foreach ($sections as $section) {
                if (is_array($section) && is_array($section['topics'] ?? null)) {
                    $countTopics($section['topics']);
                }
            }

            $courses[] = [
                'title' => (string) ($payload['title'] ?? strtoupper($slug)),
                'slug' => $slug,
                'category' => (string) ($payload['category'] ?? 'Courses'),
                'difficulty' => (string) ($payload['difficulty'] ?? 'Beginner'),
                'estimated_hours' => (int) ($payload['estimated_hours'] ?? 0),
                'sections_count' => count($sections),
                'topics_count' => $topicCount,
                'access' => (string) ($payload['access'] ?? 'free'),
                'price' => (string) ($payload['price'] ?? '0.00'),
                'currency' => (string) ($payload['currency'] ?? 'GHS'),
                'is_active' => (int) ($payload['is_active'] ?? 1),
                'description' => (string) ($payload['description'] ?? ''),
                'updated_at' => gmdate('c', (int) filemtime($dir . DIRECTORY_SEPARATOR . 'course.json')),
            ];
        }

        return $courses;
    }
}

if (!function_exists('kb_file_api_flatten_topics')) {
    function kb_file_api_flatten_topics(array $sections): array
    {
        $flat = [];

        $walk = function (array $topics, array $section, ?string $parentSlug = null, int $depth = 0) use (&$walk, &$flat): void {
            foreach ($topics as $topic) {
                if (!is_array($topic)) {
                    continue;
                }

                $slug = kb_slugify((string) ($topic['slug'] ?? ($topic['title'] ?? 'topic')));
                $flat[] = [
                    'section_slug' => (string) ($section['slug'] ?? ''),
                    'section_title' => (string) ($section['title'] ?? ''),
                    'parent_slug' => $parentSlug,
                    'depth' => $depth,
                    'title' => (string) ($topic['title'] ?? 'Untitled Topic'),
                    'slug' => $slug,
                    'summary' => (string) ($topic['summary'] ?? ''),
                    'lesson' => (string) ($topic['lesson'] ?? $topic['content_file'] ?? ''),
                    'html' => (string) ($topic['example'] ?? $topic['html'] ?? ''),
                    'css' => (string) ($topic['css'] ?? ''),
                    'js' => (string) ($topic['js'] ?? ''),
                    'position' => (int) ($topic['position'] ?? 0),
                    'example_allow_forms' => !empty($topic['example_allow_forms']),
                ];

                if (is_array($topic['topics'] ?? null)) {
                    $walk($topic['topics'], $section, $slug, $depth + 1);
                }
            }
        };

        foreach ($sections as $section) {
            if (is_array($section) && is_array($section['topics'] ?? null)) {
                $walk($section['topics'], $section);
            }
        }

        return $flat;
    }
}

if (!function_exists('kb_file_api_find_topic_ref')) {
    function &kb_file_api_find_topic_ref(array &$topics, string $topicSlug): ?array
    {
        foreach ($topics as &$topic) {
            if (!is_array($topic)) {
                continue;
            }

            if (kb_slugify((string) ($topic['slug'] ?? ($topic['title'] ?? ''))) === $topicSlug) {
                return $topic;
            }

            if (is_array($topic['topics'] ?? null)) {
                $found =& kb_file_api_find_topic_ref($topic['topics'], $topicSlug);

                if ($found !== null) {
                    return $found;
                }
            }
        }

        $null = null;
        return $null;
    }
}

if (!function_exists('kb_file_api_delete_topic_ref')) {
    function kb_file_api_delete_topic_ref(array &$topics, string $topicSlug): bool
    {
        foreach ($topics as $index => &$topic) {
            if (!is_array($topic)) {
                continue;
            }

            if (kb_slugify((string) ($topic['slug'] ?? ($topic['title'] ?? ''))) === $topicSlug) {
                array_splice($topics, $index, 1);
                return true;
            }

            if (is_array($topic['topics'] ?? null) && kb_file_api_delete_topic_ref($topic['topics'], $topicSlug)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('kb_file_api_read_relative')) {
    function kb_file_api_read_relative(string $courseSlug, string $relativePath, array $extensions): string
    {
        $manifest = kb_file_course_manifest($courseSlug);

        if (!is_array($manifest)) {
            return '';
        }

        $courseDir = (string) $manifest['_course_dir'];
        $path = kb_file_course_resolve_path($courseDir, $relativePath, $extensions);

        if ($path === null) {
            return '';
        }

        return (string) file_get_contents($path);
    }
}

if (!function_exists('kb_file_api_lesson_images')) {
    function kb_file_api_lesson_image_content_metadata(string $content): array
    {
        if (!class_exists(DOMDocument::class) || trim($content) === '') return [];
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new DOMDocument('1.0', 'UTF-8');
            $document->loadHTML('<!doctype html><html><body>' . $content . '</body></html>', LIBXML_NONET | LIBXML_HTML_NODEFDTD);
            $metadata = [];
            foreach ($document->getElementsByTagName('img') as $image) {
                $src = (string) $image->getAttribute('src');
                $name = basename((string) (parse_url($src, PHP_URL_PATH) ?: $src));
                if ($name === '') continue;
                $caption = '';
                $parent = $image->parentNode;
                while ($parent && strtolower($parent->nodeName) !== 'figure') $parent = $parent->parentNode;
                if ($parent) foreach ($parent->childNodes as $child) if (strtolower($child->nodeName) === 'figcaption') { $caption = trim((string) $child->textContent); break; }
                $metadata[$name] = ['alt' => (string) $image->getAttribute('alt'), 'caption' => $caption];
            }
            return $metadata;
        } catch (Throwable $error) {
            return [];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    function kb_file_api_lesson_images(string $courseSlug, array $topic): array
    {
        $publicRoot = dirname(__DIR__);
        $assets = $publicRoot . '/assets';
        $images = $assets . '/images';
        $courses = $images . '/courses';
        $directory = $courses . '/' . $courseSlug . '/' . kb_slugify((string) ($topic['slug'] ?? ''));
        if (is_link($assets) || is_link($images) || is_link($courses) || is_link($courses . '/' . $courseSlug) || is_link($directory) || !is_dir($directory)) return [];
        $realPublic = realpath($publicRoot);
        $realDirectory = realpath($directory);
        if ($realPublic === false || $realDirectory === false || !str_starts_with($realDirectory, $realPublic . DIRECTORY_SEPARATOR)) return [];

        $content = kb_file_api_read_relative($courseSlug, (string) ($topic['lesson'] ?? ''), ['php', 'html']);
        $contentMetadata = kb_file_api_lesson_image_content_metadata($content);
        $result = [];
        foreach (scandir($realDirectory) ?: [] as $name) {
            if (preg_match('/^[a-f0-9]{32}\\.(?:jpg|png|webp)$/iD', $name) !== 1) continue;
            $path = $realDirectory . DIRECTORY_SEPARATOR . $name;
            if (is_link($path) || !is_file($path)) continue;
            $realPath = realpath($path);
            $info = @getimagesize($path);
            if ($realPath === false || !str_starts_with($realPath, $realDirectory . DIRECTORY_SEPARATOR) || !$info || !in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) continue;
            $url = '/assets/images/courses/' . $courseSlug . '/' . kb_slugify((string) ($topic['slug'] ?? '')) . '/' . $name;
            $savedMetadataPath = $path . '.meta.json';
            $savedMetadata = !is_link($savedMetadataPath) && is_file($savedMetadataPath) ? json_decode((string) @file_get_contents($savedMetadataPath), true) : null;
            $imageMetadata = is_array($savedMetadata) ? $savedMetadata : ($contentMetadata[$name] ?? []);
            $previewUrl = $url . '?v=' . (int) filemtime($path) . '-' . (int) filesize($path);
            $hasPreview = false;
            foreach (['webp', 'jpg'] as $previewExtension) {
                $previewPath = $path . '.preview.' . $previewExtension;
                $previewInfo = !is_link($previewPath) && is_file($previewPath) ? @getimagesize($previewPath) : false;
                $previewMime = $previewExtension === 'webp' ? 'image/webp' : 'image/jpeg';
                if ($previewInfo && ($previewInfo['mime'] ?? '') === $previewMime && $previewInfo[0] <= 480 && $previewInfo[1] <= 480) {
                    $previewUrl = $url . '.preview.' . $previewExtension . '?v=' . (int) filemtime($previewPath) . '-' . (int) filesize($previewPath);
                    $hasPreview = true;
                    break;
                }
            }
            $result[] = [
                'path' => $url,
                'preview' => $previewUrl,
                'has_preview' => $hasPreview,
                'name' => $name,
                'used' => str_contains($content, $url) || str_contains($content, $name),
                'alt' => trim((string) ($imageMetadata['alt'] ?? '')),
                'caption' => trim((string) ($imageMetadata['caption'] ?? '')),
                'optimized' => !empty($imageMetadata['optimized']),
                'width' => (int) $info[0],
                'height' => (int) $info[1],
                'size' => (int) filesize($path),
                'modified' => (int) filemtime($path),
            ];
        }
        usort($result, static fn (array $a, array $b): int => $b['modified'] <=> $a['modified']);
        return $result;
    }
}

if (!function_exists('kb_file_api_backup_path')) {
    function kb_file_api_backup_path(string $courseSlug, string $sourcePath): void
    {
        if (!is_file($sourcePath)) {
            return;
        }

        $backupDir = kb_storage_path('backups/content/' . kb_slugify($courseSlug) . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)));
        $courseDir = dirname(kb_file_course_manifest_path($courseSlug));
        $relative = substr($sourcePath, strlen($courseDir) + 1);
        $destination = $backupDir . DIRECTORY_SEPARATOR . $relative;
        kb_ensure_directory(dirname($destination));
        if (!copy($sourcePath, $destination)) throw new RuntimeException('Unable to back up content.');
    }
}

if (!function_exists('kb_file_api_backup_lesson_image')) {
    function kb_file_api_backup_lesson_image(string $courseSlug, string $topicSlug, array $sourcePaths): void
    {
        $backupDirectory = kb_storage_path('backups/lesson-images/' . kb_slugify($courseSlug) . '/' . kb_slugify($topicSlug) . '/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)));
        kb_ensure_directory($backupDirectory);
        foreach ($sourcePaths as $sourcePath) {
            if (!is_file($sourcePath)) continue;
            if (is_link($sourcePath) || !copy($sourcePath, $backupDirectory . DIRECTORY_SEPARATOR . basename($sourcePath))) {
                throw new RuntimeException('Unable to create a private backup before replacing this image. The original was not changed.');
            }
        }
    }
}

if (!function_exists('kb_file_api_write_relative')) {
    function kb_file_api_write_relative(string $courseSlug, string $relativePath, string $content, array $extensions): void
    {
        $manifest = kb_file_course_manifest($courseSlug);

        if (!is_array($manifest)) {
            throw new RuntimeException('Course not found.');
        }

        $courseDir = (string) $manifest['_course_dir'];
        $path = kb_file_course_resolve_path($courseDir, $relativePath, $extensions);

        if ($path === null) {
            $relativePath = trim(str_replace('\\', '/', $relativePath));

            if ($relativePath === '' || str_starts_with($relativePath, '/') || str_contains($relativePath, '../')) {
                throw new RuntimeException('Invalid file path.');
            }

            $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));

            if (!in_array($extension, $extensions, true)) {
                throw new RuntimeException('Invalid file type.');
            }

            $path = $courseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            $base = realpath($courseDir);
            $targetDir = dirname($path);
            kb_ensure_directory($targetDir);
            $resolvedDir = realpath($targetDir);

            if ($base === false || $resolvedDir === false || ($resolvedDir !== $base && !str_starts_with($resolvedDir, $base . DIRECTORY_SEPARATOR))) {
                throw new RuntimeException('Invalid file path.');
            }
        } else {
            kb_file_api_backup_path($courseSlug, $path);
        }

        if (file_put_contents($path, $content, LOCK_EX) === false) throw new RuntimeException('Unable to save content.');
    }
}

if (!function_exists('kb_file_api_save_manifest')) {
    function kb_file_api_save_manifest(string $courseSlug, array $manifest): void
    {
        $path = kb_file_course_manifest_path($courseSlug);

        if (!is_file($path)) {
            throw new RuntimeException('Course manifest not found.');
        }

        kb_file_api_backup_path($courseSlug, $path);
        unset($manifest['_manifest_path'], $manifest['_course_dir']);
        if (file_put_contents($path, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL, LOCK_EX) === false) throw new RuntimeException('Unable to save course.');
    }
}

if ($method === 'GET') {
    $courseSlug = trim((string) ($_GET['course'] ?? '')) === '' ? '' : kb_slugify((string) $_GET['course']);
    $topicSlug = trim((string) ($_GET['topic'] ?? '')) === '' ? '' : kb_slugify((string) $_GET['topic']);

    if ($courseSlug === '') {
        kb_json_response([
            'success' => true,
            'courses' => kb_file_api_courses(),
        ]);
    }

    $manifest = kb_file_api_manifest($courseSlug);

    if (!is_array($manifest)) {
        kb_json_response([
            'success' => false,
            'message' => 'File course not found.',
        ], 404);
    }

    $sections = is_array($manifest['sections'] ?? null) ? $manifest['sections'] : [];
    $topics = kb_file_api_flatten_topics($sections);
    $payload = [
        'course' => $manifest,
        'topics' => $topics,
    ];

    if ((string) ($_GET['images'] ?? '') === 'all') {
        $allImages = [];
        foreach ($topics as $candidate) {
            foreach (kb_file_api_lesson_images($courseSlug, $candidate) as $image) {
                $image['topic_slug'] = (string) ($candidate['slug'] ?? '');
                $image['topic_title'] = (string) ($candidate['title'] ?? $candidate['slug'] ?? 'Lesson');
                $allImages[] = $image;
            }
        }
        kb_json_response(['success' => true, 'data' => ['images' => $allImages]]);
    }

    if ($topicSlug !== '') {
        $topic = null;

        foreach ($topics as $candidate) {
            if (($candidate['slug'] ?? '') === $topicSlug) {
                $topic = $candidate;
                break;
            }
        }

        if ($topic === null) {
            kb_json_response([
                'success' => false,
                'message' => 'Topic not found.',
            ], 404);
        }

        if ((string) ($_GET['images'] ?? '') === '1') {
            kb_json_response(['success' => true, 'data' => ['images' => kb_file_api_lesson_images($courseSlug, $topic)]]);
        }

        $topic['lesson_content'] = kb_file_api_read_relative($courseSlug, (string) ($topic['lesson'] ?? ''), ['php', 'html']);
        $topic['example_html'] = kb_file_api_read_relative($courseSlug, (string) ($topic['html'] ?? ''), ['html']);
        $topic['example_css'] = kb_file_api_read_relative($courseSlug, (string) ($topic['css'] ?? ''), ['css']);
        $topic['example_js'] = kb_file_api_read_relative($courseSlug, (string) ($topic['js'] ?? ''), ['js']);
        $topic['revision'] = hash('sha256', json_encode([$manifest, $topic], JSON_THROW_ON_ERROR));
        $payload['topic'] = $topic;
    }

    kb_json_response([
        'success' => true,
        'data' => $payload,
    ]);
}

if ($method !== 'POST') {
    kb_json_response([
        'success' => false,
        'message' => 'Unsupported request method.',
    ], 405);
}

kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);
kb_require_rate_limit('admin:file-courses:' . kb_client_ip(), 120, 300, true);
kb_consume_rate_limit('admin:file-courses:' . kb_client_ip(), 120, 300);

$action = strtolower((string) ($input['action'] ?? ''));
$courseSlug = trim((string) ($input['course'] ?? '')) === '' ? '' : kb_slugify((string) $input['course']);
if ($action === 'upload_lesson_image') {
    $topicSlug = trim((string) ($input['topic'] ?? '')) === '' ? '' : kb_slugify((string) $input['topic']);
    if ($courseSlug === '' || $topicSlug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $courseSlug) !== 1 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $topicSlug) !== 1) {
        kb_json_response(['success' => false, 'message' => 'Choose a valid course and lesson before uploading.'], 422);
    }
    $manifest = kb_file_course_manifest($courseSlug);
    if (!is_array($manifest)) kb_json_response(['success' => false, 'message' => 'Course not found.'], 404);
    $topicExists = false;
    $topic = null;
    foreach (kb_file_api_flatten_topics(is_array($manifest['sections'] ?? null) ? $manifest['sections'] : []) as $candidate) {
        if ($candidate['slug'] === $topicSlug) { $topicExists = true; $topic = $candidate; break; }
    }
    if (!$topicExists) kb_json_response(['success' => false, 'message' => 'Lesson not found. Reload the lesson outline and try again.'], 404);
    $upload = $_FILES['image'] ?? [];
    if (in_array($upload['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) kb_json_response(['success' => false, 'message' => 'The image exceeds the upload limit. Choose an image smaller than 4 MB.'], 413);
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) kb_json_response(['success' => false, 'message' => 'Choose a valid image to upload.'], 422);
    if (filesize($upload['tmp_name']) > 4 * 1024 * 1024) kb_json_response(['success' => false, 'message' => 'Choose an image smaller than 4 MB.'], 413);
    $imageInfo = @getimagesize($upload['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$imageInfo || !isset($extensions[$mime]) || ($imageInfo['mime'] ?? '') !== $mime || $imageInfo[0] > 8000 || $imageInfo[1] > 8000 || $imageInfo[0] * $imageInfo[1] > 25000000) {
        kb_json_response(['success' => false, 'message' => 'Upload a JPG, PNG or WebP image up to 8000 pixels per side and 25 megapixels.'], 422);
    }
    $thumbnailUpload = null;
    $thumbnailExtension = null;
    if (isset($_FILES['thumbnail']) && ($_FILES['thumbnail']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $thumbnailUpload = $_FILES['thumbnail'];
        if (($thumbnailUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($thumbnailUpload['tmp_name'] ?? null) || !is_uploaded_file($thumbnailUpload['tmp_name']) || filesize($thumbnailUpload['tmp_name']) > 1024 * 1024) {
            kb_json_response(['success' => false, 'message' => 'The gallery preview could not be uploaded. Try the image again.'], 422);
        }
        $thumbnailInfo = @getimagesize($thumbnailUpload['tmp_name']);
        $thumbnailMime = (new finfo(FILEINFO_MIME_TYPE))->file($thumbnailUpload['tmp_name']);
        $thumbnailTypes = ['image/webp' => 'webp', 'image/jpeg' => 'jpg'];
        if (!$thumbnailInfo || !isset($thumbnailTypes[$thumbnailMime]) || ($thumbnailInfo['mime'] ?? '') !== $thumbnailMime || $thumbnailInfo[0] > 480 || $thumbnailInfo[1] > 480) {
            kb_json_response(['success' => false, 'message' => 'The gallery preview image is invalid. Try uploading again.'], 422);
        }
        $thumbnailExtension = $thumbnailTypes[$thumbnailMime];
    }
    $publicRoot = dirname(__DIR__);
    $assetsDirectory = $publicRoot . '/assets';
    $imagesDirectory = $assetsDirectory . '/images';
    $assetRoot = $imagesDirectory . '/courses';
    if (is_link($assetsDirectory) || is_link($imagesDirectory) || is_link($assetRoot)) kb_json_response(['success' => false, 'message' => 'The course image folder is not available.'], 500);
    kb_ensure_directory($assetRoot);
    $lessonDirectory = $assetRoot . '/' . $courseSlug . '/' . $topicSlug;
    if (is_link($assetRoot . '/' . $courseSlug) || is_link($lessonDirectory)) kb_json_response(['success' => false, 'message' => 'The lesson image folder is not available.'], 500);
    kb_ensure_directory($lessonDirectory);
    $realPublicRoot = realpath($publicRoot);
    $realAssets = realpath($assetsDirectory);
    $realImages = realpath($imagesDirectory);
    $realRoot = realpath($assetRoot);
    $realDirectory = realpath($lessonDirectory);
    if ($realPublicRoot === false || $realAssets === false || $realImages === false || $realRoot === false || $realDirectory === false || !str_starts_with($realAssets, $realPublicRoot . DIRECTORY_SEPARATOR) || !str_starts_with($realImages, $realAssets . DIRECTORY_SEPARATOR) || !str_starts_with($realRoot, $realImages . DIRECTORY_SEPARATOR) || !str_starts_with($realDirectory, $realRoot . DIRECTORY_SEPARATOR)) kb_json_response(['success' => false, 'message' => 'Invalid lesson image destination.'], 500);
    $replacePath = trim((string) ($input['replace_path'] ?? ''));
    if ($replacePath !== '') {
        $existing = null;
        foreach (kb_file_api_lesson_images($courseSlug, $topic ?? []) as $candidate) {
            if (hash_equals($candidate['path'], $replacePath)) { $existing = $candidate; break; }
        }
        if ($existing === null) kb_json_response(['success' => false, 'message' => 'That image is no longer in this lesson gallery. Refresh and try again.'], 404);
        $existingExtension = strtolower(pathinfo($existing['name'], PATHINFO_EXTENSION));
        if ($extensions[$mime] !== $existingExtension) kb_json_response(['success' => false, 'message' => 'Choose a replacement image with the same file type so existing lesson links keep working.'], 422);
        $destination = $realDirectory . DIRECTORY_SEPARATOR . $existing['name'];
        $realDestination = realpath($destination);
        if ($realDestination === false || is_link($destination) || !str_starts_with($realDestination, $realDirectory . DIRECTORY_SEPARATOR)) kb_json_response(['success' => false, 'message' => 'The existing image is not available for replacement.'], 404);
        $previewDestinations = [$destination . '.preview.webp', $destination . '.preview.jpg'];
        try { kb_file_api_backup_lesson_image($courseSlug, $topicSlug, array_merge([$destination, $destination . '.meta.json'], $previewDestinations)); }
        catch (Throwable $error) { kb_json_response(['success' => false, 'message' => $error->getMessage()], 500); }
        $metadataPath = $destination . '.meta.json';
        kb_audit_watch('files', 'coding.replace_lesson_image', $existing['path'], static fn (): array => ['image' => kb_audit_file_snapshot($destination), 'metadata' => kb_audit_file_snapshot($metadataPath), 'preview_webp' => kb_audit_file_snapshot($previewDestinations[0]), 'preview_jpg' => kb_audit_file_snapshot($previewDestinations[1])]);
        if (!move_uploaded_file($upload['tmp_name'], $destination)) kb_json_response(['success' => false, 'message' => 'Unable to replace the image. Check the lesson image folder permissions.'], 500);
        if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($destination, 0644)) kb_json_response(['success' => false, 'message' => 'The image was replaced, but safe public permissions could not be set.'], 500);
        foreach ($previewDestinations as $previewDestination) if (is_file($previewDestination) && !is_link($previewDestination)) @unlink($previewDestination);
        $previewSaved = !$thumbnailUpload || move_uploaded_file($thumbnailUpload['tmp_name'], $destination . '.preview.' . $thumbnailExtension);
        if ($previewSaved && $thumbnailUpload && DIRECTORY_SEPARATOR !== '\\') $previewSaved = @chmod($destination . '.preview.' . $thumbnailExtension, 0644);
        $message = 'Image replaced. A private backup was saved; its lesson links and saved alt text and caption are preserved.';
        if (!$previewSaved) $message .= ' The gallery will use the full image until a preview can be created.';
        $metadataJson = json_encode(['alt' => (string) ($existing['alt'] ?? ''), 'caption' => (string) ($existing['caption'] ?? ''), 'optimized' => ($input['image_optimized'] ?? '') === '1'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
        if (file_put_contents($metadataPath, $metadataJson, LOCK_EX) === false) $message .= ' Image details could not be updated, so the image may appear in the optimization list again.';
        elseif (DIRECTORY_SEPARATOR !== '\\') @chmod($metadataPath, 0644);
        kb_json_response(['success' => true, 'path' => $existing['path'], 'message' => $message]);
    }
    $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = $realDirectory . DIRECTORY_SEPARATOR . $fileName;
    $relativeUrl = '/assets/images/courses/' . $courseSlug . '/' . $topicSlug . '/' . $fileName;
    $metadataDestination = $destination . '.meta.json';
    $previewDestination = $thumbnailUpload ? $destination . '.preview.' . $thumbnailExtension : null;
    kb_audit_watch('files', 'coding.upload_lesson_image', $relativeUrl, static fn (): array => ['image' => kb_audit_file_snapshot($destination), 'metadata' => kb_audit_file_snapshot($metadataDestination), 'preview' => $previewDestination ? kb_audit_file_snapshot($previewDestination) : null]);
    if (!move_uploaded_file($upload['tmp_name'], $destination)) kb_json_response(['success' => false, 'message' => 'Unable to store the image. Check that the public images folder is writable.'], 500);
    // chmod is not supported consistently by Windows filesystems; inherited ACLs
    // already protect local XAMPP files. On Unix hosts, enforce public read access.
    if (DIRECTORY_SEPARATOR !== '\\' && !@chmod($destination, 0644)) {
        @unlink($destination);
        kb_json_response(['success' => false, 'message' => 'Unable to set safe image permissions. Check the public images folder permissions.'], 500);
    }
    if ($thumbnailUpload && !move_uploaded_file($thumbnailUpload['tmp_name'], (string) $previewDestination)) {
        @unlink($destination);
        kb_json_response(['success' => false, 'message' => 'Unable to save the gallery preview. Please try uploading the image again.'], 500);
    }
    if ($previewDestination && DIRECTORY_SEPARATOR !== '\\' && !@chmod($previewDestination, 0644)) {
        @unlink($destination); @unlink($previewDestination);
        kb_json_response(['success' => false, 'message' => 'Unable to set safe gallery preview permissions.'], 500);
    }
    $metadataJson = json_encode(['alt' => '', 'caption' => '', 'optimized' => ($input['image_optimized'] ?? '') === '1'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
    if (file_put_contents($metadataDestination, $metadataJson, LOCK_EX) === false) {
        @unlink($destination); if ($previewDestination) @unlink($previewDestination);
        kb_json_response(['success' => false, 'message' => 'Unable to save image optimization details. Please upload the image again.'], 500);
    }
    if (DIRECTORY_SEPARATOR !== '\\') @chmod($metadataDestination, 0644);
    kb_json_response(['success' => true, 'path' => $relativeUrl, 'message' => 'Image optimized and uploaded with a small gallery preview. Copy its path or insert it into the lesson.'], 201);
}
if ($action === 'update_lesson_image_metadata') {
    $topicSlug = trim((string) ($input['topic'] ?? '')) === '' ? '' : kb_slugify((string) $input['topic']);
    if ($courseSlug === '' || $topicSlug === '') kb_json_response(['success' => false, 'message' => 'Choose a course and lesson first.'], 422);
    $manifest = kb_file_course_manifest($courseSlug);
    if (!is_array($manifest)) kb_json_response(['success' => false, 'message' => 'Course not found.'], 404);
    $topic = null;
    foreach (kb_file_api_flatten_topics(is_array($manifest['sections'] ?? null) ? $manifest['sections'] : []) as $candidate) {
        if ($candidate['slug'] === $topicSlug) { $topic = $candidate; break; }
    }
    if ($topic === null) kb_json_response(['success' => false, 'message' => 'Lesson not found.'], 404);
    $requestedPath = trim((string) ($input['path'] ?? ''));
    $image = null;
    foreach (kb_file_api_lesson_images($courseSlug, $topic) as $candidate) {
        if (hash_equals($candidate['path'], $requestedPath)) { $image = $candidate; break; }
    }
    if ($image === null) kb_json_response(['success' => false, 'message' => 'That image is not in this lesson’s gallery. Refresh the gallery and try again.'], 404);
    $alt = trim((string) ($input['alt'] ?? ''));
    $caption = trim((string) ($input['caption'] ?? ''));
    if ($alt === '' || strlen($alt) > 1200 || strlen($caption) > 2000) kb_json_response(['success' => false, 'message' => 'Add alt text up to 300 characters. Captions can be up to 500 characters.'], 422);
    $publicRoot = dirname(__DIR__);
    $destination = $publicRoot . str_replace('/', DIRECTORY_SEPARATOR, $image['path']);
    $realPublic = realpath($publicRoot);
    $realDestination = realpath($destination);
    $metadataPath = $destination . '.meta.json';
    if ($realPublic === false || $realDestination === false || is_link($destination) || is_link($metadataPath) || !str_starts_with($realDestination, $realPublic . DIRECTORY_SEPARATOR)) {
        kb_json_response(['success' => false, 'message' => 'The image file is not available for editing.'], 404);
    }
    kb_audit_watch('files', 'coding.update_lesson_image_metadata', $image['path'], static fn (): ?array => kb_audit_file_snapshot($metadataPath));
    $savedMetadata = is_file($metadataPath) ? json_decode((string) @file_get_contents($metadataPath), true) : null;
    $metadataJson = json_encode(['alt' => $alt, 'caption' => $caption, 'optimized' => is_array($savedMetadata) && !empty($savedMetadata['optimized'])], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
    if (file_put_contents($metadataPath, $metadataJson, LOCK_EX) === false) kb_json_response(['success' => false, 'message' => 'Unable to save image details. Check the lesson image folder permissions.'], 500);
    if (DIRECTORY_SEPARATOR !== '\\') @chmod($metadataPath, 0644);
    kb_json_response(['success' => true, 'message' => 'Image description and caption saved.']);
}
if ($action === 'delete_lesson_image') {
    $topicSlug = trim((string) ($input['topic'] ?? '')) === '' ? '' : kb_slugify((string) $input['topic']);
    if ($courseSlug === '' || $topicSlug === '') kb_json_response(['success' => false, 'message' => 'Choose a course and lesson first.'], 422);
    $manifest = kb_file_course_manifest($courseSlug);
    if (!is_array($manifest)) kb_json_response(['success' => false, 'message' => 'Course not found.'], 404);
    $topic = null;
    foreach (kb_file_api_flatten_topics(is_array($manifest['sections'] ?? null) ? $manifest['sections'] : []) as $candidate) {
        if ($candidate['slug'] === $topicSlug) { $topic = $candidate; break; }
    }
    if ($topic === null) kb_json_response(['success' => false, 'message' => 'Lesson not found.'], 404);
    $requestedPath = trim((string) ($input['path'] ?? ''));
    $image = null;
    foreach (kb_file_api_lesson_images($courseSlug, $topic) as $candidate) {
        if (hash_equals($candidate['path'], $requestedPath)) { $image = $candidate; break; }
    }
    if ($image === null) kb_json_response(['success' => false, 'message' => 'That image is not in this lesson’s gallery. Refresh the gallery and try again.'], 404);
    $publicRoot = dirname(__DIR__);
    $destination = $publicRoot . str_replace('/', DIRECTORY_SEPARATOR, $image['path']);
    $realPublic = realpath($publicRoot);
    $realDestination = realpath($destination);
    if ($realPublic === false || $realDestination === false || is_link($destination) || !str_starts_with($realDestination, $realPublic . DIRECTORY_SEPARATOR)) {
        kb_json_response(['success' => false, 'message' => 'The image file is not available for deletion.'], 404);
    }
    $metadataPath = $realDestination . '.meta.json';
    if (is_link($metadataPath)) kb_json_response(['success' => false, 'message' => 'The image metadata file is not available for deletion.'], 404);
    $previewPaths = [$realDestination . '.preview.webp', $realDestination . '.preview.jpg'];
    foreach ($previewPaths as $previewPath) if (is_link($previewPath)) kb_json_response(['success' => false, 'message' => 'An image preview is not available for deletion.'], 404);
    kb_audit_watch('files', 'coding.delete_lesson_image', $image['path'], static fn (): array => ['image' => kb_audit_file_snapshot($realDestination), 'metadata' => kb_audit_file_snapshot($metadataPath), 'preview_webp' => kb_audit_file_snapshot($previewPaths[0]), 'preview_jpg' => kb_audit_file_snapshot($previewPaths[1])]);
    if (!unlink($realDestination)) kb_json_response(['success' => false, 'message' => 'Unable to delete the image. Check the public images folder permissions.'], 500);
    if (is_file($metadataPath) && !unlink($metadataPath)) kb_json_response(['success' => false, 'message' => 'Image deleted, but its metadata sidecar could not be removed.'], 500);
    foreach ($previewPaths as $previewPath) if (is_file($previewPath) && !unlink($previewPath)) kb_json_response(['success' => false, 'message' => 'Image deleted, but its gallery preview could not be removed.'], 500);
    kb_json_response(['success' => true, 'message' => $image['used'] ? 'Image deleted. Remove its markup from the lesson or replace it before saving.' : 'Image deleted from this lesson.']);
}
if (in_array($action, ['create_course', 'save_course', 'save_lesson', 'save_topic', 'update_topic_meta', 'delete_topic', 'create_topic'], true)) {
    $auditSlug = $action === 'create_course' ? kb_slugify((string) ($input['slug'] ?? $input['title'] ?? '')) : $courseSlug;
    if ($auditSlug !== '') kb_audit_watch('files', 'coding.' . $action, 'content/courses/' . $auditSlug, static fn (): array => kb_audit_course_snapshot($auditSlug));
}

require __DIR__ . '/../includes/admin-content-actions.php';

if ($courseSlug === '') {
    kb_json_response([
        'success' => false,
        'message' => 'Course is required.',
    ], 422);
}

$manifest = kb_file_course_manifest($courseSlug);

if (!is_array($manifest)) {
    kb_json_response([
        'success' => false,
        'message' => 'File course not found.',
    ], 404);
}

if ($action === 'save_topic') {
    $topicSlug = kb_slugify((string) ($input['topic'] ?? ''));
    $sections = is_array($manifest['sections'] ?? null) ? $manifest['sections'] : [];
    $found = null;

    foreach ($sections as &$section) {
        if (!is_array($section) || !is_array($section['topics'] ?? null)) {
            continue;
        }

        $found =& kb_file_api_find_topic_ref($section['topics'], $topicSlug);

        if ($found !== null) {
            break;
        }
    }

    if ($found === null) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic not found.',
        ], 404);
    }

    kb_file_api_write_relative($courseSlug, (string) ($found['lesson'] ?? ''), (string) ($input['lesson_content'] ?? ''), ['php', 'html']);
    foreach (['html' => ['example_html', ['html']], 'css' => ['example_css', ['css']], 'js' => ['example_js', ['js']]] as $key => [$field, $extensions]) {
        if (!empty($found[$key])) kb_file_api_write_relative($courseSlug, $found[$key], (string) ($input[$field] ?? ''), $extensions);
    }

    kb_json_response([
        'success' => true,
        'message' => 'File lesson saved successfully.',
    ]);
}

if ($action === 'update_topic_meta') {
    $topicSlug = kb_slugify((string) ($input['topic'] ?? ''));
    $nextTitle = trim((string) ($input['title'] ?? ''));
    $nextSlug = kb_slugify((string) ($input['slug'] ?? $topicSlug));
    $nextSummary = trim((string) ($input['summary'] ?? ''));
    $nextPosition = max(0, (int) ($input['position'] ?? 0));

    if ($nextTitle === '') {
        kb_json_response([
            'success' => false,
            'message' => 'Topic title is required.',
        ], 422);
    }

    $sections = is_array($manifest['sections'] ?? null) ? $manifest['sections'] : [];

    if ($nextSlug !== $topicSlug) {
        foreach (kb_file_api_flatten_topics($sections) as $topic) {
            if (($topic['slug'] ?? '') === $nextSlug) {
                kb_json_response([
                    'success' => false,
                    'message' => 'A topic with that slug already exists.',
                ], 409);
            }
        }
    }

    $found = null;

    foreach ($sections as &$section) {
        if (!is_array($section) || !is_array($section['topics'] ?? null)) {
            continue;
        }

        $found =& kb_file_api_find_topic_ref($section['topics'], $topicSlug);

        if ($found !== null) {
            break;
        }
    }

    if ($found === null) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic not found.',
        ], 404);
    }

    $found['title'] = $nextTitle;
    $found['slug'] = $nextSlug;
    $found['summary'] = $nextSummary;
    $found['position'] = $nextPosition;
    $manifest['sections'] = $sections;
    kb_file_api_save_manifest($courseSlug, $manifest);

    kb_json_response([
        'success' => true,
        'message' => 'Topic details updated successfully.',
        'topic_slug' => $nextSlug,
    ]);
}

if ($action === 'delete_topic') {
    $topicSlug = kb_slugify((string) ($input['topic'] ?? ''));
    $sections = is_array($manifest['sections'] ?? null) ? $manifest['sections'] : [];
    $deleted = false;

    foreach ($sections as &$section) {
        if (!is_array($section) || !is_array($section['topics'] ?? null)) {
            continue;
        }

        if (kb_file_api_delete_topic_ref($section['topics'], $topicSlug)) {
            $deleted = true;
            break;
        }
    }

    if (!$deleted) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic not found.',
        ], 404);
    }

    $manifest['sections'] = $sections;
    kb_file_api_save_manifest($courseSlug, $manifest);

    kb_json_response([
        'success' => true,
        'message' => 'Topic removed from the course outline. Its files were left on disk as a safety backup.',
    ]);
}

if ($action === 'create_topic') {
    $sectionSlug = trim((string) ($input['section_slug'] ?? '')) === '' ? '' : kb_slugify((string) $input['section_slug']);
    $sectionTitle = trim((string) ($input['section_title'] ?? ''));
    $title = trim((string) ($input['title'] ?? ''));
    $topicSlug = kb_slugify((string) ($input['slug'] ?? $title));
    $summary = trim((string) ($input['summary'] ?? ''));

    if ($title === '') {
        kb_json_response([
            'success' => false,
            'message' => 'Topic title is required.',
        ], 422);
    }

    if ($sectionSlug === '' && $sectionTitle === '') {
        kb_json_response([
            'success' => false,
            'message' => 'Choose a section or enter a new section title.',
        ], 422);
    }

    $sections = is_array($manifest['sections'] ?? null) ? $manifest['sections'] : [];
    $targetIndex = null;

    foreach ($sections as $index => $section) {
        if (!is_array($section)) {
            continue;
        }

        if (kb_slugify((string) ($section['slug'] ?? ($section['title'] ?? ''))) === $sectionSlug) {
            $targetIndex = $index;
            break;
        }
    }

    if ($targetIndex === null) {
        $sectionTitle = $sectionTitle !== '' ? $sectionTitle : 'Lessons';
        $sections[] = [
            'title' => $sectionTitle,
            'slug' => kb_slugify($sectionTitle),
            'description' => '',
            'position' => count($sections) + 1,
            'topics' => [],
        ];
        $targetIndex = count($sections) - 1;
    }

    if (!isset($sections[$targetIndex]['topics']) || !is_array($sections[$targetIndex]['topics'])) {
        $sections[$targetIndex]['topics'] = [];
    }

    foreach (kb_file_api_flatten_topics($sections) as $topic) {
        if (($topic['slug'] ?? '') === $topicSlug) {
            kb_json_response([
                'success' => false,
                'message' => 'A topic with that slug already exists.',
            ], 409);
        }
    }

    $targetTopics =& $sections[$targetIndex]['topics'];
    $parentSlug = trim((string) ($input['parent_slug'] ?? ''));
    if ($parentSlug !== '') {
        $parent =& kb_file_api_find_topic_ref($targetTopics, $parentSlug);
        if ($parent === null) kb_json_response(['success' => false, 'message' => 'Parent lesson not found in this section.'], 422);
        if (!isset($parent['topics'])) $parent['topics'] = [];
        $targetTopics =& $parent['topics'];
    }
    $folder = sprintf('%02d-%s', count($targetTopics) + 1, $topicSlug);
    if (is_dir(kb_content_path('courses/' . $courseSlug . '/' . $folder))) $folder .= '-' . bin2hex(random_bytes(3));
    $targetTopics[] = [
        'title' => $title,
        'slug' => $topicSlug,
        'summary' => $summary,
        'position' => count($targetTopics) + 1,
        'lesson' => $folder . '/lesson.php',
        'html' => $folder . '/example.html',
        'css' => $folder . '/example.css',
        'js' => $folder . '/example.js',
    ];

    $manifest['sections'] = $sections;
    kb_file_api_save_manifest($courseSlug, $manifest);
    kb_file_api_write_relative($courseSlug, $folder . '/lesson.php', '<section class="kb-lesson-block">' . PHP_EOL . '    <h2>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>' . PHP_EOL . '    <p>Write this lesson here.</p>' . PHP_EOL . '</section>' . PHP_EOL, ['php']);
    kb_file_api_write_relative($courseSlug, $folder . '/example.html', '', ['html']);
    kb_file_api_write_relative($courseSlug, $folder . '/example.css', '', ['css']);
    kb_file_api_write_relative($courseSlug, $folder . '/example.js', '', ['js']);

    kb_json_response([
        'success' => true,
        'message' => 'File topic created successfully.',
        'topic_slug' => $topicSlug,
    ], 201);
}

kb_json_response([
    'success' => false,
    'message' => 'Unsupported action.',
], 422);
