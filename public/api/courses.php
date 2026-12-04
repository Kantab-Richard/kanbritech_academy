<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';

kb_start_session();

$currentUser = kb_require_admin_user(true);

$pdo = kb_database_connection();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = kb_request_input();
$action = strtolower((string) ($input['action'] ?? $_GET['action'] ?? ''));

if ($method === 'GET') {
    $allowedSorts = [
        'category' => 'c.category ASC, c.position ASC, c.title ASC',
        'created_desc' => 'c.created_at DESC, c.title ASC',
        'created_asc' => 'c.created_at ASC, c.title ASC',
        'updated_desc' => 'c.updated_at DESC, c.title ASC',
        'updated_asc' => 'c.updated_at ASC, c.title ASC',
        'title_asc' => 'c.title ASC',
        'position_asc' => 'c.position ASC, c.title ASC',
    ];
    $sort = strtolower((string) ($_GET['sort'] ?? 'category'));
    $orderBy = $allowedSorts[$sort] ?? $allowedSorts['category'];
    $statement = $pdo->query(
        'SELECT c.id, c.title, c.slug, c.category_id, c.icon, c.color, c.category, c.description, c.estimated_hours, c.difficulty, c.tags, c.is_featured, c.is_active, c.position, c.created_at, c.updated_at,
                cc.name AS category_name, cc.slug AS category_slug
         FROM courses c
         LEFT JOIN course_categories cc ON cc.id = c.category_id
         ORDER BY ' . $orderBy
    );

    $courses = $statement->fetchAll();
    $grouped = [];

    foreach ($courses as $course) {
        $category = $course['category'] ?: 'Courses';
        $grouped[$category][] = $course;
    }

    kb_json_response([
        'success' => true,
        'courses' => $courses,
        'groupedCourses' => $grouped,
    ]);
}

if ($method !== 'POST') {
    kb_json_response([
        'success' => false,
        'message' => 'Unsupported request method.',
    ], 405);
}

kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);
kb_require_rate_limit('admin:courses:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 120, 300, true);
kb_consume_rate_limit('admin:courses:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 120, 300);

$courseId = max(0, (int) ($input['course_id'] ?? 0));
if (in_array($action, ['create', 'update', 'delete'], true)) {
    $auditColumn = in_array($action, ['update', 'delete'], true) ? 'id' : 'slug';
    $auditValue = $auditColumn === 'id' ? $courseId : kb_slugify((string) ($input['slug'] ?? $input['title'] ?? ''));
    kb_audit_watch('database', 'courses.' . $action, 'courses/' . $auditValue, static fn (): ?array => kb_audit_row($pdo, 'courses', $auditColumn, $auditValue));
}

if ($action === 'delete') {
    if ($courseId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Course id is required for delete.',
        ], 422);
    }

    $select = $pdo->prepare('SELECT id, title FROM courses WHERE id = :id LIMIT 1');
    $select->execute(['id' => $courseId]);
    $existingCourse = $select->fetch();

    if (!is_array($existingCourse)) {
        kb_json_response([
            'success' => false,
            'message' => 'Course not found.',
        ], 404);
    }

    $delete = $pdo->prepare('DELETE FROM courses WHERE id = :id');
    $delete->execute(['id' => $courseId]);

    kb_json_response([
        'success' => true,
        'message' => 'Course deleted successfully.',
    ]);
}

$title = trim((string) ($input['title'] ?? ''));
$slug = kb_slugify((string) ($input['slug'] ?? $title));
$categoryId = max(0, (int) ($input['category_id'] ?? 0));
$icon = strtoupper(substr(trim((string) ($input['icon'] ?? 'CR')), 0, 2));
$color = trim((string) ($input['color'] ?? 'from-blue-500 to-cyan-500'));
$category = trim((string) ($input['category'] ?? 'Courses'));
$description = trim((string) ($input['description'] ?? ''));
$difficulty = trim((string) ($input['difficulty'] ?? 'Beginner'));
$estimatedHours = max(0, (int) ($input['estimated_hours'] ?? 0));
$position = max(0, (int) ($input['position'] ?? 0));
$tags = trim((string) ($input['tags'] ?? ''));
$isFeatured = isset($input['is_featured']) ? 1 : 0;
$isActive = isset($input['is_active']) ? 1 : 0;

