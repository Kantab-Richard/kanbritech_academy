<?php
declare(strict_types=1);
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/homepage-slides.php';
kb_start_session();
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$titles = ['home' => 'Kanbritech Academy', 'coding' => 'Coding Courses', 'tuition' => 'Tuition & Paid Courses'];
$descriptions = ['home' => 'Coding courses, school syllabuses, BECE and WASSCE past questions, and tuition in one academy.', 'coding' => 'Learn programming with topic-by-topic lessons, live examples and coding practice.', 'tuition' => 'Explore published paid courses. Find your enrolled courses and progress in My Learning.'];
$title = $titles[$academySection];
$seo = ['title' => $title . ($academySection === 'home' ? ' | Coding, School Syllabuses & Past Questions' : ' | Kanbritech Academy'), 'description' => $descriptions[$academySection], 'canonical' => kb_app_url($academySection === 'home' ? '/' : '/' . $academySection)];
$courses = array_values(array_filter(kb_file_courses(), static fn (array $course): bool => (int) $course['is_active'] === 1 && ($academySection !== 'tuition' || kb_course_paid($course))));
$homeSlides = $academySection === 'home' ? array_values(array_filter(kb_homepage_slide_data(), static fn (array $slide): bool => !empty($slide['active']))) : [];
$showHomeCarousel = $academySection === 'home' && (bool) $homeSlides;
$codingLessonCount = 0;
foreach ($courses as $course) $codingLessonCount += count(kb_course_flatten_topics(kb_file_course_outline_payload($course)));
$pastQuestionSets = glob(kb_content_path('past-questions/{bece,waec}/*/*/*.json'), GLOB_BRACE) ?: [];
$categoryCards = [
    ['href' => '/coding', 'label' => 'Coding & Development', 'tone' => 'mint', 'icon' => '<path d="M4 5h16v12H4z"/><path d="M8 21h8M12 17v4M8 10l-2 2 2 2M16 10l2 2-2 2"/>'],
    ['href' => '/tutorials', 'label' => 'School Syllabuses', 'tone' => 'gold', 'icon' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z"/><path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20M8 7h8M8 10h8"/>'],
    ['href' => '/past-questions?exam=bece', 'label' => 'BECE Past Questions', 'tone' => 'rose', 'icon' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h7M9 8h2"/>'],
    ['href' => '/past-questions?exam=waec', 'label' => 'WASSCE Past Questions', 'tone' => 'sky', 'icon' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h7M9 8h2"/><circle cx="17" cy="18" r="3"/>'],
    ['href' => '/documents', 'label' => 'Documents', 'tone' => 'lavender', 'icon' => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h7"/>'],
    ['href' => '/presentations', 'label' => 'Presentations', 'tone' => 'mint', 'icon' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M12 17v4M8 21h8M7 13l3-3 2 2 4-5"/>'],
    ['href' => '/ebooks', 'label' => 'Ebooks & Audiobooks', 'tone' => 'rose', 'icon' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21z"/><path d="M4 5.5v13A2.5 2.5 0 0 1 6.5 16H20M8 7h8M8 10h8M16 13v2"/>'],
    ['href' => '/tuition', 'label' => 'Tuition & Courses', 'tone' => 'sky', 'icon' => '<path d="m3 8 9-5 9 5-9 5z"/><path d="M7 11v5c3 3 7 3 10 0v-5M21 8v7"/>'],
];
$learningAreaCount = count($categoryCards);
$order = ['frontend' => 0, 'backend' => 1, 'database' => 2, 'specialization' => 3];
usort($courses, static fn (array $a, array $b): int => ($order[strtolower($a['category'])] ?? 4) <=> ($order[strtolower($b['category'])] ?? 4));
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
<title><?= $escape($seo['title']); ?></title><?php kb_seo_head($seo); ?>
<?php require dirname(__DIR__) . '/Views/components/analytics.php'; ?>
<link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>"><link rel="stylesheet" href="/assets/css/tailwind.css"><link rel="stylesheet" href="/assets/css/home.css"><link rel="stylesheet" href="/assets/css/academy-directory.css?v=<?= (int) filemtime(dirname(__DIR__) . '/assets/css/academy-directory.css'); ?>"><link rel="stylesheet" href="/assets/css/academy-footer.css"><?php if ($showHomeCarousel): ?><link rel="stylesheet" href="/assets/css/homepage-carousel.css?v=<?= (int) filemtime(dirname(__DIR__) . '/assets/css/homepage-carousel.css'); ?>"><script src="/assets/js/homepage-carousel.js?v=<?= (int) filemtime(dirname(__DIR__) . '/assets/js/homepage-carousel.js'); ?>" defer></script><?php endif; ?>
</head><body class="bg-slate-950 text-white">
<?php require dirname(__DIR__) . '/Views/components/navbar.php'; ?>
<main class="academy-directory">
<?php if ($showHomeCarousel): ?>
<section class="home-hero-carousel" data-home-carousel aria-label="Featured learning at Kanbritech Academy" aria-roledescription="carousel">
    <div class="home-hero-slides">
    <?php foreach ($homeSlides as $index => $slide): ?>
        <article class="home-hero-slide<?= $index === 0 ? ' is-active' : ''; ?>" data-home-slide data-home-slide-id="<?= $escape($slide['id'] ?? (string) $index); ?>" aria-roledescription="slide" aria-label="<?= (int) ($index + 1); ?> of <?= count($homeSlides); ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true'; ?>">
            <img class="home-hero-image" src="<?= $escape($slide['image'] ?? '/assets/images/home-hero/coding.svg'); ?>" alt="<?= $escape(($slide['eyebrow'] ?? 'Kanbritech Academy') . ' learning image'); ?>"<?= $index === 0 ? ' fetchpriority="high"' : ' loading="lazy"'; ?>>
            <?php if (!empty($slide['subject_image'])): ?><img class="home-hero-subject<?= ($slide['subject_image_mode'] ?? '') === 'poster' ? ' home-hero-subject--poster' : ''; ?>" src="<?= $escape($slide['subject_image']); ?>" alt="<?= $escape(($slide['eyebrow'] ?? 'Learning') . ' students preparing for exams'); ?>" loading="lazy"><?php endif; ?>
            <div class="home-hero-shade"></div><div class="home-hero-copy">
                <p class="home-hero-eyebrow"><?= $escape($slide['eyebrow'] ?? 'LEARN · PRACTISE · GROW'); ?></p>
                <h1><?= $escape($slide['title'] ?? $title); ?></h1>
                <p class="home-hero-description"><?= $escape($slide['description'] ?? $descriptions[$academySection]); ?></p>
                <a class="home-hero-cta" href="<?= $escape($slide['button_url'] ?? '/coding'); ?>"><?= $escape($slide['button_label'] ?? 'Explore learning'); ?><span aria-hidden="true">→</span></a>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
    <?php if (count($homeSlides) > 1): ?>
    <div class="home-hero-controls"><button type="button" data-home-prev aria-label="Previous featured slide">‹</button><div class="home-hero-dots" role="group" aria-label="Choose a featured slide"><?php foreach ($homeSlides as $index => $slide): ?><button type="button" data-home-dot="<?= (int) $index; ?>" aria-label="Show slide <?= (int) ($index + 1); ?>" aria-current="<?= $index === 0 ? 'true' : 'false'; ?>"></button><?php endforeach; ?></div><button type="button" data-home-next aria-label="Next featured slide">›</button></div>
    <?php endif; ?>
</section>
<?php else: ?>
<header class="academy-heading"><img src="<?= $escape(kb_brand_icon_url()); ?>" width="64" height="64" alt=""><div><p class="academy-eyebrow">LEARN &middot; PRACTISE &middot; GROW</p><h1><?= $escape($title); ?></h1><p><?= $escape($descriptions[$academySection]); ?></p></div></header>
<?php endif; ?>
<?php if ($academySection !== 'home'): ?><nav class="academy-sections" aria-label="Learning areas">
<?php foreach (['home' => ['/', 'All Learning'], 'coding' => ['/coding', 'Coding'], 'school' => ['/tutorials', 'School Syllabuses'], 'questions' => ['/past-questions', 'Past Questions'], 'tuition' => ['/tuition', 'Tuition']] as $key => [$url, $label]): ?>
<a href="<?= $url; ?>"<?= $academySection === $key ? ' aria-current="page"' : ''; ?>><?= $label; ?></a>
<?php endforeach; ?></nav><?php endif; ?>
<?php if ($academySection === 'home'): ?>
<section class="home-category-section" aria-labelledby="home-category-title">
    <div class="home-category-heading"><span>CATEGORIES</span><h2 id="home-category-title">Explore learning categories<br>that help you grow</h2></div>
    <div class="home-category-grid">
    <?php foreach ($categoryCards as $card): ?>
        <a class="home-category-card tone-<?= $escape($card['tone']); ?>" href="<?= $escape($card['href']); ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $card['icon']; ?></svg>
            <span><?= $escape($card['label']); ?></span><b aria-hidden="true">&rarr;</b>
        </a>
    <?php endforeach; ?>
    </div>
</section>
<section class="home-stat-band" aria-label="Academy learning statistics"><div class="home-stat-grid">
    <div class="home-stat"><span class="home-stat-icon" aria-hidden="true">⌘</span><div><strong><?= number_format(count($courses)); ?>+</strong><span>Published coding courses</span></div></div>
    <div class="home-stat"><span class="home-stat-icon" aria-hidden="true">▤</span><div><strong><?= number_format($codingLessonCount); ?>+</strong><span>Coding lessons</span></div></div>
    <div class="home-stat"><span class="home-stat-icon" aria-hidden="true">✓</span><div><strong><?= number_format(count($pastQuestionSets)); ?>+</strong><span>Past question sets</span></div></div>
    <div class="home-stat"><span class="home-stat-icon" aria-hidden="true">◎</span><div><strong><?= number_format($learningAreaCount); ?></strong><span>Learning categories</span></div></div>
</div></section>
<nav class="academy-sections" aria-label="Learning areas">
<?php foreach (['home' => ['/', 'All Learning'], 'coding' => ['/coding', 'Coding'], 'school' => ['/tutorials', 'School Syllabuses'], 'questions' => ['/past-questions', 'Past Questions'], 'tuition' => ['/tuition', 'Tuition']] as $key => [$url, $label]): ?>
<a href="<?= $url; ?>"<?= $academySection === $key ? ' aria-current="page"' : ''; ?>><?= $label; ?></a>
<?php endforeach; ?></nav>
<section class="academy-areas" aria-label="Explore learning">
<a href="/coding"><span class="area-number">01 / CODING</span><h2>Build your skills</h2><p>HTML, CSS, JavaScript and more, with editable live examples.</p><span>Browse courses &rarr;</span></a>
<a href="/tutorials"><span class="area-number">02 / SCHOOL SYLLABUSES</span><h2>Explore the syllabus</h2><p>Browse class subjects and syllabus topics from Basic 1 through SHS 3.</p><span>Choose your class &rarr;</span></a>
<a href="/past-questions"><span class="area-number">03 / EXAM PRACTICE</span><h2>Prepare for exams</h2><p>Browse BECE and WASSCE subjects, papers and available worked answers.</p><span>Find past questions &rarr;</span></a>
<a href="/tuition"><span class="area-number">04 / TUITION</span><h2>Continue learning</h2><p>Explore paid courses or return to your enrolled lessons.</p><span>View tuition &rarr;</span></a>
</section>
<?php endif; ?>
<section class="academy-course-list"><div class="academy-list-heading"><h2><?= $academySection === 'tuition' ? 'Available Paid Courses' : 'Coding Courses'; ?></h2><a href="<?= $academySection === 'tuition' ? '/user_dashboard' : '/site-map'; ?>"><?= $academySection === 'tuition' ? 'My Learning' : 'Lesson directory'; ?> &rarr;</a></div>
<?php if (!$courses): ?><p class="academy-empty">No paid courses are published yet. Free learning and past questions are available from the sections above.</p><?php endif; ?>
<div class="academy-course-grid">
<?php foreach ($courses as $course): $sections = kb_file_course_outline_payload($course); ?>
<a class="academy-course" href="<?= $escape(kb_seo_course_url($course, $sections)); ?>"><span class="course-mark"><?= $escape($course['icon'] ?? strtoupper(substr($course['slug'], 0, 2))); ?></span><div><p class="academy-eyebrow"><?= $escape($course['category']); ?></p><h3><?= $escape($course['title']); ?></h3><p><?= $escape($course['description']); ?></p><small><?= kb_course_paid($course) ? $escape($course['currency'] . ' ' . $course['price']) . ' / Enrollment required' : 'Free'; ?> &middot; <?= count(kb_course_flatten_topics($sections)); ?> lessons</small></div><span aria-hidden="true">&rarr;</span></a>
<?php endforeach; ?></div></section>
</main><?php require dirname(__DIR__) . '/Views/components/academy-footer.php'; ?>
<script src="/assets/js/navigation.js"></script></body></html>
