<?php
declare(strict_types=1);
require_once __DIR__ . '/app.php';
kb_start_session();
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$titles = ['home' => 'Kanbritech Academy', 'coding' => 'Coding Courses', 'tuition' => 'Tuition & Paid Courses'];
$descriptions = ['home' => 'Coding courses, school syllabuses, BECE and WASSCE past questions, and tuition in one academy.', 'coding' => 'Learn programming with topic-by-topic lessons, live examples and coding practice.', 'tuition' => 'Explore published paid courses. Find your enrolled courses and progress in My Learning.'];
$title = $titles[$academySection];
$seo = ['title' => $title . ($academySection === 'home' ? ' | Coding, School Syllabuses & Past Questions' : ' | Kanbritech Academy'), 'description' => $descriptions[$academySection], 'canonical' => kb_app_url($academySection === 'home' ? '/' : '/' . $academySection)];
$courses = array_values(array_filter(kb_file_courses(), static fn (array $course): bool => (int) $course['is_active'] === 1 && ($academySection !== 'tuition' || kb_course_paid($course))));
$order = ['frontend' => 0, 'backend' => 1, 'database' => 2, 'specialization' => 3];
usort($courses, static fn (array $a, array $b): int => ($order[strtolower($a['category'])] ?? 4) <=> ($order[strtolower($b['category'])] ?? 4));
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
<title><?= $escape($seo['title']); ?></title><?php kb_seo_head($seo); ?>
<?php require dirname(__DIR__) . '/Views/components/analytics.php'; ?>
<link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>"><link rel="stylesheet" href="/assets/css/tailwind.css"><link rel="stylesheet" href="/assets/css/home.css"><link rel="stylesheet" href="/assets/css/academy-directory.css"><link rel="stylesheet" href="/assets/css/academy-footer.css">
</head><body class="bg-slate-950 text-white">
<?php require dirname(__DIR__) . '/Views/components/navbar.php'; ?>
<main class="academy-directory">
<header class="academy-heading"><img src="<?= $escape(kb_brand_icon_url()); ?>" width="64" height="64" alt=""><div><p class="academy-eyebrow">LEARN &middot; PRACTISE &middot; GROW</p><h1><?= $escape($title); ?></h1><p><?= $escape($descriptions[$academySection]); ?></p></div></header>
<nav class="academy-sections" aria-label="Learning areas">
<?php foreach (['home' => ['/', 'All Learning'], 'coding' => ['/coding', 'Coding'], 'school' => ['/tutorials', 'School Syllabuses'], 'questions' => ['/past-questions', 'Past Questions'], 'tuition' => ['/tuition', 'Tuition']] as $key => [$url, $label]): ?>
<a href="<?= $url; ?>"<?= $academySection === $key ? ' aria-current="page"' : ''; ?>><?= $label; ?></a>
<?php endforeach; ?></nav>
<?php if ($academySection === 'home'): ?>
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
