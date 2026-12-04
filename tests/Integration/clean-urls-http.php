<?php
declare(strict_types=1);
$base = rtrim(getenv('CLEAN_URL_TEST_BASE') ?: 'http://127.0.0.1:8002', '/');
function request(string $path, string $method = 'GET'): array
{
    global $base;
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 15]);
    if ($method === 'POST') {
        curl_setopt($curl, CURLOPT_POSTFIELDS, '');
    }
    $response = curl_exec($curl);
    if ($response === false) {
        throw new RuntimeException(curl_error($curl));
    }
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    curl_close($curl);
    return [$status, substr($response, 0, $size), substr($response, $size)];
}
foreach (['/' => 200, '/login' => 200, '/register' => 200, '/course?course=html&topic=hex' => 200, '/admin/' => 302, '/admin/lessons' => 302, '/assets/css/home.css' => 200, '/api/course-topic.php?course=html&topic=hex' => 200, '/missing-page' => 404, '/includes/app.php' => 404, '/router.php' => 404] as $path => $expected) {
    [$status, $headers, $body] = request($path);
    if ($status !== $expected) {
        throw new RuntimeException("$path: expected $expected, got $status");
    }
    if ($status === 302 && !preg_match('~Location: [^\r\n]*/login\r?\n~i', $headers)) {
        throw new RuntimeException('Authentication redirect is not clean.');
    }
    if ($path === '/course?course=html&topic=hex') {
        $document = new DOMDocument();
        @$document->loadHTML($body);
        foreach ($document->getElementsByTagName('a') as $anchor) {
            if (preg_match('~\.php(?:[?#]|$)~', $anchor->getAttribute('href'))) {
                throw new RuntimeException('Page link still contains .php: ' . $anchor->getAttribute('href'));
            }
        }
        if (stripos($headers, 'X-Powered-By:') !== false) {
            throw new RuntimeException('Unnecessary technology header still present.');
        }
    }
}
foreach (['/index.php' => '/', '/login.php' => '/login', '/admin/index.php' => '/admin/', '/course.php?course=html&topic=hex' => '/course?course=html&topic=hex'] as $path => $destination) {
    [$status, $headers] = request($path);
    if ($status !== 308 || !str_contains($headers, 'Location: ' . $destination . "\r\n")) {
        throw new RuntimeException('Legacy redirect failed: ' . $path);
    }
}
[$status, $headers, $body] = request('/api/auth.php?action=login', 'POST');
if ($status >= 300 && $status < 400 || !is_array(json_decode($body, true))) {
    throw new RuntimeException('API POST was redirected or stopped returning JSON.');
}
echo 'PASS: clean pages, legacy redirects, queries, authentication guards, assets, API POST compatibility, and hidden internal routes.' . PHP_EOL;
