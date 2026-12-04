<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/routing.php';
$path = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (str_contains($path, "\0") || str_contains($path, '\\') || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $path)) {
    http_response_code(404);
    exit('Page not found.');
}
$canonical = kb_canonical_page_path($path);
if ($canonical !== null && in_array($method, ['GET', 'HEAD'], true)) {
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header_remove('X-Powered-By');
    header('Location: ' . $canonical . ($query !== '' ? '?' . $query : ''), true, 308);
    exit;
}
$routes = kb_page_routes();
$script = $routes[$path] ?? null;
if ($script === null) {
    // Old POST endpoints remain valid without redirecting or losing a body.
    foreach ($routes as $candidate) {
        if ($path === '/' . $candidate) {
            $script = $candidate;
            break;
        }
    }
}
if ($script === null && preg_match('~^/api/[a-z0-9_-]+\.php$~i', $path) && is_file(__DIR__ . $path)) {
    $script = ltrim($path, '/');
}
if ($script !== null) {
    $_SERVER['SCRIPT_NAME'] = '/' . $script;
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/' . $script;
    require __DIR__ . '/' . $script;
    return true;
}
$file = realpath(__DIR__ . $path);
$root = realpath(__DIR__);
if ($file !== false && $root !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file)
    && preg_match('~^/(?:assets|admin/(?:css|js|images|fonts|vendor)|uploads|playground)/~i', $path)
    && !preg_match('~\.(?:php\d*|phtml|phar|env|ini|log|sql)$~i', $file)) {
    return false;
}
header_remove('X-Powered-By');
http_response_code(404);
echo 'Page not found.';
