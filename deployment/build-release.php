<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/public/includes/app.php';
if (!class_exists('ZipArchive')) throw new RuntimeException('Enable the PHP zip extension to build a release.');
if (!is_file(kb_app_root() . '/public/assets/css/tailwind.css')) throw new RuntimeException('Build production CSS first.');
$root = kb_app_root();
if (!is_file($root . '/composer.json') || !is_file($root . '/composer.lock') || !is_file($root . '/vendor/autoload.php')) throw new RuntimeException('Install locked Composer dependencies before building a release.');
foreach (glob(kb_content_path('courses/*/course.json')) ?: [] as $manifest) {
    if (preg_match('/^(?:studio|paid)-check-/', basename(dirname($manifest)))) throw new RuntimeException('Remove temporary course fixtures before packaging.');
}
kb_ensure_directory(kb_storage_path('releases'));
$path = kb_storage_path('releases/kanbritech-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip');
$zip = new ZipArchive();
if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) throw new RuntimeException('Cannot create release archive.');
$add = static function (string $relative) use ($root, $zip): void {
    $path = $root . '/' . $relative;
    if (!is_file($path) || is_link($path)) throw new RuntimeException('Invalid release source: ' . $relative);
    $zip->addFile($path, $relative);
};
foreach (['.htaccess', '.env.example', 'DEPLOYMENT.md', 'composer.json', 'composer.lock', 'public/.htaccess', 'public/.user.ini', 'public/index.php', 'public/login.php', 'public/register.php', 'public/logout.php', 'public/course.php', 'public/library.php', 'public/documents.php', 'public/presentations.php', 'public/ebooks.php', 'public/audiobooks.php', 'public/user_dashboard.php', 'public/router.php', 'deployment/setup.php', 'deployment/check.php', 'deployment/apache-vhost.conf'] as $file) $add($file);
foreach (['vendor', 'public/includes', 'public/Views', 'public/assets', 'public/api', 'public/admin', 'public/auth', 'content/courses', 'content/templates', 'content/past-questions', 'content/library'] as $directory) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->isLink()) throw new RuntimeException('Symlinks are not allowed in release sources.');
        if (!$file->isFile()) continue;
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        if (preg_match('~(?:^|/)(?:\.env(?:\..*)?|sess_[^/]*|node_modules)(?:/|$)|\.(?:sqlite|log|sql|bak|zip)$~i', $relative)) throw new RuntimeException('Unexpected private file in release source: ' . $relative);
        $add($relative);
    }
}
foreach (['storage/sessions', 'storage/logs', 'storage/cache', 'storage/rate-limits', 'storage/backups', 'storage/backups/admin', 'storage/backups/content', 'storage/backups/education', 'storage/library', 'storage/library/files', 'storage/library/covers', 'public/assets/images/school', 'public/assets/images/past-questions'] as $directory) $zip->addEmptyDir($directory);
foreach (['public/coding.php', 'public/tutorials.php', 'public/past-questions.php', 'public/tuition.php', 'public/about.php', 'public/contact.php', 'public/privacy.php', 'public/resource.php', 'public/resource-file.php', 'public/resource-cover.php', 'public/assets/css/resource-reader.css', 'public/assets/js/resource-reader.js', 'content/school-subjects.json', 'content/school-outlines.json', 'content/footer-links.json', 'content/COMBINED-ACADEMY.md', 'public/site-map.php', 'public/sitemap.php', 'public/robots.php', 'content/SEO.md', 'deployment/ACADEMY-LAUNCH.md', 'deployment/HOSTINGER.md'] as $file) $add($file);
$zip->close();
echo $path . PHP_EOL;
echo "Release contains runtime dependencies, course files, and compiled assets, NOT .env, accounts/database, sessions, logs, backups, tests, or development dependencies.\n";
