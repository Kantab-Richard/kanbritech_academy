<?php
declare(strict_types=1);

function kb_account_status_schema(PDO $pdo): void
{
    static $ready = [];
    $key = spl_object_id($pdo);
    if (isset($ready[$key])) return;
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $pdo->exec('CREATE TABLE IF NOT EXISTS account_suspensions (user_id INT PRIMARY KEY, suspended_by INT NULL, reason VARCHAR(500) NOT NULL DEFAULT "", created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, CONSTRAINT fk_account_suspensions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    } else {
        $pdo->exec('CREATE TABLE IF NOT EXISTS account_suspensions (user_id INTEGER PRIMARY KEY, suspended_by INTEGER NULL, reason TEXT NOT NULL DEFAULT "", created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)');
    }
    $ready[$key] = true;
}

function kb_account_is_suspended(PDO $pdo, int $userId): bool
{
    kb_account_status_schema($pdo);
    $query = $pdo->prepare('SELECT 1 FROM account_suspensions WHERE user_id = :id LIMIT 1');
    $query->execute(['id' => $userId]);
    return (bool) $query->fetchColumn();
}

function kb_delete_user_learning_data(int $userId): void
{
    if ($userId <= 0) return;
    $pdo = kb_learning_database();
    foreach (['course_enrollments', 'lesson_progress', 'course_resume'] as $table) {
        $delete = $pdo->prepare('DELETE FROM ' . $table . ' WHERE user_id = ?');
        $delete->execute([$userId]);
    }
}
