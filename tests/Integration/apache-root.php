<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
$root = str_replace('\\', '/', dirname(__DIR__, 2));
$apache = 'C:/xampp/apache';
if (!is_file($apache . '/bin/httpd.exe')) throw new RuntimeException('This Windows Apache integration check requires XAMPP.');
$temporary = $root . '/storage/qa/apache-root-' . bin2hex(random_bytes(5));
mkdir($temporary, 0750, true);
$socket = stream_socket_server('tcp://127.0.0.1:0', $error, $message);
if (!$socket) throw new RuntimeException($message);
$address = stream_socket_get_name($socket, false); fclose($socket);
$port = (int) substr($address, strrpos($address, ':') + 1);
$config = 'ServerRoot "' . $temporary . '"' . "\nListen 127.0.0.1:$port\nServerName 127.0.0.1\n";
foreach (['authz_core', 'authz_host', 'dir', 'mime', 'headers', 'rewrite'] as $module) $config .= 'LoadModule ' . $module . '_module "' . $apache . '/modules/mod_' . $module . '.so"' . "\n";
$config .= 'LoadModule php_module "C:/xampp/php/php8apache2_4.dll"' . "\nPHPIniDir \"C:/xampp/php\"\nAddHandler application/x-httpd-php .php\n";
$config .= 'TypesConfig "' . $apache . '/conf/mime.types"' . "\nDirectoryIndex index.php\n";
$config .= 'PidFile "' . $temporary . '/httpd.pid"' . "\n" . 'ErrorLog "' . $temporary . '/error.log"' . "\n";
$config .= 'DocumentRoot "' . $root . '"' . "\n<Directory \"$root\">\nOptions -Indexes +FollowSymLinks\nAllowOverride All\nRequire all granted\n</Directory>\n";
file_put_contents($temporary . '/httpd.conf', $config);
$environment = getenv();
$environment['PATH'] = 'C:\xampp\php;C:\xampp\apache\bin;' . ($environment['PATH'] ?? '');
$environment['APP_ENV'] = 'local'; $environment['APP_URL'] = 'http://127.0.0.1:' . $port;
$process = proc_open([$apache . '/bin/httpd.exe', '-X', '-f', $temporary . '/httpd.conf'], [['pipe', 'r'], ['file', $temporary . '/stdout.log', 'a'], ['file', $temporary . '/stderr.log', 'a']], $pipes, $root, $environment, ['bypass_shell' => true]);
if (!is_resource($process)) throw new RuntimeException('Cannot start isolated Apache.');
$request = static function (string $path) use ($port): array {
    $curl = curl_init('http://127.0.0.1:' . $port . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
    $body = curl_exec($curl);
    if ($body === false) throw new RuntimeException(curl_error($curl));
    $response = ['status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'body' => $body];
    curl_close($curl); return $response;
};
$assert = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
try {
    $ready = false;
    for ($try = 0; $try < 100; $try++) {
        $connection = @fsockopen('127.0.0.1', $port, $error, $message, 0.1);
        if ($connection) { fclose($connection); $ready = true; break; }
        if (!proc_get_status($process)['running']) break;
        usleep(100000);
    }
    $assert($ready, 'Apache startup failed; see ' . $temporary . '/stderr.log');
    foreach (['/.env', '/.env.example', '/content/courses/html/course.json', '/storage/', '/deployment/setup.php', '/public/includes/app.php', '/public/Views/admin-workspace.php', '/public/.user.ini'] as $path) {
        $assert(in_array($request($path)['status'], [403, 404], true), 'Private path not blocked: ' . $path);
    }
    foreach (['/login', '/site-map', '/sitemap.xml', '/robots.txt', '/assets/css/tailwind.css'] as $path) $assert($request($path)['status'] === 200, 'Public route failed: ' . $path);
    $xml = $request('/sitemap.xml')['body'];
    $assert(str_contains($xml, '<urlset') && !str_contains($xml, '<?php'), 'Dynamic sitemap rendered through protected root');
    $assert($request('/index.php')['status'] === 308, 'Legacy clean URL redirect');
    echo "PASS: actual Apache protected-root rewrites, clean pages, sitemap/robots, assets, and private-file blocking.\n";
} finally {
    fclose($pipes[0]);
    proc_terminate($process); proc_close($process);
}
