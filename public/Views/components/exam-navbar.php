<?php $navEscape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); ?>
<nav class="school-subject-navbar" aria-label="<?= $navEscape($exam['title'] . ' subjects'); ?>" data-courses-navbar>
    <div class="school-subject-bar">
        <button type="button" data-scroll-courses-left aria-label="Scroll subjects left"><svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15 6-6 6 6 6" /></svg></button>
        <form class="school-selected-class" action="<?= $navEscape(kb_app_url('/past-questions')); ?>" method="get">
            <input type="hidden" name="exam" value="<?= $navEscape($exam['slug']); ?>">
            <?php if ($subject): ?><input type="hidden" name="subject" value="<?= $navEscape($subject['slug']); ?>"><?php endif; ?>
            <span class="school-class-dot" aria-hidden="true"></span>
            <select name="year" aria-label="Select exam year" data-class-switcher <?= !$years ? 'disabled' : ''; ?>>
                <?php if (!$years): ?><option><?= $navEscape($exam['title']); ?></option><?php endif; ?>
                <?php foreach ($years as $availableYear): ?>
                    <option value="<?= $navEscape($availableYear); ?>" <?= $year === $availableYear ? 'selected' : ''; ?>><?= $navEscape($exam['title'] . ' · ' . $availableYear); ?></option>
                <?php endforeach; ?>
            </select>
            <svg class="school-class-chevron" width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m6 9 6 6 6-6" /></svg>
            <noscript><button type="submit">Go</button></noscript>
        </form>
        <div class="school-subject-scroll"><div data-courses-scroll>
            <?php foreach ($exam['subjects'] as $navSubject): ?>
                <a href="<?= $navEscape(kb_exam_subject_url($exam, $navSubject, $year)); ?>" data-course-pill="<?= $navEscape($navSubject['slug']); ?>" <?= ($subject['slug'] ?? '') === $navSubject['slug'] ? 'aria-current="page"' : ''; ?>>
                    <span style="background: <?= $navEscape($navSubject['color']); ?>;"><?= $navEscape($navSubject['icon']); ?></span><span><?= $navEscape($navSubject['title']); ?></span>
                </a>
            <?php endforeach; ?>
        </div></div>
        <button type="button" data-scroll-courses-right aria-label="Scroll subjects right"><svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m9 6 6 6-6 6" /></svg></button>
    </div>
</nav>
