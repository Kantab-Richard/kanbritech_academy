<?php
declare(strict_types=1);
function kb_database_connection(): PDO { return $GLOBALS['audit_test_pdo']; }
function kb_require_admin_user(bool $json = false): array { return ['id' => 7, 'name' => 'Audit Fixture', 'email' => 'audit@example.invalid', 'role' => 'admin']; }
require dirname(__DIR__, 2) . '/public/includes/app.php';
$pdo = new PDO('sqlite::memory:'); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$GLOBALS['audit_test_pdo'] = $pdo;
$pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, email TEXT, role TEXT)');
$pdo->exec("INSERT INTO users VALUES (1, 'Before', 'student@example.invalid', 'student')");
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
kb_audit_database();
$snapshot = static fn () => kb_audit_row($pdo, 'users', 'id', 1);
kb_audit_watch('database', 'users.update_role', 'users/1', $snapshot);
$pdo->exec("UPDATE users SET role = 'admin' WHERE id = 1");
kb_audit_finish(true);
$record = $pdo->query('SELECT * FROM admin_activity')->fetch();
$changes = json_decode($record['changes_json'], true);
$check($record['actor_id'] === 7 && $record['source'] === 'database' && $record['outcome'] === 'success', 'Record actor, source and outcome.');
$check($changes['fields'] === [['field' => 'role', 'before' => 'student', 'after' => 'admin']], 'Record actual old and new field values.');
kb_audit_watch('database', 'users.update_role', 'users/1', $snapshot);
$pdo->exec("UPDATE users SET role = 'student' WHERE id = 1");
kb_audit_finish(false);
$check($snapshot()['role'] === 'admin' && (int) $pdo->query('SELECT COUNT(*) FROM admin_activity')->fetchColumn() === 1, 'Failed database mutations roll back without false success entries.');
kb_audit_watch('database', 'users.noop', 'users/1', $snapshot); kb_audit_finish(true);
$check((int) $pdo->query('SELECT COUNT(*) FROM admin_activity')->fetchColumn() === 1, 'Skip unchanged database updates.');
$pdo->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON admin_activity BEGIN SELECT RAISE(FAIL, 'fixture audit unavailable'); END");
kb_audit_watch('database', 'users.update_role', 'users/1', $snapshot);
$pdo->exec("UPDATE users SET role = 'student' WHERE id = 1");
$failed = false;
try { kb_audit_finish(true); } catch (PDOException $error) { $failed = true; }
$check($failed && $snapshot()['role'] === 'admin', 'A missing audit entry must roll back the database change.');
$pdo->exec('DROP TRIGGER reject_audit');
$path = tempnam(sys_get_temp_dir(), 'audit-');
try {
    file_put_contents($path, 'before private lesson canary');
    kb_audit_watch('files', 'education.save_file', 'fixture.txt', static fn () => kb_audit_file_snapshot($path));
    $check($pdo->query('SELECT outcome FROM admin_activity ORDER BY id DESC LIMIT 1')->fetchColumn() === 'pending', 'Reserve a file audit entry before changing disk.');
    file_put_contents($path, 'after private lesson canary');
    kb_audit_finish(true);
    $row = $pdo->query('SELECT * FROM admin_activity ORDER BY id DESC LIMIT 1')->fetch();
    $check($row['outcome'] === 'success' && !str_contains($row['changes_json'], 'private lesson canary') && str_contains($row['changes_json'], 'sha256'), 'Content changes log fingerprints, not full source.');
    kb_audit_watch('files', 'education.save_file', 'fixture.txt', static fn () => kb_audit_file_snapshot($path));
    kb_audit_finish(false);
    $check($pdo->query('SELECT outcome FROM admin_activity ORDER BY id DESC LIMIT 1')->fetchColumn() === 'failed', 'Failed attempts must not look successful.');
    kb_audit_watch('files', 'education.save_file', 'fixture.txt', static fn () => kb_audit_file_snapshot($path));
    file_put_contents($path, 'partial write'); kb_audit_finish(false);
    $check($pdo->query('SELECT outcome FROM admin_activity ORDER BY id DESC LIMIT 1')->fetchColumn() === 'partial', 'Report partial file changes.');
    $diff = kb_audit_diff(['password_hash' => 'old-secret', 'nested' => ['token' => 'old-token']], ['password_hash' => 'new-secret', 'nested' => ['token' => 'new-token'], 'title' => 'Safe']);
    $check(!str_contains(json_encode($diff), 'secret') && !str_contains(json_encode($diff), 'token'), 'Never retain passwords, hashes or tokens in change details.');
    $diff = kb_audit_diff([], array_fill(0, 230, 'test')); $check(count($diff['fields']) === 200 && $diff['omitted'] === 30, 'Bound large audit summaries.');
    echo "PASS: actor snapshots, before/after values, atomic database auditing, rollback on audit failure, file journal outcomes, content fingerprints, secret redaction and bounded summaries.\n";
} finally { if (is_file($path)) unlink($path); }
