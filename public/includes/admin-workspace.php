<?php
declare(strict_types=1);
require_once __DIR__ . '/app.php';
$adminUser = kb_require_admin_user(false);
$adminView = $adminView ?? 'courses';
$adminTitles = ['courses' => 'Courses', 'lessons' => 'Coding Lessons', 'school' => 'School Syllabuses', 'education' => 'School & Exams', 'library' => 'Learning Library', 'homepage' => 'Home Banner', 'footer' => 'Footer Links', 'users' => 'People', 'enrollments' => 'Enrollments', 'activity' => 'Activity Log', 'backups' => 'Backups', 'account' => 'Account'];
$adminConfig = ['view' => $adminView, 'user' => $adminUser, 'csrf' => kb_csrf_token(), 'contentApi' => '/api/file-courses.php', 'usersApi' => '/api/users.php', 'libraryApi' => '/api/library.php', 'feedbackApi' => '/api/library-feedback.php', 'footerApi' => '/api/footer-links.php'];
require dirname(__DIR__) . '/Views/admin-workspace.php';
