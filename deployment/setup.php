<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('KB_INSTALLING', true);
require dirname(__DIR__) . '/public/includes/app.php';
try {
    if (!kb_is_production()) throw new RuntimeException('Set APP_ENV=production before running the hosting installer.');
    if (rtrim((string) kb_app_env('APP_URL', ''), '/') !== 'https://kanbritech.com') throw new RuntimeException('Set APP_URL=https://kanbritech.com before installing this deployment.');
    $password = (string) kb_app_env('ADMIN_PASSWORD', '');
    if ($password !== '' && (!filter_var(kb_app_env('ADMIN_EMAIL', ''), FILTER_VALIDATE_EMAIL) || strlen($password) < 16 || str_contains($password, 'replace-with'))) throw new RuntimeException('For initial setup, set a real ADMIN_EMAIL and a random ADMIN_PASSWORD of at least 16 characters.');
    foreach (['sessions', 'cache', 'logs', 'rate-limits', 'backups', 'backups/admin', 'backups/content', 'backups/education', 'library', 'library/files', 'library/covers'] as $directory) kb_ensure_directory(kb_storage_path($directory));
    kb_ensure_directory(kb_app_root() . '/public/assets/images/school');
    kb_ensure_directory(kb_app_root() . '/public/assets/images/past-questions');
    kb_database_connection();
    kb_learning_database();
    kb_audit_database();
    if (!(int) kb_database_connection()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn()) throw new RuntimeException('No administrator exists. Set ADMIN_EMAIL and ADMIN_PASSWORD, then rerun setup.');
    echo "Database schema and learning tables installed. Existing accounts and content were preserved.\n";
    echo "Remove ADMIN_PASSWORD from the hosting environment after first setup.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
