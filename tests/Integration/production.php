<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/public/includes/app.php';
$assert = static function (bool $value, string $message): void { if (!$value) throw new RuntimeException($message); };
putenv('APP_ENV=production');
putenv('APP_URL=https://academy.test');
$assert(kb_app_url('/login.php') === 'https://academy.test/login', 'Configured origin and clean page URL');
$_SERVER['HTTPS'] = 'off'; $_SERVER['SERVER_PORT'] = '80'; $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
putenv('TRUST_PROXY=false'); $assert(!kb_is_https(), 'Untrusted forwarded header must be ignored');
putenv('TRUST_PROXY=true'); $assert(kb_is_https(), 'Explicit trusted proxy HTTPS');
putenv('DB_HOST='); putenv('DB_USER=');
$failed = false;
try { kb_database_connection(); } catch (RuntimeException) { $failed = true; }
$assert($failed, 'Production must not silently fall back to SQLite');
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, password_hash TEXT, role TEXT)');
putenv('ADMIN_EMAIL=existing@example.invalid'); putenv('ADMIN_PASSWORD=should-not-reset-this-user');
$pdo->exec("INSERT INTO users VALUES (1, 'Existing user', 'existing@example.invalid', 'unchanged-hash', 'student')");
kb_sync_admin_user($pdo);
$row = $pdo->query('SELECT * FROM users')->fetch();
$assert($row['password_hash'] === 'unchanged-hash' && $row['role'] === 'student' && $row['name'] === 'Existing user', 'Bootstrap must never overwrite existing accounts');
echo "PASS: environment overrides, clean domain URLs, proxy trust, production database fail-closed, and no account reset.\n";
