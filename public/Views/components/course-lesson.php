<?php
declare(strict_types=1);
if (!kb_course_access_allowed($course)) {
    $priceLabel = ($course['currency'] ?? 'GHS') . ' ' . ($course['price'] ?? '0.00');
    ?><article class="kb-course-lesson"><h1><?= htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?></h1><p>Paid course &middot; <?= htmlspecialchars($priceLabel, ENT_QUOTES, 'UTF-8'); ?></p><p>Contact the academy to arrange payment and enrollment. Access is granted after payment is confirmed.</p><a href="/login">Sign in</a> &middot; <a href="/user_dashboard">My courses</a></article><?php
    return;
}

$previewDocument = trim((string) ($activeTopic['preview_document'] ?? ''));
$lessonContent = trim((string) ($activeTopic['content'] ?? ''));
$summary = trim((string) ($activeTopic['summary'] ?? ''));
$topicTitle = (string) ($activeTopic['title'] ?? 'Topic');
$sectionTitle = (string) ($activeSection['title'] ?? 'Header');
$courseTitle = (string) ($course['title'] ?? 'Course');
$estimatedHours = (int) ($course['estimated_hours'] ?? 0);
$previousTopic = isset($previousTopic) && is_array($previousTopic) ? $previousTopic : null;
$nextTopic = isset($nextTopic) && is_array($nextTopic) ? $nextTopic : null;
$courseSlug = (string) ($course['slug'] ?? '');

if (!function_exists('kb_course_render_lesson_file')) {
    function kb_course_render_lesson_file(?string $path): string
    {
        if ($path === null || $path === '' || !is_file($path)) {
            return '';
        }

        $contentRoot = realpath(kb_content_path());
        $resolvedPath = realpath($path);

        if ($contentRoot === false || $resolvedPath === false || !str_starts_with($resolvedPath, $contentRoot . DIRECTORY_SEPARATOR)) {
            return '';
        }

        ob_start();
        include $resolvedPath;

        return trim((string) ob_get_clean());
    }
}

if (!function_exists('kb_course_read_content_file')) {
    function kb_course_read_content_file(?string $path): string
    {
        if ($path === null || $path === '' || !is_file($path)) {
            return '';
        }

        $contentRoot = realpath(kb_content_path());
        $resolvedPath = realpath($path);

        if ($contentRoot === false || $resolvedPath === false || !str_starts_with($resolvedPath, $contentRoot . DIRECTORY_SEPARATOR)) {
            return '';
        }

        return trim((string) file_get_contents($resolvedPath));
    }
}

if (!function_exists('kb_course_build_example_document')) {
    function kb_course_build_example_document(array $topic): string
    {
        $exampleDocument = kb_course_read_content_file(isset($topic['example_path']) ? (string) $topic['example_path'] : null);

        if ($exampleDocument !== '') {
            return $exampleDocument;
        }

        $html = kb_course_read_content_file(isset($topic['html_path']) ? (string) $topic['html_path'] : null);
        $css = kb_course_read_content_file(isset($topic['css_path']) ? (string) $topic['css_path'] : null);
        $js = kb_course_read_content_file(isset($topic['js_path']) ? (string) $topic['js_path'] : null);

        if ($html === '' && $css === '' && $js === '') {
            return '';
        }

        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><style>' . $css . '</style></head><body>' . $html . '<script>' . $js . '</script></body></html>';
    }
}

