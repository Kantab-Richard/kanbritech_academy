<?php
declare(strict_types=1);

function kb_is_production(): bool
{
    return strtolower((string) kb_app_env('APP_ENV', 'local')) === 'production';
}

function kb_production_boot(): void
{
    if (PHP_SAPI === 'cli' || !kb_is_production()) return;
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
    kb_ensure_directory(kb_storage_path('logs'));
    ini_set('error_log', kb_storage_path('logs/php-errors.log'));
    set_exception_handler(static function (Throwable $exception): void {
        error_log((string) $exception);
        http_response_code(500);
        header('Cache-Control: no-store');
        if (str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/api/')) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'message' => 'The service is temporarily unavailable. Please try again later.']);
        } else {
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'The service is temporarily unavailable. Please try again later.';
        }
    });
    $url = (string) kb_app_env('APP_URL', '');
    $parts = parse_url($url);
    if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || !in_array($parts['path'] ?? '', ['', '/'], true) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user'])) {
        throw new RuntimeException('Set APP_URL to the HTTPS site origin, without a subdirectory or credentials.');
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (!kb_is_https()) {
        if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
            http_response_code(400);
            exit('HTTPS is required.');
        }
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: ' . rtrim($url, '/') . '/' . ltrim($uri, '/'), true, 308);
        exit;
    }
    header('Strict-Transport-Security: max-age=31536000');
}
