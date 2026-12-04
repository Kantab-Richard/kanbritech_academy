<?php
declare(strict_types=1);

require dirname(__DIR__) . '/includes/app.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    $pdo = null;
    $courseSlug = strtolower(trim((string) ($_GET['course'] ?? '')));
    $topicSlug = strtolower(trim((string) ($_GET['topic'] ?? '')));

    if ($courseSlug === '' || $topicSlug === '') {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Course and topic are required.',
        ]);
        exit;
    }

    $course = kb_course_find_by_slug($pdo, $courseSlug);

    if (!is_array($course)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Course not found.',
        ]);
        exit;
    }

    header('Cache-Control: private, no-store');
    if (!kb_course_access_allowed($course)) kb_json_response(['success' => false, 'message' => 'This paid course requires an active enrollment. Please contact the academy.'], 403);
    $courseSections = (($course['content_source'] ?? '') === 'file')
        ? kb_file_course_outline_payload($course)
        : kb_course_outline_payload($pdo ?? kb_database_connection(), (int) $course['id']);
    $activeTopic = kb_course_find_topic_by_slug($courseSections, $topicSlug);

    if (!is_array($activeTopic)) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Topic not found.',
        ]);
        exit;
    }

    $activeSection = kb_course_section_for_topic($courseSections, (int) $activeTopic['id']);
    $adjacentTopics = kb_course_adjacent_topics($courseSections, (int) $activeTopic['id']);
    $previousTopic = $adjacentTopics['previous'] ?? null;
    $nextTopic = $adjacentTopics['next'] ?? null;

    ob_start();
    require dirname(__DIR__) . '/Views/components/course-lesson.php';
    $lessonHtml = (string) ob_get_clean();

    echo json_encode([
        'success' => true,
        'data' => [
            'course' => [
                'slug' => (string) $course['slug'],
                'title' => (string) $course['title'],
            ],
            'topic' => [
                'slug' => (string) $activeTopic['slug'],
                'title' => (string) $activeTopic['title'],
            ],
            'section' => [
                'title' => (string) ($activeSection['title'] ?? ''),
            ],
            'lesson_html' => $lessonHtml,
            'seo' => kb_lesson_seo($course, $courseSections, $activeTopic),
        ],
    ], JSON_UNESCAPED_SLASHES);
} catch (Throwable $exception) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Unable to load topic content right now.',
    ]);
}
