<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';

kb_start_session();

$currentUser = kb_require_admin_user(true);

$pdo = kb_database_connection();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if ($method === 'GET') {
    $statement = $pdo->query(
        'SELECT id, name, slug, sort_order, is_active, created_at
         FROM course_categories
         WHERE is_active = 1
         ORDER BY sort_order ASC, name ASC'
    );

    kb_json_response([
        'success' => true,
        'categories' => $statement->fetchAll(),
    ]);
}

if ($method !== 'POST') {
    kb_json_response([
        'success' => false,
        'message' => 'Unsupported request method.',
    ], 405);
}

$input = kb_request_input();
kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);
kb_require_rate_limit('admin:categories:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 60, 300, true);
kb_consume_rate_limit('admin:categories:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 60, 300);
$name = trim((string) ($input['name'] ?? ''));
$slug = kb_slugify((string) ($input['slug'] ?? $name));
kb_audit_watch('database', 'categories.create', 'course_categories/' . $slug, static fn (): ?array => kb_audit_row($pdo, 'course_categories', 'slug', $slug));
$sortOrder = max(0, (int) ($input['sort_order'] ?? 0));

if ($name === '') {
    kb_json_response([
        'success' => false,
        'message' => 'Category name is required.',
    ], 422);
}

$check = $pdo->prepare(
    'SELECT id
     FROM course_categories
     WHERE slug = :slug OR name = :name
     LIMIT 1'
);
$check->execute([
    'slug' => $slug,
    'name' => $name,
]);

if ($check->fetch()) {
    kb_json_response([
        'success' => false,
        'message' => 'That category already exists.',
    ], 409);
}

$insert = $pdo->prepare(
    'INSERT INTO course_categories (name, slug, sort_order, is_active)
     VALUES (:name, :slug, :sort_order, :is_active)'
);
$insert->execute([
    'name' => $name,
    'slug' => $slug,
    'sort_order' => $sortOrder,
    'is_active' => 1,
]);

$id = (int) $pdo->lastInsertId();
$statement = $pdo->prepare(
    'SELECT id, name, slug, sort_order, is_active, created_at
     FROM course_categories
     WHERE id = :id
     LIMIT 1'
);
$statement->execute(['id' => $id]);

kb_json_response([
    'success' => true,
    'message' => 'Category created successfully.',
    'category' => $statement->fetch(),
], 201);
