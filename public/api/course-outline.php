<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';

kb_start_session();

$currentUser = kb_require_admin_user(true);

$pdo = kb_database_connection();
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$input = kb_request_input();

if (!function_exists('kb_outline_course')) {
    function kb_outline_course(PDO $pdo, int $courseId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, title, slug, category, icon, color, description, difficulty, is_active
             FROM courses
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $courseId]);
        $course = $statement->fetch();

        return is_array($course) ? $course : null;
    }
}

if (!function_exists('kb_outline_build_topic_tree')) {
    function kb_outline_build_topic_tree(array $topics, ?int $parentId = null): array
    {
        $branch = [];

        foreach ($topics as $topic) {
            $topicParentId = isset($topic['parent_id']) ? (int) $topic['parent_id'] : null;
            $normalizedParentId = $topicParentId > 0 ? $topicParentId : null;

            if ($normalizedParentId !== $parentId) {
                continue;
            }

            $topic['children'] = kb_outline_build_topic_tree($topics, (int) $topic['id']);
            $branch[] = $topic;
        }

        return $branch;
    }
}

if (!function_exists('kb_outline_payload')) {
    function kb_outline_payload(PDO $pdo, int $courseId): array
    {
        $course = kb_outline_course($pdo, $courseId);

        if ($course === null) {
            kb_json_response([
                'success' => false,
                'message' => 'Course not found.',
            ], 404);
        }

        $sectionsStatement = $pdo->prepare(
            'SELECT id, course_id, title, slug, description, position, is_active, created_at, updated_at
             FROM course_sections
             WHERE course_id = :course_id
             ORDER BY position ASC, title ASC'
        );
        $sectionsStatement->execute(['course_id' => $courseId]);
        $sections = $sectionsStatement->fetchAll();

        $topicsStatement = $pdo->prepare(
            'SELECT id, course_id, section_id, parent_id, title, slug, summary, content, html_code, css_code, js_code, preview_document, position, depth, is_active, created_at, updated_at
             FROM course_topics
             WHERE course_id = :course_id
             ORDER BY section_id ASC, parent_id ASC, position ASC, title ASC'
        );
        $topicsStatement->execute(['course_id' => $courseId]);
        $topics = $topicsStatement->fetchAll();

        $topicsBySection = [];
        foreach ($topics as $topic) {
            $sectionId = (int) $topic['section_id'];
            $topicsBySection[$sectionId][] = $topic;
        }

        $outline = [];
        foreach ($sections as $section) {
            $sectionId = (int) $section['id'];
            $sectionTopics = $topicsBySection[$sectionId] ?? [];
            $section['topics'] = kb_outline_build_topic_tree($sectionTopics);
            $outline[] = $section;
        }

        return [
            'course' => $course,
            'sections' => $outline,
        ];
    }
}

if (!function_exists('kb_outline_delete_topic_branch')) {
    function kb_outline_delete_topic_branch(PDO $pdo, int $topicId): void
    {
        $childrenStatement = $pdo->prepare(
            'SELECT id
             FROM course_topics
             WHERE parent_id = :parent_id'
        );
        $childrenStatement->execute(['parent_id' => $topicId]);
        $children = $childrenStatement->fetchAll();

        foreach ($children as $child) {
            kb_outline_delete_topic_branch($pdo, (int) $child['id']);
        }

        $delete = $pdo->prepare('DELETE FROM course_topics WHERE id = :id');
        $delete->execute(['id' => $topicId]);
    }
}

if (!function_exists('kb_outline_topic')) {
    function kb_outline_topic(PDO $pdo, int $courseId, int $topicId): ?array
    {
        $statement = $pdo->prepare(
            'SELECT id, course_id, section_id, parent_id, title, slug, summary, content, html_code, css_code, js_code, preview_document, position, depth, is_active, created_at, updated_at
             FROM course_topics
             WHERE id = :id AND course_id = :course_id
             LIMIT 1'
        );
        $statement->execute([
            'id' => $topicId,
            'course_id' => $courseId,
        ]);

        $topic = $statement->fetch();

        return is_array($topic) ? $topic : null;
    }
}

$courseId = max(0, (int) ($_GET['course_id'] ?? $input['course_id'] ?? 0));

