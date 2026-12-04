<?php
declare(strict_types=1);

function kb_backup_root(): string
{
    return kb_storage_path('backups/admin');
}

function kb_backup_database_snapshot(PDO $pdo): array
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $names = $driver === 'mysql'
        ? $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN)
        : $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    $tables = [];
    foreach ($names as $name) {
        $name = (string) $name;
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) throw new RuntimeException('Unsupported database table name.');
        $query = $pdo->query('SELECT * FROM `' . $name . '`');
        $tables[$name] = $query->fetchAll(PDO::FETCH_ASSOC);
    }
    ksort($tables);
    return ['format' => 1, 'driver' => $driver, 'tables' => $tables];
}

function kb_backup_add_directory(ZipArchive $zip, string $source, string $archivePrefix, array &$files): void
{
    if (!is_dir($source) || is_link($source)) return;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $entry) {
        if (!$entry->isFile() || $entry->isLink()) continue;
        $relative = str_replace('\\', '/', substr($entry->getPathname(), strlen($source) + 1));
        $archivePath = $archivePrefix . '/' . $relative;
        if (!$zip->addFile($entry->getPathname(), $archivePath)) throw new RuntimeException('Unable to add a content file to the backup.');
        $files[$archivePath] = ['bytes' => $entry->getSize(), 'sha256' => hash_file('sha256', $entry->getPathname())];
    }
}

function kb_backup_create(PDO $pdo, array $actor): array
{
    if (!class_exists(ZipArchive::class)) throw new RuntimeException('ZIP support is not enabled on this server.');
    $root = kb_backup_root(); kb_ensure_directory($root);
    $id = gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5));
    $temporary = $root . DIRECTORY_SEPARATOR . '.' . $id . '.tmp';
    $destination = $root . DIRECTORY_SEPARATOR . $id . '.zip';
    $pdo->beginTransaction();
    try {
        $snapshot = kb_backup_database_snapshot($pdo);
        $pdo->commit();
        $zip = new ZipArchive();
        if ($zip->open($temporary, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new RuntimeException('Unable to create the backup archive.');
        $dbJson = json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        if (strlen($dbJson) > 536870912) throw new RuntimeException('Database snapshot exceeds the 512 MB backup limit.');
        if (!$zip->addFromString('database.json', $dbJson)) throw new RuntimeException('Unable to add the database snapshot.');
        $files = [];
        $zip->addEmptyDir('content');
        $zip->addEmptyDir('public/assets/images/school');
        $zip->addEmptyDir('public/assets/images/past-questions');
        $zip->addEmptyDir('storage/backups/content');
        $zip->addEmptyDir('storage/backups/education');
        $zip->addEmptyDir('storage/library/files');
        kb_backup_add_directory($zip, kb_content_path(), 'content', $files);
        kb_backup_add_directory($zip, kb_app_root() . '/public/assets/images/school', 'public/assets/images/school', $files);
        kb_backup_add_directory($zip, kb_app_root() . '/public/assets/images/past-questions', 'public/assets/images/past-questions', $files);
        kb_backup_add_directory($zip, kb_storage_path('backups/content'), 'storage/backups/content', $files);
        kb_backup_add_directory($zip, kb_storage_path('backups/education'), 'storage/backups/education', $files);
        kb_backup_add_directory($zip, kb_storage_path('library'), 'storage/library', $files);
        if (array_sum(array_column($files, 'bytes')) > 2147483648) throw new RuntimeException('Content exceeds the 2 GB backup limit.');
        $manifest = ['format' => 1, 'created_at' => gmdate('Y-m-d H:i:s') . ' UTC', 'created_by' => ['id' => (int) $actor['id'], 'name' => (string) $actor['name'], 'email' => (string) $actor['email']], 'database_sha256' => hash('sha256', $dbJson), 'files' => $files];
        if (!$zip->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR))) throw new RuntimeException('Unable to add backup metadata.');
        if (!$zip->close() || !rename($temporary, $destination)) throw new RuntimeException('Unable to finish saving the backup archive.');
        return ['id' => $id, 'path' => $destination, 'bytes' => filesize($destination), 'manifest' => $manifest];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (is_file($temporary)) unlink($temporary);
        throw $error;
    }
}

function kb_backup_archive_path(string $id): string
{
    if (!preg_match('/^\d{8}-\d{6}-[a-f0-9]{10}$/', $id)) throw new InvalidArgumentException('Invalid backup identifier.');
    $path = kb_backup_root() . DIRECTORY_SEPARATOR . $id . '.zip';
    if (!is_file($path) || is_link($path)) throw new RuntimeException('Backup not found.');
    return $path;
}

function kb_backup_archive_manifest(string $path): array
{
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('Backup archive cannot be opened.');
    try {
        $raw = $zip->getFromName('manifest.json');
        if (!is_string($raw)) throw new RuntimeException('Backup metadata is missing.');
        $manifest = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($manifest) || ($manifest['format'] ?? null) !== 1 || !is_array($manifest['files'] ?? null)) throw new RuntimeException('Backup metadata is invalid.');
        return $manifest;
    } finally { $zip->close(); }
}

