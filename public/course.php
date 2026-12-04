<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

kb_start_session();

$pdo = null;
$appName = kb_app_env('APP_NAME', 'Kanbritech Learn');
$appUrl = rtrim((string) kb_app_env('APP_URL', 'http://127.0.0.1:8002'), '/');
$showAdRail = kb_should_reserve_ad_rail();
$requestedCourseSlug = strtolower(trim((string) ($_GET['course'] ?? 'html')));
$requestedTopicSlug = strtolower(trim((string) ($_GET['topic'] ?? '')));
$course = kb_course_find_by_slug($pdo, $requestedCourseSlug);

if (!is_array($course)) {
    http_response_code(404);
    $course = kb_course_find_by_slug($pdo, 'html');
}

if (!is_array($course)) {
    echo 'Course not found.';
    exit;
}

$activeCourse = (string) $course['slug'];
if (kb_course_paid($course)) header('Cache-Control: private, no-store');
$topicApiUrl = kb_app_url('/api/course-topic.php');
$courseSections = (($course['content_source'] ?? '') === 'file')
    ? kb_file_course_outline_payload($course)
    : kb_course_outline_payload($pdo ?? kb_database_connection(), (int) $course['id']);
$activeTopic = $requestedTopicSlug !== '' ? kb_course_find_topic_by_slug($courseSections, $requestedTopicSlug) : null;

if (!is_array($activeTopic)) {
    if ($requestedTopicSlug !== '') http_response_code(404);
    $activeTopic = kb_course_first_topic($courseSections);
}

$activeSection = is_array($activeTopic) ? kb_course_section_for_topic($courseSections, (int) $activeTopic['id']) : null;
$adjacentTopics = is_array($activeTopic) ? kb_course_adjacent_topics($courseSections, (int) $activeTopic['id']) : ['previous' => null, 'next' => null];
$previousTopic = $adjacentTopics['previous'] ?? null;
$nextTopic = $adjacentTopics['next'] ?? null;

if (!is_array($activeSection) && !empty($courseSections)) {
    $activeSection = $courseSections[0];
}

