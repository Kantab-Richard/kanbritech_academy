<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/app.php';

if (!function_exists('kb_db_connection')) {
    function kb_db_connection(): ?PDO
    {
        try {
            return kb_database_connection();
        } catch (Throwable) {
            return null;
        }
    }
}

if (!function_exists('kb_courses_nav_items')) {
    function kb_courses_nav_items(): array
    {
        $pdo = kb_db_connection();

        if ($pdo instanceof PDO) {
            try {
                $statement = $pdo->query(
                    'SELECT c.title,
                            c.slug,
                            c.icon,
                            c.color,
                            c.category,
                            c.position,
                            cc.name AS category_name,
                            cc.sort_order AS category_sort_order
                     FROM courses c
                     LEFT JOIN course_categories cc ON cc.id = c.category_id
                     WHERE c.is_active = 1
                     ORDER BY COALESCE(cc.sort_order, 9999) ASC, c.position ASC, c.title ASC'
                );

                $rows = $statement->fetchAll();

                if (!empty($rows)) {
                    return kb_merge_file_courses($rows);
                }
            } catch (Throwable) {
                // Fall back to the static course list when the courses table is not ready yet.
            }
        }

        return kb_merge_file_courses([
            ['title' => 'HTML', 'slug' => 'html', 'icon' => 'HT', 'color' => 'from-orange-500 to-amber-500', 'category' => 'Frontend', 'category_name' => 'Frontend', 'position' => 1, 'category_sort_order' => 1],
            ['title' => 'CSS', 'slug' => 'css', 'icon' => 'CS', 'color' => 'from-sky-500 to-blue-600', 'category' => 'Frontend', 'category_name' => 'Frontend', 'position' => 2, 'category_sort_order' => 1],
            ['title' => 'JAVASCRIPT', 'slug' => 'javascript', 'icon' => 'JS', 'color' => 'from-yellow-400 to-amber-500', 'category' => 'Frontend', 'category_name' => 'Frontend', 'position' => 3, 'category_sort_order' => 1],
            ['title' => 'REACT', 'slug' => 'react', 'icon' => 'RE', 'color' => 'from-cyan-400 to-sky-500', 'category' => 'Frontend', 'category_name' => 'Frontend', 'position' => 6, 'category_sort_order' => 1],
            ['title' => 'PHP', 'slug' => 'php', 'icon' => 'PH', 'color' => 'from-indigo-500 to-violet-600', 'category' => 'Backend', 'category_name' => 'Backend', 'position' => 4, 'category_sort_order' => 2],
            ['title' => 'PYTHON', 'slug' => 'python', 'icon' => 'PY', 'color' => 'from-emerald-500 to-teal-500', 'category' => 'Backend', 'category_name' => 'Backend', 'position' => 5, 'category_sort_order' => 2],
            ['title' => 'NODE', 'slug' => 'node', 'icon' => 'ND', 'color' => 'from-lime-500 to-green-600', 'category' => 'Backend', 'category_name' => 'Backend', 'position' => 7, 'category_sort_order' => 2],
            ['title' => 'MYSQL', 'slug' => 'mysql', 'icon' => 'DB', 'color' => 'from-blue-500 to-indigo-700', 'category' => 'Database', 'category_name' => 'Database', 'position' => 8, 'category_sort_order' => 3],
            ['title' => 'AI', 'slug' => 'ai', 'icon' => 'AI', 'color' => 'from-fuchsia-500 to-purple-600', 'category' => 'Specialization', 'category_name' => 'Specialization', 'position' => 9, 'category_sort_order' => 4],
            ['title' => 'DEVOPS', 'slug' => 'devops', 'icon' => 'DV', 'color' => 'from-slate-600 to-slate-900', 'category' => 'Specialization', 'category_name' => 'Specialization', 'position' => 10, 'category_sort_order' => 4],
        ]);
    }
}

