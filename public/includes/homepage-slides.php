<?php
declare(strict_types=1);
function kb_homepage_slide_defaults(): array
{
    return [
        ['id' => 'starter-coding', 'eyebrow' => 'KANBRITECH ACADEMY', 'title' => 'Discover, Learn, and Grow Smarter.', 'description' => 'Coding, school syllabuses and BECE/WASSCE preparation, all in one place.', 'button_label' => 'Find learning', 'button_url' => '/coding', 'image' => '/assets/images/home-hero/coding.svg', 'subject_image' => '', 'active' => true],
        ['id' => 'starter-bece', 'eyebrow' => 'BECE PREPARATION', 'title' => 'Prepare with confidence for BECE.', 'description' => 'Study school syllabuses and practise with past questions and worked solutions.', 'button_label' => 'Explore BECE practice', 'button_url' => '/past-questions?exam=bece', 'image' => '/assets/images/home-hero/bece-bg.svg', 'subject_image' => '/assets/images/home-hero/bece-learner.png', 'active' => true],
        ['id' => 'starter-waec', 'eyebrow' => 'WASSCE PREPARATION', 'title' => 'Make every study session count.', 'description' => 'Find WASSCE papers, review key topics and build understanding at your pace.', 'button_label' => 'Explore WASSCE practice', 'button_url' => '/past-questions?exam=waec', 'image' => '/assets/images/home-hero/waec.svg', 'subject_image' => '/assets/images/home-hero/waec-classroom.png', 'subject_image_mode' => 'cutout', 'active' => true],
    ];
}
function kb_homepage_slides_path(): string { return kb_storage_path('homepage-slides.json'); }
function kb_homepage_slide_data(): array
{
    $path = kb_homepage_slides_path();
    if (!is_file($path)) return kb_homepage_slide_defaults();
    $decoded = json_decode((string) file_get_contents($path), true);
    return is_array($decoded) && is_array($decoded['slides'] ?? null) ? array_values($decoded['slides']) : kb_homepage_slide_defaults();
}
function kb_homepage_slide_text(): string
{
    $path = kb_homepage_slides_path();
    return is_file($path) ? (string) file_get_contents($path) : json_encode(['slides' => kb_homepage_slide_defaults()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}
function kb_homepage_slide_image_dir(): string { return kb_storage_path('uploads/homepage-slides'); }
function kb_homepage_slide_image_url(string $name): string { return '/hero-slide-image?file=' . rawurlencode($name); }
function kb_homepage_backup_slide_image(string $url): void
{
    if (!preg_match('~/hero-slide-image\?file=([a-f0-9]{24}\.(?:jpg|png|webp))$~', $url, $match)) return;
    $source = kb_homepage_slide_image_dir() . DIRECTORY_SEPARATOR . $match[1];
    if (!is_file($source)) return;
    $directory = kb_storage_path('backups/homepage-slides/images');
    kb_ensure_directory($directory);
    if (!copy($source, $directory . DIRECTORY_SEPARATOR . gmdate('Ymd-His') . '-' . $match[1])) throw new RuntimeException('Unable to back up the current banner image.');
}
