<?php
declare(strict_types=1);

function kb_academy_footer_path(): string
{
    return kb_content_path('footer-links.json');
}

function kb_academy_footer_data(): array
{
    $path = kb_academy_footer_path();
    $data = json_decode((string) @file_get_contents($path), true);
    if (!is_array($data) || !is_array($data['links'] ?? null)) return ['links' => []];
    return $data;
}

function kb_academy_footer_groups_html(bool $embedded = false): string
{
    $groups = [];
    foreach (kb_academy_footer_data()['links'] as $link) {
        if (!is_array($link) || empty($link['active'])) continue;
        $section = trim((string) ($link['section'] ?? ''));
        $label = trim((string) ($link['label'] ?? ''));
        $url = trim((string) ($link['url'] ?? ''));
        if ($section === '' || $label === '' || !preg_match('~^/(?!/)[A-Za-z0-9/_?&=#.%+-]*$~D', $url)) continue;
        $groups[$section][] = ['label' => $label, 'url' => $url];
    }
    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $class = $embedded ? ' academy-footer-groups--embedded' : '';
    $html = '<nav class="academy-footer-groups' . $class . '" aria-label="Academy footer links">';
    foreach ($groups as $section => $links) {
        $html .= '<section class="academy-footer-group"><h2>' . $escape($section) . '</h2>';
        foreach ($links as $link) $html .= '<a href="' . $escape(kb_app_url($link['url'])) . '">' . $escape($link['label']) . '</a>';
        $html .= '</section>';
    }
    return $html . '</nav>';
}

function kb_academy_footer_html(): string
{
    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return '<footer class="academy-footer"><div class="academy-footer-inner"><div class="academy-footer-brand"><a href="' . $escape(kb_app_url('/')) . '"><img src="' . $escape(kb_brand_icon_url()) . '" alt="" width="38" height="38"><span><strong>Kanbritech Academy</strong><small>Learn, practise and grow</small></span></a></div>' . kb_academy_footer_groups_html() . '<p class="academy-footer-copyright">&copy; ' . gmdate('Y') . ' Kanbritech Academy</p></div></footer>';
}
