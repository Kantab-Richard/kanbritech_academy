<?php
declare(strict_types=1);

function kb_audit_database(): PDO
{
    $pdo = kb_database_connection();
    static $ready = false;
    if (!$ready && (!kb_is_production() || defined('KB_INSTALLING'))) {
        $id = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? 'BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $json = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? 'MEDIUMTEXT' : 'TEXT';
        $mysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
        $indexes = $mysql ? ', INDEX activity_created (created_at, id), INDEX activity_actor (actor_id)' : '';
        $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '';
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_activity (
            id $id, actor_id INTEGER NOT NULL, actor_name VARCHAR(190) NOT NULL,
            actor_email VARCHAR(254) NOT NULL, action VARCHAR(100) NOT NULL,
            source VARCHAR(20) NOT NULL, target VARCHAR(512) NOT NULL,
            outcome VARCHAR(20) NOT NULL, changes_json $json NOT NULL,
            created_at DATETIME NOT NULL $indexes
        )$engine");
        if (!$mysql) $pdo->exec('CREATE INDEX IF NOT EXISTS activity_created ON admin_activity (created_at, id)');
        $ready = true;
    }
    $pdo->query('SELECT id FROM admin_activity LIMIT 0');
    return $pdo;
}

function kb_audit_safe(mixed $value, string $key = ''): mixed
{
    if (preg_match('/password|secret|token|credential|csrf|session|authorization|cookie/i', $key)) return '[redacted]';
    if (is_array($value)) {
        $result = [];
        foreach ($value as $name => $item) $result[$name] = kb_audit_safe($item, (string) $name);
        return $result;
    }
    if (is_string($value)) {
        if (preg_match('/^(?:content|prompt|text|solution|instructions|lesson_content|example_html|example_css|example_js|html_code|css_code|js_code|preview_document)$/', $key)) return ['bytes' => strlen($value), 'sha256' => hash('sha256', $value)];
        return mb_strlen($value) > 300 ? mb_substr($value, 0, 300) . ' [truncated]' : $value;
    }
    return $value;
}

function kb_audit_diff(mixed $before, mixed $after): array
{
    $changes = []; $omitted = 0;
    $walk = static function ($old, $new, string $path) use (&$walk, &$changes, &$omitted): void {
        if ($old === $new) return;
        if (is_array($old) && is_array($new)) {
            foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $key) $walk($old[$key] ?? null, $new[$key] ?? null, $path === '' ? (string) $key : $path . '.' . $key);
            return;
        }
        if (is_array($old) || is_array($new)) { $walk(is_array($old) ? $old : [], is_array($new) ? $new : [], $path); return; }
        if (count($changes) >= 200) { $omitted++; return; }
        $changes[] = ['field' => mb_substr($path ?: 'record', 0, 500), 'before' => $old, 'after' => $new];
    };
    $walk(kb_audit_safe($before), kb_audit_safe($after), '');
    return ['fields' => $changes, 'omitted' => $omitted];
}

function kb_audit_file_snapshot(string $path): ?array
{
    if (!is_file($path) || is_link($path)) return null;
    $text = file_get_contents($path);
    if ($text === false) throw new RuntimeException('Cannot inspect content for the activity log.');
    $snapshot = ['bytes' => strlen($text), 'sha256' => hash('sha256', $text)];
    if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'json') {
        $data = json_decode($text, true);
        if (is_array($data)) $snapshot['data'] = kb_audit_safe($data);
    }
    return $snapshot;
}

function kb_audit_course_snapshot(string $slug): array
{
    $root = kb_content_path('courses/' . kb_slugify($slug));
    if (!is_dir($root)) return [];
    $files = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (!$file->isFile() || $file->isLink() || !in_array(strtolower($file->getExtension()), ['php', 'html', 'css', 'js', 'json'], true)) continue;
        $files[str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1))] = kb_audit_file_snapshot($file->getPathname());
    }
    ksort($files);
    return $files;
}

