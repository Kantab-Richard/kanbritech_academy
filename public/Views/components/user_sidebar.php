<?php
declare(strict_types=1);

$activeDashboardSection = isset($activeDashboardSection) ? (string) $activeDashboardSection : 'dashboard';
$dashboardSections = $dashboardSections ?? [
    'dashboard' => ['label' => 'Dashboard'],
    'my-learning' => ['label' => 'My Learning'],
    'progress' => ['label' => 'Progress'],
    'certificates' => ['label' => 'Certificates'],
    'bookmarks' => ['label' => 'Bookmarks'],
    'profile' => ['label' => 'Profile'],
    'settings' => ['label' => 'Settings'],
];
$sidebarIcons = [
    'dashboard' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.75 4.75h6.5v6.5h-6.5zm8.75 0h5.75v9h-5.75zm-8.75 8.75h6.5v5.75h-6.5zm8.75 2.25h5.75v3.5h-5.75z"/></svg>',
    'my-learning' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5.5 6.25A2.25 2.25 0 0 1 7.75 4h8.5a2.25 2.25 0 0 1 2.25 2.25v11.5a.25.25 0 0 1-.4.2l-5.6-4.2a.85.85 0 0 0-1 0l-5.6 4.2a.25.25 0 0 1-.4-.2z"/></svg>',
    'progress' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.75 18.5h14.5M6.5 15l3.4-3.4 2.35 2.35 5-5"/></svg>',
    'certificates' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8.5 4.75h7a2.75 2.75 0 0 1 2.75 2.75v4.9A2.75 2.75 0 0 1 15.5 15.15h-7A2.75 2.75 0 0 1 5.75 12.4V7.5A2.75 2.75 0 0 1 8.5 4.75Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m9.25 15.15-.5 4.1L12 17.6l3.25 1.65-.5-4.1"/></svg>',
    'bookmarks' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.75 4.5h8.5A1.75 1.75 0 0 1 18 6.25v13l-6-3.6-6 3.6v-13A1.75 1.75 0 0 1 7.75 4.5Z"/></svg>',
    'profile' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.75A3.75 3.75 0 1 1 8.25 7.75a3.75 3.75 0 0 1 7.5 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M4.75 19.25a7.25 7.25 0 0 1 14.5 0"/></svg>',
    'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m19 12 .95-1.65-1.9-3.3-1.9.2a6.95 6.95 0 0 0-1.45-.85L13.9 4h-3.8l-.8 2.4c-.5.18-.98.47-1.45.85l-1.9-.2-.95 1.65-.95 1.65 1.1 1.55a7.6 7.6 0 0 0 0 1.7l-1.1 1.55.95 1.65.95 1.65 1.9-.2c.47.38.95.67 1.45.85l.8 2.4h3.8l.8-2.4c.5-.18.98-.47 1.45-.85l1.9.2.95-1.65L19 12Z"/></svg>',
    'logout' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6.75V5.5A1.75 1.75 0 0 1 11.75 3.75h6.5A1.75 1.75 0 0 1 20 5.5v13a1.75 1.75 0 0 1-1.75 1.75h-6.5A1.75 1.75 0 0 1 10 18.5v-1.25"/><path stroke-linecap="round" stroke-linejoin="round" d="m13.5 8.75 3.75 3.25-3.75 3.25M17 12H4.75"/></svg>',
];
?>
<aside class="kb-user-sidebar" data-user-sidebar>
    <div class="kb-user-sidebar-inner">
        <div class="kb-user-sidebar-head">
            <div>
                <p class="kb-user-sidebar-kicker">User Dashboard</p>
                <h2 class="kb-user-sidebar-title">Learning Space</h2>
            </div>
            <button type="button" class="kb-user-sidebar-close" data-user-sidebar-close aria-label="Close sidebar">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>

        <nav class="kb-user-sidebar-nav" aria-label="User dashboard navigation">
            <?php foreach ($dashboardSections as $sectionKey => $sectionMeta): ?>
                <?php $isActive = $sectionKey === $activeDashboardSection; ?>
                <a
                    href="<?= htmlspecialchars(kb_app_url('/user_dashboard.php?section=' . urlencode($sectionKey)), ENT_QUOTES, 'UTF-8'); ?>"
                    class="kb-user-sidebar-link<?= $isActive ? ' is-active' : ''; ?>"
                    <?= $isActive ? ' aria-current="page"' : ''; ?>
                >
                    <span class="kb-user-sidebar-link-icon" aria-hidden="true"><?= $sidebarIcons[$sectionKey] ?? $sidebarIcons['dashboard']; ?></span>
                    <span><?= htmlspecialchars((string) ($sectionMeta['label'] ?? ucfirst(str_replace('-', ' ', $sectionKey))), ENT_QUOTES, 'UTF-8'); ?></span>
                </a>
            <?php endforeach; ?>

            <a href="<?= htmlspecialchars(kb_logout_url(), ENT_QUOTES, 'UTF-8'); ?>" class="kb-user-sidebar-link is-logout">
                <span class="kb-user-sidebar-link-icon" aria-hidden="true"><?= $sidebarIcons['logout']; ?></span>
                <span>Logout</span>
            </a>
        </nav>
    </div>
</aside>
