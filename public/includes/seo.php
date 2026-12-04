<?php
declare(strict_types=1);

function kb_seo_description(string $text): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    return mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157)) . '...' : $text;
}

function kb_seo_course_url(array $course, array $sections): string
{
    $url = kb_app_url('/course?course=' . rawurlencode($course['slug']));
    $first = kb_course_first_topic($sections);
    return !kb_course_paid($course) && $first ? $url . '&topic=' . rawurlencode($first['slug']) : $url;
}

function kb_lesson_seo(array $course, array $sections, ?array $topic, bool $invalid = false): array
{
    $paid = kb_course_paid($course);
    $url = $paid || !$topic ? kb_seo_course_url($course, $sections) : kb_app_url('/course?course=' . rawurlencode($course['slug']) . '&topic=' . rawurlencode($topic['slug']));
    $title = ($paid || !$topic ? $course['title'] . ' Course' : $topic['title'] . ' | ' . $course['title'] . ' Tutorial') . ' | Kanbritech Academy';
    $description = kb_seo_description((string) ($paid || !$topic ? $course['description'] : ($topic['summary'] ?: 'Learn ' . $topic['title'] . ' in the ' . $course['title'] . ' course at Kanbritech Academy.')));
    $crumbs = [['name' => 'Kanbritech Academy', 'item' => kb_app_url('/')], ['name' => 'Courses and lessons', 'item' => kb_app_url('/site-map')], ['name' => $course['title'], 'item' => kb_seo_course_url($course, $sections)]];
    if (!$paid && $topic && end($crumbs)['item'] !== $url) $crumbs[] = ['name' => $topic['title'], 'item' => $url];
    $items = [];
    foreach ($crumbs as $position => $crumb) $items[] = ['@type' => 'ListItem', 'position' => $position + 1] + $crumb;
    $schema = ['@context' => 'https://schema.org', '@graph' => [['@type' => 'BreadcrumbList', 'itemListElement' => $items]]];
    if (!$paid && $topic) $schema['@graph'][] = ['@type' => 'LearningResource', 'name' => $topic['title'], 'description' => $description, 'url' => $url, 'inLanguage' => 'en', 'learningResourceType' => 'Lesson', 'isAccessibleForFree' => true, 'educationalLevel' => $course['difficulty'] ?? 'Beginner', 'provider' => ['@type' => 'Organization', 'name' => 'Kanbritech Academy', 'url' => kb_app_url('/')]];
    return ['title' => $title, 'description' => $description, 'canonical' => $url, 'indexable' => !$invalid && (!$paid || trim((string) ($_GET['topic'] ?? '')) === ''), 'schema' => $schema];
}