$seo = kb_lesson_seo($course, $courseSections, $activeTopic, http_response_code() === 404);
$pageTitle = $seo['title'];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <?php kb_seo_head($seo); ?>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" type="image/png" href="<?= htmlspecialchars(kb_brand_icon_url(), ENT_QUOTES, 'UTF-8'); ?>">
    <link rel="stylesheet" href="assets/css/tailwind.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/academy-footer.css">
    <link rel="stylesheet" href="assets/css/try-coding.css">
    <script src="assets/js/try-coding.js" defer></script>
    <script src="assets/js/learning.js" defer></script>
    <style>
        .kb-course-page {
            background:
                radial-gradient(circle at 10% 16%, rgba(93, 199, 255, 0.09), transparent 18%),
                radial-gradient(circle at 88% 14%, rgba(46, 123, 255, 0.14), transparent 20%),
                linear-gradient(180deg, #061120 0%, #091729 26%, #0b1d35 100%);
            min-height: calc(100vh - 120px);
            padding: 0;
        }
        .kb-course-layout {
            width: 100%;
            max-width: 100vw;
            margin: 0;
            padding: 0 .15rem 0 0;
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr) 190px;
            gap: .12rem;
            align-items: stretch;
            min-height: calc(100vh - 136px);
        }
        .kb-course-layout.no-right-rail {
            grid-template-columns: 250px minmax(0, 1fr);
        }
        .kb-course-layout > [data-course-lesson-container] {
            display: flex;
            min-height: 100%;
        }
        .kb-course-sidebar,
        .kb-course-lesson,
        .kb-course-rail-card {
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.28);
        }
        .kb-course-mobile-toggle-row,
        .kb-course-mobile-overlay {
            display: none;
        }
        .kb-course-sidebar {
            position: sticky;
            top: calc(var(--kb-main-nav-height, 81px) + 44px);
            align-self: start;
            height: calc(100vh - (var(--kb-main-nav-height, 81px) + 44px) - 12px);
            max-height: calc(100vh - (var(--kb-main-nav-height, 81px) + 44px) - 12px);
            overflow: hidden;
            background: linear-gradient(180deg, #132845 0%, #0d1d34 58%, #091423 100%);
            color: #edf5ff;
            padding: 0;
            border-radius: 0;
            border-left: 0;
        }
        .kb-course-sidebar-scroll {
            height: 100%;
            overflow-y: auto;
            overflow-x: hidden;
            padding: .9rem 0 1.4rem;
            scrollbar-width: thin;
            scrollbar-color: rgba(240, 203, 89, 0.45) rgba(255, 255, 255, 0.08);
        }
        .kb-course-sidebar-scroll::-webkit-scrollbar {
            width: 10px;
        }
        .kb-course-sidebar-scroll::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }
        .kb-course-sidebar-scroll::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, rgba(212, 175, 55, 0.88), rgba(93, 199, 255, 0.6));
            border-radius: 999px;
            border: 2px solid rgba(9, 20, 35, 0.72);
        }
        .kb-course-sidebar-section + .kb-course-sidebar-section { margin-top: .55rem; }
        .kb-course-sidebar-title {
            margin: 0;
            padding: 0 1.1rem .55rem;
            font-size: 1rem;
            font-weight: 700;
            color: #f3f8ff;
        }
        .kb-course-topic-list,
        .kb-course-topic-children {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .kb-course-topic-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            min-height: 40px;
            padding: 0.62rem .9rem;
            font-size: 0.94rem;
            color: #dce8f7;
            border-left: 4px solid transparent;
            transition: background-color .2s ease, color .2s ease, border-color .2s ease;
        }
        .kb-course-topic-link:hover {
            background: rgba(255, 255, 255, 0.08);
            color: #ffffff;
        }
        .kb-course-topic-link.is-active {
            background: linear-gradient(135deg, rgba(212, 175, 55, 0.95), rgba(240, 203, 89, 0.92));
            color: #091423;
            border-left-color: #b68716;
            font-weight: 700;
        }
        .kb-course-topic-caret {
            color: inherit;
            opacity: 0.8;
            font-size: .72rem;
        }
        .kb-course-sidebar-empty {
            margin: 0;
            padding: 0 1.1rem;
            color: #b9cbe4;
            font-size: .88rem;
        }
        .kb-course-lesson {
            --kb-lesson-padding: 1.5rem;
            background: linear-gradient(180deg, rgba(10, 23, 44, 0.96), rgba(8, 17, 32, 0.98));
            padding: var(--kb-lesson-padding);
            margin-top: 0;
            margin-bottom: 0;
            min-height: 100%;
            flex: 1 1 auto;
            /* border-radius: 28px; */
            color: #eff5ff;
        }
        .kb-course-lesson-meta {
            display: flex;
            flex-wrap: wrap;
            gap: .65rem;
            margin-bottom: 1rem;
        }
        .kb-course-pill {
            display: inline-flex;
            align-items: center;
            padding: .48rem .9rem;
            border-radius: 999px;
            background: linear-gradient(135deg, rgba(23, 103, 255, 0.24), rgba(93, 199, 255, 0.18));
            color: #eaf4ff;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .kb-course-pill-outline {
            background: rgba(212, 175, 55, 0.12);
            color: #f6d56e;
            border: 1px solid rgba(240, 203, 89, 0.24);
        }
        .kb-course-pill-muted {
            background: rgba(255,255,255,0.06);
            color: #bfd2ef;
        }
        .kb-course-lesson-title {
            margin: 0;
            font-family: "Space Grotesk", sans-serif;
            font-size: clamp(2rem, 5vw, 3.2rem);
            line-height: 1;
            letter-spacing: -.05em;
        }
        .kb-course-lesson-summary {
            margin: 1rem 0 1.4rem;
            max-width: 62rem;
            color: #b6c7e3;
            line-height: 1.8;
            font-size: 1rem;
        }
        .kb-course-lesson-content {
            max-width: 70rem;
            color: #dbeafe;
            font-size: 1.02rem;
            line-height: 1.85;
        }
        .kb-course-lesson-content h2 {
            margin: 1.8rem 0 .75rem;
            color: #ffffff;
            font-size: clamp(1.35rem, 3vw, 2rem);
            font-weight: 800;
            letter-spacing: 0;
        }
        .kb-course-lesson-content p {
            margin: 0 0 1rem;
            color: #c4d4ee;
        }
        .kb-course-lesson-content code {
            border-radius: .45rem;
            background: rgba(93, 199, 255, 0.12);
            padding: .1rem .35rem;
            color: #d7f0ff;
        }
        .kb-course-lesson-content pre {
            margin: 1rem 0 1.35rem;
            overflow-x: auto;
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 1rem;
            background: #07111f;
            padding: 1rem;
            box-shadow: 0 18px 44px rgba(0,0,0,0.28);
        }
        .kb-course-lesson-content pre code {
            display: block;
            background: transparent;
            padding: 0;
            color: #eaf4ff;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .kb-course-live-example-label {
            margin: 1.75rem 0 .85rem;
            color: #f4cf6e;
            font-size: .8rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .kb-course-preview-frame-shell {
            width: calc(100% + (var(--kb-lesson-padding) * 2));
            margin-left: calc(var(--kb-lesson-padding) * -1);
            margin-right: calc(var(--kb-lesson-padding) * -1);
            margin-bottom: calc(var(--kb-lesson-padding) * -1);
            margin-top: .9rem;
            overflow: hidden;
            border: 0;
            border-radius: 0;
            background: transparent;
            min-height: 0;
        }
        .kb-course-preview-frame {
            width: 100%;
            border: 0;
            background: white;
            display: block;
            min-height: 0;
        }
        .kb-course-empty-state {
            background: rgba(255,255,255,0.05);
        }
        .kb-course-empty-state {
            padding: 1.5rem;
            border-radius: 24px;
            border: 1px solid rgba(255,255,255,0.1);
            color: #dce8fb;
        }
        .kb-course-empty-state h2 {
            margin: 0 0 .75rem;
            font-size: 1.2rem;
        }
        .kb-course-lesson-nav {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
            margin-top: 1.35rem;
            align-items: stretch;
        }
        .kb-course-lesson-nav-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 3.55rem;
            min-width: 9.5rem;
            width: fit-content;
            max-width: 100%;
            padding: .9rem 1.35rem;
            border: 1px solid rgba(76, 154, 255, 0.28);
            border-radius: .9rem;
            background: linear-gradient(180deg, #153867 0%, #081727 100%);
            box-shadow: 0 14px 32px rgba(3, 10, 20, 0.34);
            color: #f7fbff;
            text-decoration: none;
            transition: transform .18s ease, border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }
        .kb-course-lesson-nav-link:hover {
            transform: translateY(-2px);
            border-color: rgba(88, 174, 255, 0.55);
            background: linear-gradient(180deg, #1d4b88 0%, #091a2d 100%);
            box-shadow: 0 18px 38px rgba(6, 15, 31, 0.38);
            color: #ffffff;
        }
        .kb-course-lesson-nav-link:focus-visible {
            outline: 2px solid rgba(98, 179, 255, 0.7);
            outline-offset: 2px;
        }
        .kb-course-lesson-nav-link.is-next {
            justify-self: end;
        }
        .kb-course-lesson-nav-button-text {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .45rem;
            font-size: 1.08rem;
            font-weight: 800;
            line-height: 1;
            letter-spacing: -.01em;
            color: inherit;
            white-space: nowrap;
        }
        .kb-course-lesson-nav-spacer {
            min-height: 3.55rem;
        }
        .kb-course-rail {
            position: relative;
            min-height: 100%;
            padding-left: 0;
            margin-left: 0;
            border-left: 1px solid rgba(168, 193, 224, 0.22);
            background:
                linear-gradient(180deg, rgba(9, 23, 43, 0.98), rgba(8, 18, 34, 0.98)),
                radial-gradient(circle at top, rgba(93, 199, 255, 0.1), transparent 28%);
            align-self: stretch;
        }
        .kb-course-rail-inner {
            position: sticky;
            top: calc(var(--kb-main-nav-height, 81px) + 44px);
            padding-left: 10px;
            padding-bottom: 2rem;
        }
        .kb-course-ad-shell {
            padding: 0;
            border-radius: 0;
            background: transparent;
            border: 0;
            box-shadow: none;
        }
        .kb-course-ad-label {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            margin-bottom: 1rem;
            padding-top: .75rem;
            color: #bad0ee;
            font-size: .75rem;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .kb-course-ad-slot-wrapper {
            width: 165px;
            max-width: 100%;
            aspect-ratio: 165 / 600;
            margin: 0 auto;
            background: transparent;
            border: 0;
            overflow: hidden;
            position: relative;
        }
        .kb-course-ad-slot-wrapper ins.adsbygoogle {
            display: inline-block;
            width: 165px;
            height: 600px;
        }
        .kb-course-ad-placeholder {
            display: grid;
            place-items: center;
            width: 100%;
            height: 100%;
            padding: 1.5rem;
            text-align: center;
            color: #ddecff;
        }
        .kb-course-ad-placeholder strong {
            display: block;
            margin-bottom: .55rem;
            color: #f4cf6e;
            font-size: 1rem;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .kb-course-ad-placeholder span {
            display: block;
            color: #97b5db;
            font-size: .92rem;
            line-height: 1.7;
        }
        html:not(.dark) .kb-course-page {
            background:
                radial-gradient(circle at 10% 16%, rgba(93, 199, 255, 0.07), transparent 18%),
                radial-gradient(circle at 88% 14%, rgba(46, 123, 255, 0.09), transparent 20%),
                linear-gradient(180deg, #f4f9ff 0%, #edf4fb 26%, #e6eef8 100%);
        }
        html:not(.dark) .kb-course-sidebar,
        html:not(.dark) .kb-course-lesson,
        html:not(.dark) .kb-course-rail-card {
            border-color: rgba(148, 163, 184, 0.18);
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
        }
        html:not(.dark) .kb-course-sidebar {
            background: linear-gradient(180deg, #fdfefe 0%, #f1f6fc 58%, #e9f0f8 100%);
            color: #17314f;
        }
        html:not(.dark) .kb-course-sidebar-scroll {
            scrollbar-color: rgba(212, 175, 55, 0.5) rgba(148, 163, 184, 0.12);
        }
        html:not(.dark) .kb-course-sidebar-scroll::-webkit-scrollbar-track {
            background: rgba(148, 163, 184, 0.12);
        }
        html:not(.dark) .kb-course-sidebar-scroll::-webkit-scrollbar-thumb {
            border-color: rgba(233, 240, 248, 0.92);
        }
        html:not(.dark) .kb-course-sidebar-title {
            color: #16304f;
        }
        html:not(.dark) .kb-course-topic-link {
            color: #4c6483;
        }
        html:not(.dark) .kb-course-topic-link:hover {
            background: rgba(46, 123, 255, 0.08);
            color: #0f2740;
        }
        html:not(.dark) .kb-course-topic-link.is-active {
            color: #7b5900;
            border-left-color: #c99a22;
        }
        html:not(.dark) .kb-course-sidebar-empty {
            color: #6a7f9b;
        }
        html:not(.dark) .kb-course-lesson {
            background: linear-gradient(180deg, rgba(255, 255, 255, 0.96), rgba(245, 249, 255, 0.98));
            color: #17314f;
        }
        html:not(.dark) .kb-course-pill {
            background: linear-gradient(135deg, rgba(23, 103, 255, 0.12), rgba(93, 199, 255, 0.12));
            color: #2459bc;
            border: 1px solid rgba(46, 123, 255, 0.14);
        }
        html:not(.dark) .kb-course-pill-outline {
            background: rgba(212, 175, 55, 0.12);
            color: #8a6200;
            border-color: rgba(212, 175, 55, 0.22);
        }
        html:not(.dark) .kb-course-pill-muted {
            background: rgba(148, 163, 184, 0.12);
            color: #5e7291;
            border-color: rgba(148, 163, 184, 0.14);
        }
        html:not(.dark) .kb-course-lesson-nav-link {
            border-color: rgba(31, 99, 180, 0.18);
            background: linear-gradient(180deg, #2c6fc2 0%, #122944 100%);
            color: #ffffff;
        }
        html:not(.dark) .kb-course-lesson-nav-link:hover {
            border-color: rgba(31, 99, 180, 0.42);
            background: linear-gradient(180deg, #3980d8 0%, #16304f 100%);
            color: #ffffff;
        }
        html:not(.dark) .kb-course-lesson-title {
            color: #122b46;
        }
        html:not(.dark) .kb-course-lesson-summary {
            color: #5e7291;
        }
        html:not(.dark) .kb-course-lesson-content {
            color: #25415f;
        }
        html:not(.dark) .kb-course-lesson-content h2 {
            color: #122b46;
        }
        html:not(.dark) .kb-course-lesson-content p {
            color: #516984;
        }
        html:not(.dark) .kb-course-lesson-content code {
            background: rgba(37, 99, 235, 0.08);
            color: #174ea6;
        }
        html:not(.dark) .kb-course-lesson-content pre {
            border-color: rgba(148, 163, 184, 0.24);
            background: #eef5fc;
            box-shadow: 0 18px 44px rgba(15, 23, 42, 0.08);
        }
        html:not(.dark) .kb-course-lesson-content pre code {
            color: #17314f;
        }
        html:not(.dark) .kb-course-empty-state {
            background: rgba(255,255,255,0.82);
            border-color: rgba(148, 163, 184, 0.18);
            color: #17314f;
        }
        html:not(.dark) .kb-course-rail {
            border-left-color: rgba(148, 163, 184, 0.2);
            background:
                linear-gradient(180deg, rgba(245, 249, 255, 0.98), rgba(236, 243, 251, 0.98)),
                radial-gradient(circle at top, rgba(93, 199, 255, 0.08), transparent 28%);
        }
        html:not(.dark) .kb-course-ad-label {
            color: #5e7291;
        }
        html:not(.dark) .kb-course-ad-slot-wrapper {
            background:
                linear-gradient(180deg, rgba(255, 255, 255, 0.98), rgba(241, 246, 252, 0.98)),
                radial-gradient(circle at top, rgba(93, 199, 255, 0.12), transparent 34%),
                linear-gradient(135deg, rgba(212, 175, 55, 0.05), transparent 44%);
            border-color: rgba(148, 163, 184, 0.28);
        }
        html:not(.dark) .kb-course-ad-placeholder {
            color: #17314f;
        }
        html:not(.dark) .kb-course-ad-placeholder strong {
            color: #8a6200;
        }
        html:not(.dark) .kb-course-ad-placeholder span {
            color: #5e7291;
        }
        @media (max-width: 1200px) {
            .kb-course-layout,
            .kb-course-layout.no-right-rail {
                grid-template-columns: 200px minmax(0, 1fr);
                padding-right: .15rem;
                gap: .12rem;
            }
            .kb-course-rail {
                grid-column: 1 / -1;
                position: static;
                margin-left: 0;
                padding-left: 0;
                border-left: 0;
                border-top: 1px solid rgba(168, 193, 224, 0.2);
                background: transparent;
                min-height: auto;
            }
            .kb-course-rail-inner {
                position: static;
                padding-top: .6rem;
                padding-bottom: 0;
            }
        }
        @media (max-width: 900px) {
            .kb-course-page { padding: 0; }
            .kb-course-layout,
            .kb-course-layout.no-right-rail {
                grid-template-columns: 1fr;
                gap: 0;
                padding-right: 0;
            }
            .kb-course-layout > [data-course-lesson-container] {
                display: block;
                width: 100%;
                min-height: auto;
            }
            .kb-course-lesson {
                --kb-lesson-padding: 1rem;
                width: 100%;
                min-height: auto;
                flex: 0 1 auto;
            }
            .kb-course-lesson-nav {
                grid-template-columns: 1fr;
                gap: .8rem;
            }
            .kb-course-lesson-nav-link,
            .kb-course-lesson-nav-link.is-next {
                justify-self: stretch;
                width: 100%;
            }
            .kb-course-preview-frame-shell {
                width: calc(100% + (var(--kb-lesson-padding) * 2));
                max-width: none;
            }
            .kb-course-rail { position: static; max-height: none; }
            .kb-course-mobile-toggle-row {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                position: sticky;
                top: calc(var(--kb-main-nav-height, 81px) + 42px);
                z-index: 45;
                width: 100%;
                margin: 0;
                padding: 0;
                background: transparent;
            }
            .kb-course-mobile-toggle {
                display: inline-flex;
                align-items: center;
                gap: .7rem;
                margin: 0;
                border: 1px solid rgba(255,255,255,0.12);
                background: linear-gradient(180deg, #132845 0%, #0d1d34 58%, #091423 100%);
                color: #edf5ff;
                border-radius: 16px;
                padding: .8rem 1rem;
                font-weight: 700;
                box-shadow: 0 18px 36px rgba(0,0,0,.22);
            }
            html:not(.dark) .kb-course-mobile-toggle {
                border-color: rgba(148, 163, 184, 0.18);
                background: linear-gradient(180deg, #ffffff 0%, #eef4fb 58%, #e8eff8 100%);
                color: #17314f;
                box-shadow: 0 18px 36px rgba(15, 23, 42, 0.08);
            }
            .kb-course-mobile-overlay {
                position: fixed;
                inset: 0;
                background: rgba(2, 8, 17, 0.55);
                z-index: 55;
            }
            html:not(.dark) .kb-course-mobile-overlay {
                background: rgba(148, 163, 184, 0.32);
            }
            .kb-course-mobile-overlay[data-open="true"] {
                display: block;
            }
            .kb-course-sidebar,
            .kb-course-rail { position: static; max-height: none; }
            .kb-course-sidebar {
                position: fixed;
                top: calc(var(--kb-main-nav-height, 81px) + 44px);
                left: 0;
                bottom: 0;
                width: min(340px, 88vw);
                height: auto;
                max-height: none;
                margin-bottom: 0;
                z-index: 60;
                overflow: hidden;
                transform: translateX(-102%);
                transition: transform .25s ease;
                border-radius: 0;
            }
            .kb-course-sidebar[data-mobile-open="true"] {
                transform: translateX(0);
            }
            .kb-course-rail {
                width: min(100%, calc(100% - 1rem));
                margin: 1.5rem auto 0;
                border-top: 1px solid rgba(168, 193, 224, 0.2);
                border-left: 0;
                padding: 1.25rem 0 0;
                background: transparent;
            }
            .kb-course-ad-shell {
                border-radius: 24px;
            }
            .kb-course-preview-frame,
            .kb-course-preview-frame-shell { min-height: 0; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-white">
    <?php require __DIR__ . '/Views/components/navbar.php'; ?>
    <?php require __DIR__ . '/Views/components/courses-navbar.php'; ?>

    <main class="kb-course-page">
        <div class="kb-course-mobile-toggle-row">
            <button type="button" class="kb-course-mobile-toggle" data-course-sidebar-button aria-expanded="false" aria-controls="kb-course-sidebar">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                <span>Course Contents</span>
            </button>
        </div>
        <div class="kb-course-mobile-overlay" data-course-sidebar-overlay data-open="false"></div>
        <div class="kb-course-layout<?= $showAdRail ? '' : ' no-right-rail'; ?>">
            <?php require __DIR__ . '/Views/components/course-sidebar.php'; ?>

            <div data-course-lesson-container>
            <?php if (is_array($activeTopic)): ?>
                <?php require __DIR__ . '/Views/components/course-lesson.php'; ?>
            <?php else: ?>
                <article class="kb-course-lesson">
                    <div class="kb-course-empty-state">
                        <h2>No Topics Yet</h2>
                        <p>This course has headers, but no topic content has been published yet.</p>
                    </div>
                </article>
            <?php endif; ?>
            </div>

            <?php if ($showAdRail) require __DIR__ . '/Views/components/ad-rail.php'; ?>
        </div>
    </main>

    <?php require __DIR__ . '/Views/components/try-coding.php'; ?>
    <footer class="site-footer">
        <div class="container footer-shell">
            <div class="footer-top">
                <a href="<?= htmlspecialchars($appUrl . '/', ENT_QUOTES, 'UTF-8'); ?>" class="footer-brand">
                    <img src="<?= htmlspecialchars(kb_brand_icon_url(), ENT_QUOTES, 'UTF-8'); ?>" alt="Kanbritech Learn logo" class="footer-brand-mark">
                    <div>
                        <strong>Kanbritech Learn</strong>
                        <span>Frontend to full-stack learning platform</span>
                    </div>
                </a>
                <nav class="footer-quick-links" aria-label="Footer shortcuts">
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=' . urlencode((string) $course['slug']), ENT_QUOTES, 'UTF-8'); ?>">Tutorials</a>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">Practice</a>
                    <a href="<?= htmlspecialchars($appUrl . '/admin/', ENT_QUOTES, 'UTF-8'); ?>">Manage Content</a>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">Bootcamps</a>
                    <a href="https://www.kanbritech.com/" target="_blank" rel="noreferrer">Contact Us</a>
                </nav>
            </div>

            <div class="footer-grid">
                <div class="footer-column">
                    <h3>Top Tutorials</h3>
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=html', ENT_QUOTES, 'UTF-8'); ?>">HTML Tutorial</a>
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=css', ENT_QUOTES, 'UTF-8'); ?>">CSS Tutorial</a>
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=javascript', ENT_QUOTES, 'UTF-8'); ?>">JavaScript Tutorial</a>
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=react', ENT_QUOTES, 'UTF-8'); ?>">React Tutorial</a>
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=php', ENT_QUOTES, 'UTF-8'); ?>">PHP Tutorial</a>
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=mysql', ENT_QUOTES, 'UTF-8'); ?>">MySQL Tutorial</a>
                </div>

                <div class="footer-column">
                    <h3>Current Course</h3>
                    <a href="<?= htmlspecialchars($appUrl . '/course?course=' . urlencode((string) $course['slug']), ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars((string) $course['title'], ENT_QUOTES, 'UTF-8'); ?> Overview</a>
                    <?php foreach (array_slice($courseSections, 0, 5) as $section): ?>
                        <a href="<?= htmlspecialchars($appUrl . '/course?course=' . urlencode((string) $course['slug']), ENT_QUOTES, 'UTF-8'); ?>"><?= htmlspecialchars((string) $section['title'], ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php endforeach; ?>
                </div>

                <div class="footer-column">
                    <h3>Learning Tools</h3>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">Code Challenges</a>
                    <a href="<?= htmlspecialchars($appUrl . '/admin/lessons', ENT_QUOTES, 'UTF-8'); ?>">Lesson Editor</a>
                    <a href="<?= htmlspecialchars($appUrl . '/admin/', ENT_QUOTES, 'UTF-8'); ?>">Courses</a>
                    <a href="<?= htmlspecialchars($appUrl . '/admin/users', ENT_QUOTES, 'UTF-8'); ?>">People</a>
                    <a href="<?= htmlspecialchars($appUrl . '/admin/', ENT_QUOTES, 'UTF-8'); ?>">Admin Dashboard</a>
                </div>

                <div class="footer-column">
                    <h3>Get Certified</h3>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">HTML Certificate</a>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">CSS Certificate</a>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">JavaScript Certificate</a>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">Frontend Certificate</a>
                    <a href="<?= htmlspecialchars($appUrl . '/register', ENT_QUOTES, 'UTF-8'); ?>">Full-Stack Track</a>
                </div>
            </div>

            <div class="academy-footer-managed-links"><p>Explore the academy</p><?php require __DIR__ . '/Views/components/academy-footer-links.php'; ?></div>
            <div class="footer-social">
                <a href="https://www.kanbritech.com/" target="_blank" rel="noreferrer" aria-label="Website">Web</a>
                <a href="#" aria-label="LinkedIn">in</a>
                <a href="#" aria-label="Discord">dc</a>
                <a href="#" aria-label="Facebook">f</a>
                <a href="#" aria-label="Instagram">ig</a>
                <a href="#" class="footer-text-link">Forum</a>
                <a href="<?= htmlspecialchars($appUrl . '/about', ENT_QUOTES, 'UTF-8'); ?>" class="footer-text-link">About</a>
                <a href="<?= htmlspecialchars($appUrl . '/', ENT_QUOTES, 'UTF-8'); ?>" class="footer-text-link">Academy</a>
                <a href="<?= htmlspecialchars($appUrl . '/contact', ENT_QUOTES, 'UTF-8'); ?>" class="footer-text-link">Contact</a>
                <a href="<?= htmlspecialchars($appUrl . '/privacy', ENT_QUOTES, 'UTF-8'); ?>" class="footer-text-link">Privacy</a>
            </div>

            <div class="footer-note">
                <p>Kanbritech Learn is built for modern coding education, guided practice, and project-based growth. Tutorials, references, examples, and roadmaps are organized to make learning easier and more practical.</p>
                <p><a href="https://www.kanbritech.com/" target="_blank" rel="noreferrer">Copyright 2026 by Kanbritech</a>. All rights reserved. Learn more at <a href="https://www.kanbritech.com/" target="_blank" rel="noreferrer">kanbritech.com</a>.</p>
            </div>
        </div>
        <p><a href="/site-map">All Courses and Lessons</a></p>
    </footer>
    <script src="assets/js/navigation.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const sidebar = document.querySelector('.kb-course-sidebar');
            const toggleButton = document.querySelector('[data-course-sidebar-button]');
            const overlay = document.querySelector('[data-course-sidebar-overlay]');

            if (!sidebar || !toggleButton || !overlay) {
                return;
            }

            const syncState = (open) => {
                sidebar.setAttribute('data-mobile-open', open ? 'true' : 'false');
                overlay.setAttribute('data-open', open ? 'true' : 'false');
                toggleButton.setAttribute('aria-expanded', open ? 'true' : 'false');
            };

            toggleButton.addEventListener('click', () => {
                const nextOpen = sidebar.getAttribute('data-mobile-open') !== 'true';
                syncState(nextOpen);
            });

            overlay.addEventListener('click', () => {
                syncState(false);
            });

            window.addEventListener('resize', () => {
                if (window.innerWidth > 900) {
                    syncState(false);
                }
            });

            syncState(false);
        });

        document.addEventListener('DOMContentLoaded', () => {
            const initLessonFrame = (lessonFrame) => {
                if (!lessonFrame || lessonFrame.dataset.frameReady === 'true') {
                    return;
                }

                lessonFrame.dataset.frameReady = 'true';

                const resizeLessonFrame = () => {
                    try {
                        const frameDocument = lessonFrame.contentDocument || lessonFrame.contentWindow?.document;

                        if (!frameDocument || !frameDocument.body || !frameDocument.documentElement) {
                            return;
                        }

                        const nextHeight = Math.max(
                            frameDocument.body.scrollHeight,
                            frameDocument.body.offsetHeight,
                            frameDocument.documentElement.scrollHeight,
                            frameDocument.documentElement.offsetHeight
                        );

                        if (nextHeight > 0) {
                            lessonFrame.style.height = `${nextHeight}px`;
                        }
                    } catch (error) {
                        // Ignore iframe sizing issues silently.
                    }
                };

                lessonFrame.addEventListener('load', () => {
                    resizeLessonFrame();

                    try {
                        const frameWindow = lessonFrame.contentWindow;

                        if (frameWindow) {
                            frameWindow.addEventListener('resize', resizeLessonFrame);
                        }
                    } catch (error) {
                        // Ignore iframe sizing issues silently.
                    }
                });

                window.addEventListener('resize', resizeLessonFrame);
                window.setTimeout(resizeLessonFrame, 80);
                window.setTimeout(resizeLessonFrame, 260);
            };

            const lessonContainer = document.querySelector('[data-course-lesson-container]');
            const sidebar = document.querySelector('.kb-course-sidebar');
            const overlay = document.querySelector('[data-course-sidebar-overlay]');
            const topicLinks = () => Array.from(document.querySelectorAll('[data-course-topic-link]'));
            const topicApiBase = <?= json_encode($topicApiUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

            const syncActiveTopicLink = (topicSlug) => {
                topicLinks().forEach((link) => {
                    const isActive = (link.dataset.topicSlug || '').toLowerCase() === String(topicSlug || '').toLowerCase();
                    link.classList.toggle('is-active', isActive);
                });
            };

            const closeMobileSidebar = () => {
                if (!sidebar || !overlay) {
                    return;
                }

                sidebar.setAttribute('data-mobile-open', 'false');
                overlay.setAttribute('data-open', 'false');
                const toggleButton = document.querySelector('[data-course-sidebar-button]');
                if (toggleButton) {
                    toggleButton.setAttribute('aria-expanded', 'false');
                }
            };

            const syncLessonTheme = () => {
                if (window.KBAppTheme && typeof window.KBAppTheme.syncCoursePreviewThemes === 'function') {
                    window.KBAppTheme.syncCoursePreviewThemes();
                }
            };

            const loadTopicContent = async (url, shouldPushState = true) => {
                if (!lessonContainer) {
                    return;
                }

                const targetUrl = new URL(url, window.location.origin);
                const courseSlug = targetUrl.searchParams.get('course') || '';
                const topicSlug = targetUrl.searchParams.get('topic') || '';

                if (!courseSlug || !topicSlug) {
                    window.location.href = targetUrl.toString();
                    return;
                }

                lessonContainer.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch(`${topicApiBase}?course=${encodeURIComponent(courseSlug)}&topic=${encodeURIComponent(topicSlug)}`, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    const result = await response.json();

                    if (!response.ok || !result.success || !result.data || !result.data.lesson_html) {
                        throw new Error(result.message || 'Unable to load topic content.');
                    }

                    lessonContainer.innerHTML = result.data.lesson_html;
                    syncActiveTopicLink(topicSlug);
                    closeMobileSidebar();

                    const lessonFrame = lessonContainer.querySelector('.kb-course-preview-frame');
                    if (lessonFrame) {
                        initLessonFrame(lessonFrame);
                        lessonFrame.addEventListener('load', syncLessonTheme, { once: true });
                        syncLessonTheme();
                        window.setTimeout(syncLessonTheme, 30);
                        window.setTimeout(syncLessonTheme, 120);
                        window.dispatchEvent(new Event('resize'));
                    }

                    if (shouldPushState) {
                        window.history.pushState({ course: courseSlug, topic: topicSlug }, '', targetUrl.toString());
                    }
                    if (result.data.seo) {
                        const seo = result.data.seo;
                        document.title = seo.title;
                        document.querySelector('link[rel="canonical"]').href = seo.canonical;
                        document.querySelector('meta[name="description"]').content = seo.description;
                        document.querySelector('meta[property="og:title"]').content = seo.title;
                        document.querySelector('meta[property="og:description"]').content = seo.description;
                        document.querySelector('meta[property="og:url"]').content = seo.canonical;
                        document.querySelector('meta[name="robots"]').content = seo.indexable && <?= kb_is_production() ? 'true' : 'false'; ?> ? 'index, follow, max-image-preview:large' : 'noindex, follow';
                        document.querySelector('#seo-schema').textContent = JSON.stringify(seo.schema);
                    }
                } catch (error) {
                    window.location.href = targetUrl.toString();
                } finally {
                    lessonContainer.removeAttribute('aria-busy');
                }
            };

            window.addEventListener('message', (event) => {
                const lessonFrame = lessonContainer ? lessonContainer.querySelector('.kb-course-preview-frame') : null;

                if (!lessonFrame || event.source !== lessonFrame.contentWindow) {
                    return;
                }

                if (event.data && event.data.type === 'kb-course-preview-theme-request') {
                    syncLessonTheme();
                    return;
                }

                if (!event.data || event.data.type !== 'kb-course-preview-height') {
                    return;
                }

                const nextHeight = Number(event.data.height || 0);

                if (nextHeight > 0) {
                    lessonFrame.style.height = `${nextHeight}px`;
                }
            });

            document.addEventListener('click', (event) => {
                const link = event.target.closest('[data-course-topic-link]');
                if (!link) {
                    return;
                }

                const courseSlug = (link.dataset.courseSlug || '').toLowerCase();
                if (courseSlug !== <?= json_encode(strtolower($activeCourse), JSON_UNESCAPED_UNICODE); ?>) {
                    return;
                }

                event.preventDefault();
                loadTopicContent(link.href, true);
            });

            window.addEventListener('popstate', () => {
                const currentUrl = new URL(window.location.href);
                const courseSlug = (currentUrl.searchParams.get('course') || '').toLowerCase();
                const topicSlug = currentUrl.searchParams.get('topic') || '';

                if (courseSlug === <?= json_encode(strtolower($activeCourse), JSON_UNESCAPED_UNICODE); ?> && topicSlug !== '') {
                    loadTopicContent(currentUrl.toString(), false);
                }
            });

            document.querySelectorAll('.kb-course-preview-frame').forEach((frame) => {
                initLessonFrame(frame);
            });
        });
    </script>
</body>
</html>
