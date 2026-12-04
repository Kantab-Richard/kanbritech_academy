<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/app.php';

$appName = $appName ?? kb_app_env('APP_NAME', 'Kanbritech Learn');
$appUrl = kb_app_url();
$logoPath = $logoPath ?? kb_brand_icon_url();
$currentUser = kb_current_user();
$dashboardUrl = $appUrl . '/login';
$userInitials = 'KA';

if (is_array($currentUser)) {
    $dashboardUrl = ($currentUser['role'] ?? '') === 'admin'
        ? $appUrl . '/admin/'
        : $appUrl . '/user_dashboard';
}

if (is_array($currentUser)) {
    $parts = preg_split('/\s+/', trim((string) $currentUser['name'])) ?: [];
    $initials = '';

    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }

    if ($initials !== '') {
        $userInitials = $initials;
    }
}

$sectionUrls = ['Coding' => '/coding', 'School Syllabuses' => '/tutorials', 'Past Questions' => '/past-questions', 'Tuition' => '/tuition', 'Ebook' => '/documents'];
$navPath = rtrim(kb_clean_page_url((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/')), '/');
$activeNavSection = match ($navPath) {
    '/coding', '/course' => 'Coding',
    '/tutorials' => 'School Syllabuses',
    '/past-questions' => 'Past Questions',
    '/tuition', '/user_dashboard' => 'Tuition',
    '/documents', '/presentations', '/ebooks', '/audiobooks', '/resource' => 'Ebook',
    default => null,
};
$megaMenus = [
    'Coding' => [
        ['title' => 'All coding courses', 'description' => 'HTML, CSS, JavaScript, Python and more.', 'url' => '/coding'],
        ['title' => 'HTML', 'description' => 'Lessons, examples and coding practice.', 'url' => '/course?course=html'],
    ],
    'School Syllabuses' => [
        ['title' => 'Basic School Syllabuses', 'description' => 'Basic 1 to Basic 6 subjects and topics.', 'url' => '/tutorials'],
        ['title' => 'Junior High School Syllabuses', 'description' => 'Basic 7 to Basic 9 subjects and topics.', 'url' => '/tutorials?class=basic-7'],
        ['title' => 'Senior High School Syllabuses', 'description' => 'SHS 1 to SHS 3 subjects and topics.', 'url' => '/tutorials?class=shs-1'],
    ],
    'Past Questions' => [
        ['title' => 'BECE', 'description' => 'Browse subjects and available papers.', 'url' => '/past-questions?exam=bece'],
        ['title' => 'WASSCE / WAEC', 'description' => 'Questions, worked solutions and practice.', 'url' => '/past-questions?exam=waec'],
    ],
    'Tuition' => [
        ['title' => 'Paid courses', 'description' => 'Enrolled courses and guided learning.', 'url' => '/tuition'],
        ['title' => 'My learning', 'description' => 'Your enrolled courses and progress.', 'url' => '/user_dashboard'],
    ],
    'Ebook' => [
        ['title' => 'Documents', 'description' => 'Study notes, guides and downloadable documents.', 'url' => '/documents'],
        ['title' => 'Presentations', 'description' => 'Slide decks and classroom presentations.', 'url' => '/presentations'],
        ['title' => 'Ebooks', 'description' => 'Browse digital books for learning and revision.', 'url' => '/ebooks'],
        ['title' => 'Audiobooks', 'description' => 'Listen to learning materials and narrated books.', 'url' => '/audiobooks'],
    ],
];
?>
<header class="sticky top-0 z-50 border-b border-slate-200/80 bg-white/95 shadow-[0_10px_30px_rgba(15,23,42,0.06)] backdrop-blur supports-[backdrop-filter]:bg-white/80 dark:border-slate-800 dark:bg-slate-950/95 dark:shadow-[0_10px_30px_rgba(2,6,23,0.5)] dark:supports-[backdrop-filter]:bg-slate-950/85" data-main-navbar>
    <div class="mx-auto flex w-full max-w-none items-center gap-3 px-2.5 py-2 sm:px-3 lg:px-3.5">
        <a href="<?= htmlspecialchars($appUrl . '/', ENT_QUOTES, 'UTF-8'); ?>" class="flex min-w-0 items-center gap-2.5">
            <img src="<?= htmlspecialchars($logoPath, ENT_QUOTES, 'UTF-8'); ?>" alt="Kanbritech Learn logo" class="h-10 w-10 rounded-2xl border border-emerald-100 bg-white object-cover shadow-sm">
            <div class="hidden min-w-0 sm:block">
                <div class="truncate text-[1.05rem] font-extrabold tracking-tight text-slate-900 dark:text-white"><?= htmlspecialchars($appName, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="truncate text-xs font-medium uppercase tracking-[0.24em] text-slate-400 dark:text-slate-500">Learn, practice, publish</div>
            </div>
        </a>

        <nav class="hidden items-center gap-1 lg:flex">
            <?php foreach ($megaMenus as $label => $items): ?>
                <div class="group relative" data-dropdown>
                    <button type="button" class="inline-flex items-center gap-2 rounded-full px-3.5 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 hover:text-slate-950 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-white" data-dropdown-trigger data-nav-section="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>"<?= $activeNavSection === $label ? ' aria-current="true"' : ''; ?> aria-expanded="false">
                        <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                        <svg class="h-4 w-4 transition duration-200 group-data-[open=true]:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 9l6 6 6-6" />
                        </svg>
                    </button>
                    <div class="invisible absolute left-0 top-full z-40 mt-3 w-[540px] translate-y-2 rounded-3xl border border-slate-200 bg-white p-4 opacity-0 shadow-[0_24px_60px_rgba(15,23,42,0.16)] transition duration-200 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-data-[open=true]:visible group-data-[open=true]:translate-y-0 group-data-[open=true]:opacity-100 dark:border-slate-800 dark:bg-slate-900 dark:shadow-[0_24px_60px_rgba(2,6,23,0.55)]<?= $label === 'Ebook' ? ' ebook-nav-menu' : ''; ?>" data-dropdown-menu>
                        <div class="grid grid-cols-2 gap-3">
                            <?php foreach ($items as $item): ?>
                                <a href="<?= htmlspecialchars(kb_app_url($item['url']), ENT_QUOTES, 'UTF-8'); ?>" class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 transition hover:-translate-y-0.5 hover:border-blue-300 hover:bg-blue-50 dark:border-slate-800 dark:bg-slate-800/80 dark:hover:border-blue-500 dark:hover:bg-slate-800">
                                    <div class="text-sm font-bold text-slate-900 dark:text-white"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                                    <div class="mt-1 text-sm leading-6 text-slate-500 dark:text-slate-300"><?= htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8'); ?></div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="ml-auto hidden min-w-[240px] flex-1 items-center justify-end lg:flex" data-desktop-nav-search>
            <label class="relative w-full max-w-xs" data-navbar-search>
                <span class="sr-only">Search tutorials</span>
                <input type="search" placeholder="Search tutorials, references, tracks..." class="h-11 w-full rounded-full border border-slate-300 bg-white pl-5 pr-12 text-sm text-slate-800 outline-none ring-0 transition placeholder:text-slate-400 focus:border-blue-500 focus:shadow-[0_0_0_4px_rgba(59,130,246,0.12)] dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:placeholder:text-slate-500">
                <span class="pointer-events-none absolute inset-y-0 right-4 inline-flex items-center text-slate-500 dark:text-slate-400">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                    </svg>
                </span>
            </label>
        </div>

        <div class="hidden items-center gap-2 lg:flex">
            <button type="button" class="relative inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:border-blue-300 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-blue-500 dark:hover:text-white" aria-label="Notifications">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.082A23.848 23.848 0 0 0 18 18c1.543 0 3.028-.146 4.465-.421m-7.608-.497A5.998 5.998 0 0 1 12 18c-1.069 0-2.073-.279-2.943-.768m5.8-.15a5.972 5.972 0 0 1-5.714 0m5.714 0A5.995 5.995 0 0 0 18 12.75V11a6 6 0 1 0-12 0v1.75a5.995 5.995 0 0 0 3.143 5.332" />
                </svg>
                <span class="absolute right-2 top-2 h-2.5 w-2.5 rounded-full bg-rose-500"></span>
            </button>

            <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:border-amber-300 hover:text-amber-600 dark:border-slate-700 dark:bg-slate-900 dark:text-amber-300 dark:hover:border-amber-400 dark:hover:text-amber-200" data-theme-toggle aria-label="Toggle dark mode">
                <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v2.25M12 18.75V21M4.72 4.72l1.59 1.59M17.69 17.69l1.59 1.59M3 12h2.25M18.75 12H21M4.72 19.28l1.59-1.59M17.69 6.31l1.59-1.59M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                </svg>
                <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12.79A9 9 0 1 1 11.21 3c0 4.968 4.03 9 9 9 .27 0 .53-.01.79-.03Z" />
                </svg>
            </button>

            <div class="group relative" data-dropdown>
                <button type="button" class="inline-flex items-center gap-3 rounded-full border border-slate-200 bg-white px-2 py-1 text-left transition hover:border-slate-300 dark:border-slate-700 dark:bg-slate-900 dark:hover:border-slate-500" data-dropdown-trigger>
                    <span class="grid h-8.5 w-8.5 place-items-center rounded-full bg-gradient-to-br from-blue-600 to-emerald-500 text-sm font-bold text-white"><?= htmlspecialchars($userInitials, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="hidden xl:block">
                        <?php if ($currentUser): ?>
                            <span class="block text-sm font-semibold text-slate-900 dark:text-white"><?= htmlspecialchars((string) $currentUser['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="block text-xs uppercase text-slate-500 dark:text-slate-400"><?= htmlspecialchars((string) $currentUser['role'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php else: ?>
                            <span class="block text-sm font-semibold text-slate-900 dark:text-white">Guest Account</span>
                            <span class="block text-xs text-slate-500 dark:text-slate-400">Sign in to continue</span>
                        <?php endif; ?>
                    </span>
                    <svg class="h-4 w-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 9l6 6 6-6" />
                    </svg>
                </button>
                <div class="invisible absolute right-0 top-full z-40 mt-3 w-64 translate-y-2 rounded-3xl border border-slate-200 bg-white p-3 opacity-0 shadow-[0_24px_60px_rgba(15,23,42,0.16)] transition duration-200 group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-data-[open=true]:visible group-data-[open=true]:translate-y-0 group-data-[open=true]:opacity-100 dark:border-slate-800 dark:bg-slate-900 dark:shadow-[0_24px_60px_rgba(2,6,23,0.55)]" data-dropdown-menu>
                    <a href="<?= htmlspecialchars($appUrl . '/', ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Home</a>
                    <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Dashboard</a>
                    <?php if ($currentUser): ?>
                        <a href="<?= htmlspecialchars(kb_logout_url(), ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Logout</a>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($appUrl . '/login', ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Login</a>
                        <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Register</a>
                    <?php endif; ?>
                    <div class="my-1 border-t border-slate-200 dark:border-slate-700"></div>
                    <a href="<?= htmlspecialchars($appUrl . '/about', ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">About</a>
                    <a href="<?= htmlspecialchars($appUrl . '/contact', ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Contact</a>
                    <a href="<?= htmlspecialchars($appUrl . '/privacy', ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800">Privacy</a>
                </div>
            </div>
        </div>

        <div class="flex min-w-0 flex-1 items-center gap-2 lg:hidden">
            <label class="relative min-w-0 flex-1" data-mobile-search data-navbar-search>
                <span class="sr-only">Search tutorials</span>
                <input type="search" placeholder="Search..." class="h-10 w-full rounded-full border border-slate-300 bg-white pl-4 pr-10 text-sm text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-blue-500 focus:shadow-[0_0_0_4px_rgba(59,130,246,0.12)] dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:placeholder:text-slate-500">
                <span class="pointer-events-none absolute inset-y-0 right-3 inline-flex items-center text-slate-500 dark:text-slate-400">
                    <svg class="h-4.5 w-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                    </svg>
                </span>
            </label>

            <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:border-amber-300 hover:text-amber-600 dark:border-slate-700 dark:bg-slate-900 dark:text-amber-300 dark:hover:border-amber-400 dark:hover:text-amber-200" data-theme-toggle aria-label="Toggle dark mode">
                <svg class="h-5 w-5 dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3v2.25M12 18.75V21M4.72 4.72l1.59 1.59M17.69 17.69l1.59 1.59M3 12h2.25M18.75 12H21M4.72 19.28l1.59-1.59M17.69 6.31l1.59-1.59M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                </svg>
                <svg class="hidden h-5 w-5 dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 12.79A9 9 0 1 1 11.21 3c0 4.968 4.03 9 9 9 .27 0 .53-.01.79-.03Z" />
                </svg>
            </button>
        </div>

        <button type="button" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-white lg:hidden" data-mobile-menu-button aria-label="Open navigation" aria-expanded="false">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>
    </div>

    <div class="max-h-0 overflow-hidden border-t border-slate-200 bg-white/95 px-4 opacity-0 transition-all duration-300 ease-out dark:border-slate-800 dark:bg-slate-950/95 lg:hidden" data-mobile-menu data-open="false">
        <div class="space-y-3 py-4">
            <?php foreach (array_keys($megaMenus) as $label): ?>
                <a href="<?= htmlspecialchars(kb_app_url($sectionUrls[$label]), ENT_QUOTES, 'UTF-8'); ?>" class="block rounded-2xl px-4 py-3 text-sm font-semibold text-slate-800 transition hover:bg-slate-100 dark:text-slate-100 dark:hover:bg-slate-800" data-nav-section="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>"<?= $activeNavSection === $label ? ' aria-current="true"' : ''; ?>><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></a>
                <?php if ($label === 'Ebook'): ?>
                    <div class="grid grid-cols-2 gap-2 pl-4">
                        <?php foreach ($megaMenus['Ebook'] as $item): ?>
                            <a href="<?= htmlspecialchars(kb_app_url($item['url']), ENT_QUOTES, 'UTF-8'); ?>" class="rounded-xl px-3 py-2 text-sm text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <div class="flex flex-wrap gap-x-5 gap-y-2 border-t border-slate-200 pt-3 text-sm dark:border-slate-700">
                <a href="<?= htmlspecialchars($appUrl . '/about', ENT_QUOTES, 'UTF-8'); ?>" class="text-slate-600 dark:text-slate-300">About</a>
                <a href="<?= htmlspecialchars($appUrl . '/contact', ENT_QUOTES, 'UTF-8'); ?>" class="text-slate-600 dark:text-slate-300">Contact</a>
                <a href="<?= htmlspecialchars($appUrl . '/privacy', ENT_QUOTES, 'UTF-8'); ?>" class="text-slate-600 dark:text-slate-300">Privacy</a>
            </div>
            <?php if ($currentUser): ?>
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8'); ?>" class="rounded-2xl bg-slate-900 px-4 py-3 text-center text-sm font-semibold text-white">Dashboard</a>
                    <a href="<?= htmlspecialchars(kb_logout_url(), ENT_QUOTES, 'UTF-8'); ?>" class="rounded-2xl bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white">Logout</a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 gap-3 pt-2">
                    <a href="<?= htmlspecialchars($appUrl . '/login', ENT_QUOTES, 'UTF-8'); ?>" class="rounded-2xl bg-slate-900 px-4 py-3 text-center text-sm font-semibold text-white">Login</a>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>" class="rounded-2xl bg-blue-600 px-4 py-3 text-center text-sm font-semibold text-white">Register</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
