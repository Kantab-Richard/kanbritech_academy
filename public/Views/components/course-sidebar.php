<?php
declare(strict_types=1);

if (!function_exists('kb_render_course_sidebar_topics')) {
    function kb_render_course_sidebar_topics(array $topics, string $courseSlug, string $activeTopicSlug, int $depth = 0, ?callable $topicUrl = null, bool $collapsible = false): string
    {
        $html = '';

        foreach ($topics as $topic) {
            $topicSlug = (string) ($topic['slug'] ?? '');
            $topicTitle = (string) ($topic['title'] ?? 'Untitled Topic');
            $isActive = strtolower($activeTopicSlug) === strtolower($topicSlug);
            $hasChildren = !empty($topic['children'] ?? []);
            $paddingLeft = 18 + ($depth * 18);
            $url = $topicUrl ? $topicUrl($topicSlug) : kb_app_url('/course.php?course=' . urlencode($courseSlug) . '&topic=' . urlencode($topicSlug));

            $html .= '<li class="kb-course-topic-item">';
            $isExpanded = $isActive || str_starts_with($activeTopicSlug, $topicSlug . '-');
            $childrenId = 'topic-children-' . substr(hash('sha256', $courseSlug . ':' . $topicSlug), 0, 16);
            if ($hasChildren && $collapsible) {
                $html .= '<button type="button" class="kb-course-topic-link kb-course-topic-toggle" data-course-topic-toggle aria-expanded="' . ($isExpanded ? 'true' : 'false') . '" aria-controls="' . $childrenId . '" style="padding-left:' . (int) $paddingLeft . 'px">';
                $html .= '<span class="kb-course-topic-text">' . htmlspecialchars($topicTitle, ENT_QUOTES, 'UTF-8') . '</span><span class="kb-course-topic-caret" aria-hidden="true">&#9662;</span></button>';
            } else {
            $html .= '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" data-course-topic-link data-topic-slug="' . htmlspecialchars($topicSlug, ENT_QUOTES, 'UTF-8') . '" data-course-slug="' . htmlspecialchars($courseSlug, ENT_QUOTES, 'UTF-8') . '" class="kb-course-topic-link ' . ($isActive ? 'is-active' : '') . '" style="padding-left:' . (int) $paddingLeft . 'px">';
            $html .= '<span class="kb-course-topic-text">' . htmlspecialchars($topicTitle, ENT_QUOTES, 'UTF-8') . '</span>';
            $html .= '<span class="kb-course-topic-caret">' . ($hasChildren ? '&#9662;' : '') . '</span>';
            $html .= '</a>';
            }

            if ($hasChildren) {
                $html .= '<ul class="kb-course-topic-children"' . ($collapsible ? ' id="' . $childrenId . '"' . ($isExpanded ? '' : ' hidden') : '') . '>';
                $html .= kb_render_course_sidebar_topics($topic['children'], $courseSlug, $activeTopicSlug, $depth + 1, $topicUrl, $collapsible);
                $html .= '</ul>';
            }

            $html .= '</li>';
        }

        return $html;
    }
}
?>
<aside class="kb-course-sidebar" id="kb-course-sidebar" data-mobile-open="false" aria-label="Table of contents">
    <div class="kb-course-sidebar-scroll">
        <?php if (!empty($sidebarTitle)): ?><h2 class="kb-course-sidebar-title"><?= htmlspecialchars($sidebarTitle, ENT_QUOTES, 'UTF-8'); ?></h2><?php endif; ?>
        <?php foreach ($courseSections as $section): ?>
            <section class="kb-course-sidebar-section">
                <h2 class="kb-course-sidebar-title"><?= htmlspecialchars((string) $section['title'], ENT_QUOTES, 'UTF-8'); ?></h2>
                <?php if (!empty($section['topics'] ?? [])): ?>
                    <ul class="kb-course-topic-list">
                        <?= kb_render_course_sidebar_topics($section['topics'], (string) $course['slug'], (string) ($activeTopic['slug'] ?? ''), 0, $sidebarTopicUrl ?? null, $sidebarCollapsible ?? false); ?>
                    </ul>
                <?php else: ?>
                    <p class="kb-course-sidebar-empty"><?= htmlspecialchars($sidebarEmptyMessage ?? 'No topics under this header yet.', ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    </div>
</aside>
