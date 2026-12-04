<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
header('Cache-Control: private, no-store');
$user = kb_current_user();
if (!$user) kb_json_response(['success' => false, 'message' => 'Please sign in.'], 401);
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = kb_request_input();
$pdo = kb_learning_database();
if ($method === 'GET') {
    if ($user['role'] !== 'admin') kb_json_response(['success' => false, 'message' => 'Administrator access required.'], 403);
    $query = $pdo->query('SELECT e.user_id, e.course_slug, e.is_active, e.updated_at, u.name, u.email FROM course_enrollments e JOIN users u ON u.id = e.user_id ORDER BY e.updated_at DESC');
    kb_json_response(['success' => true, 'enrollments' => $query->fetchAll()]);
}
if ($method !== 'POST') kb_json_response(['success' => false, 'message' => 'Unsupported method.'], 405);
kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);
kb_require_rate_limit('learning:' . $user['id'] . ':' . kb_client_ip(), 180, 300, true);
kb_consume_rate_limit('learning:' . $user['id'] . ':' . kb_client_ip(), 180, 300);
$slug = strtolower(trim((string) ($input['course'] ?? '')));
$course = kb_file_course_find_by_slug($slug);
if (!$course || !kb_course_paid($course)) kb_json_response(['success' => false, 'message' => 'A paid file course is required.'], 422);
$action = (string) ($input['action'] ?? '');
if ($action === 'enroll' || $action === 'revoke') {
    if ($user['role'] !== 'admin') kb_json_response(['success' => false, 'message' => 'Administrator access required.'], 403);
    $userId = (int) ($input['user_id'] ?? 0);
    kb_audit_watch('database', 'enrollment.' . $action, 'course_enrollments/' . $userId . '/' . $course['slug'], static function () use ($pdo, $userId, $course): ?array {
        $statement = $pdo->prepare('SELECT user_id, course_slug, is_active, granted_by, updated_at FROM course_enrollments WHERE user_id = ? AND course_slug = ?');
        $statement->execute([$userId, $course['slug']]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    });
    $query = $pdo->prepare('SELECT id FROM users WHERE id = ?');
    $query->execute([$userId]);
    if (!$query->fetch()) kb_json_response(['success' => false, 'message' => 'Account not found.'], 404);
    $query = $pdo->prepare('REPLACE INTO course_enrollments (user_id, course_slug, is_active, granted_by, updated_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP)');
    $query->execute([$userId, $course['slug'], $action === 'enroll' ? 1 : 0, (int) $user['id']]);
    kb_json_response(['success' => true, 'message' => $action === 'enroll' ? 'Enrollment granted.' : 'Enrollment revoked. Progress retained.']);
}
if (!in_array($action, ['visit', 'complete'], true)) kb_json_response(['success' => false, 'message' => 'Unsupported action.'], 422);
if (!(int) $course['is_active'] || !kb_course_enrolled($course, $user)) kb_json_response(['success' => false, 'message' => 'Active enrollment required.'], 403);
$sections = kb_file_course_outline_payload($course);
$topic = kb_course_find_topic_by_slug($sections, (string) ($input['topic'] ?? ''));
if (!$topic) kb_json_response(['success' => false, 'message' => 'Lesson not found.'], 404);
$completed = !empty($input['completed']) ? 1 : 0;
$columns = 'INSERT INTO lesson_progress (user_id, course_slug, topic_slug, completed, updated_at) VALUES (?, ?, ?, ?, CURRENT_TIMESTAMP) ';
$isMysql = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
$conflict = $isMysql ? 'ON DUPLICATE KEY UPDATE ' : 'ON CONFLICT(user_id, course_slug, topic_slug) DO UPDATE SET ';
$updates = 'updated_at = CURRENT_TIMESTAMP';
if ($action === 'complete') $updates .= $isMysql ? ', completed = VALUES(completed)' : ', completed = excluded.completed';
$query = $pdo->prepare($columns . $conflict . $updates);
$query->execute([(int) $user['id'], $course['slug'], $topic['slug'], $action === 'complete' ? $completed : 0]);
$query = $pdo->prepare('REPLACE INTO course_resume (user_id, course_slug, topic_slug) VALUES (?, ?, ?)');
$query->execute([(int) $user['id'], $course['slug'], $topic['slug']]);
kb_json_response(['success' => true, 'progress' => kb_course_progress($course, $user, $sections)]);
