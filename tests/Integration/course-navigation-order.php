<?php
declare(strict_types=1);
require dirname(__DIR__, 2) . '/public/includes/app.php';
function kb_courses_nav_items(): array
{
    return $GLOBALS['navigation_test_courses'];
}
$GLOBALS['navigation_test_courses'] = [];
foreach (['Backend' => ['php', 'python', 'node'], 'Database' => ['mysql'], 'Frontend' => ['html', 'css', 'javascript', 'react'], 'Specialization' => ['ai', 'devops'], 'Extra' => ['extra'], 'Other' => ['other']] as $category => $slugs) {
    foreach ($slugs as $slug) $GLOBALS['navigation_test_courses'][] = ['slug' => $slug, 'title' => strtoupper($slug), 'category_name' => $category, 'color' => '', 'icon' => 'HT'];
}
ob_start();
require dirname(__DIR__, 2) . '/public/Views/components/courses-navbar.php';
$html = ob_get_clean();
if (array_keys($groupedCourses) !== ['Frontend', 'Backend', 'Database', 'Specialization', 'Extra', 'Other']) throw new RuntimeException('Unexpected category order.');
preg_match_all('/data-course-pill="([^"]+)"/', $html, $matches);
if ($matches[1] !== ['html', 'css', 'javascript', 'react', 'php', 'python', 'node', 'mysql', 'ai', 'devops', 'extra', 'other']) throw new RuntimeException('Courses were reordered inside their groups or lost.');
echo "PASS: Frontend, Backend, Database, Specialization; course order and additional categories preserved.\n";
