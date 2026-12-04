<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/education.php';
kb_start_session();
header('Cache-Control: private, no-store');
$showAdRail = kb_should_reserve_ad_rail();
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$selectedClass = kb_selected_school_class();
$invalidClass = array_key_exists('class', $_GET) && $selectedClass === null;
$subjects = $selectedClass ? kb_school_subjects($selectedClass['slug']) : [];
$selectedSubject = null;
foreach ($subjects as $subject) {
    if ($subject['slug'] === ($_GET['subject'] ?? null)) $selectedSubject = $subject;
}
$invalidSubject = array_key_exists('subject', $_GET) && $selectedSubject === null;
if ($invalidClass || $invalidSubject) http_response_code(404);
$pageTitle = $invalidClass ? 'Class not found' : ($invalidSubject ? 'Subject not found' : ($selectedSubject['title'] ?? $selectedClass['title'] ?? 'School Syllabuses'));
$courseSections = $selectedSubject ? kb_school_subject_outline($selectedClass['slug'], $selectedSubject['slug']) : [];
$requestedTopic = $_GET['topic'] ?? '';
$activeTopic = is_string($requestedTopic) && $requestedTopic !== '' ? kb_course_find_topic_by_slug($courseSections, $requestedTopic) : kb_course_first_topic($courseSections);
$invalidTopic = array_key_exists('topic', $_GET) && (!is_string($requestedTopic) || $requestedTopic === '' || !$activeTopic);
$lessonTopics = $selectedSubject ? kb_course_flatten_topics($courseSections) : [];
$activeTopicIndex = null;
if ($activeTopic) foreach ($lessonTopics as $index => $lessonTopic) if (($lessonTopic['slug'] ?? '') === ($activeTopic['slug'] ?? '')) { $activeTopicIndex = $index; break; }
$previousTopic = $activeTopicIndex !== null && $activeTopicIndex > 0 ? $lessonTopics[$activeTopicIndex - 1] : null;
$nextTopic = $activeTopicIndex !== null && isset($lessonTopics[$activeTopicIndex + 1]) ? $lessonTopics[$activeTopicIndex + 1] : null;
$relatedLessons = [];
if ($activeTopicIndex !== null) {
    foreach ([$activeTopicIndex - 2, $activeTopicIndex + 2, $activeTopicIndex - 3, $activeTopicIndex + 3, $activeTopicIndex - 1, $activeTopicIndex + 1] as $index) {
        if (isset($lessonTopics[$index]) && count($relatedLessons) < 3) $relatedLessons[] = $lessonTopics[$index];
    }
}
$otherSubjectLessons = [];
if ($selectedClass && $selectedSubject) foreach ($subjects as $subjectOption) {
    if ($subjectOption['slug'] === $selectedSubject['slug']) continue;
    $first = kb_course_first_topic(kb_school_subject_outline($selectedClass['slug'], $subjectOption['slug']));
    $otherSubjectLessons[] = ['subject' => $subjectOption, 'topic' => $first];
    if (count($otherSubjectLessons) >= 3) break;
}
$lessonUrl = static fn (string $slug): string => kb_app_url('/tutorials?' . http_build_query(['class' => $selectedClass['slug'], 'subject' => $selectedSubject['slug'], 'topic' => $slug]));
if ($invalidTopic) { http_response_code(404); $pageTitle = 'Lesson not found'; }
$seoTitle = 'School Syllabuses and Lessons | Kanbritech Academy';
$seoDescription = 'Browse school syllabuses, subjects and topic-by-topic lessons at Kanbritech Academy.';
if ($selectedClass && !$selectedSubject) {
    $seoTitle = $selectedClass['title'] . ' Syllabus and Subjects | Kanbritech Academy';
    $seoDescription = 'Browse subjects and syllabus topics for ' . $selectedClass['title'] . '. Find clear school lessons and learning materials at Kanbritech Academy.';
} elseif ($selectedClass && $selectedSubject && !$invalidTopic && $activeTopic) {
    $seoTitle = $activeTopic['title'] . ' | ' . $selectedSubject['title'] . ', ' . $selectedClass['title'] . ' | Kanbritech Academy';
    $topicSummary = trim(strip_tags((string) ($activeTopic['summary'] ?? '')));
    $seoDescription = $topicSummary !== ''
        ? $topicSummary . ' Study ' . $activeTopic['title'] . ' in ' . $selectedSubject['title'] . ' for ' . $selectedClass['title'] . ' at Kanbritech Academy.'
        : 'Study ' . $activeTopic['title'] . ' in ' . $selectedSubject['title'] . ' for ' . $selectedClass['title'] . ' with a clear lesson and practice at Kanbritech Academy.';
} elseif ($selectedClass && $selectedSubject) {
    $seoTitle = $selectedSubject['title'] . ' Syllabus and Lessons for ' . $selectedClass['title'] . ' | Kanbritech Academy';
    $seoDescription = 'Explore the ' . $selectedSubject['title'] . ' syllabus and topic-by-topic lessons for ' . $selectedClass['title'] . ' at Kanbritech Academy.';
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>try{if(localStorage.getItem('kb-theme')==='dark')document.documentElement.classList.add('dark')}catch(error){}</script>
    <title><?= $escape($seoTitle); ?></title>
    <?php
    $canonicalQuery = array_filter(['class' => $selectedClass['slug'] ?? null, 'subject' => $selectedSubject['slug'] ?? null, 'topic' => $activeTopic['slug'] ?? null], static fn ($value): bool => $value !== null);
    kb_seo_head(['title' => $seoTitle, 'description' => kb_seo_description($seoDescription), 'canonical' => kb_app_url('/tutorials' . ($canonicalQuery ? '?' . http_build_query($canonicalQuery) : '')), 'indexable' => !($invalidClass || $invalidSubject || $invalidTopic) && (!$selectedSubject || !empty($activeTopic['content']))]);
    ?>
    <?php require __DIR__ . '/Views/components/analytics.php'; ?>
    <link rel="icon" href="<?= $escape(kb_brand_icon_url()); ?>">
    <link rel="stylesheet" href="assets/css/tailwind.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/academy-footer.css">
    <?php if ($selectedSubject || $showAdRail): ?>
        <link rel="stylesheet" href="assets/css/course-layout.css">
    <?php endif; ?>
    <?php if ($selectedSubject): ?>
        <link rel="stylesheet" href="assets/css/school-lesson.css">
        <link rel="stylesheet" href="assets/css/math-diagrams.css">
    <?php endif; ?>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-white">
    <?php require __DIR__ . '/Views/components/navbar.php'; ?>
    <?php require __DIR__ . '/Views/components/school-navbar.php'; ?>
    <main class="<?= $selectedSubject ? 'kb-course-page school-subject-learning' : 'school-tutorial-page' . ($showAdRail ? ' browse-with-ad-rail' : ''); ?>">
        <?php if ($selectedSubject): ?>
            <div class="kb-course-mobile-toggle-row">
                <button type="button" class="kb-course-mobile-toggle" data-school-toc-toggle aria-expanded="false" aria-controls="kb-course-sidebar">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                    Table of contents
                </button>
            </div>
            <div class="kb-course-mobile-overlay" data-school-toc-overlay data-open="false"></div>
            <div class="kb-course-layout<?= $showAdRail ? '' : ' no-right-rail'; ?>">
            <?php
            $course = ['slug' => $selectedClass['slug'] . '-' . $selectedSubject['slug']];
            $sidebarEmptyMessage = 'Topics and lessons will appear here when added.';
            $sidebarTopicUrl = static fn (string $slug): string => kb_app_url('/tutorials?' . http_build_query(['class' => $selectedClass['slug'], 'subject' => $selectedSubject['slug'], 'topic' => $slug]));
            if (!$courseSections) $courseSections = [['title' => $selectedSubject['title'], 'topics' => []]];
            require __DIR__ . '/Views/components/course-sidebar.php';
            ?>
        <?php endif; ?>
        <div class="school-subject-content<?= $selectedSubject ? ' kb-course-lesson' : ''; ?>">
        <nav class="school-breadcrumb" aria-label="Breadcrumb">
            <a href="<?= $escape(kb_app_url('/')); ?>">Home</a><span aria-hidden="true">/</span>
            <a href="<?= $escape(kb_app_url('/tutorials')); ?>">Tutorials</a>
            <?php if ($selectedClass): ?><span aria-hidden="true">/</span><a href="<?= $escape(kb_app_url('/tutorials?class=' . $selectedClass['slug'])); ?>"><?= $escape($selectedClass['title']); ?></a><?php endif; ?>
            <?php if ($selectedSubject): ?><span aria-hidden="true">/</span><span aria-current="page"><?= $escape($selectedSubject['title']); ?></span><?php endif; ?>
        </nav>
        <p class="school-level-label"><?= $escape($selectedClass ? $selectedClass['group'] . ($selectedSubject ? ' · ' . $selectedClass['title'] : '') : 'Learn at every level'); ?></p>
        <h1><?= $escape($pageTitle); ?></h1>
        <?php if ($invalidClass || $invalidSubject || $invalidTopic): ?>
            <p>Choose one of the classes below to explore school tutorials.</p>
        <?php elseif ($selectedSubject && $activeTopic): ?>
            <?= kb_school_lesson_html($activeTopic); ?>
            <?php
            $recapText = trim(strip_tags((string) ($activeTopic['summary'] ?? '')));
            if ($recapText === '') {
                $plainLesson = html_entity_decode(trim(strip_tags((string) ($activeTopic['content'] ?? ''))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $sentences = preg_split('/(?<=[.!?])\s+/u', $plainLesson, 3, PREG_SPLIT_NO_EMPTY) ?: [];
                $recapText = implode(' ', array_slice($sentences, 0, 2));
            }
            $practiceItems = is_array($activeTopic['practice'] ?? null) ? $activeTopic['practice'] : [];
            ?>
            <section class="school-learning-panel school-practice-panel" aria-labelledby="school-practice-heading">
                <p class="school-learning-eyebrow">CHECK YOUR UNDERSTANDING</p><h2 id="school-practice-heading">Quick practice</h2>
                <?php if ($practiceItems): ?>
                    <?php foreach ($practiceItems as $practiceIndex => $practiceItem): ?>
                        <?php if (!is_array($practiceItem) || !is_string($practiceItem['prompt'] ?? null) || !is_array($practiceItem['choices'] ?? null) || count($practiceItem['choices']) < 2) continue; $correctIndex = (int) ($practiceItem['answer'] ?? -1); ?>
                        <form class="school-practice-question" data-practice-question data-answer="<?= $correctIndex; ?>" data-explanation="<?= $escape((string) ($practiceItem['explanation'] ?? '')); ?>" data-correct-text="<?= $escape((string) ($practiceItem['choices'][$correctIndex] ?? '')); ?>">
                            <fieldset><legend><?= $escape((string) $practiceItem['prompt']); ?></legend>
                                <?php foreach ($practiceItem['choices'] as $choiceIndex => $choice): ?><label class="school-practice-choice"><input type="radio" name="school-practice-<?= (int) $practiceIndex; ?>" value="<?= (int) $choiceIndex; ?>"><span><b><?= chr(65 + (int) $choiceIndex); ?>.</b> <?= $escape((string) $choice); ?></span></label><?php endforeach; ?>
                            </fieldset>
                            <button type="submit">Check answer</button><p class="school-practice-feedback" data-practice-feedback role="status" hidden></p>
                        </form>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>Practice questions for this lesson are being prepared.</p>
                <?php endif; ?>
            </section>
            <?= kb_school_theory_html($activeTopic); ?>
            <?php if ($recapText !== ''): ?><section class="school-learning-panel school-recap-panel" aria-labelledby="school-recap-heading"><p class="school-learning-eyebrow">LESSON RECAP</p><h2 id="school-recap-heading">What you learned</h2><p><?= $escape($recapText); ?></p></section><?php endif; ?>
            <nav class="school-lesson-stepper" aria-label="Lesson navigation">
                <?php if ($previousTopic): ?><a class="school-step-link school-step-previous" href="<?= $escape($lessonUrl($previousTopic['slug'])); ?>"><span>Previous lesson</span><strong>&larr; <?= $escape($previousTopic['title']); ?></strong></a><?php else: ?><span class="school-step-placeholder">This is the first lesson in this subject.</span><?php endif; ?>
                <?php if ($nextTopic): ?><a class="school-step-link school-step-next" href="<?= $escape($lessonUrl($nextTopic['slug'])); ?>"><span>Continue learning</span><strong>Next: <?= $escape($nextTopic['title']); ?> &rarr;</strong></a><?php else: ?><a class="school-step-link school-step-next" href="<?= $escape(kb_app_url('/tutorials?class=' . $selectedClass['slug'] . '&subject=' . $selectedSubject['slug'])); ?>"><span>Subject complete</span><strong>Review the topic list &rarr;</strong></a><?php endif; ?>
            </nav>
            <?php if ($relatedLessons): ?><section class="school-related-learning" aria-labelledby="school-related-heading"><p class="school-learning-eyebrow">KEEP LEARNING</p><h2 id="school-related-heading">Related <?= $escape($selectedSubject['title']); ?> lessons</h2><div class="school-related-grid"><?php foreach ($relatedLessons as $relatedTopic): ?><a class="school-related-card" href="<?= $escape($lessonUrl($relatedTopic['slug'])); ?>"><span><?= $escape($selectedClass['title']); ?> · <?= $escape($selectedSubject['title']); ?></span><strong><?= $escape($relatedTopic['title']); ?></strong><?php if (!empty($relatedTopic['summary'])): ?><p><?= $escape($relatedTopic['summary']); ?></p><?php endif; ?><b>Open lesson &rarr;</b></a><?php endforeach; ?></div></section><?php endif; ?>
            <?php if ($otherSubjectLessons): ?>
                <section class="school-related-learning school-other-subjects" aria-labelledby="school-other-subjects-heading">
                    <p class="school-learning-eyebrow">EXPLORE THIS CLASS</p><h2 id="school-other-subjects-heading">Try another subject</h2>
                    <div class="school-related-grid">
                        <?php foreach ($otherSubjectLessons as $suggestion): ?>
                            <?php $suggestionQuery = ['class' => $selectedClass['slug'], 'subject' => $suggestion['subject']['slug']]; if ($suggestion['topic']) $suggestionQuery['topic'] = $suggestion['topic']['slug']; $suggestionUrl = kb_app_url('/tutorials?' . http_build_query($suggestionQuery)); ?>
                            <a class="school-related-card" href="<?= $escape($suggestionUrl); ?>"><span><?= $escape($selectedClass['title']); ?> · Subject</span><strong><?= $escape($suggestion['subject']['title']); ?></strong><?php if ($suggestion['topic']): ?><p>Start with <?= $escape($suggestion['topic']['title']); ?></p><?php else: ?><p>Explore lessons and syllabus topics.</p><?php endif; ?><b>Explore subject &rarr;</b></a>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php elseif ($selectedSubject): ?>
            <p><?= $escape($selectedClass['title']); ?> &middot; <?= $escape($selectedSubject['title']); ?></p>
            <section class="school-subject-empty" aria-labelledby="lessons-heading">
                <h2 id="lessons-heading">Lessons are being prepared</h2>
                <p>Topics and lessons for this subject are coming soon.</p>
            </section>
        <?php elseif ($selectedClass): ?>
            <p>Find subjects, topics, and lessons for <?= $escape($selectedClass['title']); ?>.</p>
            <section class="school-subject-list" aria-labelledby="subjects-heading">
                <h2 id="subjects-heading">Choose a subject</h2>
                <div class="school-subject-cards">
                    <?php foreach ($subjects as $subject): ?>
                        <a href="<?= $escape(kb_app_url('/tutorials?class=' . $selectedClass['slug'] . '&subject=' . $subject['slug'])); ?>"><?= $escape($subject['title']); ?><span aria-hidden="true"> &rarr;</span></a>
                    <?php endforeach; ?>
                </div>
                <?php if (!$subjects): ?><p>Subjects for this class are being prepared.</p><?php endif; ?>
            </section>
        <?php else: ?>
            <p>Choose your class to begin learning.</p>
        <?php endif; ?>
        <?php if (!$selectedSubject): ?>
        <div class="school-class-directory">
            <?php foreach (kb_school_groups() as $group): ?>
                <section class="school-menu-group">
                    <h2><?= $escape($group['title']); ?></h2>
                    <ul>
                        <?php foreach ($group['classes'] as $schoolClass): ?>
                            <li><a href="<?= $escape(kb_app_url('/tutorials?class=' . $schoolClass['slug'])); ?>"<?= $selectedClass && $selectedClass['slug'] === $schoolClass['slug'] ? ' aria-current="page"' : ''; ?>><?= $escape($schoolClass['title']); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        </div>
        <?php if ($selectedSubject): ?>
            <?php if ($showAdRail) require __DIR__ . '/Views/components/ad-rail.php'; ?>
            </div>
        <?php elseif ($showAdRail && !$invalidClass && !$invalidSubject): ?>
            <?php require __DIR__ . '/Views/components/ad-rail.php'; ?>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/Views/components/academy-footer.php'; ?>
    <script src="assets/js/school-learning.js?v=<?= (int) filemtime(__DIR__ . '/assets/js/school-learning.js'); ?>" defer></script>
    <script src="assets/js/navigation.js"></script>
</body>
</html>
