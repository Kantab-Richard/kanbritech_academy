<?php
declare(strict_types=1);

function kb_school_word_export(array $topic, string $class, string $subject): never
{
    $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
    if (!is_file($autoload)) throw new RuntimeException('Word export is not installed on this server.');
    require_once $autoload;

    $word = new \PhpOffice\PhpWord\PhpWord();
    $word->setDefaultFontName('Arial');
    $word->setDefaultFontSize(11);
    $word->getDocInfo()->setTitle((string) $topic['title']);
    $word->getDocInfo()->setSubject($class . ' - ' . $subject);
    $word->getDocInfo()->setCreator('Kanbritech Academy');

    $section = $word->addSection([
        'marginTop' => 900,
        'marginBottom' => 900,
        'marginLeft' => 1000,
        'marginRight' => 1000,
    ]);
    $word->addTitleStyle(1, ['bold' => true, 'size' => 22, 'color' => '102C52'], ['spaceAfter' => 240]);
    $word->addTitleStyle(2, ['bold' => true, 'size' => 16, 'color' => '145B87'], ['spaceBefore' => 240, 'spaceAfter' => 120]);
    $section->addText($class . '  /  ' . $subject, ['size' => 9, 'color' => '51708A'], ['spaceAfter' => 100]);
    $section->addTitle((string) $topic['title'], 1);
    if (trim((string) ($topic['summary'] ?? '')) !== '') {
        $section->addText((string) $topic['summary'], ['italic' => true, 'color' => '425466'], ['spaceAfter' => 240]);
    }

    $html = (string) ($topic['content'] ?? '');
    $html = preg_replace_callback('/<\/?figure\b[^>]*>/i', static function (array $match): string {
        return str_starts_with(strtolower($match[0]), '</') ? '</div>' : '<div>';
    }, $html) ?? $html;
    $html = preg_replace('/<figcaption\b[^>]*>/i', '<p><i>', $html) ?? $html;
    $html = preg_replace('/<\/figcaption>/i', '</i></p>', $html) ?? $html;
    $html = preg_replace('/<table\b[^>]*>/i', '<table border="1" cellpadding="5" cellspacing="0">', $html) ?? $html;
    $publicRoot = dirname(__DIR__);
    $html = preg_replace_callback('/\bsrc=("|\')(.*?)\1/i', static function (array $match) use ($publicRoot): string {
        $path = parse_url(html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), PHP_URL_PATH);
        if (!is_string($path) || !preg_match('~^/assets/images/school/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $path)) return 'src=""';
        $localPath = $publicRoot . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (!is_file($localPath)) return 'src=""';
        return 'src="' . htmlspecialchars($localPath, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
    }, $html) ?? $html;
    \PhpOffice\PhpWord\Shared\Html::addHtml($section, $html, false, false);

    $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $topic['slug'])) ?: 'lesson';
    $filename = trim($slug, '-') . '.docx';
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: private, no-store');
    header('X-Content-Type-Options: nosniff');
    \PhpOffice\PhpWord\IOFactory::createWriter($word, 'Word2007')->save('php://output');
    exit;
}
