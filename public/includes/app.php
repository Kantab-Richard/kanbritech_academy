<?php
declare(strict_types=1);

require_once __DIR__ . '/routing.php';

if (!function_exists('kb_app_root')) {
    function kb_app_root(): string
    {
        return dirname(__DIR__, 2);
    }
}

if (!function_exists('kb_storage_path')) {
    function kb_storage_path(string $path = ''): string
    {
        $base = kb_app_root() . DIRECTORY_SEPARATOR . 'storage';

        if ($path === '') {
            return $base;
        }

        return $base . DIRECTORY_SEPARATOR . ltrim($path, '\\/');
    }
}

if (!function_exists('kb_ensure_directory')) {
    function kb_ensure_directory(string $directory): void
    {
        if (!is_dir($directory)) {
            mkdir($directory, 0750, true);
        }
    }
}

if (!function_exists('kb_env_all')) {
    function kb_env_all(): array
    {
        static $env = null;

        if ($env !== null) {
            return $env;
        }

        $env = [];
        $envPath = kb_app_root() . DIRECTORY_SEPARATOR . '.env';

        if (!is_file($envPath)) {
            return $env;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES) ?: [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $env[trim($key)] = trim(trim($value), "\"'");
        }

        return $env;
    }
}

if (!function_exists('kb_app_env')) {
    function kb_app_env(string $key, ?string $default = null): ?string
    {
        $env = kb_env_all();

        $systemValue = getenv($key);
        return $systemValue !== false ? $systemValue : ($env[$key] ?? $default);
    }
}

if (!function_exists('kb_app_url')) {
    function kb_app_url(string $path = ''): string
    {
        $base = rtrim((string) kb_app_env('APP_URL', 'http://127.0.0.1:8002'), '/');
        $requestHost = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
        if (preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(?::([0-9]{1,5}))?$/D', $requestHost, $localHost)) {
            $port = isset($localHost[2]) ? (int) $localHost[2] : null;
            if ($port === null || ($port >= 1 && $port <= 65535)) {
                $base = (kb_is_https() ? 'https://' : 'http://') . $requestHost;
            }
        }

        if ($path === '') {
            return $base;
        }

        return $base . '/' . ltrim(kb_clean_page_url($path), '/');
    }
}

if (!function_exists('kb_is_https')) {
    function kb_is_https(): bool
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        $port = (string) ($_SERVER['SERVER_PORT'] ?? '');

        $trustProxy = kb_app_env('TRUST_PROXY', 'false') === 'true';
        return $https === 'on' || $https === '1' || ($trustProxy && $forwarded === 'https') || $port === '443';
    }
}

if (!function_exists('kb_start_session')) {
    function kb_start_session(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            if (headers_sent()) {
                return;
            }
            kb_ensure_directory(kb_storage_path('sessions'));
            $sessionPath = kb_storage_path('sessions');
            if (kb_app_env('APP_ENV', 'production') === 'local' && !is_writable($sessionPath)) {
                $sessionPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'kanbritech-academy-sessions';
                kb_ensure_directory($sessionPath);
                session_name('KANBRITECHACADEMYSESSID');
            }
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => kb_is_https(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_save_path($sessionPath);
            session_start();
        }
    }
}