$appUrl = rtrim((string) kb_app_env('APP_URL', 'http://127.0.0.1:8002'), '/');
$activeCourse = $activeCourse ?? ($_GET['course'] ?? 'html');
$courses = kb_courses_nav_items();
$groupedCourses = [];

foreach ($courses as $navCourse) {
    $group = (string) (($navCourse['category_name'] ?? '') ?: ($navCourse['category'] ?? 'Courses'));
    $groupedCourses[$group][] = $navCourse;
}

$categoryOrder = ['frontend' => 0, 'backend' => 1, 'database' => 2, 'specialization' => 3];
uksort($groupedCourses, static fn (string $left, string $right): int =>
    ($categoryOrder[strtolower(trim($left))] ?? 4) <=> ($categoryOrder[strtolower(trim($right))] ?? 4));
?>
<nav class="sticky z-40 border-b border-slate-800 bg-slate-900/95 text-white backdrop-blur supports-[backdrop-filter]:bg-slate-950/90" style="top: var(--kb-main-nav-height, 81px);" data-courses-navbar>
    <div class="mx-auto flex w-full max-w-none items-center gap-3 px-2.5 py-2 sm:px-3 lg:px-3.5">
        <button type="button" class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-700 bg-slate-800 text-slate-200 transition hover:border-slate-500 hover:text-white md:inline-flex" data-scroll-courses-left aria-label="Scroll courses left">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15 6-6 6 6 6" />
            </svg>
        </button>

        <div class="hidden shrink-0 items-center gap-2 rounded-full border border-slate-700 bg-slate-800/80 px-3 py-1.5 text-[11px] font-semibold uppercase tracking-[0.24em] text-slate-300 xl:inline-flex">
            <span class="h-2 w-2 rounded-full bg-emerald-400"></span>
            Live courses
        </div>

        <div class="flex-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <div class="flex min-w-max items-center gap-3.5 pr-4" data-courses-scroll>
                <?php foreach ($groupedCourses as $category => $items): ?>
                    <div class="flex min-w-max items-center gap-2">
                        <span class="hidden rounded-full border border-slate-700 bg-slate-800/80 px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.26em] text-slate-400 lg:inline"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php foreach ($items as $navCourse): ?>
                            <?php
                            $isActive = strtolower((string) $activeCourse) === strtolower((string) $navCourse['slug']);
                            $color = $navCourse['color'] ?: 'from-blue-500 to-cyan-500';
                            ?>
                            <a
                                href="<?= htmlspecialchars($appUrl . '/course?course=' . urlencode((string) $navCourse['slug']), ENT_QUOTES, 'UTF-8'); ?>"
                                class="group inline-flex items-center gap-2.5 rounded-full border px-3 py-1.5 text-[13px] font-semibold tracking-[0.16em] transition duration-200 hover:-translate-y-0.5 <?= $isActive ? 'border-white/30 bg-white text-slate-900 shadow-[0_10px_30px_rgba(255,255,255,0.18)]' : 'border-slate-700 bg-slate-800/70 text-slate-100 hover:border-slate-500 hover:bg-slate-800'; ?>"
                                data-course-pill="<?= htmlspecialchars((string) $navCourse['slug'], ENT_QUOTES, 'UTF-8'); ?>"
                            >
                                <span class="grid h-6.5 w-6.5 place-items-center rounded-full bg-gradient-to-br <?= htmlspecialchars((string) $color, ENT_QUOTES, 'UTF-8'); ?> text-[10px] font-black text-white shadow-sm">
                                    <?= htmlspecialchars((string) $navCourse['icon'], ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                                <span><?= htmlspecialchars((string) $navCourse['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="button" class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full border border-slate-700 bg-slate-800 text-slate-200 transition hover:border-slate-500 hover:text-white md:inline-flex" data-scroll-courses-right aria-label="Scroll courses right">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 6 6 6-6 6" />
            </svg>
        </button>
    </div>
</nav>