if ($categoryId > 0) {
    $categoryStatement = $pdo->prepare(
        'SELECT id, name
         FROM course_categories
         WHERE id = :id
         LIMIT 1'
    );
    $categoryStatement->execute(['id' => $categoryId]);
    $resolvedCategory = $categoryStatement->fetch();

    if (!is_array($resolvedCategory)) {
        kb_json_response([
            'success' => false,
            'message' => 'Selected category was not found.',
        ], 422);
    }

    $category = (string) $resolvedCategory['name'];
}

if ($title === '') {
    kb_json_response([
        'success' => false,
        'message' => 'Course title is required.',
    ], 422);
}

$check = $pdo->prepare('SELECT id FROM courses WHERE slug = :slug LIMIT 1');
$check->execute(['slug' => $slug]);
$existingSlug = $check->fetch();

if ($action === 'update') {
    if ($courseId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Course id is required for update.',
        ], 422);
    }

    if ($existingSlug && (int) $existingSlug['id'] !== $courseId) {
        kb_json_response([
            'success' => false,
            'message' => 'That course slug already exists. Try another title or slug.',
        ], 409);
    }

    $update = $pdo->prepare(
        'UPDATE courses
         SET title = :title,
             slug = :slug,
             category_id = :category_id,
             icon = :icon,
             color = :color,
             category = :category,
             description = :description,
             estimated_hours = :estimated_hours,
             difficulty = :difficulty,
             tags = :tags,
             is_featured = :is_featured,
             is_active = :is_active,
             position = :position,
             updated_at = CURRENT_TIMESTAMP
         WHERE id = :id'
    );
    $update->execute([
        'id' => $courseId,
        'title' => $title,
        'slug' => $slug,
        'category_id' => $categoryId > 0 ? $categoryId : null,
        'icon' => $icon !== '' ? $icon : 'CR',
        'color' => $color !== '' ? $color : 'from-blue-500 to-cyan-500',
        'category' => $category !== '' ? $category : 'Courses',
        'description' => $description,
        'estimated_hours' => $estimatedHours,
        'difficulty' => $difficulty !== '' ? $difficulty : 'Beginner',
        'tags' => $tags,
        'is_featured' => $isFeatured,
        'is_active' => $isActive,
        'position' => $position,
    ]);

    $statement = $pdo->prepare(
        'SELECT c.id, c.title, c.slug, c.category_id, c.icon, c.color, c.category, c.description, c.estimated_hours, c.difficulty, c.tags, c.is_featured, c.is_active, c.position, c.created_at, c.updated_at,
                cc.name AS category_name, cc.slug AS category_slug
         FROM courses c
         LEFT JOIN course_categories cc ON cc.id = c.category_id
         WHERE c.id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => $courseId]);

    kb_json_response([
        'success' => true,
        'message' => 'Course updated successfully.',
        'course' => $statement->fetch(),
    ]);
}

if ($existingSlug) {
    kb_json_response([
        'success' => false,
        'message' => 'That course slug already exists. Try another title or slug.',
    ], 409);
}

$insert = $pdo->prepare(
    'INSERT INTO courses (title, slug, category_id, icon, color, category, description, estimated_hours, difficulty, tags, is_featured, is_active, position, updated_at)
     VALUES (:title, :slug, :category_id, :icon, :color, :category, :description, :estimated_hours, :difficulty, :tags, :is_featured, :is_active, :position, CURRENT_TIMESTAMP)'
);
$insert->execute([
    'title' => $title,
    'slug' => $slug,
    'category_id' => $categoryId > 0 ? $categoryId : null,
    'icon' => $icon !== '' ? $icon : 'CR',
    'color' => $color !== '' ? $color : 'from-blue-500 to-cyan-500',
    'category' => $category !== '' ? $category : 'Courses',
    'description' => $description,
    'estimated_hours' => $estimatedHours,
    'difficulty' => $difficulty !== '' ? $difficulty : 'Beginner',
    'tags' => $tags,
    'is_featured' => $isFeatured,
    'is_active' => $isActive,
    'position' => $position,
]);

$id = (int) $pdo->lastInsertId();
$statement = $pdo->prepare(
    'SELECT c.id, c.title, c.slug, c.category_id, c.icon, c.color, c.category, c.description, c.estimated_hours, c.difficulty, c.tags, c.is_featured, c.is_active, c.position, c.created_at, c.updated_at,
            cc.name AS category_name, cc.slug AS category_slug
     FROM courses c
     LEFT JOIN course_categories cc ON cc.id = c.category_id
     WHERE c.id = :id
     LIMIT 1'
);
$statement->execute(['id' => $id]);

kb_json_response([
    'success' => true,
    'message' => 'Course created successfully.',
    'course' => $statement->fetch(),
], 201);