if ($method === 'GET') {
    $topicId = max(0, (int) ($_GET['topic_id'] ?? 0));

    if ($courseId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Course id is required.',
        ], 422);
    }

    if ($topicId > 0) {
        $course = kb_outline_course($pdo, $courseId);
        $topic = kb_outline_topic($pdo, $courseId, $topicId);

        if ($course === null || $topic === null) {
            kb_json_response([
                'success' => false,
                'message' => 'Topic not found.',
            ], 404);
        }

        kb_json_response([
            'success' => true,
            'data' => [
                'course' => $course,
                'topic' => $topic,
            ],
        ]);
    }

    kb_json_response([
        'success' => true,
        'data' => kb_outline_payload($pdo, $courseId),
    ]);
}

if ($method !== 'POST') {
    kb_json_response([
        'success' => false,
        'message' => 'Unsupported request method.',
    ], 405);
}

kb_require_csrf(isset($input['_csrf']) ? (string) $input['_csrf'] : null, true);
kb_require_rate_limit('admin:outline:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 180, 300, true);
kb_consume_rate_limit('admin:outline:' . (int) $currentUser['id'] . ':' . kb_client_ip(), 180, 300);

if ($courseId <= 0) {
    kb_json_response([
        'success' => false,
        'message' => 'Course id is required.',
    ], 422);
}

if (kb_outline_course($pdo, $courseId) === null) {
    kb_json_response([
        'success' => false,
        'message' => 'Course not found.',
    ], 404);
}

$action = strtolower((string) ($input['action'] ?? ''));
if (in_array($action, ['save_topic_editor', 'create_section', 'update_section', 'delete_section', 'create_topic', 'update_topic', 'delete_topic'], true)) {
    kb_audit_watch('database', 'course_outline.' . $action, 'courses/' . $courseId, static fn (): array => kb_audit_outline_snapshot($pdo, $courseId));
}

if ($action === 'save_topic_editor') {
    $topicId = max(0, (int) ($input['topic_id'] ?? 0));
    $htmlCode = (string) ($input['html_code'] ?? '');
    $cssCode = (string) ($input['css_code'] ?? '');
    $jsCode = (string) ($input['js_code'] ?? '');
    $previewDocument = (string) ($input['preview_document'] ?? '');

    if ($topicId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic id is required.',
        ], 422);
    }

    $existingTopic = kb_outline_topic($pdo, $courseId, $topicId);

    if ($existingTopic === null) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic not found.',
        ], 404);
    }

    $update = $pdo->prepare(
        'UPDATE course_topics
         SET html_code = :html_code,
             css_code = :css_code,
             js_code = :js_code,
             preview_document = :preview_document,
             updated_at = CURRENT_TIMESTAMP
         WHERE id = :id AND course_id = :course_id'
    );
    $update->execute([
        'id' => $topicId,
        'course_id' => $courseId,
        'html_code' => $htmlCode,
        'css_code' => $cssCode,
        'js_code' => $jsCode,
        'preview_document' => $previewDocument,
    ]);

    kb_json_response([
        'success' => true,
        'message' => 'Topic code saved successfully.',
        'data' => [
            'course' => kb_outline_course($pdo, $courseId),
            'topic' => kb_outline_topic($pdo, $courseId, $topicId),
        ],
    ]);
}

if ($action === 'clean_topic_editor_code') {
    $topicId = max(0, (int) ($input['topic_id'] ?? 0));
    $htmlCode = (string) ($input['html_code'] ?? '');
    $cssCode = (string) ($input['css_code'] ?? '');
    $jsCode = (string) ($input['js_code'] ?? '');

    if ($topicId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic id is required.',
        ], 422);
    }

    $existingTopic = kb_outline_topic($pdo, $courseId, $topicId);

    if ($existingTopic === null) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic not found.',
        ], 404);
    }

    $cleaned = kb_clean_editor_code($htmlCode, $cssCode, $jsCode);

    kb_json_response([
        'success' => true,
        'message' => $cleaned['message'] ?? 'Code cleaned successfully.',
        'data' => [
            'html_code' => (string) ($cleaned['html'] ?? $htmlCode),
            'css_code' => (string) ($cleaned['css'] ?? $cssCode),
            'js_code' => (string) ($cleaned['js'] ?? $jsCode),
            'source' => (string) ($cleaned['source'] ?? 'local'),
            'warning' => isset($cleaned['warning']) ? (string) $cleaned['warning'] : null,
        ],
    ]);
}

