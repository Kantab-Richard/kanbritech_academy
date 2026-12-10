<?php
declare(strict_types=1);
require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/exams.php';
kb_start_session();
$showAdRail = kb_should_reserve_ad_rail();
$catalogue = kb_exam_catalogue();
$state = kb_exam_resolve($catalogue, $_GET);
$exam = $state['exam'];
$subject = $state['subject'];
$year = $state['year'];
$paperType = $state['paper'];
$paperVersion = $state['version'];
$paperVersions = $state['versions'];
$years = $state['years'];
$error = $state['error'];
if ($error) http_response_code(404);
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$paperTitle = $paperType === 'theory' ? 'Theory' : 'Objectives';
$pageTitle = $error ?? ($subject ? $subject['title'] . ' Past Questions' : ($exam ? $exam['title'] . ' Past Questions' : 'Past Questions'));
$paper = $subject && $year && $paperType && $paperVersion ? ($subject['years'][$year][$paperVersion][$paperType] ?? null) : null;
$versionLabel = $paperVersion && $year ? kb_exam_version_label($paperVersion, $year) : '';
$subjectGroups = [];
foreach ($exam['subjects'] ?? [] as $item) $subjectGroups[$item['group']][] = $item;
$examName = (string) ($exam['title'] ?? 'BECE and WASSCE');
$seoTitle = $pageTitle . ' | ' . $examName . ' Past Questions | Kanbritech Academy';
$seoDescription = 'Browse ' . $examName . ' past questions by subject, year and paper type. Practise available questions and review answers on Kanbritech Academy.';
if ($subject && $year && $paperType && $paper !== null) {
    $seoTitle = $examName . ' ' . $subject['title'] . ' ' . $versionLabel . ' ' . $paperTitle . ' Past Questions | Kanbritech Academy';
    $seoDescription = 'Practise ' . $versionLabel . ' ' . $examName . ' ' . $subject['title'] . ' ' . strtolower($paperTitle) . ' past questions. Review available answers and explanations on Kanbritech Academy.';
} elseif ($subject) {
    $seoTitle = $examName . ' ' . $subject['title'] . ' Past Questions | Kanbritech Academy';
    $seoDescription = 'Browse ' . $examName . ' past questions for ' . $subject['title'] . ' by year and paper type. Practise available questions and review answers on Kanbritech Academy.';
} elseif ($exam) {
    $seoTitle = $examName . ' Past Questions by Subject and Year | Kanbritech Academy';
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title><?= $escape($seoTitle); ?></title>
    <?php kb_seo_head(['title' => $seoTitle, 'description' => kb_seo_description($seoDescription), 'canonical' => $exam ? kb_exam_url($exam['slug'], $subject['slug'] ?? null, $subject ? $year : null, $subject ? $paperType : null, $subject && $year ? $paperVersion : null) : kb_app_url('/past-questions'), 'indexable' => !$error && (!$subject || $paper !== null)]); ?>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>">
    <link rel="stylesheet" href="assets/css/tailwind.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/academy-footer.css">
    <?php if (($subject && !$error) || $showAdRail): ?>
        <link rel="stylesheet" href="assets/css/course-layout.css">
    <?php endif; ?>
    <?php if ($subject && !$error): ?>
        <link rel="stylesheet" href="assets/css/school-lesson.css">
        <link rel="stylesheet" href="assets/css/exam-layout.css?v=<?= (int) filemtime(__DIR__ . '/assets/css/exam-layout.css'); ?>">
        <link rel="stylesheet" href="assets/css/exam-practice.css">
    <?php endif; ?>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-white">
    <?php require __DIR__ . '/Views/components/navbar.php'; ?>
    <?php if ($exam): require __DIR__ . '/Views/components/exam-navbar.php'; endif; ?>
    <?php if ($subject && !$error): $mobileEditions = kb_exam_editions($exam, $subject); ?>
        <nav class="exam-mobile-toc" aria-label="Available past-question years">
            <div class="exam-mobile-toc-track">
                <?php foreach ($mobileEditions as $edition):
                    $editionYear = $edition['year'];
                    $editionVersion = $edition['version'];
                    $editionPapers = $subject['years'][$editionYear][$editionVersion] ?? [];
                    if (!$editionPapers && $editionVersion === 'school') $editionPapers = $subject['years'][$editionYear] ?? [];
                    $editionPaper = $paperType && isset($editionPapers[$paperType]) ? $paperType : (isset($editionPapers['objectives']) ? 'objectives' : 'theory');
                    $editionUrl = kb_exam_url($exam['slug'], $subject['slug'], $editionYear, $editionPaper, $editionVersion);
                    $editionIsCurrent = $year === $editionYear && $paperVersion === $editionVersion;
                ?>
                    <a href="<?= $escape($editionUrl); ?>" <?= $editionIsCurrent ? 'aria-current="page" data-active-exam-edition' : ''; ?>><?= $escape($edition['label']); ?></a>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>
    <main class="<?= $subject && !$error ? 'kb-course-page school-subject-learning exam-learning' : 'school-tutorial-page' . ($showAdRail && !$error ? ' browse-with-ad-rail' : ''); ?>">
        <?php if ($subject && !$error): ?>
            <div class="kb-course-layout<?= $showAdRail ? '' : ' no-right-rail'; ?>">
            <?php
            $course = ['slug' => $exam['slug'] . '-' . $subject['slug']];
            $courseSections = kb_exam_outline($subject);
            $activeTopic = $year && $paperType && $paperVersion ? ['slug' => $year . '-' . $paperVersion . '-' . $paperType] : null;
            $sidebarEmptyMessage = 'No exam papers added for this subject yet.';
            $sidebarCollapsible = true;
            $sidebarTopicUrl = static function (string $slug) use ($exam, $subject): string {
                if (preg_match('/^(\d{4})-(school|private)-(objectives|theory)$/', $slug, $match)) return kb_exam_url($exam['slug'], $subject['slug'], $match[1], $match[3], $match[2]);
                return kb_exam_url($exam['slug'], $subject['slug']);
            };
            require __DIR__ . '/Views/components/course-sidebar.php';
            ?>
        <?php endif; ?>
        <div class="school-subject-content<?= $subject && !$error ? ' kb-course-lesson' : ''; ?>">
            <nav class="school-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= $escape(kb_app_url('/')); ?>">Home</a><span aria-hidden="true">/</span><a href="<?= $escape(kb_app_url('/past-questions')); ?>">Past Questions</a>
                <?php if ($exam): ?><span aria-hidden="true">/</span><a href="<?= $escape(kb_exam_url($exam['slug'])); ?>"><?= $escape($exam['title']); ?></a><?php endif; ?>
                <?php if ($subject): ?><span aria-hidden="true">/</span><a href="<?= $escape(kb_exam_subject_url($exam, $subject, $year, $paperVersion)); ?>"><?= $escape($subject['title']); ?></a><?php endif; ?>
                <?php if ($year && $subject): ?><span aria-hidden="true">/</span><span aria-current="page"><?= $escape($versionLabel . ' ' . $paperTitle); ?></span><?php endif; ?>
            </nav>
            <p class="school-level-label"><?= $escape($exam ? $exam['title'] . ' Past Questions' : 'Exam practice'); ?></p>
            <h1><?= $escape($pageTitle); ?></h1>
            <?php if ($error): ?>
                <p>This exam, subject, or paper could not be found. Choose an exam below.</p>
            <?php elseif ($subject && $year): ?>
                <h2 class="exam-paper-heading"><?= $escape($paperTitle); ?></h2>
                <?php if (count($paperVersions) > 1): ?><nav class="exam-version-tabs" aria-label="Paper version">
                    <?php foreach ($paperVersions as $availableVersion): $versionPapers = $subject['years'][$year][$availableVersion] ?? []; $versionPaper = isset($versionPapers[$paperType]) ? $paperType : (isset($versionPapers['objectives']) ? 'objectives' : 'theory'); ?>
                        <a href="<?= $escape(kb_exam_url($exam['slug'], $subject['slug'], $year, $versionPaper, $availableVersion)); ?>" <?= $paperVersion === $availableVersion ? 'aria-current="page"' : ''; ?>><?= $escape(kb_exam_version_label($availableVersion, $year)); ?></a>
                    <?php endforeach; ?>
                </nav><?php else: ?><p class="exam-version-label"><?= $escape($versionLabel); ?></p><?php endif; ?>
                <nav class="exam-paper-tabs" aria-label="Paper type">
                    <?php foreach (['objectives' => 'Objectives', 'theory' => 'Theory'] as $type => $title): ?><a href="<?= $escape(kb_exam_url($exam['slug'], $subject['slug'], $year, $type, $paperVersion)); ?>" <?= $paperType === $type ? 'aria-current="page"' : ''; ?>><?= $escape($title); ?></a><?php endforeach; ?>
                </nav>
                <?php if ($paper): ?>
                    <?php if (!empty($paper['question_paper'])): require __DIR__ . '/Views/components/exam-question-paper.php'; endif; ?>
                    <?php if ($paper['content'] !== ''): ?><article aria-label="<?= $escape($year . ' ' . $paperTitle . ' paper'); ?>" class="school-topic-text exam-paper-content"><?= $escape($paper['content']); ?></article><?php endif; ?>
                    <?php if (!empty($paper['source_url']) && empty($paper['question_paper'])): ?>
                        <section class="exam-source-panel" aria-label="Paper source">
                            <?php if ($paper['content'] === ''): ?><h3>Read this paper on <?= $escape($paper['source_name']); ?></h3><p>The questions are hosted on the source website. Open the source to read this paper.</p><?php endif; ?>
                            <a href="<?= $escape($paper['source_url']); ?>" target="_blank" rel="noopener noreferrer">Open <?= $escape($year . ' ' . $subject['title'] . ' on ' . $paper['source_name']); ?> <span aria-hidden="true">&#8599;</span></a>
                        </section>
                    <?php endif; ?>
                <?php else: ?><p>This <?= $escape(strtolower($paperTitle)); ?> paper has not been added yet for <?= $escape(strtolower($versionLabel)); ?>. Choose another paper version.</p><?php endif; ?>
            <?php elseif ($subject): ?>
                <section class="school-subject-empty"><h2>No past questions added yet</h2><p>Available years will appear in the dropdown and sidebar when papers are added. Each year will have Objectives and Theory.</p></section>
            <?php elseif ($exam): ?>
                <p><?= $year ? 'Choose a subject for ' . $escape($year) . '.' : 'Choose a subject to browse its exam years and papers.'; ?></p>
                <?php foreach ($subjectGroups as $groupTitle => $groupSubjects): ?>
                    <section class="exam-subject-group">
                        <?php if (count($subjectGroups) > 1): ?><h2><?= $escape($groupTitle); ?></h2><?php endif; ?>
                        <div class="school-subject-cards">
                            <?php foreach ($groupSubjects as $item): ?><a href="<?= $escape(kb_exam_subject_url($exam, $item, $year)); ?>"><?= $escape($item['title']); ?><span aria-hidden="true">&rarr;</span></a><?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>
            <?php endif; ?>
            <?php if (!$exam || $error): ?><div class="school-subject-cards"><?php foreach ($catalogue as $item): ?><a href="<?= $escape(kb_exam_url($item['slug'])); ?>"><?= $escape($item['title']); ?> Past Questions</a><?php endforeach; ?></div><?php endif; ?>
        </div>
        <?php if ($subject && !$error): ?>
            <?php if ($showAdRail) require __DIR__ . '/Views/components/ad-rail.php'; ?>
            </div>
        <?php elseif ($showAdRail && !$error): ?>
            <?php require __DIR__ . '/Views/components/ad-rail.php'; ?>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/Views/components/academy-footer.php'; ?>
    <script src="assets/js/navigation.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/navigation.js'); ?>"></script>
    <?php if (!empty($paper['question_paper'])): ?><script src="assets/js/exam-practice.js"></script><?php endif; ?>
</body>
</html>
