<?php
declare(strict_types=1);
require __DIR__ . '/includes/app.php';
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) { http_response_code(405); header('Allow: GET, HEAD'); exit; }
header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=300');
$entries = kb_sitemap_entries();
if (count($entries) > 50000) throw new RuntimeException('Split the sitemap before exceeding 50,000 URLs.');
$xml = new DOMDocument('1.0', 'UTF-8');
$xml->formatOutput = true;
$root = $xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset');
$xml->appendChild($root);
foreach ($entries as $url => $modified) {
    $entry = $xml->createElement('url');
    $location = $xml->createElement('loc'); $location->appendChild($xml->createTextNode($url)); $entry->appendChild($location);
    if ($modified) $entry->appendChild($xml->createElement('lastmod', gmdate('c', $modified)));
    $root->appendChild($entry);
}
echo $xml->saveXML();
