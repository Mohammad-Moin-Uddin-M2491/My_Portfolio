<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/site.php';

$data = site_data();
$cards = '';
foreach ($data['projects'] as $project) {
    if (empty($project['visible'])) { continue; }
    $image = site_asset((string) ($project['image'] ?? ''));
    $art = $image !== '' ? '<div class="project-art"><img class="project-image" src="' . e($image) . '" alt="' . e((string) $project['title']) . ' screenshot" loading="lazy"></div>' : '<div class="project-art project-art-placeholder" aria-hidden="true"><span>' . e((string) ($project['category'] ?: 'PROJECT')) . '</span></div>';
    $tags = '';
    foreach (explode(',', (string) ($project['tags'] ?? '')) as $tag) { if (trim($tag) !== '') { $tags .= '<li>' . e(trim($tag)) . '</li>'; } }
    $links = '';
    foreach (['source' => 'View source', 'demo' => 'Live demo'] as $field => $label) {
        $url = site_url((string) ($project[$field] ?? ''));
        if ($url !== '') { $links .= '<a class="text-link" href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>'; }
    }
    $cards .= '<article class="project-card">' . $art . '<div class="project-body"><div class="project-topline"><span>' . e((string) ($project['category'] ?? '')) . '</span></div><h3>' . e((string) $project['title']) . '</h3><p>' . e((string) $project['description']) . '</p><ul class="tags" aria-label="Technologies">' . $tags . '</ul><div class="project-links">' . $links . '</div></div></article>';
}

$template = (string) file_get_contents(__DIR__ . '/content/home.html');
$tokens = ['{{projects}}' => $cards];
foreach (['hero_intro', 'about', 'contact_intro', 'email', 'github', 'linkedin', 'hero_photo', 'about_photo', 'resume'] as $key) {
    $value = (string) ($data[$key] ?? '');
    if (in_array($key, ['hero_photo', 'about_photo', 'resume'], true)) { $value = site_asset($value); }
    if (in_array($key, ['github', 'linkedin'], true)) { $value = site_url($value); }
    $tokens['{{' . $key . '}}'] = e($value);
}
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
echo strtr($template, $tokens);
