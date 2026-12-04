<?php
declare(strict_types=1);

function kb_school_groups(): array
{
    $cataloguePath = kb_content_path('school-subjects.json');
    if (is_file($cataloguePath)) {
        $catalogue = json_decode((string) file_get_contents($cataloguePath), true);
        if (is_array($catalogue) && is_array($catalogue['groups'] ?? null)) {
            $groups = [];
            foreach ($catalogue['groups'] as $group) {
                if (!is_array($group) || !is_string($group['title'] ?? null) || !is_array($group['classes'] ?? null)) continue;
                $classes = [];
                foreach ($group['classes'] as $class) {
                    if (!is_array($class) || !is_string($class['slug'] ?? null) || !is_string($class['title'] ?? null)) continue;
                    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $class['slug'])) continue;
                    $classes[] = ['slug' => $class['slug'], 'title' => $class['title']];
                }
                if ($classes) $groups[] = ['title' => $group['title'], 'classes' => $classes];
            }
            if ($groups) return $groups;
        }
    }
    return [
        ['title' => 'Basic School', 'classes' => array_map(
            static fn (int $number): array => ['slug' => 'basic-' . $number, 'title' => 'Basic ' . $number], range(1, 6)
        )],
        ['title' => 'Junior High School', 'classes' => array_map(
            static fn (int $number): array => ['slug' => 'basic-' . $number, 'title' => 'Basic ' . $number], range(7, 9)
        )],
        ['title' => 'Senior High School', 'classes' => array_map(
            static fn (int $number): array => ['slug' => 'shs-' . $number, 'title' => 'SHS ' . $number], range(1, 3)
        )],
    ];
}

function kb_school_class(mixed $slug): ?array
{
    if (!is_string($slug)) return null;
    foreach (kb_school_groups() as $group) {
        foreach ($group['classes'] as $class) {
            if ($class['slug'] === $slug) return $class + ['group' => $group['title']];
        }
    }
    return null;
}

function kb_selected_school_class(): ?array
{
    if (array_key_exists('class', $_GET)) {
        $class = kb_school_class($_GET['class']);
        if ($class && session_status() === PHP_SESSION_ACTIVE) $_SESSION['school_class'] = $class['slug'];
        return $class;
    }
    return kb_school_class($_SESSION['school_class'] ?? null);
}

function kb_school_subjects(string $classSlug): array
{
    $path = kb_content_path('school-subjects.json');
    $catalogue = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?? []) : [];
    $subjects = [];
    foreach ($catalogue['classes'][$classSlug] ?? [] as $slug) {
        if (isset($catalogue['subjects'][$slug])) $subjects[] = ['slug' => $slug] + $catalogue['subjects'][$slug];
    }
    return $subjects;
}

function kb_school_subject_outline(string $classSlug, string $subjectSlug): array
{
    $path = kb_content_path('school-outlines.json');
    $catalogue = is_file($path) ? (json_decode((string) file_get_contents($path), true) ?? []) : [];
    $sections = $catalogue['classes'][$classSlug][$subjectSlug] ?? [];
    return is_array($sections) ? kb_school_published_sections($sections) : [];
}

function kb_school_published_sections(array $sections): array
{
    $filter = static function (array $topics) use (&$filter): array {
        $visible = [];
        foreach ($topics as $topic) {
            if (!is_array($topic) || ($topic['status'] ?? 'published') !== 'published') continue;
            $topic['children'] = $filter($topic['children'] ?? []);
            $visible[] = $topic;
        }
        return $visible;
    };
    $visible = [];
    foreach ($sections as $section) {
        $section['topics'] = $filter($section['topics'] ?? []);
        if ($section['topics']) $visible[] = $section;
    }
    return $visible;
}

