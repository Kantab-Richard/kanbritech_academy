<?php
declare(strict_types=1);

function kb_page_routes(): array
{
    $public = dirname(__DIR__);
    $routes = ['/'=> 'index.php', '/sitemap.xml' => 'sitemap.php', '/robots.txt' => 'robots.php', '/admin/' => 'admin/index.php', '/auth/google/' => 'auth/google/index.php', '/auth/google/callback/' => 'auth/google/callback/index.php'];
    foreach (['' => '', '/admin' => 'admin/'] as $prefix => $directory) {
        foreach (glob($public . '/' . $directory . '*.php') ?: [] as $file) {
            $name = basename($file, '.php');
            if (in_array($name, ['index', 'router', 'sitemap', 'robots'], true)) {
                continue;
            }
            $routes[$prefix . '/' . $name] = $directory . $name . '.php';
        }
    }
    return $routes;
}

function kb_clean_page_url(string $url): string
{
    // APIs keep their existing URLs and POST behavior.
    if (preg_match('~(?:^|/)api/~', $url)) {
        return $url;
    }
    $url = preg_replace('~(^|/)index\.php(?=[?#]|$)~i', '$1', $url) ?? $url;
    return preg_replace('~\.php(?=[?#]|$)~i', '', $url) ?? $url;
}

function kb_canonical_page_path(string $path): ?string
{
    if (in_array($path, ['/sitemap', '/sitemap.php'], true)) return '/sitemap.xml';
    if (in_array($path, ['/robots', '/robots.php'], true)) return '/robots.txt';
    $legacyAdmin = ['admin' => '/admin/', 'file-lessons' => '/admin/lessons', 'code-editor' => '/admin/lessons', 'course-content' => '/admin/lessons', 'all-courses' => '/admin/', 'add-courses' => '/admin/', 'course-list' => '/admin/', 'all-users' => '/admin/users', 'profile' => '/admin/account'];
    foreach ($legacyAdmin as $name => $destination) {
        if (in_array($path, ['/admin/' . $name, '/admin/' . $name . '.php', '/admin/' . $name . '.html'], true)) return $destination;
    }
    foreach (kb_page_routes() as $route => $script) {
        if ($path === '/' . $script || ($route !== '/' && rtrim($path, '/') === rtrim($route, '/') && $path !== $route)) {
            return $route;
        }
    }
    return in_array($path, ['/index', '/admin/index'], true) ? ($path === '/index' ? '/' : '/admin/') : null;
}
