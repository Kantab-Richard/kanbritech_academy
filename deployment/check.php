<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/public/includes/app.php';
$failures = 0;
$check = static function (bool $ok, string $label) use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . PHP_EOL;
    if (!$ok) $failures++;
};
$local = in_array('--local', $argv, true);
$check(PHP_VERSION_ID >= 80200, 'PHP 8.2 or newer');
foreach (['pdo_mysql', 'mbstring', 'session', 'json', 'openssl', 'dom', 'curl', 'fileinfo', 'zip'] as $extension) $check(extension_loaded($extension), 'PHP extension: ' . $extension);
$check(is_file(kb_app_root() . '/public/assets/css/tailwind.css') && filesize(kb_app_root() . '/public/assets/css/tailwind.css') > 5000, 'Compiled CSS present');
foreach (['storage', 'content/courses', 'content/past-questions'] as $directory) $check(is_dir(kb_app_root() . '/' . $directory) && is_writable(kb_app_root() . '/' . $directory), 'Writable directory: ' . $directory);
foreach (['content/school-subjects.json', 'content/school-outlines.json', 'content/past-questions/catalogue.json', 'content/footer-links.json'] as $file) $check(is_file(kb_app_root() . '/' . $file) && is_writable(kb_app_root() . '/' . $file), 'Writable content file: ' . $file);
$check(is_dir(kb_app_root() . '/public/assets/images') && is_writable(kb_app_root() . '/public/assets/images'), 'Writable public image parent (school and exam diagrams)');
foreach (['sessions', 'logs', 'cache', 'rate-limits', 'backups', 'backups/admin', 'backups/content', 'backups/education', 'library', 'library/files', 'library/covers'] as $directory) $check(is_dir(kb_storage_path($directory)) && is_writable(kb_storage_path($directory)), 'Writable storage/' . $directory);
$check(count(glob(kb_content_path('courses/*/course.json')) ?: []) >= 1, 'Course manifests present');
if (!$local) {
    $check(kb_is_production(), 'APP_ENV=production');
    $check(rtrim((string) kb_app_env('APP_URL', ''), '/') === 'https://kanbritech.com', 'Production origin: https://kanbritech.com');
    $url = parse_url((string) kb_app_env('APP_URL', ''));
    $host = strtolower((string) ($url['host'] ?? ''));
    $check(($url['scheme'] ?? '') === 'https' && $host !== '' && !in_array($host, ['localhost', '127.0.0.1', 'academy.example.com'], true) && in_array($url['path'] ?? '', ['', '/'], true) && !isset($url['query']) && !isset($url['fragment']) && !isset($url['user']), 'Real HTTPS domain at site root');
    if (strtolower((string) kb_app_env('SOCIAL_AUTH_ENABLED', 'false')) === 'true') {
        $oauthCallback = trim((string) kb_app_env('GOOGLE_REDIRECT_URI', ''));
        $expectedCallback = rtrim((string) kb_app_env('APP_URL', ''), '/') . '/auth/google/callback/';
        $check(trim((string) kb_app_env('GOOGLE_CLIENT_ID', '')) !== '' && trim((string) kb_app_env('GOOGLE_CLIENT_SECRET', '')) !== '', 'Google OAuth client ID and secret configured');
        $check($oauthCallback !== '' && hash_equals($expectedCallback, $oauthCallback), 'Google OAuth callback exactly matches APP_URL');
    } else echo "NOTE Google sign-in is disabled in the hosting environment.\n";
    $dbHost = trim((string) kb_app_env('DB_HOST', ''));
    $dbPort = filter_var(kb_app_env('DB_PORT', ''), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $dbName = trim((string) kb_app_env('DB_NAME', ''));
    $dbUser = trim((string) kb_app_env('DB_USER', ''));
    $dbPass = trim((string) kb_app_env('DB_PASS', ''));
    $check($dbHost !== '' && !str_contains(strtolower($dbHost), 'your_database_host') && $dbPort !== false && $dbName !== '' && !in_array($dbName, ['your_database', 'your_database_name'], true) && $dbUser !== '' && !in_array($dbUser, ['root', 'your_database_user'], true) && $dbPass !== '' && !str_starts_with(strtolower($dbPass), 'replace-with'), 'Dedicated database host, port and credentials configured');
    if (kb_is_production()) {
        try {
            $pdo = kb_database_connection();
            $check($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql', 'MySQL connection (no fallback)');
            foreach (['users', 'course_categories', 'courses', 'course_sections', 'course_topics', 'course_enrollments', 'lesson_progress', 'course_resume', 'admin_activity'] as $table) {
                $pdo->query('SELECT 1 FROM ' . $table . ' LIMIT 1');
                $check(true, 'Installed table: ' . $table);
            }
            $check((int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0, 'Administrator exists');
        } catch (Throwable $exception) { $check(false, 'Database setup: ' . $exception->getMessage()); }
    }
    if (kb_app_env('ADMIN_PASSWORD', '') !== '') echo "WARN Remove ADMIN_PASSWORD after first installation.\n";
} else echo "NOTE Local mode skips production domain/database checks; run without --local on the host.\n";
echo "Manual checks still required: HTTPS certificate, rewrite rules, private-file blocking, and off-server backups.\n";
exit($failures > 0 ? 1 : 0);
