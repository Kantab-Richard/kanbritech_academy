<?php
declare(strict_types=1);

function kb_course_paid(array $course): bool
{
    return ($course['access'] ?? $course['_manifest']['access'] ?? 'free') === 'paid';
}

function kb_learning_database(): PDO
{
    $pdo = kb_database_connection();
    static $ready = false;
    if (!$ready && (!kb_is_production() || defined('KB_INSTALLING'))) {
        $pdo->exec('CREATE TABLE IF NOT EXISTS course_enrollments (
            user_id INTEGER NOT NULL, course_slug VARCHAR(190) NOT NULL,
            is_active INTEGER NOT NULL DEFAULT 1, granted_by INTEGER NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, course_slug)
        )');
        $pdo->exec('CREATE TABLE IF NOT EXISTS lesson_progress (
            user_id INTEGER NOT NULL, course_slug VARCHAR(190) NOT NULL,
            topic_slug VARCHAR(190) NOT NULL, completed INTEGER NOT NULL DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, course_slug, topic_slug)
        )');
        $pdo->exec('CREATE TABLE IF NOT EXISTS course_resume (
            user_id INTEGER NOT NULL, course_slug VARCHAR(190) NOT NULL,
            topic_slug VARCHAR(190) NOT NULL,
            PRIMARY KEY (user_id, course_slug)
        )');
        $ready = true;
    }
    return $pdo;
}

function kb_course_enrolled(array $course, ?array $user): bool
{
    if (!$user) return false;
    $query = kb_learning_database()->prepare('SELECT is_active FROM course_enrollments WHERE user_id = ? AND course_slug = ?');
    $query->execute([(int) $user['id'], $course['slug']]);
    return (int) $query->fetchColumn() === 1;
}

function kb_course_access_allowed(array $course): bool
{
    if (!kb_course_paid($course)) return true;
    $user = kb_current_user();
    return $user && ($user['role'] === 'admin' || kb_course_enrolled($course, $user));
}

function kb_course_progress(array $course, array $user, array $sections): array
{
    $topics = kb_course_flatten_topics($sections);
    $slugs = array_column($topics, 'slug');
    $query = kb_learning_database()->prepare('SELECT topic_slug, completed FROM lesson_progress WHERE user_id = ? AND course_slug = ? ORDER BY updated_at DESC, topic_slug');
    $query->execute([(int) $user['id'], $course['slug']]);
    $rows = $query->fetchAll();
    $completed = [];
    $last = '';
    foreach ($rows as $row) {
        if (!in_array($row['topic_slug'], $slugs, true)) continue;
        if ($last === '') $last = $row['topic_slug'];
        if ((int) $row['completed'] === 1) $completed[] = $row['topic_slug'];
    }
    $query = kb_learning_database()->prepare('SELECT topic_slug FROM course_resume WHERE user_id = ? AND course_slug = ?');
    $query->execute([(int) $user['id'], $course['slug']]);
    $resume = $query->fetchColumn();
    return ['completed' => $completed, 'total' => count($slugs), 'percent' => count($slugs) ? (int) round(count($completed) * 100 / count($slugs)) : 0, 'resume' => in_array($resume, $slugs, true) ? $resume : ($last ?: ($slugs[0] ?? ''))];
}