if (!function_exists('kb_course_responsive_preview_document')) {
    function kb_course_responsive_preview_document(string $document): string
    {
        if ($document === '') {
            return '';
        }

        $responsiveMeta = '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
        $responsiveStyle = <<<HTML
<style>
html {
  --kb-preview-bg: #ffffff;
  --kb-preview-surface: #f8fbff;
  --kb-preview-text: #13233d;
  --kb-preview-muted: #5e7291;
  --kb-preview-line: rgba(148, 163, 184, 0.24);
  --kb-preview-link: #1d4ed8;
  --kb-preview-code-bg: #eaf2fb;
  --kb-preview-pre-bg: #edf4fb;
  --kb-preview-shadow: 0 14px 38px rgba(15, 23, 42, 0.08);
  color-scheme: light;
}
html[data-kb-theme="dark"] {
  --kb-preview-bg: #081321;
  --kb-preview-surface: #0d1d34;
  --kb-preview-text: #eef4ff;
  --kb-preview-muted: #b6c7e3;
  --kb-preview-line: rgba(255, 255, 255, 0.12);
  --kb-preview-link: #7dc5ff;
  --kb-preview-code-bg: #10233d;
  --kb-preview-pre-bg: #0b1b31;
  --kb-preview-shadow: 0 16px 40px rgba(0, 0, 0, 0.28);
  color-scheme: dark;
}
html, body {
  max-width: 100%;
  overflow-x: hidden;
  overflow-y: hidden;
}
html {
  box-sizing: border-box;
}
*, *::before, *::after {
  box-sizing: inherit;
}
body {
  margin: 0;
  background: var(--kb-preview-bg);
  color: var(--kb-preview-text);
  transition: background-color .2s ease, color .2s ease;
}
body, p, li, dt, dd, blockquote, figcaption, small, span {
  color: inherit;
}
a {
  color: var(--kb-preview-link);
}
hr, table, th, td, fieldset {
  border-color: var(--kb-preview-line);
}
pre, code, kbd, samp {
  color: inherit;
}
pre {
  background: var(--kb-preview-pre-bg);
  border: 1px solid var(--kb-preview-line);
  border-radius: 16px;
  padding: 1rem;
  box-shadow: var(--kb-preview-shadow);
}
code {
  background: var(--kb-preview-code-bg);
  border-radius: 8px;
  padding: .12rem .35rem;
}
blockquote,
.card,
[class*="card"],
section,
article,
aside {
  border-color: var(--kb-preview-line);
}
img, video, canvas, svg, iframe, table {
  max-width: 100%;
}
pre {
  max-width: 100%;
  overflow-x: auto;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
code {
  overflow-wrap: anywhere;
}
table {
  display: block;
  overflow-x: auto;
  border-collapse: collapse;
}
[style*="width"] {
  max-width: 100% !important;
}
</style>
HTML;
        $responsiveScript = <<<HTML
<script>
(function () {
  function getInitialTheme() {
    try {
      var savedTheme = localStorage.getItem('kb-theme');
      if (savedTheme === 'dark' || savedTheme === 'light') {
        return savedTheme;
      }
    } catch (error) {}

    return 'light';
  }

  function applyTheme(theme) {
    var nextTheme = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-kb-theme', nextTheme);
  }

  function reportHeight() {
    try {
      var height = Math.max(
        document.body ? document.body.scrollHeight : 0,
        document.body ? document.body.offsetHeight : 0,
        document.documentElement ? document.documentElement.scrollHeight : 0,
        document.documentElement ? document.documentElement.offsetHeight : 0
      );
      parent.postMessage({ type: 'kb-course-preview-height', height: height }, '*');
    } catch (error) {}
  }

  function requestThemeSync() {
    try {
      parent.postMessage({ type: 'kb-course-preview-theme-request' }, '*');
    } catch (error) {}
  }

  window.addEventListener('load', reportHeight);
  window.addEventListener('resize', reportHeight);
  window.addEventListener('message', function (event) {
    if (!event || !event.data || event.data.type !== 'kb-course-preview-theme') {
      return;
    }

    applyTheme(event.data.theme);
    setTimeout(reportHeight, 30);
  });

  if ('ResizeObserver' in window && document.body) {
    var observer = new ResizeObserver(reportHeight);
    observer.observe(document.body);
  }

  applyTheme(getInitialTheme());
  requestThemeSync();
  setTimeout(reportHeight, 60);
  setTimeout(reportHeight, 200);
  setTimeout(reportHeight, 600);
})();
</script>
HTML;

        if (stripos($document, 'name="viewport"') === false) {
            if (stripos($document, '</head>') !== false) {
                $document = preg_replace('/<\/head>/i', $responsiveMeta . $responsiveStyle . '</head>', $document, 1) ?? ($responsiveMeta . $responsiveStyle . $document);
            } else {
                $document = $responsiveMeta . $responsiveStyle . $document;
            }
        } elseif (stripos($document, '</head>') !== false) {
            $document = preg_replace('/<\/head>/i', $responsiveStyle . '</head>', $document, 1) ?? ($responsiveStyle . $document);
        } else {
            $document = $responsiveStyle . $document;
        }

        if (stripos($document, '</body>') !== false) {
            $document = preg_replace('/<\/body>/i', $responsiveScript . '</body>', $document, 1) ?? ($document . $responsiveScript);
        } else {
            $document .= $responsiveScript;
        }

        return $document;
    }
}

$fileLessonContent = kb_course_render_lesson_file(isset($activeTopic['content_path']) ? (string) $activeTopic['content_path'] : null);

if ($fileLessonContent !== '') {
    $lessonContent = $fileLessonContent;
}

$exampleSource = [
    'html' => kb_course_read_content_file($activeTopic['example_path'] ?? null),
    'css' => '',
    'js' => '',
];
if ($exampleSource['html'] === '') {
    $exampleSource = [
        'html' => kb_course_read_content_file($activeTopic['html_path'] ?? null),
        'css' => kb_course_read_content_file($activeTopic['css_path'] ?? null),
        'js' => kb_course_read_content_file($activeTopic['js_path'] ?? null),
    ];
}
if (implode('', $exampleSource) === '') {
    $exampleSource['html'] = $previewDocument;
}

if ($previewDocument === '') {
    $previewDocument = kb_course_build_example_document($activeTopic);
}

$previewDocument = kb_course_responsive_preview_document($previewDocument);
?>
<article class="kb-course-lesson">
    <?php $progressUser = kb_course_paid($course) ? kb_current_user() : null;
    if ($progressUser && kb_course_enrolled($course, $progressUser)):
        $learningProgress = kb_course_progress($course, $progressUser, $courseSections);
        $lessonCompleted = in_array($activeTopic['slug'], $learningProgress['completed'], true);
    ?>
    <div data-paid-progress data-course="<?= htmlspecialchars($course['slug'], ENT_QUOTES, 'UTF-8'); ?>" data-topic="<?= htmlspecialchars($activeTopic['slug'], ENT_QUOTES, 'UTF-8'); ?>" data-csrf="<?= htmlspecialchars(kb_csrf_token(), ENT_QUOTES, 'UTF-8'); ?>">
        <label><input type="checkbox" data-lesson-completed <?= $lessonCompleted ? 'checked' : ''; ?>> Lesson completed</label>
        <span data-progress-status role="status"><?= $learningProgress['percent']; ?>% complete</span>
    </div>
    <?php endif; ?>
    <div class="kb-course-lesson-meta">
        <span class="kb-course-pill"><?= htmlspecialchars($courseTitle, ENT_QUOTES, 'UTF-8'); ?></span>
        <span class="kb-course-pill kb-course-pill-outline"><?= htmlspecialchars($sectionTitle, ENT_QUOTES, 'UTF-8'); ?></span>
        <?php if ($estimatedHours > 0): ?>
            <span class="kb-course-pill kb-course-pill-muted"><?= htmlspecialchars((string) $estimatedHours, ENT_QUOTES, 'UTF-8'); ?>h track</span>
        <?php endif; ?>
    </div>

    <h1 class="kb-course-lesson-title"><?= htmlspecialchars($topicTitle, ENT_QUOTES, 'UTF-8'); ?></h1>

    <?php if ($summary !== ''): ?>
        <p class="kb-course-lesson-summary"><?= htmlspecialchars($summary, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <?php if ($lessonContent !== ''): ?>
        <div class="kb-course-lesson-content">
            <?= $lessonContent; ?>
        </div>
    <?php endif; ?>

    <?php if ($previewDocument !== ''): ?>
        <div class="kb-example-toolbar">
            <div class="kb-course-live-example-label">Live Example</div>
            <button type="button" class="kb-try-button" data-try-coding aria-haspopup="dialog">Try Coding</button>
        </div>
        <script type="application/json" data-example-source><?= json_encode(
            ['title' => $topicTitle, 'code' => $exampleSource, 'preview' => $previewDocument],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
        ); ?></script>
        <div class="kb-course-preview-frame-shell">
            <iframe
                class="kb-course-preview-frame"
                title="<?= htmlspecialchars($topicTitle . ' live example', ENT_QUOTES, 'UTF-8'); ?>"
                srcdoc="<?= htmlspecialchars($previewDocument, ENT_QUOTES, 'UTF-8'); ?>"
                scrolling="no"
                sandbox="<?= !empty($activeTopic['example_allow_forms']) ? 'allow-scripts allow-forms' : 'allow-scripts'; ?>"
            ></iframe>
        </div>
    <?php elseif ($lessonContent === ''): ?>
        <div class="kb-course-empty-state">
            <h2>Content Coming Soon</h2>
            <p>This topic exists in the table of contents, but its lesson content has not been built in the code editor yet.</p>
        </div>
    <?php endif; ?>

    <?php if ($courseSlug !== '' && ($previousTopic || $nextTopic)): ?>
        <nav class="kb-course-lesson-nav" aria-label="Lesson navigation">
            <?php if ($previousTopic): ?>
                <a
                    href="<?= htmlspecialchars(kb_app_url('/course.php?course=' . urlencode($courseSlug) . '&topic=' . urlencode((string) $previousTopic['slug'])), ENT_QUOTES, 'UTF-8'); ?>"
                    class="kb-course-lesson-nav-link"
                    data-course-topic-link
                    data-course-slug="<?= htmlspecialchars($courseSlug, ENT_QUOTES, 'UTF-8'); ?>"
                    data-topic-slug="<?= htmlspecialchars((string) $previousTopic['slug'], ENT_QUOTES, 'UTF-8'); ?>"
                    aria-label="Previous lesson: <?= htmlspecialchars((string) $previousTopic['title'], ENT_QUOTES, 'UTF-8'); ?>"
                >
                    <span class="kb-course-lesson-nav-button-text">&lsaquo; Previous</span>
                </a>
            <?php else: ?>
                <div class="kb-course-lesson-nav-spacer" aria-hidden="true"></div>
            <?php endif; ?>

            <?php if ($nextTopic): ?>
                <a
                    href="<?= htmlspecialchars(kb_app_url('/course.php?course=' . urlencode($courseSlug) . '&topic=' . urlencode((string) $nextTopic['slug'])), ENT_QUOTES, 'UTF-8'); ?>"
                    class="kb-course-lesson-nav-link is-next"
                    data-course-topic-link
                    data-course-slug="<?= htmlspecialchars($courseSlug, ENT_QUOTES, 'UTF-8'); ?>"
                    data-topic-slug="<?= htmlspecialchars((string) $nextTopic['slug'], ENT_QUOTES, 'UTF-8'); ?>"
                    aria-label="Next lesson: <?= htmlspecialchars((string) $nextTopic['title'], ENT_QUOTES, 'UTF-8'); ?>"
                >
                    <span class="kb-course-lesson-nav-button-text">Next &rsaquo;</span>
                </a>
            <?php else: ?>
                <div class="kb-course-lesson-nav-spacer" aria-hidden="true"></div>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</article>
