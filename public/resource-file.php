<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/learning-library.php';

if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) { header('Allow: GET, HEAD'); http_response_code(405); exit; }
$slug = $_GET['slug'] ?? '';
if (!is_string($slug) || ($resource = kb_library_resource($slug)) === null) { http_response_code(404); exit('Resource not found.'); }
try { $path = kb_library_media_path($resource); }
catch (Throwable) { http_response_code(404); exit('Resource file not found.'); }
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$mime = [
    'pdf' => 'application/pdf', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'odt' => 'application/vnd.oasis.opendocument.text',
    'txt' => 'text/plain; charset=utf-8', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'odp' => 'application/vnd.oasis.opendocument.presentation',
    'epub' => 'application/epub+zip', 'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'ogg' => 'audio/ogg', 'wav' => 'audio/wav',
][$extension] ?? 'application/octet-stream';
$inline = in_array($extension, ['pdf', 'mp3', 'm4a', 'ogg', 'wav'], true);
$downloadName = preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) ($resource['original_name'] ?? 'learning-resource')) ?: 'learning-resource';
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $mime);
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $downloadName . '"');
header('Cache-Control: public, max-age=3600');
$size = filesize($path);
header('Accept-Ranges: bytes');
$start = 0; $end = $size - 1; $status = 200;
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', (string) $_SERVER['HTTP_RANGE'], $match) && ($match[1] !== '' || $match[2] !== '')) {
    if ($match[1] === '') { $length = min((int) $match[2], $size); $start = $size - $length; }
    else { $start = (int) $match[1]; $end = $match[2] === '' ? $end : min((int) $match[2], $end); }
    if ($start < 0 || $start >= $size || $end < $start) { header('Content-Range: bytes */' . $size); http_response_code(416); exit; }
    $status = 206; header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
}
http_response_code($status);
$length = $end - $start + 1;
header('Content-Length: ' . $length);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') exit;
$handle = fopen($path, 'rb');
if (!$handle) { http_response_code(500); exit; }
fseek($handle, $start);
while ($length > 0 && !feof($handle)) { $chunk = fread($handle, min(8192, $length)); if ($chunk === false || $chunk === '') break; echo $chunk; $length -= strlen($chunk); }
fclose($handle);