if ($action === 'create_section') {
    $title = trim((string) ($input['title'] ?? ''));
    $slug = kb_slugify((string) ($input['slug'] ?? $title));
    $description = trim((string) ($input['description'] ?? ''));
    $position = max(0, (int) ($input['position'] ?? 0));
    $isActive = isset($input['is_active']) ? 1 : 0;

    if ($title === '') {
        kb_json_response([
            'success' => false,
            'message' => 'Header title is required.',
        ], 422);
    }

    $insert = $pdo->prepare(
        'INSERT INTO course_sections (course_id, title, slug, description, position, is_active)
         VALUES (:course_id, :title, :slug, :description, :position, :is_active)'
    );
    $insert->execute([
        'course_id' => $courseId,
        'title' => $title,
        'slug' => $slug,
        'description' => $description,
        'position' => $position,
        'is_active' => $isActive,
    ]);

    kb_json_response([
        'success' => true,
        'message' => 'Header created successfully.',
        'data' => kb_outline_payload($pdo, $courseId),
    ], 201);
}

if ($action === 'update_section') {
    $sectionId = max(0, (int) ($input['section_id'] ?? 0));
    $title = trim((string) ($input['title'] ?? ''));
    $slug = kb_slugify((string) ($input['slug'] ?? $title));
    $description = trim((string) ($input['description'] ?? ''));
    $position = max(0, (int) ($input['position'] ?? 0));
    $isActive = isset($input['is_active']) ? 1 : 0;

    if ($sectionId <= 0 || $title === '') {
        kb_json_response([
            'success' => false,
            'message' => 'Header id and title are required.',
        ], 422);
    }

    $update = $pdo->prepare(
        'UPDATE course_sections
         SET title = :title,
             slug = :slug,
             description = :description,
             position = :position,
             is_active = :is_active,
             updated_at = CURRENT_TIMESTAMP
         WHERE id = :id AND course_id = :course_id'
    );
    $update->execute([
        'id' => $sectionId,
        'course_id' => $courseId,
        'title' => $title,
        'slug' => $slug,
        'description' => $description,
        'position' => $position,
        'is_active' => $isActive,
    ]);

    kb_json_response([
        'success' => true,
        'message' => 'Header updated successfully.',
        'data' => kb_outline_payload($pdo, $courseId),
    ]);
}

if ($action === 'delete_section') {
    $sectionId = max(0, (int) ($input['section_id'] ?? 0));

    if ($sectionId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Header id is required.',
        ], 422);
    }

    $deleteTopics = $pdo->prepare(
        'DELETE FROM course_topics
         WHERE course_id = :course_id AND section_id = :section_id'
    );
    $deleteTopics->execute([
        'course_id' => $courseId,
        'section_id' => $sectionId,
    ]);

    $deleteSection = $pdo->prepare(
        'DELETE FROM course_sections
         WHERE id = :id AND course_id = :course_id'
    );
    $deleteSection->execute([
        'id' => $sectionId,
        'course_id' => $courseId,
    ]);

    kb_json_response([
        'success' => true,
        'message' => 'Header deleted successfully.',
        'data' => kb_outline_payload($pdo, $courseId),
    ]);
}

