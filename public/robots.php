<?php
declare(strict_types=1);
require __DIR__ . '/includes/app.php';
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: public, max-age=300');
echo "User-agent: *\n";
if (!kb_is_production()) { echo "Disallow: /\n"; exit; }
echo "Allow: /\nDisallow: /admin/\nDisallow: /api/\nDisallow: /auth/\nDisallow: /includes/\nDisallow: /Views/\nDisallow: /storage/\nDisallow: /content/\nDisallow: /deployment/\n";
echo 'Sitemap: ' . kb_app_url('/sitemap.xml') . "\n";
