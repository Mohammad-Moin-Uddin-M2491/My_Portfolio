<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/site.php';

$data = site_data(PHP_SAPI === 'cli' && in_array('--defaults', $argv ?? [], true));
$copy = fn(string $key): string => e((string) ($data[$key] ?? ''));
$asset = fn(string $key): string => site_asset((string) ($data[$key] ?? ''));
$heroPhoto = $asset('hero_photo');
$aboutPhoto = $asset('about_photo');
$resume = $asset('resume');
$projects = array_filter($data['projects'], fn($p) => !empty($p['visible']));
$featured = array_filter($projects, fn($p) => !empty($p['featured']));
$additional = $featured ? array_diff_key($projects, $featured) : [];
$custom = array_filter($data['custom_sections'], fn($s) => trim($s['title'] ?? '') !== '' && (trim($s['text'] ?? '') !== '' || trim($s['detail'] ?? '') !== '' || site_asset($s['image'] ?? '')));
$socials = array_filter(['GitHub' => site_url($data['github']), 'LinkedIn' => site_url($data['linkedin']), 'Email' => filter_var($data['email'], FILTER_VALIDATE_EMAIL) ? 'mailto:' . $data['email'] : '']);
$nav = ['top' => 'Home'];
if ($projects) { $nav['work'] = $data['work_label']; }
if ($data['sections']) { $nav['expertise'] = $data['expertise_label']; }
$nav['about'] = $data['about_label'];
foreach ($custom as $s) { $nav['section-' . $s['id']] = $s['title']; }
$nav['contact'] = $data['contact_label'];
$canonical = 'https://moin-uddin.freedev.app/';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
?><!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $copy('name') ?> | <?= $copy('role') ?></title>
<meta name="description" content="<?= $copy('hero_intro') ?>">
<link rel="canonical" href="<?= $canonical ?>"><meta property="og:type" content="website"><meta property="og:url" content="<?= $canonical ?>">
<meta property="og:title" content="<?= $copy('name') ?> | <?= $copy('role') ?>"><meta property="og:description" content="<?= $copy('hero_intro') ?>">
<?php if ($heroPhoto): ?><meta property="og:image" content="<?= e($canonical . $heroPhoto) ?>"><?php endif; ?>
<link rel="icon" href="assets/favicon.svg"><link rel="stylesheet" href="<?= e(site_resource('style.css')) ?>">
<script defer src="<?= e(site_resource('script.js')) ?>"></script>
</head><body><a href="#main" class="skip">Skip to content</a>
<header class="site-header"><nav class="wrap nav" aria-label="Main navigation">
<a class="brand" href="#top"><span class="monogram" aria-hidden="true">M.</span><?= $copy('brand') ?></a>
<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="nav-links">Menu</button>
<div class="nav-links" id="nav-links"><?php foreach ($nav as $id => $label): ?><a href="#<?= e($id) ?>"><?= e($label) ?></a><?php endforeach; ?></div>
<button class="theme-toggle" type="button" aria-label="Switch to dark mode" aria-pressed="false"><span class="theme-icon" aria-hidden="true">◐</span><span class="theme-label">Dark mode</span></button>
</nav></header>
<main id="main" tabindex="-1">
<section class="wrap hero<?= $heroPhoto ? '' : ' text-only' ?>" id="top" aria-labelledby="hero-title">
<div class="hero-copy"><p class="eyebrow"><span class="rule"></span><?= $copy('role') ?> · <?= $copy('location') ?></p>
<h1 id="hero-title"><?= $copy('name') ?></h1>
<p class="specialty"><?= $copy('headline') ?> <?= $copy('headline_accent') ?></p><p class="lede"><?= $copy('hero_intro') ?></p>
<div class="actions"><?php if ($projects): ?><a class="button primary" href="#work"><?= $copy('work_button') ?> <span aria-hidden="true">↓</span></a><?php endif; ?>
<?php if ($resume): ?><a class="button secondary" href="<?= e($resume) ?>" target="_blank" rel="noopener"><?= $copy('resume_button') ?> <span aria-hidden="true">↗</span></a><?php endif; ?></div>
<div class="hero-links"><?php foreach ($socials as $label => $url): ?><a href="<?= e($url) ?>"><?= site_icon($label) ?><?= e($label) ?></a><?php endforeach; ?></div></div>
<?php if ($heroPhoto): ?><figure class="portrait"><img src="<?= e($heroPhoto) ?>" alt="<?= $copy('name') ?>" fetchpriority="high" width="380" height="310"><figcaption><strong><?= $copy('education') ?></strong><span><?= $copy('institution') ?></span><?php if ($copy('availability')): ?><span class="availability"><?= $copy('availability') ?></span><?php endif; ?></figcaption></figure>
<?php else: ?><p class="location"><?= $copy('location') ?> · <?= $copy('availability') ?></p><?php endif; ?></section>
<?php if ($projects): ?><section class="work band" id="work"><div class="wrap section">
<div class="section-head"><div><p class="eyebrow"><?= $copy('work_label') ?></p><h2><?= $copy('work_heading') ?></h2></div><p><?= $copy('work_intro') ?></p></div>
<?php $collection = $featured ?: $projects; require __DIR__ . '/lib/projects.php'; ?>
<?php if ($additional): ?><h3 class="additional-heading"><?= $copy('additional_heading') ?></h3><?php $collection = $additional; require __DIR__ . '/lib/projects.php'; endif; ?>
</div></section><?php endif; ?>
<?php if ($data['sections']): ?><section class="wrap section split" id="expertise"><div><p class="eyebrow"><?= $copy('expertise_label') ?></p><h2><?= $copy('expertise_heading') ?></h2></div><div class="skills-list">
<?php foreach ($data['sections'] as $item): ?><article><h3><?= e($item['title']) ?></h3><p><?= nl2br(e($item['text'])) ?></p><strong><?= e($item['detail']) ?></strong></article><?php endforeach; ?></div></section><?php endif; ?>
<section class="band" id="about"><div class="wrap section split"><div><p class="eyebrow"><?= $copy('about_label') ?></p><h2><?= $copy('about_heading') ?></h2>
<?php if ($aboutPhoto && !site_same_photo($aboutPhoto, $heroPhoto)): ?><img class="about-photo" src="<?= e($aboutPhoto) ?>" alt="<?= $copy('name') ?>" loading="lazy"><?php endif; ?></div>
<div class="prose"><p><?= nl2br($copy('about')) ?></p><div class="education"><h3><?= $copy('education') ?></h3><p><?= $copy('institution') ?></p></div></div></div></section>
<?php foreach ($custom as $item): ?><section class="wrap section split custom-section" id="section-<?= e($item['id']) ?>"><h2><?= e($item['title']) ?></h2><div class="prose"><p><?= nl2br(e($item['text'])) ?></p><strong><?= e($item['detail']) ?></strong><?php if ($image = site_asset($item['image'] ?? '')): ?><img src="<?= e($image) ?>" alt="<?= e($item['title']) ?>" loading="lazy"><?php endif; ?></div></section><?php endforeach; ?>
<section class="contact" id="contact"><div class="wrap section split"><div><p class="eyebrow"><?= $copy('contact_label') ?></p><h2><?= $copy('contact_heading') ?></h2><p><?= nl2br($copy('contact_intro')) ?></p></div><div class="contact-links">
<?php foreach ($socials as $label => $url): ?><a href="<?= e($url) ?>"><?= site_icon($label) ?><span><?= $label === 'Email' ? $copy('email') : e($label) ?></span><b aria-hidden="true">↗</b></a><?php endforeach; ?>
<?php if ($resume): ?><a href="<?= e($resume) ?>"><?= site_icon('Document') ?><span><?= $copy('resume_button') ?></span><b aria-hidden="true">↗</b></a><?php endif; ?></div></div></section>
</main><footer class="wrap"><strong><?= $copy('name') ?></strong><a href="#top">Back to top ↑</a></footer>
<dialog id="viewer" aria-labelledby="viewer-caption"><div class="viewer-tools"><button type="button" data-close autofocus>Close ×</button></div><img alt=""><div class="viewer-controls"><button type="button" data-prev aria-label="Previous image">←</button><p id="viewer-caption"></p><button type="button" data-next aria-label="Next image">→</button></div></dialog>
</body></html>
