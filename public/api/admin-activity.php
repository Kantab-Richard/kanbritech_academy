<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/app.php';
kb_start_session();
kb_require_admin_user(true);
header('Cache-Control: private, no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { header('Allow: GET'); kb_json_response(['success' => false, 'message' => 'Activity logs are read-only.'], 405); }
try {
    $pdo = kb_audit_database();
    if (isset($_GET['id'])) {
        if (!is_string($_GET['id']) || !ctype_digit($_GET['id'])) throw new InvalidArgumentException('Invalid activity id.');
        $query = $pdo->prepare('SELECT * FROM admin_activity WHERE id = ?');
        $query->execute([$_GET['id']]);
        $entry = $query->fetch(PDO::FETCH_ASSOC);
        if (!$entry) kb_json_response(['success' => false, 'message' => 'Activity not found.'], 404);
        $entry['changes'] = json_decode($entry['changes_json'], true);
        unset($entry['changes_json']);
        kb_json_response(['success' => true, 'entry' => $entry]);
    }
    $where = []; $values = [];
    foreach (['source' => ['database', 'files'], 'outcome' => ['success', 'unchanged', 'failed', 'partial', 'pending']] as $field => $allowed) {
        $value = $_GET[$field] ?? '';
        if (!is_string($value) || ($value !== '' && !in_array($value, $allowed, true))) throw new InvalidArgumentException('Invalid activity filter.');
        if ($value !== '') { $where[] = $field . ' = ?'; $values[] = $value; }
    }
    foreach (['from', 'to'] as $field) {
        $value = $_GET[$field] ?? '';
        if (!is_string($value)) throw new InvalidArgumentException('Invalid date filter.');
        if ($value === '') continue;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) throw new InvalidArgumentException('Invalid date filter.');
        $where[] = 'created_at ' . ($field === 'from' ? '>=' : '<=') . ' ?';
        $values[] = $value . ($field === 'from' ? ' 00:00:00' : ' 23:59:59');
    }
    $search = $_GET['q'] ?? '';
    if (!is_string($search) || mb_strlen($search) > 100) throw new InvalidArgumentException('Search must be at most 100 characters.');
    if (trim($search) !== '') {
        $where[] = '(actor_name LIKE ? OR actor_email LIKE ? OR target LIKE ? OR action LIKE ?)';
        foreach (range(1, 4) as $_) $values[] = '%' . trim($search) . '%';
    }
    $page = $_GET['page'] ?? '1';
    if (!is_string($page) || !ctype_digit($page) || (int) $page < 1 || (int) $page > 100000) throw new InvalidArgumentException('Invalid page.');
    $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $query = $pdo->prepare('SELECT COUNT(*) FROM admin_activity' . $clause);
    $query->execute($values); $total = (int) $query->fetchColumn();
    $page = min((int) $page, max(1, (int) ceil($total / 25)));
    $query = $pdo->prepare('SELECT id, actor_id, actor_name, actor_email, source, action, target, outcome, created_at FROM admin_activity' . $clause . ' ORDER BY id DESC LIMIT 25 OFFSET ' . (($page - 1) * 25));
    $query->execute($values);
    kb_json_response(['success' => true, 'entries' => $query->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / 25))]);
} catch (InvalidArgumentException $error) {
    kb_json_response(['success' => false, 'message' => $error->getMessage()], 422);
}
