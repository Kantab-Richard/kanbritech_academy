<?php
declare(strict_types=1);

function kb_library_categories(): array
{
    return [
        'documents' => ['label' => 'Documents', 'extensions' => ['pdf', 'docx', 'odt', 'txt']],
        'presentations' => ['label' => 'Presentations', 'extensions' => ['pdf', 'pptx', 'odp']],
        'ebooks' => ['label' => 'Ebooks', 'extensions' => ['pdf', 'epub']],
        'audiobooks' => ['label' => 'Audiobooks', 'extensions' => ['mp3', 'm4a', 'ogg', 'wav']],
    ];
}

function kb_library_catalogue_path(): string
{
    return kb_storage_path('library/catalogue.json');
}

function kb_library_catalogue_text(): string
{
    $path = kb_library_catalogue_path();
    if (!is_file($path)) return json_encode(['resources' => kb_library_seed_resources()], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
    $text = file_get_contents($path);
    if ($text === false) throw new RuntimeException('Unable to read the library catalogue.');
    return $text;
}

function kb_library_catalogue(): array
{
    $path = kb_library_catalogue_path();
    if (!is_file($path)) return ['resources' => kb_library_seed_resources()];
    $data = json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($data) || !is_array($data['resources'] ?? null)) throw new RuntimeException('The library catalogue is invalid.');
    return $data;
}

function kb_library_seed_resources(): array
{
    return [[
        'slug' => '3-important-order-block-rules',
        'title' => '3 Important ORDER BLOCK Rules',
        'description' => 'An introductory slide-based guide covering structure breaks, volume, mitigation and examples. Source: Spartan Trading Academy. Educational content only; not financial advice.',
        'category' => 'presentations',
        'author' => 'Spartan Trading Academy',
        'subject' => 'Trading education',
        'tags' => ['trading', 'order blocks', 'market structure'],
        'status' => 'published',
        'file' => 'seed-3-important-order-block-rules.pdf',
        'original_name' => '3 Important ORDER BLOCK Rules spartantradingacademy.pdf',
        'bytes' => 1785545,
        'page_count' => 9,
        'cover_file' => '',
        'cover_name' => '',
        'contents' => [
            ['title' => '3 Important ORDER BLOCK Rules', 'page' => 2],
            ['title' => 'There must be a break of structure', 'page' => 3],
            ['title' => 'There must be a high volume at order block', 'page' => 4],
            ['title' => 'The order block should not be mitigated', 'page' => 5],
            ['title' => 'Putting it all together', 'page' => 6],
            ['title' => 'Some examples', 'page' => 7],
        ],
        'created_at' => '2026-11-04T00:00:00Z',
        'updated_at' => '2026-11-04T00:00:00Z',
    ]];
}

function kb_library_resources(bool $includeDrafts = false): array
{
    $resources = kb_library_catalogue()['resources'];
    if (!$includeDrafts) $resources = array_values(array_filter($resources, static fn (array $resource): bool => ($resource['status'] ?? '') === 'published'));
    usort($resources, static fn (array $a, array $b): int => strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? '')));
    return $resources;
}

function kb_library_resource(string $slug, bool $includeDrafts = false): ?array
{
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) return null;
    foreach (kb_library_resources($includeDrafts) as $resource) if (($resource['slug'] ?? '') === $slug) return $resource;
    return null;
}

function kb_library_media_path(array $resource): string
{
    $name = (string) ($resource['file'] ?? '');
    if (preg_match('/^seed-[a-z0-9-]+\.pdf$/D', $name)) {
        $root = realpath(kb_content_path('library'));
        $candidate = kb_content_path('library/' . $name);
        $path = realpath($candidate);
        if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path) || is_link($candidate)) throw new RuntimeException('The seeded resource file is missing.');
        return $path;
    }
    if (!preg_match('/^[a-f0-9]{32}\.(?:pdf|docx|odt|txt|pptx|odp|epub|mp3|m4a|ogg|wav)$/D', $name)) throw new InvalidArgumentException('Invalid library file reference.');
    $root = realpath(kb_storage_path('library/files'));
    $candidate = kb_storage_path('library/files/' . $name);
    $path = realpath($candidate);
    if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path) || is_link($candidate)) throw new RuntimeException('The resource file is missing.');
    return $path;
}

function kb_library_cover_path(array $resource): ?string
{
    $name = (string) ($resource['cover_file'] ?? '');
    if ($name === '') return null;
    if (!preg_match('/^[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $name)) throw new InvalidArgumentException('Invalid library cover reference.');
    $root = realpath(kb_storage_path('library/covers'));
    $candidate = kb_storage_path('library/covers/' . $name);
    $path = realpath($candidate);
    if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path) || is_link($candidate)) throw new RuntimeException('The resource cover is missing.');
    return $path;
}

