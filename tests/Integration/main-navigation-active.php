<?php
declare(strict_types=1);
$cases = ['/' => null, '/coding' => 'Coding', '/course?course=html&topic=elements' => 'Coding', '/tutorials' => 'School Learning', '/tutorials?class=basic-9&subject=mathematics' => 'School Learning', '/past-questions?exam=waec&subject=mathematics&year=2026' => 'Past Questions', '/tuition' => 'Tuition'];
foreach ($cases as $path => $expected) {
    $html = file_get_contents('http://127.0.0.1:8002' . $path);
    if ($html === false) throw new RuntimeException('Cannot load ' . $path);
    $document = new DOMDocument();
    @$document->loadHTML($html);
    $xpath = new DOMXPath($document);
    $active = $xpath->query('//*[@data-main-navbar]//*[@data-nav-section and @aria-current="true"]');
    if ($active->length !== ($expected === null ? 0 : 2)) throw new RuntimeException('Incorrect active item count for ' . $path);
    foreach ($active as $node) if ($node->getAttribute('data-nav-section') !== $expected) throw new RuntimeException('Incorrect highlighted section for ' . $path);
}
echo "PASS: desktop/mobile active sections, nested lesson and exam URLs, and no incorrect homepage highlight.\n";