function kb_backup_list(): array
{
    $root = kb_backup_root(); kb_ensure_directory($root);
    $entries = [];
    foreach (glob($root . DIRECTORY_SEPARATOR . '*.zip') ?: [] as $path) {
        if (is_link($path) || !preg_match('/^(\d{8}-\d{6}-[a-f0-9]{10})\.zip$/', basename($path), $match)) continue;
        try {
            $manifest = kb_backup_archive_manifest($path);
            $entries[] = ['id' => $match[1], 'created_at' => (string) ($manifest['created_at'] ?? ''), 'created_by' => (string) ($manifest['created_by']['name'] ?? ''), 'bytes' => filesize($path), 'files' => count($manifest['files'])];
        } catch (Throwable) { $entries[] = ['id' => $match[1], 'created_at' => '', 'created_by' => '', 'bytes' => filesize($path), 'files' => 0, 'invalid' => true]; }
    }
    usort($entries, static fn ($a, $b): int => strcmp($b['id'], $a['id']));
    return $entries;
}

function kb_backup_validate_extract(string $archivePath, string $stagePath): array
{
    $zip = new ZipArchive();
    if ($zip->open($archivePath) !== true) throw new RuntimeException('Backup archive cannot be opened.');
    kb_ensure_directory($stagePath);
    try {
        if ($zip->numFiles > 30000) throw new RuntimeException('Backup has too many files.');
        $databaseStat = $zip->statName('database.json'); $manifestStat = $zip->statName('manifest.json');
        if (!$databaseStat || !$manifestStat || ($databaseStat['size'] ?? PHP_INT_MAX) > 536870912 || ($manifestStat['size'] ?? PHP_INT_MAX) > 52428800) throw new RuntimeException('Backup metadata or database snapshot is too large.');
        $manifestRaw = $zip->getFromName('manifest.json');
        $databaseRaw = $zip->getFromName('database.json');
        if (!is_string($manifestRaw) || !is_string($databaseRaw)) throw new RuntimeException('Backup is missing its database or manifest.');
        $manifest = json_decode($manifestRaw, true, 64, JSON_THROW_ON_ERROR);
        $database = json_decode($databaseRaw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($manifest) || ($manifest['format'] ?? null) !== 1 || !is_array($manifest['files'] ?? null) || !hash_equals((string) ($manifest['database_sha256'] ?? ''), hash('sha256', $databaseRaw))) throw new RuntimeException('Backup integrity check failed.');
        if (!is_array($database) || ($database['format'] ?? null) !== 1 || !is_array($database['tables'] ?? null)) throw new RuntimeException('Database snapshot is invalid.');
        $totalBytes = 0;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index); $name = str_replace('\\', '/', (string) ($stat['name'] ?? ''));
            if ($name === 'manifest.json' || $name === 'database.json') continue;
            if (str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) || in_array('..', explode('/', $name), true) || !kb_backup_allowed_path($name)) throw new RuntimeException('Backup contains an unexpected path.');
            $mode = 0; $opsys = 0; $zip->getExternalAttributesIndex($index, $opsys, $mode);
            if ($opsys === ZipArchive::OPSYS_UNIX && (($mode >> 16) & 0170000) === 0120000) throw new RuntimeException('Backup contains a symbolic link.');
            $totalBytes += (int) ($stat['size'] ?? 0);
            if ($totalBytes > 2147483648) throw new RuntimeException('Backup expands beyond the 2 GB restore limit.');
            if (!$zip->extractTo($stagePath, [$stat['name']])) throw new RuntimeException('Unable to stage backup files.');
            $extracted = $stagePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
            if (is_file($extracted)) {
                $expected = $manifest['files'][$name] ?? null;
                if (!is_array($expected) || (int) ($expected['bytes'] ?? -1) !== filesize($extracted) || !hash_equals((string) ($expected['sha256'] ?? ''), hash_file('sha256', $extracted))) throw new RuntimeException('Backup content integrity check failed.');
            }
        }
        foreach ($manifest['files'] as $name => $expected) {
            $name = str_replace('\\', '/', (string) $name);
            if (str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) || in_array('..', explode('/', $name), true) || !kb_backup_allowed_path($name)) throw new RuntimeException('Backup metadata contains an unexpected path.');
            $filePath = $stagePath . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
            if (!is_file($filePath) || !is_array($expected) || (int) ($expected['bytes'] ?? -1) !== filesize($filePath) || !hash_equals((string) ($expected['sha256'] ?? ''), hash_file('sha256', $filePath))) throw new RuntimeException('Backup is missing a listed content file.');
        }
        return ['manifest' => $manifest, 'database' => $database, 'files_root' => $stagePath];
    } finally { $zip->close(); }
}

