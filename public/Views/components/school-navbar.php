<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/app.php';
require_once dirname(__DIR__, 2) . '/includes/education.php';
$navClass = kb_selected_school_class();
$navSubjects = $navClass ? kb_school_subjects($navClass['slug']) : [];
$activeSubjectSlug = isset($_GET['subject']) && is_string($_GET['subject']) ? $_GET['subject'] : '';
$navEscape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<nav class="school-subject-navbar" aria-label="<?= $navEscape($navClass ? $navClass['title'] . ' subjects' : 'Class subjects'); ?>" data-courses-navbar>
    <div class="school-subject-bar">
        <button type="button" data-scroll-courses-left aria-label="Scroll subjects left">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15 6-6 6 6 6" /></svg>
        </button>
        <form class="school-selected-class" action="<?= $navEscape(kb_app_url('/tutorials')); ?>" method="get">
            <span class="school-class-dot" aria-hidden="true"></span>
            <select name="class" aria-label="Select class" data-class-switcher>
                <?php if (!$navClass): ?><option value="" selected disabled>Choose class</option><?php endif; ?>
                <?php foreach (kb_school_groups() as $group): ?>
                    <optgroup label="<?= $navEscape($group['title']); ?>">
                        <?php foreach ($group['classes'] as $class): ?>
                            <option value="<?= $navEscape($class['slug']); ?>"<?= ($navClass['slug'] ?? '') === $class['slug'] ? ' selected' : ''; ?>><?= $navEscape($class['title']); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                <?php endforeach; ?>
            </select>
            <svg class="school-class-chevron" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 9 6 6 6-6" /></svg>
            <noscript><button type="submit">Go</button></noscript>
        </form>
        <div class="school-subject-scroll">
            <div data-courses-scroll>
                <?php if (!$navClass): ?>
                    <a class="school-subject-prompt" href="<?= $navEscape(kb_app_url('/tutorials')); ?>">Choose a class from Tutorials to see its subjects</a>
                <?php elseif (!$navSubjects): ?>
                    <span class="school-subject-prompt">Subjects for this class are being prepared.</span>
                <?php else: ?>
                    <?php foreach ($navSubjects as $subject): ?>
                        <a href="<?= $navEscape(kb_app_url('/tutorials?class=' . $navClass['slug'] . '&subject=' . $subject['slug'])); ?>" data-course-pill="<?= $navEscape($subject['slug']); ?>" <?= $activeSubjectSlug === $subject['slug'] ? 'aria-current="page"' : ''; ?>>
                            <span style="background: <?= $navEscape(preg_match('/^#[a-f0-9]{6}$/i', $subject['color'] ?? '') ? $subject['color'] : '#2563eb'); ?>;"><?= $navEscape($subject['icon']); ?></span>
                            <span><?= $navEscape($subject['title']); ?></span>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <button type="button" data-scroll-courses-right aria-label="Scroll subjects right">
            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 6 6 6-6 6" /></svg>
        </button>
    </div>
</nav>
