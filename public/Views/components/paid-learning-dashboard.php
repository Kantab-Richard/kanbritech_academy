<?php
$enrolledCourses = [];
foreach (kb_file_courses() as $paidCourse) {
    if (!kb_course_paid($paidCourse) || !kb_course_enrolled($paidCourse, $currentUser)) continue;
    $enrolledCourses[] = $paidCourse;
}
$learningEscape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<?php if (!$enrolledCourses): ?>
<article class="kb-user-dashboard-card"><h2>No paid enrollments yet</h2><p>Your enrolled paid courses will appear here once the academy grants access.</p><a href="/">Browse courses</a></article>
<?php endif; ?>
<?php foreach ($enrolledCourses as $paidCourse):
    $progress = kb_course_progress($paidCourse, $currentUser, kb_file_course_outline_payload($paidCourse));
    $resumeUrl = '/course?course=' . rawurlencode($paidCourse['slug']) . '&topic=' . rawurlencode($progress['resume']);
?>
<article class="kb-user-dashboard-card">
    <h2><?= $learningEscape($paidCourse['title']); ?></h2>
    <p><?= count($progress['completed']); ?> of <?= $progress['total']; ?> lessons completed &middot; <?= $progress['percent']; ?>%</p>
    <progress value="<?= $progress['percent']; ?>" max="100" aria-label="<?= $learningEscape($paidCourse['title']); ?> progress" style="width:100%"></progress>
    <p><a href="<?= $learningEscape($resumeUrl); ?>"><?= $progress['resume'] === '' ? 'View course' : 'Continue learning'; ?> &rarr;</a></p>
</article>
<?php endforeach; ?>