function kb_library_upload(array $upload, string $category): array
{
    if (!isset(kb_library_categories()[$category])) throw new InvalidArgumentException('Choose a valid library category.');
    if (in_array($upload['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new InvalidArgumentException('The upload exceeds the server limit. Choose a smaller file.');
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) throw new InvalidArgumentException('Choose a resource file to upload.');
    $size = filesize($upload['tmp_name']);
    if ($size === false || $size < 1 || $size > 32 * 1024 * 1024) throw new InvalidArgumentException('Resource files must be smaller than 32 MB.');
    $originalName = basename(str_replace('\\', '/', (string) ($upload['name'] ?? 'resource')));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, kb_library_categories()[$category]['extensions'], true)) throw new InvalidArgumentException('That file type is not allowed for this library section.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $validMime = [
        'pdf' => ['application/pdf'], 'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'odt' => ['application/vnd.oasis.opendocument.text', 'application/zip', 'application/octet-stream'], 'txt' => ['text/plain'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'odp' => ['application/vnd.oasis.opendocument.presentation', 'application/zip', 'application/octet-stream'],
        'epub' => ['application/epub+zip', 'application/zip', 'application/octet-stream'], 'mp3' => ['audio/mpeg', 'application/octet-stream'],
        'm4a' => ['audio/mp4', 'audio/x-m4a', 'application/octet-stream'], 'ogg' => ['audio/ogg', 'application/ogg', 'application/octet-stream'],
        'wav' => ['audio/wav', 'audio/x-wav', 'audio/vnd.wave', 'application/octet-stream'],
    ];
    if (!is_string($mime) || !in_array($mime, $validMime[$extension] ?? [], true)) throw new InvalidArgumentException('The file content does not match its file type.');
    if ($extension === 'pdf' && !str_contains((string) file_get_contents($upload['tmp_name'], false, null, 0, 1024), '%PDF-')) throw new InvalidArgumentException('The selected file is not a valid PDF.');
    $zipContents = [
        'docx' => ['[Content_Types].xml', 'word/document.xml'], 'odt' => ['mimetype', 'content.xml'],
        'pptx' => ['[Content_Types].xml', 'ppt/presentation.xml'], 'odp' => ['mimetype', 'content.xml'],
        'epub' => ['mimetype', 'META-INF/container.xml'],
    ];
    if (isset($zipContents[$extension])) {
        if (!class_exists(ZipArchive::class)) throw new RuntimeException('ZIP support is required to validate this document type.');
        $archive = new ZipArchive();
        if ($archive->open($upload['tmp_name']) !== true) throw new InvalidArgumentException('The selected document is not a valid archive.');
        try { foreach ($zipContents[$extension] as $entry) if ($archive->locateName($entry) === false) throw new InvalidArgumentException('The selected document is missing required file data.'); }
        finally { $archive->close(); }
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    $directory = kb_storage_path('library/files');
    kb_ensure_directory($directory);
    $destination = $directory . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($upload['tmp_name'], $destination)) throw new RuntimeException('Unable to save the resource file.');
    if (!chmod($destination, 0640)) { unlink($destination); throw new RuntimeException('Unable to secure the uploaded file.'); }
    return ['file' => $name, 'original_name' => mb_substr($originalName, 0, 255), 'bytes' => (int) $size];
}

function kb_library_upload_cover(array $upload): array
{
    if (in_array($upload['error'] ?? null, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) throw new InvalidArgumentException('The cover image exceeds the server upload limit.');
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) throw new InvalidArgumentException('Choose a valid cover image.');
    $size = filesize($upload['tmp_name']);
    $image = @getimagesize($upload['tmp_name']);
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if ($size === false || $size > 3 * 1024 * 1024 || !$image || !isset($extensions[$mime]) || ($image['mime'] ?? '') !== $mime || $image[0] > 4000 || $image[1] > 4000 || $image[0] * $image[1] > 12000000) throw new InvalidArgumentException('Use a JPG, PNG or WebP cover under 3 MB and 12 megapixels.');
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $directory = kb_storage_path('library/covers');
    kb_ensure_directory($directory);
    $destination = $directory . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($upload['tmp_name'], $destination)) throw new RuntimeException('Unable to save the resource cover.');
    if (!chmod($destination, 0640)) { unlink($destination); throw new RuntimeException('Unable to secure the resource cover.'); }
    return ['cover_file' => $name, 'cover_name' => mb_substr(basename((string) ($upload['name'] ?? 'cover')), 0, 255)];
}

