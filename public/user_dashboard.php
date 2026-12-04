<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

kb_start_session();
header('Cache-Control: private, no-store');

$currentUser = kb_current_user();
if (!is_array($currentUser)) {
    header('Location: ' . kb_app_url('/login.php'), true, 302);
    exit;
}

$appName = kb_app_env('APP_NAME', 'Kanbritech Learn');
$appUrl = rtrim((string) kb_app_env('APP_URL', 'http://127.0.0.1:8002'), '/');
$activeCourse = $_GET['course'] ?? 'html';
$requestedSection = strtolower(trim((string) ($_GET['section'] ?? 'dashboard')));

$dashboardSections = [
    'dashboard' => [
        'label' => 'Dashboard',
        'title' => 'Welcome back',
        'summary' => 'Your enrolled paid courses and recent learning progress.',
    ],
    'my-learning' => [
        'label' => 'My Learning',
        'title' => 'My Learning',
        'summary' => 'Continue your enrolled paid courses.',
    ],
    'progress' => [
        'label' => 'Progress',
        'title' => 'Progress Tracking',
        'summary' => 'Lesson completion across your enrolled paid courses.',
    ],
    'certificates' => [
        'label' => 'Certificates',
        'title' => 'Certificates',
        'summary' => 'Your earned certificates and certificate progress will appear here once the user flow is connected.',
    ],
    'bookmarks' => [
        'label' => 'Bookmarks',
        'title' => 'Bookmarks',
        'summary' => 'Saved lessons, reference pages, and quick returns will live here soon.',
    ],
    'profile' => [
        'label' => 'Profile',
        'title' => 'Profile',
        'summary' => 'This area will later connect to personal settings, account details, and saved preferences.',
    ],
    'settings' => [
        'label' => 'Settings',
        'title' => 'Settings',
        'summary' => 'Theme, notification, and learning preferences can be added here when the user flow expands.',
    ],
];

if (!isset($dashboardSections[$requestedSection])) {
    $requestedSection = 'dashboard';
}

$activeDashboardSection = $requestedSection;
$activeSectionMeta = $dashboardSections[$activeDashboardSection];
$pageTitle = $activeSectionMeta['label'] . ' Dashboard';
$userName = trim((string) ($currentUser['name'] ?? 'Learner'));
$firstName = $userName !== '' ? preg_split('/\s+/', $userName)[0] : 'Learner';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($appName . ' | ' . $pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(kb_brand_icon_url(), ENT_QUOTES, 'UTF-8'); ?>">
    <script>
        (function () {
            var savedTheme = localStorage.getItem('kb-theme');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <link rel="stylesheet" href="assets/css/tailwind.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/user-dashboard.css">
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-white">
    <?php require __DIR__ . '/Views/components/navbar.php'; ?>

    <main class="kb-user-dashboard-page">
        <div class="kb-user-dashboard-overlay" data-user-dashboard-overlay data-open="false"></div>

        <div class="kb-user-dashboard-shell">
            <div class="kb-user-dashboard-sidebar" data-user-dashboard-sidebar data-open="false">
                <?php require __DIR__ . '/Views/components/user_sidebar.php'; ?>
            </div>

            <section class="kb-user-dashboard-main">
                <div class="kb-user-dashboard-mobilebar">
                    <button type="button" class="kb-user-dashboard-mobilebar-button" data-user-sidebar-open aria-label="Open dashboard sidebar" aria-expanded="false">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <div class="kb-user-dashboard-mobilebar-copy">
                        <strong><?= htmlspecialchars($activeSectionMeta['label'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <span>Open dashboard sections</span>
                    </div>
                </div>

                <div class="kb-user-dashboard-panel">
                    <div class="kb-user-dashboard-hero">
                        <div class="kb-user-dashboard-hero-copy">
                            <h1><?= htmlspecialchars($activeSectionMeta['title'] . ', ' . $firstName, ENT_QUOTES, 'UTF-8'); ?></h1>
                            <p><?= htmlspecialchars($activeSectionMeta['summary'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="kb-user-dashboard-badge">My Learning</div>
                    </div>

                    <div class="kb-user-dashboard-grid">
                        <?php require __DIR__ . '/Views/components/paid-learning-dashboard.php'; ?>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="assets/js/navigation.js"></script>
    <script src="assets/js/user-dashboard.js"></script>
</body>
</html>
