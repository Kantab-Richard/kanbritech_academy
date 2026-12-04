<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/learning-library.php';
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) { header('Allow: GET, HEAD'); http_response_code(405); exit; }
$slug = $_GET['slug'] ?? '';
if (!is_string($slug) || ($resource = kb_library_resource($slug)) === null) { http_response_code(404); exit; }
try { $path = kb_library_cover_path($resource); }
catch (Throwable) { http_response_code(404); exit; }
if ($path === null) { http_response_code(404); exit; }
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
header('Content-Type: ' . ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$extension]);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="cover.' . $extension . '"');
header('Cache-Control: public, max-age=3600');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') readfile($path);
