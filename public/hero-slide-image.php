<?php
declare(strict_types=1);
require __DIR__ . '/includes/app.php';
require __DIR__ . '/includes/homepage-slides.php';
$name = (string) ($_GET['file'] ?? '');
if (!preg_match('/^[a-f0-9]{24}\\.(?:jpg|png|webp)$/D', $name)) { http_response_code(404); exit; }
$path = kb_homepage_slide_image_dir() . DIRECTORY_SEPARATOR . $name;
if (!is_file($path)) { http_response_code(404); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { http_response_code(404); exit; }
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('Cache-Control: public, max-age=86400, stale-while-revalidate=604800');
header('X-Content-Type-Options: nosniff');
readfile($path);
