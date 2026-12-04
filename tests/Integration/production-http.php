<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$root = dirname(__DIR__, 2);
$socket = stream_socket_server('tcp://127.0.0.1:0', $error, $message);
if (!$socket) throw new RuntimeException($message);
$address = stream_socket_get_name($socket, false); fclose($socket);
$port = (int) substr($address, strrpos($address, ':') + 1);
$base = 'http://127.0.0.1:' . $port;
foreach (['APP_ENV' => 'production', 'APP_URL' => 'https://academy.test', 'TRUST_PROXY' => 'true', 'DB_HOST' => '', 'DB_USER' => '', 'ADMIN_PASSWORD' => ''] as $key => $value) putenv($key . '=' . $value);
$process = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', 'public', 'public/router.php'], [['pipe', 'r'], ['file', $root . '/storage/logs/production-test.out.log', 'a'], ['file', $root . '/storage/logs/production-test.err.log', 'a']], $pipes, $root, null, ['bypass_shell' => true]);
if (!is_resource($process)) throw new RuntimeException('Cannot start isolated production test server.');
$assert = static function (bool $value, string $message): void { if (!$value) throw new RuntimeException($message); };
$request = static function (string $path, array $headers = [], ?array $data = null) use ($base): array {
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 90, CURLOPT_HTTPHEADER => $headers]);
    if ($data !== null) curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data)]);
    $raw = curl_exec($curl);
    if ($raw === false) throw new RuntimeException(curl_error($curl));
    $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $response = ['status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'headers' => substr($raw, 0, $size), 'body' => substr($raw, $size)];
    curl_close($curl); return $response;
};
try {
    $listening = false;
    for ($try = 0; $try < 100; $try++) {
        $connection = @fsockopen('127.0.0.1', $port, $error, $message, 0.2);
        if ($connection) { fclose($connection); $listening = true; break; }
        usleep(100000);
    }
    $assert($listening, 'Production test server did not start');
    $redirect = $request('/login');
    $assert($redirect['status'] === 308 && str_contains($redirect['headers'], 'https://academy.test/login'), 'Canonical HTTPS redirect');
    $insecurePost = $request('/api/auth.php?action=login', ['Content-Type: application/json'], []);
    $assert($insecurePost['status'] === 400, 'Reject insecure POST before processing');
    $status = $request('/api/auth.php?action=status', ['X-Forwarded-Proto: https', 'Cookie: PHPSESSID=attacker-fixed-session-id']);
    $assert($status['status'] === 200, 'HTTPS status endpoint');
    $assert(stripos($status['headers'], 'httponly') !== false && stripos($status['headers'], 'secure') !== false, 'Secure HttpOnly cookies');
    $assert(stripos($status['headers'], 'Strict-Transport-Security: max-age=31536000') !== false, 'HSTS on HTTPS');
    $assert(!str_contains($status['headers'], 'Set-Cookie: PHPSESSID=attacker-fixed-session-id'), 'Strict session IDs');
    preg_match('/Set-Cookie: (PHPSESSID=[^;]+)/i', $status['headers'], $cookie);
    $csrf = json_decode($status['body'], true)['csrf_token'];
    $login = $request('/api/auth.php?action=login', ['X-Forwarded-Proto: https', 'Content-Type: application/json', 'Cookie: ' . $cookie[1]], ['email' => 'person@example.invalid', 'password' => 'not-a-real-password', '_csrf' => $csrf]);
    $assert($login['status'] === 500, 'Production database outage must fail');
    $assert(!str_contains($login['body'], 'Stack trace') && !str_contains($login['body'], $root) && !str_contains($login['body'], 'sqlite'), 'No private diagnostics in responses');
    foreach (['/.env', '/content/courses/html/course.json', '/storage/', '/deployment/setup.php', '/includes/app.php', '/.user.ini'] as $path) {
        $assert(in_array($request($path, ['X-Forwarded-Proto: https'])['status'], [403, 404], true), 'Private path blocked: ' . $path);
    }
    echo "PASS: isolated production HTTPS redirects, secure sessions, HSTS, safe database failures, and blocked private paths.\n";
} finally {
    fclose($pipes[0]);
    proc_terminate($process);
    proc_close($process);
}