if (!function_exists('kb_database_connection')) {
    function kb_database_connection(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $host = kb_app_env('DB_HOST');
        $port = kb_app_env('DB_PORT', '3306');
        $database = kb_app_env('DB_NAME');
        $username = kb_app_env('DB_USER');
        $password = kb_app_env('DB_PASS', '');

        if ($host && $database && $username) {
            try {
                $pdo = new PDO(
                    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database),
                    $username,
                    $password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (Throwable $exception) {
                if (kb_is_production()) throw new RuntimeException('Database connection failed. Check the server database configuration.', 0, $exception);
                $pdo = null;
            }
        }

        if (!$pdo instanceof PDO) {
            if (kb_is_production()) throw new RuntimeException('Production requires a configured MySQL database.');
            kb_ensure_directory(kb_storage_path());
            $sqlitePath = kb_storage_path('kanbritech.sqlite');
            $pdo = new PDO('sqlite:' . $sqlitePath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        }

        if (!kb_is_production() || defined('KB_INSTALLING')) {
            kb_ensure_schema($pdo);
            kb_sync_admin_user($pdo);
            kb_seed_default_categories($pdo);
            kb_seed_default_courses($pdo);
            kb_sync_course_category_ids($pdo);
        }

        return $pdo;
    }
}

if (!function_exists('kb_ensure_schema')) {
    function kb_ensure_schema(PDO $pdo): void
    {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'mysql') {
            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS users (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(255) NOT NULL,
                    email VARCHAR(255) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    role VARCHAR(50) NOT NULL DEFAULT "student",
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS course_categories (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    name VARCHAR(100) NOT NULL UNIQUE,
                    slug VARCHAR(100) NOT NULL UNIQUE,
                    sort_order INT DEFAULT 0,
                    is_active TINYINT(1) DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS courses (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    title VARCHAR(255) NOT NULL,
                    slug VARCHAR(255) NOT NULL UNIQUE,
                    category_id INT NULL,
                    icon VARCHAR(20) DEFAULT "CR",
                    color VARCHAR(100) DEFAULT "from-blue-500 to-cyan-500",
                    category VARCHAR(100) DEFAULT "Courses",
                    description TEXT NULL,
                    thumbnail VARCHAR(255) NULL,
                    estimated_hours INT DEFAULT 0,
                    difficulty VARCHAR(50) DEFAULT "Beginner",
                    views INT DEFAULT 0,
                    tags TEXT NULL,
                    is_featured TINYINT(1) DEFAULT 0,
                    is_active TINYINT(1) DEFAULT 1,
                    position INT DEFAULT 0,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS course_sections (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    course_id INT NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    slug VARCHAR(255) NOT NULL,
                    description TEXT NULL,
                    position INT DEFAULT 0,
                    is_active TINYINT(1) DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_course_sections_course (course_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $pdo->exec(
                'CREATE TABLE IF NOT EXISTS course_topics (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    course_id INT NOT NULL,
                    section_id INT NOT NULL,
                    parent_id INT NULL,
                    title VARCHAR(255) NOT NULL,
                    slug VARCHAR(255) NOT NULL,
                    summary TEXT NULL,
                    content LONGTEXT NULL,
                    html_code LONGTEXT NULL,
                    css_code LONGTEXT NULL,
                    js_code LONGTEXT NULL,
                    preview_document LONGTEXT NULL,
                    position INT DEFAULT 0,
                    depth INT DEFAULT 0,
                    is_active TINYINT(1) DEFAULT 1,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX idx_course_topics_course (course_id),
                    INDEX idx_course_topics_section (section_id),
                    INDEX idx_course_topics_parent (parent_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
            );

            $columns = $pdo->query('SHOW COLUMNS FROM courses')->fetchAll();
            $hasCategoryId = false;
            $hasUpdatedAt = false;

            foreach ($columns as $column) {
                if (($column['Field'] ?? '') === 'category_id') {
                    $hasCategoryId = true;
                }

                if (($column['Field'] ?? '') === 'updated_at') {
                    $hasUpdatedAt = true;
                }
            }

            if (!$hasCategoryId) {
                $pdo->exec('ALTER TABLE courses ADD COLUMN category_id INT NULL AFTER slug');
            }

            if (!$hasUpdatedAt) {
                $pdo->exec('ALTER TABLE courses ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
            }

            $topicColumns = $pdo->query('SHOW COLUMNS FROM course_topics')->fetchAll();
            $topicColumnMap = [];

            foreach ($topicColumns as $column) {
                $topicColumnMap[(string) ($column['Field'] ?? '')] = true;
            }

            if (!isset($topicColumnMap['html_code'])) {
                $pdo->exec('ALTER TABLE course_topics ADD COLUMN html_code LONGTEXT NULL AFTER content');
            }

            if (!isset($topicColumnMap['css_code'])) {
                $pdo->exec('ALTER TABLE course_topics ADD COLUMN css_code LONGTEXT NULL AFTER html_code');
            }

            if (!isset($topicColumnMap['js_code'])) {
                $pdo->exec('ALTER TABLE course_topics ADD COLUMN js_code LONGTEXT NULL AFTER css_code');
            }

            if (!isset($topicColumnMap['preview_document'])) {
                $pdo->exec('ALTER TABLE course_topics ADD COLUMN preview_document LONGTEXT NULL AFTER js_code');
            }

            return;
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT "student",
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS course_categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE,
                slug TEXT NOT NULL UNIQUE,
                sort_order INTEGER DEFAULT 0,
                is_active INTEGER DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS courses (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                slug TEXT NOT NULL UNIQUE,
                category_id INTEGER NULL,
                icon TEXT DEFAULT "CR",
                color TEXT DEFAULT "from-blue-500 to-cyan-500",
                category TEXT DEFAULT "Courses",
                description TEXT NULL,
                thumbnail TEXT NULL,
                estimated_hours INTEGER DEFAULT 0,
                difficulty TEXT DEFAULT "Beginner",
                views INTEGER DEFAULT 0,
                tags TEXT NULL,
                is_featured INTEGER DEFAULT 0,
                is_active INTEGER DEFAULT 1,
                position INTEGER DEFAULT 0,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS course_sections (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                slug TEXT NOT NULL,
                description TEXT NULL,
                position INTEGER DEFAULT 0,
                is_active INTEGER DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS course_topics (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                course_id INTEGER NOT NULL,
                section_id INTEGER NOT NULL,
                parent_id INTEGER NULL,
                title TEXT NOT NULL,
                slug TEXT NOT NULL,
                summary TEXT NULL,
                content TEXT NULL,
                html_code TEXT NULL,
                css_code TEXT NULL,
                js_code TEXT NULL,
                preview_document TEXT NULL,
                position INTEGER DEFAULT 0,
                depth INTEGER DEFAULT 0,
                is_active INTEGER DEFAULT 1,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );

        $columns = $pdo->query("PRAGMA table_info(courses)")->fetchAll();
        $hasCategoryId = false;
        $hasUpdatedAt = false;

        foreach ($columns as $column) {
            if (($column['name'] ?? '') === 'category_id') {
                $hasCategoryId = true;
            }

            if (($column['name'] ?? '') === 'updated_at') {
                $hasUpdatedAt = true;
            }
        }

        if (!$hasCategoryId) {
            $pdo->exec('ALTER TABLE courses ADD COLUMN category_id INTEGER NULL');
        }

        if (!$hasUpdatedAt) {
            $pdo->exec('ALTER TABLE courses ADD COLUMN updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP');
        }

        $topicColumns = $pdo->query("PRAGMA table_info(course_topics)")->fetchAll();
        $topicColumnMap = [];

        foreach ($topicColumns as $column) {
            $topicColumnMap[(string) ($column['name'] ?? '')] = true;
        }

        if (!isset($topicColumnMap['html_code'])) {
            $pdo->exec('ALTER TABLE course_topics ADD COLUMN html_code TEXT NULL');
        }

        if (!isset($topicColumnMap['css_code'])) {
            $pdo->exec('ALTER TABLE course_topics ADD COLUMN css_code TEXT NULL');
        }

        if (!isset($topicColumnMap['js_code'])) {
            $pdo->exec('ALTER TABLE course_topics ADD COLUMN js_code TEXT NULL');
        }

        if (!isset($topicColumnMap['preview_document'])) {
            $pdo->exec('ALTER TABLE course_topics ADD COLUMN preview_document TEXT NULL');
        }
    }
}

if (!function_exists('kb_json_response')) {
    function kb_json_response(array $payload, int $status = 200): never
    {
        if (function_exists('kb_audit_finish') && !kb_audit_finish($status < 400 && !empty($payload['success']))) {
            $payload['warning'] = 'The activity log entry is pending review.';
            $payload['message'] = ($payload['message'] ?? '') . ' Activity log completion is pending.';
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('kb_sync_admin_user')) {
    function kb_sync_admin_user(PDO $pdo): void
    {
        static $synced = false;

        if ($synced) {
            return;
        }

        $email = strtolower(trim((string) kb_app_env('ADMIN_EMAIL', '')));
        $password = (string) kb_app_env('ADMIN_PASSWORD', '');
        $name = trim((string) kb_app_env('ADMIN_FULL_NAME', kb_app_env('ADMIN_USERNAME', 'Admin User')));

        if ($email === '' || $password === '') {
            $synced = true;
            return;
        }

        $select = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $select->execute(['email' => $email]);
        $existingUser = $select->fetch();

        if ($existingUser) {
            $synced = true;
            return;
        }

        $insert = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :password_hash, :role)'
        );
        $insert->execute([
            'name' => $name !== '' ? $name : 'Admin User',
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'admin',
        ]);

        $synced = true;
    }
}

if (!function_exists('kb_request_input')) {
    function kb_request_input(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '[]', true);

            return is_array($decoded) ? $decoded : [];
        }

        return $_POST;
    }
}

if (!function_exists('kb_client_ip')) {
    function kb_client_ip(): string
    {
        return trim((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    }
}

if (!function_exists('kb_csrf_token')) {
    function kb_csrf_token(): string
    {
        kb_start_session();

        if (!isset($_SESSION['_kb_csrf_token']) || !is_string($_SESSION['_kb_csrf_token']) || $_SESSION['_kb_csrf_token'] === '') {
            $_SESSION['_kb_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_kb_csrf_token'];
    }
}

if (!function_exists('kb_validate_csrf_token')) {
    function kb_validate_csrf_token(?string $token): bool
    {
        kb_start_session();
        $expected = isset($_SESSION['_kb_csrf_token']) && is_string($_SESSION['_kb_csrf_token'])
            ? $_SESSION['_kb_csrf_token']
            : '';

        if ($expected === '' || $token === null || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }
}

if (!function_exists('kb_require_csrf')) {
    function kb_require_csrf(?string $token, bool $json = true): void
    {
        if (kb_validate_csrf_token($token)) {
            return;
        }

        if ($json) {
            kb_json_response([
                'success' => false,
                'message' => 'Your session token is missing or expired. Refresh the page and try again.',
            ], 419);
        }

        http_response_code(419);
        echo 'Invalid CSRF token.';
        exit;
    }
}

if (!function_exists('kb_logout_url')) {
    function kb_logout_url(): string
    {
        return kb_app_url('/logout.php?token=' . urlencode(kb_csrf_token()));
    }
}

if (!function_exists('kb_brand_icon_url')) {
    function kb_brand_icon_url(): string
    {
        return kb_app_url('/assets/icons/kanbritech_favicon.png');
    }
}

if (!function_exists('kb_rate_limit_file')) {
    function kb_rate_limit_file(string $key): string
    {
        $safeKey = hash('sha256', $key);
        kb_ensure_directory(kb_storage_path('rate-limits'));
        $path = kb_storage_path('rate-limits/' . $safeKey . '.json');
        $handle = @fopen($path, 'c');
        if ($handle !== false) {
            fclose($handle);
            return $path;
        }

        // Local PHP servers can be denied access to project storage even when the
        // shell user can write there. Keep rate limits working without corrupting
        // JSON API responses with PHP warnings.
        $temporaryDirectory = rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR
            . 'kanbritech-rate-limits-' . hash('sha256', kb_app_root());
        if (!is_dir($temporaryDirectory)) @mkdir($temporaryDirectory, 0700, true);
        return $temporaryDirectory . DIRECTORY_SEPARATOR . $safeKey . '.json';
    }
}

if (!function_exists('kb_rate_limit_state')) {
    function kb_rate_limit_state(string $key, int $maxAttempts, int $windowSeconds): array
    {
        $path = kb_rate_limit_file($key);
        $now = time();
        $attempts = [];

        if (is_file($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);

            if (is_array($decoded)) {
                foreach (($decoded['attempts'] ?? []) as $timestamp) {
                    $timestamp = (int) $timestamp;

                    if ($timestamp > ($now - $windowSeconds)) {
                        $attempts[] = $timestamp;
                    }
                }
            }
        }

        return [
            'path' => $path,
            'now' => $now,
            'attempts' => $attempts,
            'remaining' => max(0, $maxAttempts - count($attempts)),
            'reset_in' => !empty($attempts) ? max(0, ($attempts[0] + $windowSeconds) - $now) : 0,
        ];
    }
}

if (!function_exists('kb_consume_rate_limit')) {
    function kb_consume_rate_limit(string $key, int $maxAttempts, int $windowSeconds): array
    {
        $state = kb_rate_limit_state($key, $maxAttempts, $windowSeconds);
        $attempts = $state['attempts'];
        $attempts[] = $state['now'];

        $written = @file_put_contents(
            $state['path'],
            json_encode(['attempts' => array_values($attempts)], JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        if ($written === false) error_log('Unable to persist a rate-limit record. Check storage and temporary-directory permissions.');

        return kb_rate_limit_state($key, $maxAttempts, $windowSeconds);
    }
}

if (!function_exists('kb_require_rate_limit')) {
    function kb_require_rate_limit(string $key, int $maxAttempts, int $windowSeconds, bool $json = true): void
    {
        $state = kb_rate_limit_state($key, $maxAttempts, $windowSeconds);

        if (count($state['attempts']) < $maxAttempts) {
            return;
        }

        if ($json) {
            kb_json_response([
                'success' => false,
                'message' => 'Too many requests. Please wait a moment and try again.',
                'retry_after' => $state['reset_in'],
            ], 429);
        }

        http_response_code(429);
        echo 'Too many requests.';
        exit;
    }
}

if (!function_exists('kb_http_request')) {
    function kb_http_request(string $url, string $method = 'GET', ?array $payload = null, array $headers = []): array
    {
        $method = strtoupper($method);
        $headerLines = $headers;

        if (function_exists('curl_init')) {
            $ch = curl_init($url);

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headerLines,
            ]);

            if ($payload !== null) {
                $body = http_build_query($payload);
                $headerLines[] = 'Content-Type: application/x-www-form-urlencoded';
                curl_setopt($ch, CURLOPT_HTTPHEADER, $headerLines);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            }

            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($body === false) {
                throw new RuntimeException($error !== '' ? $error : 'HTTP request failed.');
            }

            return [
                'status' => $status,
                'body' => $body,
            ];
        }

        if ($payload !== null) {
            $headerLines[] = 'Content-Type: application/x-www-form-urlencoded';
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headerLines),
                'content' => $payload !== null ? http_build_query($payload) : '',
                'ignore_errors' => true,
                'timeout' => 20,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);

        if ($body === false) {
            throw new RuntimeException('HTTP request failed.');
        }

        $status = 0;
        $responseHeaders = $http_response_header ?? [];

        foreach ($responseHeaders as $header) {
            if (preg_match('/HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $status = (int) $matches[1];
                break;
            }
        }

        return [
            'status' => $status,
            'body' => $body,
        ];
    }
}

if (!function_exists('kb_http_json_request')) {
    function kb_http_json_request(string $url, string $method = 'POST', ?array $payload = null, array $headers = []): array
    {
        $method = strtoupper($method);
        $headerLines = array_merge(['Content-Type: application/json'], $headers);
        $bodyPayload = $payload !== null ? json_encode($payload, JSON_UNESCAPED_SLASHES) : '';

        if ($bodyPayload === false) {
            throw new RuntimeException('Unable to encode JSON payload.');
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($url);

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_POSTFIELDS => $bodyPayload,
            ]);

            $body = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch);
            curl_close($ch);

            if ($body === false) {
                throw new RuntimeException($error !== '' ? $error : 'HTTP JSON request failed.');
            }

            return [
                'status' => $status,
                'body' => $body,
            ];
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headerLines),
                'content' => $bodyPayload,
                'ignore_errors' => true,
                'timeout' => 30,
            ],
        ]);

        $body = @file_get_contents($url, false, $context);

        if ($body === false) {
            throw new RuntimeException('HTTP JSON request failed.');
        }

        $status = 0;
        $responseHeaders = $http_response_header ?? [];

        foreach ($responseHeaders as $header) {
            if (preg_match('/HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $status = (int) $matches[1];
                break;
            }
        }

        return [
            'status' => $status,
            'body' => $body,
        ];
    }
}

if (!function_exists('kb_ai_code_cleaner_enabled')) {
    function kb_ai_code_cleaner_enabled(): bool
    {
        $enabled = filter_var((string) kb_app_env('AI_CODE_CLEANER_ENABLED', 'true'), FILTER_VALIDATE_BOOLEAN);
        $apiKey = trim((string) kb_app_env('OPENROUTER_API_KEY', ''));

        return $enabled && $apiKey !== '';
    }
}

if (!function_exists('kb_ai_code_cleaner_model')) {
    function kb_ai_code_cleaner_model(): string
    {
        return trim((string) kb_app_env('OPENROUTER_MODEL', 'google/gemini-2.5-flash')) ?: 'google/gemini-2.5-flash';
    }
}

if (!function_exists('kb_ai_code_cleaner_max_tokens')) {
    function kb_ai_code_cleaner_max_tokens(): int
    {
        $value = (int) kb_app_env('OPENROUTER_MAX_TOKENS', '2200');

        if ($value < 400) {
            return 400;
        }

        if ($value > 4000) {
            return 4000;
        }

        return $value;
    }
}

if (!function_exists('kb_code_cleaner_system_prompt')) {
    function kb_code_cleaner_system_prompt(): string
    {
        return <<<'PROMPT'
You are an expert frontend cleanup engine for Kanbritech Academy's code editor.

Your job is to improve user-submitted HTML, CSS, and JavaScript so the rendered lesson works with Kanbritech's shared dark/light preview theme.

Rules:
1. Return only these exact tagged blocks and nothing else:
<kb-html>...</kb-html>
<kb-css>...</kb-css>
<kb-js>...</kb-js>
2. Preserve the user's structure, meaning, layout, IDs, classes, and JavaScript logic.
3. Only adjust code where needed to improve theme compatibility, readability, and basic safety.
4. Prefer replacing base page/theme colors with these CSS variables:
- var(--kb-preview-bg)
- var(--kb-preview-text)
- var(--kb-preview-line)
- var(--kb-preview-link)
- var(--kb-preview-code-bg)
- var(--kb-preview-pre-bg)
5. Do not remove intentional accent colors such as warning red, success green, or branded highlight colors unless they are clearly being used as the global page background or base text.
6. Keep the response compact and do not wrap it in markdown fences.
7. The content inside each tag must be raw code, not JSON.
PROMPT;
    }
}

if (!function_exists('kb_clean_code_locally')) {
    function kb_clean_code_locally(string $html, string $css, string $js): array
    {
        $cleanCss = $css;
        $combinedSource = $html . "\n" . $css;

        $replacements = [
            '/background(?:-color)?\s*:\s*(?:#fff(?:fff)?|white|rgb\(\s*255\s*,\s*255\s*,\s*255\s*\))/i' => 'background: var(--kb-preview-bg)',
            '/color\s*:\s*(?:#000(?:000)?|black|#111111|#111|#222222|#222|rgb\(\s*0\s*,\s*0\s*,\s*0\s*\))/i' => 'color: var(--kb-preview-text)',
            '/border-color\s*:\s*(?:#e0e0e0|#ddd(?:ddd)?|#ccc(?:ccc)?|rgba?\([^)]+\))/i' => 'border-color: var(--kb-preview-line)',
            '/background(?:-color)?\s*:\s*(?:#f5f5f5|#f8f8f8|#f8fafc|#edf2f7)/i' => 'background: var(--kb-preview-pre-bg)',
        ];

        foreach ($replacements as $pattern => $replacement) {
            $cleanCss = preg_replace($pattern, $replacement, $cleanCss) ?? $cleanCss;
        }

        $cleanCss = preg_replace('/min-height\s*:\s*100(?:d|s)?vh\s*;?/i', 'min-height: auto;', $cleanCss) ?? $cleanCss;
        $cleanCss = preg_replace('/height\s*:\s*100(?:d|s)?vh\s*;?/i', 'height: auto;', $cleanCss) ?? $cleanCss;
        $cleanCss = preg_replace('/width\s*:\s*100vw\s*;?/i', 'width: 100%;', $cleanCss) ?? $cleanCss;
        $cleanCss = preg_replace('/max-width\s*:\s*100vw\s*;?/i', 'max-width: 100%;', $cleanCss) ?? $cleanCss;

        $looksLikeWorkspaceLayout = preg_match(
            '/(?:workspace|editor|compiler|split|sidebar|pane|panel|layout|preview-grid|code-lab|app-shell|grid-template-columns|display\s*:\s*grid|display\s*:\s*flex|min-height\s*:\s*100(?:d|s)?vh|height\s*:\s*100(?:d|s)?vh)/i',
            $combinedSource
        ) === 1;

        if ($looksLikeWorkspaceLayout) {
            $cleanCss .= "\n\n/* Kanbritech lesson-flow cleanup */\n"
                . "html, body { width: 100% !important; max-width: 100% !important; min-height: 0 !important; height: auto !important; }\n"
                . "body { overflow-x: hidden !important; overflow-y: visible !important; }\n"
                . ".app, .app-shell, .layout, .page-layout, .workspace, .editor, .editor-shell, .compiler, .code-lab, .preview-grid, .split, .split-layout, .panel-grid, .panes, .shell, .demo-shell,\n"
                . "[class*=\"workspace\"], [class*=\"editor\"], [class*=\"compiler\"], [class*=\"split\"], [class*=\"layout\"] {\n"
                . "  display: block !important;\n"
                . "  width: 100% !important;\n"
                . "  max-width: 100% !important;\n"
                . "  min-height: 0 !important;\n"
                . "  height: auto !important;\n"
                . "  grid-template-columns: 1fr !important;\n"
                . "  grid-template-rows: auto !important;\n"
                . "  flex-direction: column !important;\n"
                . "}\n"
                . ".sidebar, .editor-sidebar, .controls, .toolbar, .inspector, .preview-pane, .code-pane, .left-pane, .right-pane,\n"
                . "[class*=\"sidebar\"], [class*=\"pane\"] {\n"
                . "  width: 100% !important;\n"
                . "  max-width: 100% !important;\n"
                . "  min-height: 0 !important;\n"
                . "  height: auto !important;\n"
                . "}\n"
                . "textarea, input, select, iframe, pre, code, table, img, video, canvas, svg {\n"
                . "  max-width: 100% !important;\n"
                . "}\n";
        }

        return [
            'html' => $html,
            'css' => $cleanCss,
            'js' => $js,
            'source' => 'local',
        ];
    }
}

if (!function_exists('kb_extract_json_payload')) {
    function kb_extract_json_payload(string $body): ?array
    {
        $trimmed = trim($body);

        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/is', $trimmed, $fenced) === 1) {
            $trimmed = trim((string) $fenced[1]);
        }

        $decoded = json_decode($trimmed, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $decoded = json_decode(stripslashes($trimmed), true);

        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $trimmed, $matches) !== 1) {
            return null;
        }

        $decoded = json_decode($matches[0], true);

        if (is_array($decoded)) {
            return $decoded;
        }

        $decoded = json_decode(stripslashes($matches[0]), true);

        return is_array($decoded) ? $decoded : null;
    }
}

if (!function_exists('kb_extract_tagged_clean_payload')) {
    function kb_extract_tagged_clean_payload(string $body): ?array
    {
        $trimmed = trim($body);

        if ($trimmed === '') {
            return null;
        }

        $patterns = [
            'html' => '/<kb-html>\s*(.*?)\s*<\/kb-html>/is',
            'css' => '/<kb-css>\s*(.*?)\s*<\/kb-css>/is',
            'js' => '/<kb-js>\s*(.*?)\s*<\/kb-js>/is',
        ];

        $result = [];

        foreach ($patterns as $key => $pattern) {
            if (preg_match($pattern, $trimmed, $matches) !== 1) {
                return null;
            }

            $result[$key] = (string) ($matches[1] ?? '');
        }

        return $result;
    }
}

if (!function_exists('kb_openrouter_message_text')) {
    function kb_openrouter_message_text(array $message): string
    {
        $content = $message['content'] ?? '';

        if (is_string($content)) {
            return trim($content);
        }

        if (!is_array($content)) {
            return '';
        }

        $parts = [];

        foreach ($content as $block) {
            if (is_string($block)) {
                $parts[] = $block;
                continue;
            }

            if (!is_array($block)) {
                continue;
            }

            if (isset($block['text']) && is_string($block['text'])) {
                $parts[] = $block['text'];
                continue;
            }

            if (($block['type'] ?? '') === 'text' && isset($block['content']) && is_string($block['content'])) {
                $parts[] = $block['content'];
            }
        }

        return trim(implode("\n", $parts));
    }
}

if (!function_exists('kb_clean_code_with_openrouter')) {
    function kb_clean_code_with_openrouter(string $html, string $css, string $js): array
    {
        $apiKey = trim((string) kb_app_env('OPENROUTER_API_KEY', ''));

        if ($apiKey === '') {
            throw new RuntimeException('OpenRouter API key is missing.');
        }

        $response = kb_http_json_request(
            'https://openrouter.ai/api/v1/chat/completions',
            'POST',
            [
                'model' => kb_ai_code_cleaner_model(),
                'temperature' => 0.1,
                'max_tokens' => kb_ai_code_cleaner_max_tokens(),
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => kb_code_cleaner_system_prompt(),
                    ],
                    [
                        'role' => 'user',
                        'content' => json_encode([
                            'html' => $html,
                            'css' => $css,
                            'js' => $js,
                        ], JSON_UNESCAPED_SLASHES),
                    ],
                ],
            ],
            [
                'Authorization: Bearer ' . $apiKey,
                'HTTP-Referer: ' . kb_app_url('/'),
                'X-Title: ' . (kb_app_env('APP_NAME', 'Kanbritech Academy') ?? 'Kanbritech Academy'),
            ]
        );

        $decoded = json_decode((string) $response['body'], true);
        $content = kb_openrouter_message_text((array) ($decoded['choices'][0]['message'] ?? []));

        if ((int) ($response['status'] ?? 0) < 200 || (int) ($response['status'] ?? 0) >= 300) {
            $message = trim((string) ($decoded['error']['message'] ?? $content));
            throw new RuntimeException($message !== '' ? $message : 'OpenRouter returned an error.');
        }

        $payload = kb_extract_tagged_clean_payload($content);

        if (!is_array($payload)) {
            $payload = kb_extract_json_payload($content);
        }

        if (!is_array($payload)) {
            throw new RuntimeException('OpenRouter did not return valid clean-code JSON.');
        }

        return [
            'html' => (string) ($payload['html'] ?? $html),
            'css' => (string) ($payload['css'] ?? $css),
            'js' => (string) ($payload['js'] ?? $js),
            'source' => 'openrouter',
        ];
    }
}

if (!function_exists('kb_clean_editor_code')) {
    function kb_clean_editor_code(string $html, string $css, string $js): array
    {
        $local = kb_clean_code_locally($html, $css, $js);

        if (!kb_ai_code_cleaner_enabled()) {
            $local['message'] = 'Local cleanup applied. Add an OpenRouter API key to enable AI cleanup.';
            return $local;
        }

        try {
            $cleaned = kb_clean_code_with_openrouter($local['html'], $local['css'], $local['js']);
            $postProcessed = kb_clean_code_locally(
                (string) ($cleaned['html'] ?? $local['html']),
                (string) ($cleaned['css'] ?? $local['css']),
                (string) ($cleaned['js'] ?? $local['js'])
            );

            $cleaned['html'] = $postProcessed['html'];
            $cleaned['css'] = $postProcessed['css'];
            $cleaned['js'] = $postProcessed['js'];
            $cleaned['message'] = 'AI cleanup applied successfully.';

            return $cleaned;
        } catch (Throwable $error) {
            $local['message'] = 'AI cleanup was unavailable, so local cleanup was applied instead.';
            $local['warning'] = $error->getMessage();

            return $local;
        }
    }
}

if (!function_exists('kb_default_courses')) {
    function kb_default_courses(): array
    {
        return [
            ['title' => 'HTML', 'slug' => 'html', 'icon' => 'HT', 'color' => 'from-orange-500 to-amber-500', 'category' => 'Frontend', 'description' => 'Start with structure, semantics, and clean page building.', 'estimated_hours' => 12, 'difficulty' => 'Beginner', 'tags' => 'html,markup,semantic', 'is_featured' => 1, 'is_active' => 1, 'position' => 1],
            ['title' => 'CSS', 'slug' => 'css', 'icon' => 'CS', 'color' => 'from-sky-500 to-blue-600', 'category' => 'Frontend', 'description' => 'Learn styling, layouts, responsive design, and visual systems.', 'estimated_hours' => 14, 'difficulty' => 'Beginner', 'tags' => 'css,layout,responsive', 'is_featured' => 1, 'is_active' => 1, 'position' => 2],
            ['title' => 'JAVASCRIPT', 'slug' => 'javascript', 'icon' => 'JS', 'color' => 'from-yellow-400 to-amber-500', 'category' => 'Frontend', 'description' => 'Build interactions, components, and browser logic.', 'estimated_hours' => 20, 'difficulty' => 'Intermediate', 'tags' => 'javascript,dom,events', 'is_featured' => 1, 'is_active' => 1, 'position' => 3],
            ['title' => 'PHP', 'slug' => 'php', 'icon' => 'PH', 'color' => 'from-indigo-500 to-violet-600', 'category' => 'Backend', 'description' => 'Handle routes, sessions, forms, and server-side rendering.', 'estimated_hours' => 18, 'difficulty' => 'Intermediate', 'tags' => 'php,backend,server', 'is_featured' => 0, 'is_active' => 1, 'position' => 4],
            ['title' => 'PYTHON', 'slug' => 'python', 'icon' => 'PY', 'color' => 'from-emerald-500 to-teal-500', 'category' => 'Backend', 'description' => 'Explore scripting, automation, and backend fundamentals.', 'estimated_hours' => 18, 'difficulty' => 'Intermediate', 'tags' => 'python,automation,backend', 'is_featured' => 0, 'is_active' => 1, 'position' => 5],
            ['title' => 'REACT', 'slug' => 'react', 'icon' => 'RE', 'color' => 'from-cyan-400 to-sky-500', 'category' => 'Frontend', 'description' => 'Create modern interfaces with reusable components.', 'estimated_hours' => 22, 'difficulty' => 'Advanced', 'tags' => 'react,components,spa', 'is_featured' => 1, 'is_active' => 1, 'position' => 6],
            ['title' => 'NODE', 'slug' => 'node', 'icon' => 'ND', 'color' => 'from-lime-500 to-green-600', 'category' => 'Backend', 'description' => 'Build APIs and real-time services with JavaScript on the server.', 'estimated_hours' => 20, 'difficulty' => 'Intermediate', 'tags' => 'node,api,javascript', 'is_featured' => 0, 'is_active' => 1, 'position' => 7],
            ['title' => 'MYSQL', 'slug' => 'mysql', 'icon' => 'DB', 'color' => 'from-blue-500 to-indigo-700', 'category' => 'Database', 'description' => 'Design tables, write queries, and power your data layer.', 'estimated_hours' => 16, 'difficulty' => 'Intermediate', 'tags' => 'mysql,sql,database', 'is_featured' => 0, 'is_active' => 1, 'position' => 8],
            ['title' => 'AI', 'slug' => 'ai', 'icon' => 'AI', 'color' => 'from-fuchsia-500 to-purple-600', 'category' => 'Specialization', 'description' => 'Learn practical AI workflows, tools, and integrations.', 'estimated_hours' => 24, 'difficulty' => 'Advanced', 'tags' => 'ai,automation,ml', 'is_featured' => 1, 'is_active' => 1, 'position' => 9],
            ['title' => 'DEVOPS', 'slug' => 'devops', 'icon' => 'DV', 'color' => 'from-slate-600 to-slate-900', 'category' => 'Specialization', 'description' => 'Ship and manage applications with deployment best practices.', 'estimated_hours' => 20, 'difficulty' => 'Advanced', 'tags' => 'devops,deploy,ci-cd', 'is_featured' => 0, 'is_active' => 1, 'position' => 10],
        ];
    }
}

if (!function_exists('kb_default_categories')) {
    function kb_default_categories(): array
    {
        return [
            ['name' => 'Frontend', 'slug' => 'frontend', 'sort_order' => 1, 'is_active' => 1],
            ['name' => 'Backend', 'slug' => 'backend', 'sort_order' => 2, 'is_active' => 1],
            ['name' => 'Database', 'slug' => 'database', 'sort_order' => 3, 'is_active' => 1],
            ['name' => 'Specialization', 'slug' => 'specialization', 'sort_order' => 4, 'is_active' => 1],
            ['name' => 'Courses', 'slug' => 'courses', 'sort_order' => 5, 'is_active' => 1],
        ];
    }
}

if (!function_exists('kb_seed_default_categories')) {
    function kb_seed_default_categories(PDO $pdo): void
    {
        static $seeded = false;

        if ($seeded) {
            return;
        }

        $flagPath = kb_storage_path('cache/default-categories-seeded.flag');

        if (is_file($flagPath)) {
            $seeded = true;
            return;
        }

        kb_ensure_directory(dirname($flagPath));

        $select = $pdo->prepare('SELECT id FROM course_categories WHERE slug = :slug LIMIT 1');
        $insert = $pdo->prepare(
            'INSERT INTO course_categories (name, slug, sort_order, is_active)
             VALUES (:name, :slug, :sort_order, :is_active)'
        );

        foreach (kb_default_categories() as $category) {
            $select->execute(['slug' => $category['slug']]);

            if ($select->fetch()) {
                continue;
            }

            $insert->execute($category);
        }

        file_put_contents($flagPath, (string) time());
        $seeded = true;
    }
}

if (!function_exists('kb_seed_default_courses')) {
    function kb_seed_default_courses(PDO $pdo): void
    {
        static $seeded = false;

        if ($seeded) {
            return;
        }

        $flagPath = kb_storage_path('cache/default-courses-seeded.flag');

        if (is_file($flagPath)) {
            $seeded = true;
            return;
        }

        kb_ensure_directory(dirname($flagPath));

        $select = $pdo->prepare('SELECT id FROM courses WHERE slug = :slug LIMIT 1');
        $insert = $pdo->prepare(
            'INSERT INTO courses (title, slug, icon, color, category, description, estimated_hours, difficulty, tags, is_featured, is_active, position)
             VALUES (:title, :slug, :icon, :color, :category, :description, :estimated_hours, :difficulty, :tags, :is_featured, :is_active, :position)'
        );

        foreach (kb_default_courses() as $course) {
            $select->execute(['slug' => $course['slug']]);

            if ($select->fetch()) {
                continue;
            }

            $insert->execute($course);
        }

        file_put_contents($flagPath, (string) time());
        $seeded = true;
    }
}

if (!function_exists('kb_sync_course_category_ids')) {
    function kb_sync_course_category_ids(PDO $pdo): void
    {
        static $synced = false;

        if ($synced) {
            return;
        }

        $categories = $pdo->query(
            'SELECT id, name
             FROM course_categories'
        )->fetchAll();

        if (!$categories) {
            $synced = true;
            return;
        }

        $map = [];

        foreach ($categories as $category) {
            $map[strtolower(trim((string) $category['name']))] = (int) $category['id'];
        }

        $courses = $pdo->query(
            'SELECT id, category, category_id
             FROM courses'
        )->fetchAll();

        $update = $pdo->prepare(
            'UPDATE courses
             SET category_id = :category_id, category = :category
             WHERE id = :id'
        );

        foreach ($courses as $course) {
            $name = trim((string) ($course['category'] ?? ''));
            $normalized = strtolower($name);

            if ($name === '' || !isset($map[$normalized])) {
                continue;
            }

            $resolvedId = $map[$normalized];
            $currentId = isset($course['category_id']) ? (int) $course['category_id'] : 0;

            if ($currentId === $resolvedId) {
                continue;
            }

            $update->execute([
                'category_id' => $resolvedId,
                'category' => $name,
                'id' => (int) $course['id'],
            ]);
        }

        $synced = true;
    }
}

if (!function_exists('kb_slugify')) {
    function kb_slugify(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');

        return $value !== '' ? $value : 'course';
    }
}

if (!function_exists('kb_content_path')) {
    function kb_content_path(string $path = ''): string
    {
        $base = kb_app_root() . DIRECTORY_SEPARATOR . 'content';

        if ($path === '') {
            return $base;
        }

        return $base . DIRECTORY_SEPARATOR . ltrim($path, '\\/');
    }
}

if (!function_exists('kb_file_course_manifest_path')) {
    function kb_file_course_manifest_path(string $slug): string
    {
        return kb_content_path('courses/' . kb_slugify($slug) . '/course.json');
    }
}

if (!function_exists('kb_file_course_manifest')) {
    function kb_file_course_manifest(string $slug): ?array
    {
        $path = kb_file_course_manifest_path($slug);

        if (!is_file($path)) {
            return null;
        }

        $payload = json_decode((string) file_get_contents($path), true);

        if (!is_array($payload)) {
            return null;
        }

        $payload['_manifest_path'] = $path;
        $payload['_course_dir'] = dirname($path);

        return $payload;
    }
}

if (!function_exists('kb_file_course_resolve_path')) {
    function kb_file_course_resolve_path(string $courseDir, string $relativePath, array $allowedExtensions = []): ?string
    {
        $relativePath = trim(str_replace('\\', '/', $relativePath));

        if ($relativePath === '' || str_starts_with($relativePath, '/') || str_contains($relativePath, '../')) {
            return null;
        }

        $candidate = realpath($courseDir . DIRECTORY_SEPARATOR . $relativePath);
        $base = realpath($courseDir);

        if ($candidate === false || $base === false || !str_starts_with($candidate, $base . DIRECTORY_SEPARATOR)) {
            return null;
        }

        if (!is_file($candidate)) {
            return null;
        }

        if (!empty($allowedExtensions)) {
            $extension = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));

            if (!in_array($extension, $allowedExtensions, true)) {
                return null;
            }
        }

        return $candidate;
    }
}

if (!function_exists('kb_file_course_find_by_slug')) {
    function kb_file_course_find_by_slug(string $slug): ?array
    {
        $manifest = kb_file_course_manifest($slug);

        if ($manifest === null) {
            return null;
        }

        $courseSlug = kb_slugify((string) ($manifest['slug'] ?? $slug));

        return [
            'id' => -abs((int) sprintf('%u', crc32($courseSlug))),
            'title' => (string) ($manifest['title'] ?? strtoupper($courseSlug)),
            'slug' => $courseSlug,
            'category_id' => null,
            'icon' => (string) ($manifest['icon'] ?? strtoupper(substr($courseSlug, 0, 2))),
            'color' => (string) ($manifest['color'] ?? 'from-blue-500 to-cyan-500'),
            'category' => (string) ($manifest['category'] ?? 'Courses'),
            'description' => (string) ($manifest['description'] ?? ''),
            'estimated_hours' => (int) ($manifest['estimated_hours'] ?? 0),
            'difficulty' => (string) ($manifest['difficulty'] ?? 'Beginner'),
            'is_featured' => (int) ($manifest['is_featured'] ?? 0),
            'is_active' => (int) ($manifest['is_active'] ?? 1),
            'position' => (int) ($manifest['position'] ?? 0),
            'created_at' => null,
            'updated_at' => null,
            'access' => (string) ($manifest['access'] ?? 'free'),
            'price' => (string) ($manifest['price'] ?? '0.00'),
            'currency' => (string) ($manifest['currency'] ?? 'GHS'),
            'content_source' => 'file',
            '_manifest' => $manifest,
            '_course_dir' => (string) ($manifest['_course_dir'] ?? dirname(kb_file_course_manifest_path($courseSlug))),
        ];
    }
}

if (!function_exists('kb_file_courses')) {
    function kb_file_courses(): array
    {
        $courses = [];
        foreach (glob(kb_content_path('courses/*/course.json')) ?: [] as $path) {
            $slug = basename(dirname($path));
            if (kb_slugify($slug) !== $slug) {
                continue;
            }
            $course = kb_file_course_find_by_slug($slug);
            if (is_array($course) && $course['slug'] === $slug) {
                $courses[] = $course;
            }
        }
        usort($courses, static fn (array $a, array $b): int =>
            [$a['position'], $a['title']] <=> [$b['position'], $b['title']]);
        return $courses;
    }
}

if (!function_exists('kb_merge_file_courses')) {
    function kb_merge_file_courses(array $courses): array
    {
        $bySlug = [];
        foreach ($courses as $course) {
            $bySlug[$course['slug']] = $course;
        }
        foreach (kb_file_courses() as $course) {
            // A file manifest owns its slug, including whether it is published.
            unset($bySlug[$course['slug']]);
            if ($course['is_active'] === 1) {
                $course['category_name'] = $course['category'];
                $course['category_sort_order'] = 9999;
                $bySlug[$course['slug']] = $course;
            }
        }
        $courses = array_values($bySlug);
        usort($courses, static fn (array $a, array $b): int =>
            [$a['category_sort_order'] ?? 9999, $a['category_name'] ?? $a['category'], $a['position'], $a['title']]
            <=> [$b['category_sort_order'] ?? 9999, $b['category_name'] ?? $b['category'], $b['position'], $b['title']]);
        return $courses;
    }
}

if (!function_exists('kb_course_find_by_slug')) {
    function kb_course_find_by_slug(?PDO $pdo, string $slug): ?array
    {
        $fileCourse = kb_file_course_find_by_slug($slug);

        if (is_array($fileCourse)) {
            return $fileCourse['is_active'] === 1 ? $fileCourse : null;
        }

        $pdo ??= kb_database_connection();
        $statement = $pdo->prepare(
            'SELECT id, title, slug, category_id, icon, color, category, description, estimated_hours, difficulty, is_featured, is_active, position, created_at, updated_at
             FROM courses
             WHERE slug = :slug AND is_active = 1
             LIMIT 1'
        );
        $statement->execute(['slug' => strtolower(trim($slug))]);
        $course = $statement->fetch();

        return is_array($course) ? $course : null;
    }
}

if (!function_exists('kb_file_course_normalize_topics')) {
    function kb_file_course_normalize_topics(array $topics, array $section, string $courseDir, int &$nextId, ?int $parentId = null, int $depth = 0): array
    {
        $normalized = [];

        foreach ($topics as $index => $topic) {
            if (!is_array($topic)) {
                continue;
            }

            $title = trim((string) ($topic['title'] ?? 'Untitled Topic'));
            $slug = kb_slugify((string) ($topic['slug'] ?? $title));
            $topicId = $nextId++;
            $contentPath = kb_file_course_resolve_path($courseDir, (string) ($topic['lesson'] ?? $topic['content_file'] ?? ''), ['php', 'html']);
            $examplePath = kb_file_course_resolve_path($courseDir, (string) ($topic['example'] ?? ''), ['html']);
            $htmlPath = kb_file_course_resolve_path($courseDir, (string) ($topic['html'] ?? ''), ['html']);
            $cssPath = kb_file_course_resolve_path($courseDir, (string) ($topic['css'] ?? ''), ['css']);
            $jsPath = kb_file_course_resolve_path($courseDir, (string) ($topic['js'] ?? ''), ['js']);

            $item = [
                'id' => $topicId,
                'course_id' => (int) ($section['course_id'] ?? 0),
                'section_id' => (int) ($section['id'] ?? 0),
                'parent_id' => $parentId,
                'title' => $title !== '' ? $title : 'Untitled Topic',
                'slug' => $slug,
                'summary' => (string) ($topic['summary'] ?? ''),
                'content' => (string) ($topic['content'] ?? ''),
                'content_path' => $contentPath,
                'example_path' => $examplePath,
                'html_path' => $htmlPath,
                'css_path' => $cssPath,
                'js_path' => $jsPath,
                'html_code' => '',
                'css_code' => '',
                'js_code' => '',
                'preview_document' => '',
                'example_allow_forms' => !empty($topic['example_allow_forms']),
                'position' => (int) ($topic['position'] ?? ($index + 1)),
                'depth' => $depth,
                'is_active' => (int) ($topic['is_active'] ?? 1),
                'created_at' => null,
                'updated_at' => null,
                'content_source' => 'file',
            ];

            if (!empty($topic['topics']) && is_array($topic['topics'])) {
                $item['children'] = kb_file_course_normalize_topics($topic['topics'], $section, $courseDir, $nextId, $topicId, $depth + 1);
            } else {
                $item['children'] = [];
            }

            $normalized[] = $item;
        }

        return $normalized;
    }
}

if (!function_exists('kb_file_course_outline_payload')) {
    function kb_file_course_outline_payload(array $course): array
    {
        $manifest = $course['_manifest'] ?? null;

        if (!is_array($manifest)) {
            $manifest = kb_file_course_manifest((string) ($course['slug'] ?? ''));
        }

        if (!is_array($manifest)) {
            return [];
        }

        $courseDir = (string) ($course['_course_dir'] ?? ($manifest['_course_dir'] ?? dirname(kb_file_course_manifest_path((string) $course['slug']))));
        $sections = is_array($manifest['sections'] ?? null) ? $manifest['sections'] : [];
        $outline = [];
        $nextId = 1;
        $courseId = (int) ($course['id'] ?? 0);

        foreach ($sections as $index => $section) {
            if (!is_array($section)) {
                continue;
            }

            $title = trim((string) ($section['title'] ?? 'Lessons'));
            $sectionItem = [
                'id' => $index + 1,
                'course_id' => $courseId,
                'title' => $title !== '' ? $title : 'Lessons',
                'slug' => kb_slugify((string) ($section['slug'] ?? $title)),
                'description' => (string) ($section['description'] ?? ''),
                'position' => (int) ($section['position'] ?? ($index + 1)),
                'is_active' => (int) ($section['is_active'] ?? 1),
                'created_at' => null,
                'updated_at' => null,
            ];
            $sectionItem['topics'] = kb_file_course_normalize_topics(
                is_array($section['topics'] ?? null) ? $section['topics'] : [],
                $sectionItem,
                $courseDir,
                $nextId
            );
            $outline[] = $sectionItem;
        }

        return $outline;
    }
}

if (!function_exists('kb_course_topics_build_tree')) {
    function kb_course_topics_build_tree(array $topics, ?int $parentId = null): array
    {
        $branch = [];

        foreach ($topics as $topic) {
            $topicParentId = isset($topic['parent_id']) ? (int) $topic['parent_id'] : null;
            $normalizedParentId = $topicParentId > 0 ? $topicParentId : null;

            if ($normalizedParentId !== $parentId) {
                continue;
            }

            $topic['children'] = kb_course_topics_build_tree($topics, (int) $topic['id']);
            $branch[] = $topic;
        }

        return $branch;
    }
}

if (!function_exists('kb_course_outline_payload')) {
    function kb_course_outline_payload(PDO $pdo, int $courseId): array
    {
        if ($courseId < 0) {
            $knownCourses = kb_file_courses();

            foreach ($knownCourses as $knownCourse) {
                if ((int) ($knownCourse['id'] ?? 0) === $courseId) {
                    return kb_file_course_outline_payload($knownCourse);
                }
            }

            return [];
        }

        $sectionsStatement = $pdo->prepare(
            'SELECT id, course_id, title, slug, description, position, is_active, created_at, updated_at
             FROM course_sections
             WHERE course_id = :course_id AND is_active = 1
             ORDER BY position ASC, title ASC'
        );
        $sectionsStatement->execute(['course_id' => $courseId]);
        $sections = $sectionsStatement->fetchAll();

        $topicsStatement = $pdo->prepare(
            'SELECT id, course_id, section_id, parent_id, title, slug, summary, content, html_code, css_code, js_code, preview_document, position, depth, is_active, created_at, updated_at
             FROM course_topics
             WHERE course_id = :course_id AND is_active = 1
             ORDER BY section_id ASC, parent_id ASC, position ASC, title ASC'
        );
        $topicsStatement->execute(['course_id' => $courseId]);
        $topics = $topicsStatement->fetchAll();

        $topicsBySection = [];

        foreach ($topics as $topic) {
            $sectionId = (int) $topic['section_id'];
            $topicsBySection[$sectionId][] = $topic;
        }

        $outline = [];

        foreach ($sections as $section) {
            $sectionId = (int) $section['id'];
            $sectionTopics = $topicsBySection[$sectionId] ?? [];
            $section['topics'] = kb_course_topics_build_tree($sectionTopics);
            $outline[] = $section;
        }

        return $outline;
    }
}

if (!function_exists('kb_course_first_topic')) {
    function kb_course_first_topic(array $sections): ?array
    {
        foreach ($sections as $section) {
            $queue = $section['topics'] ?? [];

            while (!empty($queue)) {
                $topic = array_shift($queue);

                if (is_array($topic)) {
                    return $topic;
                }
            }
        }

        return null;
    }
}

if (!function_exists('kb_course_find_topic_by_slug')) {
    function kb_course_find_topic_by_slug(array $sections, string $slug): ?array
    {
        $target = strtolower(trim($slug));

        $walk = function (array $topics) use (&$walk, $target): ?array {
            foreach ($topics as $topic) {
                if (strtolower((string) ($topic['slug'] ?? '')) === $target) {
                    return $topic;
                }

                $children = $topic['children'] ?? [];

                if (!empty($children)) {
                    $found = $walk($children);

                    if (is_array($found)) {
                        return $found;
                    }
                }
            }

            return null;
        };

        foreach ($sections as $section) {
            $found = $walk($section['topics'] ?? []);

            if (is_array($found)) {
                return $found;
            }
        }

        return null;
    }
}

if (!function_exists('kb_course_section_for_topic')) {
    function kb_course_section_for_topic(array $sections, int $topicId): ?array
    {
        $containsTopic = function (array $topics) use (&$containsTopic, $topicId): bool {
            foreach ($topics as $topic) {
                if ((int) ($topic['id'] ?? 0) === $topicId) {
                    return true;
                }

                if (!empty($topic['children'] ?? []) && $containsTopic($topic['children'])) {
                    return true;
                }
            }

            return false;
        };

        foreach ($sections as $section) {
            if ($containsTopic($section['topics'] ?? [])) {
                return $section;
            }
        }

        return null;
    }
}

if (!function_exists('kb_course_flatten_topics')) {
    function kb_course_flatten_topics(array $sections): array
    {
        $flatten = function (array $topics) use (&$flatten): array {
            $items = [];

            foreach ($topics as $topic) {
                if (!is_array($topic)) {
                    continue;
                }

                $items[] = $topic;

                $children = $topic['children'] ?? [];

                if (!empty($children)) {
                    $items = array_merge($items, $flatten($children));
                }
            }

            return $items;
        };

        $ordered = [];

        foreach ($sections as $section) {
            $ordered = array_merge($ordered, $flatten($section['topics'] ?? []));
        }

        return $ordered;
    }
}

if (!function_exists('kb_course_adjacent_topics')) {
    function kb_course_adjacent_topics(array $sections, int $topicId): array
    {
        $orderedTopics = kb_course_flatten_topics($sections);
        $previous = null;
        $next = null;

        foreach ($orderedTopics as $index => $topic) {
            if ((int) ($topic['id'] ?? 0) !== $topicId) {
                continue;
            }

            $previous = $orderedTopics[$index - 1] ?? null;
            $next = $orderedTopics[$index + 1] ?? null;
            break;
        }

        return [
            'previous' => is_array($previous) ? $previous : null,
            'next' => is_array($next) ? $next : null,
        ];
    }
}

if (!function_exists('kb_current_user')) {
    function kb_current_user(): ?array
    {
        require_once __DIR__ . '/account-status.php';
        kb_start_session();

        $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

        if ($userId <= 0) {
            return null;
        }

        $pdo = kb_database_connection();
        if (kb_account_is_suspended($pdo, $userId)) {
            unset($_SESSION['user_id']);
            return null;
        }
        $statement = $pdo->prepare(
            'SELECT id, name, email, role, created_at
             FROM users
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $userId]);
        $user = $statement->fetch();

        return is_array($user) ? $user : null;
    }
}

if (!function_exists('kb_login_user')) {
    function kb_login_user(array $user): void
    {
        kb_start_session();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(false);
        }
        $_SESSION['user_id'] = (int) $user['id'];
    }
}