function kb_school_image_url(mixed $path): ?string
{
    if (!is_string($path) || !preg_match('~^/assets/images/school/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $path)) return null;
    return is_file(dirname(__DIR__) . $path) ? kb_app_url($path) : null;
}

function kb_school_safe_rich_color(string $value): ?string
{
    $value = trim(strtolower($value));
    if (preg_match('/^#[a-f0-9]{3}(?:[a-f0-9]{3})?$/', $value)) return $value;
    if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/', $value, $matches)) {
        foreach (array_slice($matches, 1) as $channel) if ((int) $channel > 255) return null;
        return 'rgb(' . (int) $matches[1] . ', ' . (int) $matches[2] . ', ' . (int) $matches[3] . ')';
    }
    return null;
}

function kb_school_safe_rich_style(string $style): string
{
    $safe = [];
    $fonts = ['arial' => 'Arial', 'calibri' => 'Calibri', 'georgia' => 'Georgia', 'tahoma' => 'Tahoma', 'times new roman' => 'Times New Roman', 'trebuchet ms' => 'Trebuchet MS', 'verdana' => 'Verdana'];
    foreach (explode(';', $style) as $declaration) {
        $parts = explode(':', $declaration, 2);
        if (count($parts) !== 2) continue;
        [$property, $value] = [strtolower(trim($parts[0])), trim($parts[1])];
        if ($property === 'font-family') {
            $font = strtolower(trim(trim(explode(',', $value)[0]), " \t\n\r\0\x0B\"'"));
            if (isset($fonts[$font])) $safe[$property] = '"' . $fonts[$font] . '"';
        } elseif ($property === 'font-size') {
            if (preg_match('/^(?:[8-9]|[1-4][0-9]|5[0-6])(?:px|pt|em|%)$/i', $value) || in_array(strtolower($value), ['x-small', 'small', 'medium', 'large', 'x-large', 'xx-large', 'smaller', 'larger'], true)) $safe[$property] = strtolower($value);
        } elseif (in_array($property, ['color', 'background-color'], true)) {
            $color = kb_school_safe_rich_color($value);
            if ($color !== null) $safe[$property] = $color;
        } elseif ($property === 'text-align' && in_array(strtolower($value), ['left', 'center', 'right', 'justify'], true)) {
            $safe[$property] = strtolower($value);
        } elseif ($property === 'line-height' && preg_match('/^(?:normal|(?:0\.[8-9]|[1-3](?:\.[0-9]{1,2})?)(?:|px|em|%)?)$/i', $value)) {
            $safe[$property] = strtolower($value);
        } elseif (in_array($property, ['margin-left', 'padding'], true) && preg_match('/^(?:0|[1-9][0-9]{0,2}px)$/i', $value) && (int) $value <= 320) {
            $safe[$property] = strtolower($value);
        } elseif (in_array($property, ['left', 'top'], true) && preg_match('/^-?(?:0|[1-9][0-9]{0,3})px$/i', $value) && abs((int) $value) <= 3000) {
            $safe[$property] = strtolower($value);
        } elseif ($property === 'height' && preg_match('/^(?:[6-9][0-9]|[1-5][0-9]{2}|6[0-7][0-9]|680)px$/i', $value)) {
            $safe[$property] = strtolower($value);
        } elseif ($property === 'border' && preg_match('/^(?:0|1|2)px\s+solid\s+(#[a-f0-9]{3}(?:[a-f0-9]{3})?)$/i', $value)) {
            $safe[$property] = strtolower(preg_replace('/\s+/', ' ', $value));
        } elseif ($property === 'font-weight' && (in_array(strtolower($value), ['normal', 'bold'], true) || preg_match('/^[4-9]00$/', $value))) {
            $safe[$property] = strtolower($value);
        } elseif ($property === 'font-style' && in_array(strtolower($value), ['normal', 'italic'], true)) {
            $safe[$property] = strtolower($value);
        } elseif ($property === 'text-decoration' && in_array(strtolower($value), ['none', 'underline', 'line-through'], true)) {
            $safe[$property] = strtolower($value);
        }
    }
    $declarations = [];
    foreach ($safe as $property => $value) $declarations[] = $property . ': ' . $value;
    return implode('; ', $declarations);
}

function kb_school_rich_text_html(string $content, array $images = []): string
{
    if (!class_exists(DOMDocument::class)) return nl2br(htmlspecialchars(strip_tags($content), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    $dom = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    try {
        $dom->loadHTML('<!doctype html><html><body><div id="school-rich-root">' . $content . '</div></body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $root = $dom->getElementById('school-rich-root');
        if (!$root) return '';
        $allowedImages = [];
        foreach ($images as $image) {
            if (!is_array($image) || !is_string($image['src'] ?? null)) continue;
            $url = kb_school_image_url($image['src']);
            if ($url) { $allowedImages[$image['src']] = ['url' => $url, 'alt' => (string) ($image['alt'] ?? '')]; $allowedImages[$url] = $allowedImages[$image['src']]; }
        }
        $allowed = ['p', 'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'mark', 'br', 'hr', 'a', 'figure', 'figcaption', 'img', 'div', 'span', 'small', 'table', 'caption', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td'];
        $mathClasses = ['math-diagram', 'math-visual', 'math-shape-row', 'math-shape-item', 'math-shape', 'math-circle', 'math-triangle', 'math-square', 'math-rectangle', 'math-counter-grid', 'math-counter', 'math-counter-orange', 'math-comparison', 'math-comparison-group', 'math-ten-frame', 'math-ten-cell', 'math-filled', 'math-number-line', 'math-number-mark', 'math-place-columns', 'math-place-column', 'math-place-units', 'math-ten-block', 'math-one-block', 'math-clock', 'math-clock-face', 'math-clock-number', 'math-clock-hour-hand', 'math-clock-minute-hand', 'math-ruler', 'math-ruler-mark', 'math-ruler-major', 'math-ruler-minor', 'math-tool-caption'];
        for ($hour = 1; $hour <= 12; $hour++) $mathClasses[] = 'math-hour-hand-' . $hour;
        $imageClasses = ['school-inline-image', 'school-image-frame', 'school-image-wrap-inline', 'school-image-wrap-left', 'school-image-wrap-right', 'school-image-wrap-top-bottom', 'school-image-wrap-free', 'school-image-align-left', 'school-image-align-center', 'school-image-align-right', 'school-image-height-custom', 'school-image-pinned', 'school-lesson-cover', 'school-page-break'];
        for ($width = 20; $width <= 100; $width += 10) $imageClasses[] = 'school-image-width-' . $width;
        $render = static function (DOMNode $node) use (&$render, $allowed, $allowedImages, $mathClasses, $imageClasses): string {
            if ($node instanceof DOMText) return htmlspecialchars($node->nodeValue ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if (!$node instanceof DOMElement) return '';
            $tag = strtolower($node->tagName);
            if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'template'], true)) return '';
            $classes = preg_split('/\s+/', trim($node->getAttribute('class')), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $safeClasses = $classes && count(array_diff($classes, array_merge($mathClasses, $imageClasses, ['school-content-table']))) === 0 ? $classes : [];
            $children = '';
            foreach ($node->childNodes as $child) $children .= $render($child);
            if ($tag === 'font') {
                $fontStyle = [];
                $face = trim($node->getAttribute('face'));
                if ($face !== '') $fontStyle[] = 'font-family: ' . $face;
                $size = (int) $node->getAttribute('size');
                $sizes = [1 => '10px', 2 => '12px', 3 => '16px', 4 => '18px', 5 => '24px', 6 => '32px', 7 => '48px'];
                if (isset($sizes[$size])) $fontStyle[] = 'font-size: ' . $sizes[$size];
                $color = kb_school_safe_rich_color($node->getAttribute('color'));
                if ($color !== null) $fontStyle[] = 'color: ' . $color;
                $safeFontStyle = kb_school_safe_rich_style(implode(';', $fontStyle));
                return $safeFontStyle !== '' ? '<span style="' . htmlspecialchars($safeFontStyle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . $children . '</span>' : $children;
            }
            if ($tag === 'div' && !in_array('school-lesson-cover', $safeClasses, true) && !in_array('math-diagram', $safeClasses, true) && !array_intersect($safeClasses, ['math-visual', 'math-counter-grid', 'math-comparison', 'math-comparison-group', 'math-ten-frame', 'math-number-line', 'math-place-columns', 'math-place-column', 'math-place-units', 'math-clock-face', 'math-ruler', 'math-shape-row', 'math-shape-item'])) $tag = 'p';
            if (!in_array($tag, $allowed, true)) return $children;
            if ($tag === 'a') {
                $href = trim($node->getAttribute('href'));
                $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
                $safe = in_array($scheme, ['http', 'https', 'mailto'], true) || ($scheme === '' && ($href === '' || str_starts_with($href, '#') || (str_starts_with($href, '/') && !str_starts_with($href, '//'))));
                return $safe && $href !== '' ? '<a href="' . htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" rel="nofollow noopener">' . $children . '</a>' : $children;
            }
            if ($tag === 'img') {
                $image = $allowedImages[trim($node->getAttribute('src'))] ?? null;
                return $image ? '<img src="' . htmlspecialchars($image['url'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" alt="' . htmlspecialchars($image['alt'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" loading="lazy">' : '';
            }
            if ($tag === 'br') return '<br>';
            if ($tag === 'hr') return in_array('school-page-break', $safeClasses, true) ? '<hr class="school-page-break">' : '<hr>';
            $attributes = $safeClasses ? ' class="' . htmlspecialchars(implode(' ', $safeClasses), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' : '';
            $safeStyle = kb_school_safe_rich_style($node->getAttribute('style'));
            if ($safeStyle !== '') $attributes .= ' style="' . htmlspecialchars($safeStyle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
            return '<' . $tag . $attributes . '>' . $children . '</' . $tag . '>';
        };
        $html = '';
        foreach ($root->childNodes as $child) $html .= $render($child);
        return $html;
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
}

function kb_school_lesson_html(array $topic): string
{
    $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    $html = '<article class="school-topic-lesson"><h2>' . $escape($topic['title'] ?? '') . '</h2>';
    if (!empty($topic['summary'])) $html .= '<p>' . $escape($topic['summary']) . '</p>';
    $content = (string) ($topic['content'] ?? '');
    $body = ($topic['content_format'] ?? '') === 'html' ? kb_school_rich_text_html($content, $topic['images'] ?? []) : nl2br($escape($content));
    $html .= $body !== '' ? '<div class="school-topic-text">' . $body . '</div>' : '<p>This lesson is being prepared.</p>';
    foreach ($topic['images'] ?? [] as $image) {
        $url = kb_school_image_url($image['src'] ?? null);
        if (!$url) continue;
        if ($body !== '' && str_contains($body, 'src="' . $escape($url) . '"')) continue;
        $html .= '<figure class="school-lesson-image"><img src="' . $escape($url) . '" alt="' . $escape($image['alt'] ?? '') . '" loading="lazy">';
        if (!empty($image['caption'])) $html .= '<figcaption>' . $escape($image['caption']) . '</figcaption>';
        $html .= '</figure>';
    }
    return $html . '</article>';
}

function kb_school_practice_html(array $topic): string
{
    $items = is_array($topic['practice'] ?? null) ? $topic['practice'] : [];
    if (!$items) return '';
    $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<section class="school-learning-panel school-practice-panel" aria-labelledby="school-practice-heading"><p class="school-learning-eyebrow">CHECK YOUR UNDERSTANDING</p><h2 id="school-practice-heading">Quick practice</h2>';
    foreach ($items as $index => $item) {
        if (!is_array($item) || !is_string($item['prompt'] ?? null) || !is_array($item['choices'] ?? null) || count($item['choices']) < 2) continue;
        $answer = (int) ($item['answer'] ?? -1);
        $correctText = $item['choices'][$answer] ?? '';
        $html .= '<form class="school-practice-question" data-practice-question data-answer="' . $answer . '" data-explanation="' . $escape($item['explanation'] ?? '') . '" data-correct-text="' . $escape($correctText) . '"><fieldset><legend>' . $escape($item['prompt']) . '</legend>';
        foreach ($item['choices'] as $choiceIndex => $choice) $html .= '<label class="school-practice-choice"><input type="radio" name="school-practice-' . (int) $index . '" value="' . (int) $choiceIndex . '"><span><b>' . chr(65 + (int) $choiceIndex) . '.</b> ' . $escape($choice) . '</span></label>';
        $html .= '</fieldset><button type="submit">Check answer</button><p class="school-practice-feedback" data-practice-feedback role="status" hidden></p></form>';
    }
    return $html . '</section>';
}

function kb_school_theory_html(array $topic): string
{
    $items = is_array($topic['theory'] ?? null) ? $topic['theory'] : [];
    if (!$items) return '';
    $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '<section class="school-learning-panel school-theory-panel" aria-labelledby="school-theory-heading"><p class="school-learning-eyebrow">WRITE AND SELF-CHECK</p><h2 id="school-theory-heading">Theory questions</h2>';
    foreach ($items as $index => $item) {
        if (!is_array($item) || !is_string($item['prompt'] ?? null) || !is_string($item['answer'] ?? null)) continue;
        $html .= '<article class="school-theory-question"><h3>' . $escape($item['prompt']) . '</h3><label class="school-theory-response">Your answer<textarea rows="4" placeholder="Write your answer here"></textarea></label><details class="school-theory-suggested"><summary>Show suggested answer</summary><div class="school-theory-answer">' . nl2br($escape($item['answer'])) . '</div>';
        $pointsText = trim((string) ($item['marking_points'] ?? ''));
        $points = $pointsText === '' ? [] : (preg_split('/\R/u', $pointsText, -1, PREG_SPLIT_NO_EMPTY) ?: []);
        if (!empty($item['marks'])) $html .= '<p class="school-theory-marks">Suggested marks: ' . max(0, min(20, (int) $item['marks'])) . '</p>';
        if ($points) {
            $html .= '<p>When you check your answer, look for:</p><ul>';
            foreach ($points as $point) $html .= '<li>' . $escape(trim($point)) . '</li>';
            $html .= '</ul>';
        }
        $html .= '</details></article>';
    }
    return $html . '</section>';
}
