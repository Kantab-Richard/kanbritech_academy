<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/public/includes/app.php';
$cases = [
    '/index.php' => '/', '/index.php?course=html' => '/?course=html',
    '/course.php?course=html&topic=hex' => '/course?course=html&topic=hex',
    '/login.php' => '/login', '/admin/index.php' => '/admin/',
    '/admin/file-lessons.php' => '/admin/file-lessons',
    '/api/auth.php?action=login' => '/api/auth.php?action=login',
    '/assets/example.php.png' => '/assets/example.php.png',
];
foreach ($cases as $input => $expected) {
    if (kb_clean_page_url($input) !== $expected) {
        throw new RuntimeException('URL conversion failed: ' . $input);
    }
}
foreach (kb_page_routes() as $route => $script) {
    if (!is_file(dirname(__DIR__, 2) . '/public/' . $script)) {
        throw new RuntimeException('Missing route script: ' . $route);
    }
    if (kb_canonical_page_path('/' . $script) !== $route) {
        throw new RuntimeException('Legacy route redirect failed: ' . $script);
    }
}
if (kb_canonical_page_path('/api/auth.php') !== null) {
    throw new RuntimeException('API must not be redirected.');
}
echo 'PASS: clean URLs, query preservation, route targets, legacy redirects, and API compatibility.' . PHP_EOL;