if ($action === 'create_topic' || $action === 'update_topic') {
    $topicId = max(0, (int) ($input['topic_id'] ?? 0));
    $sectionId = max(0, (int) ($input['section_id'] ?? 0));
    $parentId = max(0, (int) ($input['parent_id'] ?? 0));
    $title = trim((string) ($input['title'] ?? ''));
    $slug = kb_slugify((string) ($input['slug'] ?? $title));
    $summary = trim((string) ($input['summary'] ?? ''));
    $content = trim((string) ($input['content'] ?? ''));
    $position = max(0, (int) ($input['position'] ?? 0));
    $isActive = isset($input['is_active']) ? 1 : 0;

    if ($sectionId <= 0 || $title === '') {
        kb_json_response([
            'success' => false,
            'message' => 'Topic title and header are required.',
        ], 422);
    }

    if ($action === 'update_topic' && $topicId > 0 && $parentId === $topicId) {
        kb_json_response([
            'success' => false,
            'message' => 'A topic cannot be its own parent.',
        ], 422);
    }

    $sectionStatement = $pdo->prepare(
        'SELECT id
         FROM course_sections
         WHERE id = :id AND course_id = :course_id
         LIMIT 1'
    );
    $sectionStatement->execute([
        'id' => $sectionId,
        'course_id' => $courseId,
    ]);

    if (!$sectionStatement->fetch()) {
        kb_json_response([
            'success' => false,
            'message' => 'Selected header was not found.',
        ], 422);
    }

    $depth = 0;
    if ($parentId > 0) {
        $parentStatement = $pdo->prepare(
            'SELECT id, depth
             FROM course_topics
             WHERE id = :id AND course_id = :course_id
             LIMIT 1'
        );
        $parentStatement->execute([
            'id' => $parentId,
            'course_id' => $courseId,
        ]);
        $parent = $parentStatement->fetch();

        if (!is_array($parent)) {
            kb_json_response([
                'success' => false,
                'message' => 'Parent topic was not found.',
            ], 422);
        }

        $depth = ((int) ($parent['depth'] ?? 0)) + 1;
    }

    if ($action === 'create_topic') {
        $insert = $pdo->prepare(
            'INSERT INTO course_topics (course_id, section_id, parent_id, title, slug, summary, content, position, depth, is_active)
             VALUES (:course_id, :section_id, :parent_id, :title, :slug, :summary, :content, :position, :depth, :is_active)'
        );
        $insert->execute([
            'course_id' => $courseId,
            'section_id' => $sectionId,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'title' => $title,
            'slug' => $slug,
            'summary' => $summary,
            'content' => $content,
            'position' => $position,
            'depth' => $depth,
            'is_active' => $isActive,
        ]);

        kb_json_response([
            'success' => true,
            'message' => 'Topic created successfully.',
            'data' => kb_outline_payload($pdo, $courseId),
        ], 201);
    }

    if ($topicId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic id is required.',
        ], 422);
    }

    $update = $pdo->prepare(
        'UPDATE course_topics
         SET section_id = :section_id,
             parent_id = :parent_id,
             title = :title,
             slug = :slug,
             summary = :summary,
             content = :content,
             position = :position,
             depth = :depth,
             is_active = :is_active,
             updated_at = CURRENT_TIMESTAMP
         WHERE id = :id AND course_id = :course_id'
    );
    $update->execute([
        'id' => $topicId,
        'course_id' => $courseId,
        'section_id' => $sectionId,
        'parent_id' => $parentId > 0 ? $parentId : null,
        'title' => $title,
        'slug' => $slug,
        'summary' => $summary,
        'content' => $content,
        'position' => $position,
        'depth' => $depth,
        'is_active' => $isActive,
    ]);

    kb_json_response([
        'success' => true,
        'message' => 'Topic updated successfully.',
        'data' => kb_outline_payload($pdo, $courseId),
    ]);
}

if ($action === 'delete_topic') {
    $topicId = max(0, (int) ($input['topic_id'] ?? 0));

    if ($topicId <= 0) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic id is required.',
        ], 422);
    }

    $statement = $pdo->prepare(
        'SELECT id
         FROM course_topics
         WHERE id = :id AND course_id = :course_id
         LIMIT 1'
    );
    $statement->execute([
        'id' => $topicId,
        'course_id' => $courseId,
    ]);

    if (!$statement->fetch()) {
        kb_json_response([
            'success' => false,
            'message' => 'Topic not found.',
        ], 404);
    }

    kb_outline_delete_topic_branch($pdo, $topicId);

    kb_json_response([
        'success' => true,
        'message' => 'Topic deleted successfully.',
        'data' => kb_outline_payload($pdo, $courseId),
    ]);
}

kb_json_response([
    'success' => false,
    'message' => 'Unsupported outline action.',
], 422);
