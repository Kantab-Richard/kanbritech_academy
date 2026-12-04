<?php
declare(strict_types=1);

function kb_exam_question_file(mixed $relative): ?array
{
    if (!is_string($relative) || $relative === '') return null;
    $root = realpath(kb_content_path('past-questions'));
    $file = $root ? realpath($root . DIRECTORY_SEPARATOR . $relative) : false;
    if (!$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'json' || !is_file($file)) return null;
    $data = json_decode((string) file_get_contents($file), true);
    if (!is_array($data) || empty($data['questions']) || !is_array($data['questions'])) return null;
    $numbers = [];
    foreach ($data['questions'] as $question) {
        if (!is_array($question) || !is_int($question['number'] ?? null) || $question['number'] < 1 || isset($numbers[$question['number']]) || !is_string($question['prompt'] ?? null)) return null;
        $numbers[$question['number']] = true;
    }
    return $data;
}

function kb_exam_inline(string $text): string
{
    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $tokens = preg_split('/(\\\\frac\{[^{}]*\}\{[^{}]*\}|\\\\sup\{[^{}]*\}|\\\\sub\{[^{}]*\}|\\\\u\{[^{}]*\})/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
    $html = '';
    foreach ($tokens as $token) {
        if (preg_match('/^\\\\frac\{([^{}]*)\}\{([^{}]*)\}$/u', $token, $match)) {
            $html .= '<math class="exam-math" aria-label="' . $escape($match[1] . ' divided by ' . $match[2]) . '"><mfrac><mrow><mtext>' . $escape($match[1]) . '</mtext></mrow><mrow><mtext>' . $escape($match[2]) . '</mtext></mrow></mfrac></math>';
        } elseif (preg_match('/^\\\\(sup|sub|u)\{([^{}]*)\}$/u', $token, $match)) {
            $html .= '<' . $match[1] . '>' . $escape($match[2]) . '</' . $match[1] . '>';
        } else {
            $html .= nl2br($escape($token));
        }
    }
    return $html;
}

function kb_exam_parts(array $parts): string
{
    $html = '<ol class="exam-subparts">';
    foreach ($parts as $part) {
        if (!is_array($part)) continue;
        $html .= '<li><span class="exam-part-label">' . htmlspecialchars((string) ($part['label'] ?? ''), ENT_QUOTES, 'UTF-8') . '</span><div>' . kb_exam_inline((string) ($part['text'] ?? ''));
        if (!empty($part['parts']) && is_array($part['parts'])) $html .= kb_exam_parts($part['parts']);
        $html .= '</div></li>';
    }
    return $html . '</ol>';
}

function kb_exam_diagram_url(mixed $relative): ?string
{
    if (!is_string($relative) || !str_starts_with($relative, '/assets/images/past-questions/')) return null;
    $public = dirname(__DIR__);
    $root = realpath($public . '/assets/images/past-questions');
    $file = realpath($public . $relative);
    if (!$root || !$file || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'webp', 'svg'], true)) return null;
    return kb_app_url($relative);
}