if (!function_exists('kb_logout_user')) {
    function kb_logout_user(): void
    {
        kb_start_session();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
    }
}

if (!function_exists('kb_require_admin_user')) {
    function kb_require_admin_user(bool $json = false): array
    {
        $user = kb_current_user();

        if ($user === null) {
            if ($json) {
                kb_json_response([
                    'success' => false,
                    'message' => 'Authentication required.',
                ], 401);
            }

            header('Location: ' . kb_app_url('/login.php'), true, 302);
            exit;
        }

        if (($user['role'] ?? '') !== 'admin') {
            if ($json) {
                kb_json_response([
                    'success' => false,
                    'message' => 'Admin access required.',
                ], 403);
            }

            header('Location: ' . kb_app_url('/login.php'), true, 302);
            exit;
        }

        return $user;
    }
}

if (!function_exists('kb_should_show_ads')) {
    function kb_should_show_ads(): bool
    {
        $enabled = filter_var((string) kb_app_env('ADS_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN);

        if (!$enabled) {
            return false;
        }

        $disableForPremium = filter_var((string) kb_app_env('DISABLE_ADS_FOR_PREMIUM', 'true'), FILTER_VALIDATE_BOOLEAN);

        if ($disableForPremium) {
            $currentUser = function_exists('kb_current_user') ? kb_current_user() : null;

            if (is_array($currentUser)) {
                $isPremiumFlag = !empty($currentUser['is_premium']);
                $role = strtolower((string) ($currentUser['role'] ?? ''));

                if ($isPremiumFlag || $role === 'premium') {
                    return false;
                }
            }
        }

        return true;
    }
}

if (!function_exists('kb_should_reserve_ad_rail')) {
    function kb_should_reserve_ad_rail(): bool
    {
        $disableForPremium = filter_var((string) kb_app_env('DISABLE_ADS_FOR_PREMIUM', 'true'), FILTER_VALIDATE_BOOLEAN);
        if (!$disableForPremium) return true;
        $currentUser = function_exists('kb_current_user') ? kb_current_user() : null;
        return !is_array($currentUser) || (empty($currentUser['is_premium']) && strtolower((string) ($currentUser['role'] ?? '')) !== 'premium');
    }
}

require_once __DIR__ . '/course-access.php';
require_once __DIR__ . '/production.php';
require_once __DIR__ . '/seo.php';
require_once __DIR__ . '/admin-audit.php';
kb_production_boot();

if (PHP_SAPI !== 'cli') {
    $seoPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (!kb_is_production() || preg_match('~^/(?:admin(?:/|$)|api/|auth/|login(?:\.php)?$|register(?:\.php)?$|logout(?:\.php)?$|user_dashboard(?:\.php)?$)~', $seoPath)) header('X-Robots-Tag: noindex, nofollow');
    header_remove('X-Powered-By');
    $requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $canonicalPath = kb_canonical_page_path($requestPath);
    if ($canonicalPath !== null && in_array(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), ['GET', 'HEAD'], true)) {
        $query = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: ' . $canonicalPath . ($query !== '' ? '?' . $query : ''), true, 308);
        exit;
    }
}