function kb_backup_replace_database(PDO $pdo, array $snapshot, array $actor, string $archiveName, string $safetyBackup): void
{
    $tables = $snapshot['tables'];
    foreach ($tables as $table => $rows) {
        if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $table) || !is_array($rows)) throw new RuntimeException('Backup contains an invalid table.');
        foreach ($rows as $row) if (!is_array($row)) throw new RuntimeException('Backup contains an invalid database row.');
    }
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if (($snapshot['driver'] ?? '') !== $driver) throw new RuntimeException('This backup was created by a different database engine.');
    if ($driver === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    try {
        foreach (array_keys($tables) as $table) {
            $exists = $driver === 'mysql'
                ? $pdo->prepare('SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?')
                : $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
            $exists->execute([$table]);
            if (!$exists->fetchColumn()) throw new RuntimeException('A required database table is missing: ' . $table);
            $columns = $driver === 'mysql' ? $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_COLUMN) : $pdo->query('PRAGMA table_info(`' . $table . '`)')->fetchAll(PDO::FETCH_COLUMN, 1);
            foreach ($tables[$table] as $row) foreach (array_keys($row) as $column) if (!is_string($column) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) throw new RuntimeException('Backup contains an invalid column.');
        }
        $pdo->beginTransaction();
        foreach (array_keys($tables) as $table) $pdo->exec('DELETE FROM `' . $table . '`');
        foreach ($tables as $table => $rows) {
            if (!$rows) continue;
            $currentColumns = $driver === 'mysql' ? $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_COLUMN) : $pdo->query('PRAGMA table_info(`' . $table . '`)')->fetchAll(PDO::FETCH_COLUMN, 1);
            $currentColumnSet = array_fill_keys($currentColumns, true);
            foreach ($rows as $row) {
                $row = array_intersect_key($row, $currentColumnSet);
                if (!$row) continue;
                $columns = array_keys($row);
                foreach ($columns as $column) if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $column)) throw new RuntimeException('Backup contains an invalid column.');
                $sql = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')';
                $insert = $pdo->prepare($sql); $insert->execute(array_values($row));
            }
        }
        kb_audit_insert($pdo, $actor, 'database', 'backup.restore', $archiveName, 'success', ['fields' => [['field' => 'database_and_content', 'before' => 'current state', 'after' => 'restored backup ' . $archiveName], ['field' => 'pre_restore_backup', 'before' => null, 'after' => $safetyBackup]], 'omitted' => 0]);
        $pdo->commit();
    } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
    finally { if ($driver === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); }
}

function kb_backup_allowed_path(string $path): bool
{
    foreach (['content/', 'public/assets/images/school/', 'public/assets/images/past-questions/', 'storage/backups/content/', 'storage/backups/education/', 'storage/library/'] as $prefix) if (str_starts_with($path, $prefix)) return true;
    return false;
}

function kb_backup_restore_archive(PDO $pdo, string $archivePath, array $actor): array
{
    $work = kb_backup_root() . DIRECTORY_SEPARATOR . '.restore-' . bin2hex(random_bytes(8));
    kb_ensure_directory($work);
    $rollbackArchive = null;
    $moved = [];
    try {
        $staged = kb_backup_validate_extract($archivePath, $work . DIRECTORY_SEPARATOR . 'payload');
        $before = kb_backup_create($pdo, $actor);
        $rollbackArchive = $before['path'];
        $operations = [
            [kb_content_path(), $staged['files_root'] . DIRECTORY_SEPARATOR . 'content'],
            [kb_app_root() . '/public/assets/images/school', $staged['files_root'] . DIRECTORY_SEPARATOR . 'public/assets/images/school'],
            [kb_app_root() . '/public/assets/images/past-questions', $staged['files_root'] . DIRECTORY_SEPARATOR . 'public/assets/images/past-questions'],
            [kb_storage_path('backups/content'), $staged['files_root'] . DIRECTORY_SEPARATOR . 'storage/backups/content'],
            [kb_storage_path('backups/education'), $staged['files_root'] . DIRECTORY_SEPARATOR . 'storage/backups/education'],
            [kb_storage_path('library'), $staged['files_root'] . DIRECTORY_SEPARATOR . 'storage/library'],
        ];
        foreach ($operations as [$destination, $source]) {
            if (!is_dir($source)) continue;
            $old = $work . DIRECTORY_SEPARATOR . 'old-' . count($moved);
            $hadOld = is_dir($destination);
            if ($hadOld && !rename($destination, $old)) throw new RuntimeException('Unable to preserve current files before restore.');
            $moved[] = [$destination, $old, $hadOld];
            kb_ensure_directory(dirname($destination));
            if (!rename($source, $destination)) throw new RuntimeException('Unable to install restored files.');
        }
        kb_backup_replace_database($pdo, $staged['database'], $actor, basename($archivePath), basename($rollbackArchive));
        return ['restored' => basename($archivePath), 'safety_backup' => basename($rollbackArchive, '.zip')];
    } catch (Throwable $error) {
        foreach (array_reverse($moved) as [$destination, $old, $hadOld]) { if (is_dir($destination)) kb_backup_remove_tree($destination); if ($hadOld && is_dir($old)) rename($old, $destination); }
        throw $error;
    } finally { kb_backup_remove_tree($work); }
}

function kb_backup_remove_tree(string $path): void
{
    if (!is_dir($path) || is_link($path)) { if (is_file($path)) unlink($path); return; }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $entry) $entry->isDir() && !$entry->isLink() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    rmdir($path);
}