function kb_library_save_catalogue(array $catalogue, string $expectedRevision): void
{
    $path = kb_library_catalogue_path();
    kb_ensure_directory(dirname($path));
    kb_ensure_directory(kb_storage_path('cache'));
    $lock = fopen(kb_storage_path('cache/library-write.lock'), 'c');
    if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('Unable to lock the library catalogue.');
    $temporary = null;
    try {
        $previous = kb_library_catalogue_text();
        if (!hash_equals(hash('sha256', $previous), $expectedRevision)) throw new UnexpectedValueException('The library changed. Reload it before saving.');
        kb_ensure_directory(kb_storage_path('backups/education'));
        $backup = kb_storage_path('backups/education/' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '-library-catalogue.json');
        if (file_put_contents($backup, $previous, LOCK_EX) === false) throw new RuntimeException('Unable to back up the library catalogue.');
        $temporary = tempnam(dirname($path), '.library-');
        $text = json_encode($catalogue, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
        if (!$temporary || file_put_contents($temporary, $text, LOCK_EX) === false || !rename($temporary, $path)) throw new RuntimeException('Unable to save the library catalogue.');
        chmod($path, 0640);
    } finally {
        if ($temporary && is_file($temporary)) unlink($temporary);
        flock($lock, LOCK_UN); fclose($lock);
    }
}

function kb_library_validate_record(array $input, ?array $existing): array
{
    $category = is_string($input['category'] ?? null) ? $input['category'] : '';
    if (!isset(kb_library_categories()[$category])) throw new InvalidArgumentException('Choose a library section.');
    $title = trim((string) ($input['title'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $author = trim((string) ($input['author'] ?? ''));
    $subject = trim((string) ($input['subject'] ?? ''));
    $tagsText = trim((string) ($input['tags'] ?? ''));
    $contentsText = trim((string) ($input['contents'] ?? ''));
    $pageCountText = trim((string) ($input['page_count'] ?? ''));
    $thumbnailPageText = trim((string) ($input['thumbnail_page'] ?? '1'));
    $status = (string) ($input['status'] ?? 'draft');
    if ($title === '' || mb_strlen($title) > 180) throw new InvalidArgumentException('Enter a title up to 180 characters.');
    if (mb_strlen($description) > 2000 || mb_strlen($author) > 180 || mb_strlen($subject) > 120 || mb_strlen($tagsText) > 360 || mb_strlen($contentsText) > 6000) throw new InvalidArgumentException('Check the description, author, subject, tags or contents length.');
    $pageCount = $pageCountText === '' ? 0 : filter_var($pageCountText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
    if ($pageCount === false) throw new InvalidArgumentException('Page count must be a positive whole number.');
    $thumbnailPage = filter_var($thumbnailPageText === '' ? '1' : $thumbnailPageText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
    if ($thumbnailPage === false || ($pageCount > 0 && $thumbnailPage > $pageCount)) throw new InvalidArgumentException('Thumbnail page must be between 1 and the PDF page count.');
    if (!in_array($status, ['draft', 'published'], true)) throw new InvalidArgumentException('Choose draft or published.');
    $slug = $existing['slug'] ?? strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title) ?: $title), '-'));
    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug)) throw new InvalidArgumentException('Use a title that can form a simple URL.');
    $tags = array_values(array_unique(array_filter(array_map(static fn (string $tag): string => trim(mb_substr($tag, 0, 30)), explode(',', $tagsText)))));
    if (count($tags) > 12) throw new InvalidArgumentException('Add no more than 12 comma-separated tags.');
    $contents = [];
    if ($contentsText !== '') {
        foreach (preg_split('/\R/', $contentsText) as $line) {
            $parts = explode('|', $line, 2);
            $itemTitle = trim($parts[0] ?? '');
            $page = filter_var(trim($parts[1] ?? ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
            if ($itemTitle === '' || mb_strlen($itemTitle) > 120 || $page === false) throw new InvalidArgumentException('Enter contents one per line as “Section title | page number”.');
            $contents[] = ['title' => $itemTitle, 'page' => $page];
            if (count($contents) > 40) throw new InvalidArgumentException('Add no more than 40 contents entries.');
        }
    }
    return ['slug' => $slug, 'title' => $title, 'description' => $description, 'category' => $category, 'author' => $author, 'subject' => $subject, 'tags' => $tags, 'contents' => $contents, 'page_count' => $pageCount, 'thumbnail_page' => $thumbnailPage, 'status' => $status];
}