function kb_seo_head(array $seo): void
{
    $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    $indexable = kb_is_production() && ($seo['indexable'] ?? true);
    echo '<meta name="description" content="' . $escape($seo['description']) . '">' . PHP_EOL;
    echo '<meta name="robots" content="' . ($indexable ? 'index, follow, max-image-preview:large' : 'noindex, follow') . '">' . PHP_EOL;
    echo '<link rel="canonical" href="' . $escape($seo['canonical']) . '">' . PHP_EOL;
    foreach (['og:type' => 'website', 'og:site_name' => 'Kanbritech Academy', 'og:title' => $seo['title'], 'og:description' => $seo['description'], 'og:url' => $seo['canonical']] as $key => $value) echo '<meta property="' . $key . '" content="' . $escape($value) . '">' . PHP_EOL;
    echo '<meta name="twitter:card" content="summary">' . PHP_EOL;
    if (!empty($seo['schema'])) echo '<script type="application/ld+json" id="seo-schema">' . json_encode($seo['schema'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . '</script>' . PHP_EOL;
}

function kb_sitemap_entries(): array
{
    require_once __DIR__ . '/education.php';
    require_once __DIR__ . '/exams.php';
    require_once __DIR__ . '/learning-library.php';
    $entries = [kb_app_url('/') => null, kb_app_url('/site-map') => null, kb_app_url('/coding') => null, kb_app_url('/tuition') => null, kb_app_url('/tutorials') => null, kb_app_url('/past-questions') => null, kb_app_url('/about') => null, kb_app_url('/contact') => null, kb_app_url('/privacy') => null];
    $libraryCategories = [];
    foreach (kb_library_resources() as $resource) {
        // Published catalogue rows can outlive a manually removed upload. Keep
        // broken resources out of the sitemap until their file is restored.
        try {
            $mediaPath = kb_library_media_path($resource);
        } catch (Throwable) {
            continue;
        }
        $category = (string) ($resource['category'] ?? '');
        if (isset(kb_library_categories()[$category])) $libraryCategories[$category] = true;
        $modified = strtotime((string) ($resource['updated_at'] ?? '')) ?: null;
        $mediaModified = filemtime($mediaPath) ?: null;
        if ($mediaModified) $modified = max($modified ?? 0, $mediaModified);
        $entries[kb_app_url('/resource?slug=' . rawurlencode($resource['slug']))] = $modified ?: null;
        $extension = strtolower(pathinfo($mediaPath, PATHINFO_EXTENSION));
        if (in_array($extension, ['pdf', 'docx', 'odt', 'txt', 'pptx', 'odp', 'epub'], true)) {
            // These public document files can be indexed in their own right.
            $entries[kb_app_url('/resource-file?slug=' . rawurlencode($resource['slug']))] = $modified ?: null;
        }
    }
    foreach (array_keys($libraryCategories) as $category) $entries[kb_app_url('/' . $category)] = null;
    foreach (is_file(kb_content_path('school-subjects.json')) ? kb_school_groups() : [] as $group) {
        foreach ($group['classes'] as $class) {
            $entries[kb_app_url('/tutorials?class=' . $class['slug'])] = filemtime(kb_content_path('school-subjects.json'));
            foreach (kb_school_subjects($class['slug']) as $subject) {
                foreach (kb_course_flatten_topics(kb_school_subject_outline($class['slug'], $subject['slug'])) as $topic) {
                    if (empty($topic['content'])) continue;
                    $entries[kb_app_url('/tutorials?' . http_build_query(['class' => $class['slug'], 'subject' => $subject['slug'], 'topic' => $topic['slug']]))] = filemtime(kb_content_path('school-outlines.json'));
                }
            }
        }
    }
    $questionModified = is_file(kb_content_path('past-questions/catalogue.json')) ? filemtime(kb_content_path('past-questions/catalogue.json')) : null;
    foreach (is_dir(kb_content_path('past-questions')) ? new RecursiveIteratorIterator(new RecursiveDirectoryIterator(kb_content_path('past-questions'), FilesystemIterator::SKIP_DOTS)) : [] as $file) {
        if ($file->isFile() && in_array($file->getExtension(), ['json', 'txt'], true)) $questionModified = max($questionModified, $file->getMTime());
    }
    foreach (kb_exam_catalogue() as $exam) {
        $entries[kb_exam_url($exam['slug'])] = $questionModified;
        foreach ($exam['subjects'] as $subject) {
            foreach ($subject['years'] as $year => $papers) {
                foreach ($papers as $version => $versionPapers) foreach ($versionPapers as $type => $paper) $entries[kb_exam_url($exam['slug'], $subject['slug'], (string) $year, $type, $version)] = $questionModified;
            }
        }
    }
    foreach (kb_file_courses() as $course) {
        if ((int) $course['is_active'] !== 1) continue;
        $sections = kb_file_course_outline_payload($course);
        $manifest = kb_file_course_manifest_path($course['slug']);
        if (kb_course_paid($course)) {
            $entries[kb_seo_course_url($course, $sections)] = filemtime($manifest);
            continue;
        }
        $activeTopics = [];
        $collectActiveTopics = static function (array $topics) use (&$collectActiveTopics, &$activeTopics): void {
            foreach ($topics as $topic) {
                if (!is_array($topic) || (int) ($topic['is_active'] ?? 1) !== 1) continue;
                $activeTopics[] = $topic;
                if (!empty($topic['children']) && is_array($topic['children'])) $collectActiveTopics($topic['children']);
            }
        };
        foreach ($sections as $section) {
            if ((int) ($section['is_active'] ?? 1) === 1) $collectActiveTopics($section['topics'] ?? []);
        }
        foreach ($activeTopics as $topic) {
            $path = $topic['content_path'] ?? null;
            if (!$path || !is_file($path) || filesize($path) === 0) continue;
            $modified = filemtime($manifest);
            foreach (['content_path', 'example_path', 'html_path', 'css_path', 'js_path'] as $key) {
                if (!empty($topic[$key]) && is_file($topic[$key])) $modified = max($modified, filemtime($topic[$key]));
            }
            $url = kb_app_url('/course?course=' . rawurlencode($course['slug']) . '&topic=' . rawurlencode($topic['slug']));
            $entries[$url] = $modified;
        }
    }
    return $entries;
}
