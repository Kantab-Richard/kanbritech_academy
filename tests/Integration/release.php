<?php
declare(strict_types=1);
$root = dirname(__DIR__, 2);
$archives = glob($root . '/storage/releases/kanbritech-*.zip') ?: [];
if (!$archives) throw new RuntimeException('Build a release first.');
sort($archives);
$zip = new ZipArchive();
if ($zip->open(end($archives)) !== true) throw new RuntimeException('Cannot open release.');
$manifestCount = 0;
for ($index = 0; $index < $zip->numFiles; $index++) {
    $name = $zip->getNameIndex($index);
    if (str_starts_with($name, '/') || str_contains($name, '..') || str_contains($name, '\\')) throw new RuntimeException('Unsafe ZIP path: ' . $name);
    if ($name === '.env' || preg_match('~(?:^|/)(?:node_modules|tests|\.tools|vendor)(?:/|$)|\.(?:sqlite|sql|log|bak)$~i', $name)) throw new RuntimeException('Private/unnecessary ZIP file: ' . $name);
    if (str_starts_with($name, 'storage/') && !str_ends_with($name, '/')) throw new RuntimeException('Live storage included in ZIP.');
    if (preg_match('~^content/courses/[^/]+/course\.json$~', $name)) $manifestCount++;
}
foreach (['.env.example', 'DEPLOYMENT.md', 'deployment/ACADEMY-LAUNCH.md', 'deployment/HOSTINGER.md', 'deployment/setup.php', 'deployment/check.php', 'public/.htaccess', 'public/.user.ini', 'public/includes/production.php', 'public/includes/seo.php', 'public/includes/info-page.php', 'public/includes/learning-library.php', 'public/includes/library-engagement.php', 'public/about.php', 'public/contact.php', 'public/privacy.php', 'public/library.php', 'public/documents.php', 'public/presentations.php', 'public/ebooks.php', 'public/audiobooks.php', 'public/resource.php', 'public/resource-file.php', 'public/resource-cover.php', 'public/api/library.php', 'public/api/library-feedback.php', 'public/admin/library.php', 'public/sitemap.php', 'public/robots.php', 'public/site-map.php', 'public/assets/js/library-manager.js', 'public/assets/js/resource-reader.js', 'public/assets/css/learning-library.css', 'public/assets/css/resource-reader.css', 'public/assets/css/resource-reader-layout.css', 'public/assets/css/library-manager.css', 'public/assets/css/library-reports.css', 'public/assets/css/tailwind.css', 'public/assets/css/info-pages.css'] as $required) {
    if (!$zip->getFromName($required)) throw new RuntimeException('Missing release file: ' . $required);
}
foreach (['public/coding.php', 'public/tutorials.php', 'public/past-questions.php', 'public/tuition.php', 'public/admin/education.php', 'public/api/education.php', 'public/includes/education.php', 'public/includes/exams.php', 'public/Views/components/analytics.php', 'content/school-subjects.json', 'content/school-outlines.json', 'content/past-questions/catalogue.json', 'content/past-questions/waec/mathematics/2026/objectives.json', 'public/assets/images/past-questions/waec/physics/2026/objective-18.png', 'content/COMBINED-ACADEMY.md'] as $required) {
    if ($zip->locateName($required) === false) throw new RuntimeException('Missing combined academy file: ' . $required);
}
foreach (['public/admin/school-lessons.php', 'public/api/school-lessons.php', 'public/includes/school-editor.php', 'public/Views/school-editor.php', 'public/assets/js/school-lessons.js', 'public/assets/images/school/.htaccess'] as $required) {
    if ($zip->locateName($required) === false) throw new RuntimeException('Missing school editor file: ' . $required);
}
foreach (['content/library/seed-3-important-order-block-rules.pdf'] as $required) {
    if ($zip->locateName($required) === false) throw new RuntimeException('Missing seeded learning resource: ' . $required);
}
if ($manifestCount !== count(glob($root . '/content/courses/*/course.json') ?: [])) throw new RuntimeException('Release course count mismatch.');
foreach (['public/admin/activity.php', 'public/api/admin-activity.php', 'public/includes/admin-audit.php', 'public/Views/admin-activity.php', 'public/assets/js/admin-activity.js', 'public/admin/backups.php', 'public/api/admin-backups.php', 'public/includes/admin-backups.php', 'public/Views/admin-backups.php', 'public/assets/js/admin-backups.js'] as $required) {
    if ($zip->locateName($required) === false) throw new RuntimeException('Missing admin audit/backup file: ' . $required);
}
$environment = $zip->getFromName('.env.example');
if (!str_contains($environment, 'APP_URL=https://kanbritech.com') || !str_contains($environment, 'GOOGLE_CLIENT_ID=325933120265-a2l0eoqcq8kl2jgi3787kfupe5ndi8j4.apps.googleusercontent.com') || !str_contains($environment, 'GOOGLE_REDIRECT_URI=https://kanbritech.com/auth/google/callback/') || !str_contains($environment, 'GA_MEASUREMENT_ID=G-282PXTHCY5') || !str_contains($environment, 'ADS_ENABLED=false')) throw new RuntimeException('Release production domain/callback/analytics/ads defaults are incorrect.');
$accessRules = $zip->getFromName('public/.htaccess');
if (!str_contains($accessRules, 'kb_document_embed') || !str_contains($accessRules, 'Header unset X-Frame-Options env=kb_document_embed')) throw new RuntimeException('The embed route must be allowed to render in external frames.');
echo "PASS: release archive paths, required runtime files, all $manifestCount course manifests, and private-data exclusions.\n";
$zip->close();