function kb_audit_row(PDO $pdo, string $table, string $column, string|int $value): ?array
{
    $allowed = ['users' => ['id'], 'courses' => ['id', 'slug'], 'course_categories' => ['slug']];
    if (!in_array($column, $allowed[$table] ?? [], true)) throw new InvalidArgumentException('Unsupported audit record.');
    $fields = $table === 'users' ? 'id, name, email, role, EXISTS (SELECT 1 FROM account_suspensions s WHERE s.user_id = users.id) AS is_suspended' : '*';
    $query = $pdo->prepare("SELECT $fields FROM $table WHERE $column = ? LIMIT 1");
    $query->execute([$value]);
    return $query->fetch(PDO::FETCH_ASSOC) ?: null;
}

function kb_audit_outline_snapshot(PDO $pdo, int $courseId): array
{
    $sections = $pdo->prepare('SELECT id, course_id, title, slug, description, position, is_active FROM course_sections WHERE course_id = ? ORDER BY id');
    $sections->execute([$courseId]);
    $topics = $pdo->prepare('SELECT id, course_id, section_id, parent_id, title, slug, summary, content, html_code, css_code, js_code, preview_document, position, depth, is_active FROM course_topics WHERE course_id = ? ORDER BY id');
    $topics->execute([$courseId]);
    return ['sections' => $sections->fetchAll(PDO::FETCH_ASSOC), 'topics' => $topics->fetchAll(PDO::FETCH_ASSOC)];
}

function kb_audit_insert(PDO $pdo, array $actor, string $source, string $action, string $target, string $outcome, array $changes): int
{
    $query = $pdo->prepare('INSERT INTO admin_activity (actor_id, actor_name, actor_email, action, source, target, outcome, changes_json, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $query->execute([(int) $actor['id'], mb_substr((string) $actor['name'], 0, 190), mb_substr((string) $actor['email'], 0, 254), mb_substr($action, 0, 100), $source, mb_substr($target, 0, 512), $outcome, json_encode($changes, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR), gmdate('Y-m-d H:i:s')]);
    return (int) $pdo->lastInsertId();
}

function kb_audit_watch(string $source, string $action, string $target, callable $snapshot): void
{
    if (isset($GLOBALS['kb_audit_watch'])) throw new LogicException('An audit operation is already active.');
    $actor = kb_require_admin_user(true);
    $pdo = kb_audit_database();
    if ($source === 'database') $pdo->beginTransaction();
    try {
        $before = $snapshot();
        // File writes cannot share a database transaction; reserve an entry before touching disk.
        $id = $source === 'files' ? kb_audit_insert($pdo, $actor, $source, $action, $target, 'pending', ['fields' => [], 'omitted' => 0]) : null;
        $GLOBALS['kb_audit_watch'] = compact('pdo', 'actor', 'source', 'action', 'target', 'snapshot', 'before', 'id');
    } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
    register_shutdown_function(static function (): void {
        if (isset($GLOBALS['kb_audit_watch'])) {
            try { kb_audit_finish(false); } catch (Throwable $error) { error_log('Activity log finalization failed: ' . $error->getMessage()); }
        }
    });
}

function kb_audit_finish(bool $success): bool
{
    $watch = $GLOBALS['kb_audit_watch'] ?? null;
    if (!$watch) return true;
    unset($GLOBALS['kb_audit_watch']);
    $pdo = $watch['pdo'];
    try {
        if (!$success && $watch['source'] === 'database') { if ($pdo->inTransaction()) $pdo->rollBack(); return true; }
        $after = ($watch['snapshot'])();
        $changes = kb_audit_diff($watch['before'], $after);
        $changed = count($changes['fields']) > 0 || $changes['omitted'] > 0;
        if ($watch['source'] === 'database') {
            if ($changed) kb_audit_insert($pdo, $watch['actor'], $watch['source'], $watch['action'], $watch['target'], 'success', $changes);
            $pdo->commit();
        } else {
            $outcome = $success ? ($changed ? 'success' : 'unchanged') : ($changed ? 'partial' : 'failed');
            $query = $pdo->prepare('UPDATE admin_activity SET outcome = ?, changes_json = ? WHERE id = ?');
            $query->execute([$outcome, json_encode($changes, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR), $watch['id']]);
        }
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($watch['source'] === 'database') throw $error;
        error_log('Activity entry ' . $watch['id'] . ' remains pending: ' . $error->getMessage());
        return false;
    }
}
