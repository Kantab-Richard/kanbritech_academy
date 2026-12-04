<?php
$menuExam = kb_exam_catalogue()[$examMenu] ?? null;
$menuSubjectGroups = [];
foreach ($menuExam['subjects'] ?? [] as $menuSubject) $menuSubjectGroups[$menuSubject['group']][] = $menuSubject;
$menuPreferredYear = is_string($_GET['year'] ?? null) ? $_GET['year'] : null;
$menuPreferredVersion = is_string($_GET['version'] ?? null) ? $_GET['version'] : null;
?>
<div class="exam-subject-groups" style="--exam-menu-columns: <?= max(1, min(4, count($menuSubjectGroups))); ?>;">
    <?php foreach ($menuSubjectGroups as $menuGroupTitle => $menuSubjects): ?>
        <section class="exam-subject-menu-group">
            <h2><?= htmlspecialchars($menuGroupTitle, ENT_QUOTES, 'UTF-8'); ?></h2>
            <ul>
                <?php foreach ($menuSubjects as $menuSubject): ?>
                    <li><a href="<?= htmlspecialchars(kb_exam_subject_url($menuExam, $menuSubject, $menuPreferredYear, $menuPreferredVersion), ENT_QUOTES, 'UTF-8'); ?>" data-exam-subject-link="<?= htmlspecialchars($examMenu, ENT_QUOTES, 'UTF-8'); ?>"<?= ($_GET['exam'] ?? null) === $examMenu && ($_GET['subject'] ?? null) === $menuSubject['slug'] ? ' aria-current="page"' : ''; ?>><?= htmlspecialchars($menuSubject['title'], ENT_QUOTES, 'UTF-8'); ?></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
