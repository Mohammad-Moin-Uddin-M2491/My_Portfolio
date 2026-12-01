<?php
declare(strict_types=1);
require_once __DIR__ . '/lib/site.php';

$data = site_data();
$copy = fn(string $key): string => e((string) ($data[$key] ?? ''));
$asset = fn(string $key): string => e(site_asset((string) ($data[$key] ?? '')));
$projects = array_values(array_filter($data['projects'], fn($p) => !empty($p['visible'])));
$socials = array_filter(['GitHub' => site_url($data['github']), 'LinkedIn' => site_url($data['linkedin'])]);
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= $copy('name') ?> | <?= $copy('role') ?></title>
<meta name="description" content="<?= $copy('hero_intro') ?>">
<meta property="og:title" content="<?= $copy('name') ?> | <?= $copy('role') ?>">
<meta property="og:description" content="<?= $copy('hero_intro') ?>">
<meta property="og:image" content="<?= $asset('hero_photo') ?>">
<link rel="icon" href="assets/favicon.svg"><link rel="stylesheet" href="style.css">
<script defer src="script.js"></script>
</head>
<body id="top"><a href="#main" class="skip">Skip to content</a>
<header class="site-header"><nav class="wrap nav" aria-label="Main navigation">
<a class="brand" href="#top" aria-label="Home"><span class="brand-monogram">M.</span><span><?= $copy('brand') ?></span></a>
<button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav-links">Menu</button>
<div class="nav-links" id="nav-links">
<a href="#top">Home</a>
<a href="#about"><?= $copy('about_label') ?></a>
<?php if ($data['sections']): ?><a href="#expertise">Skills</a><?php endif; ?>
<?php foreach ($data['custom_sections'] as $item): ?><a href="#section-<?= e($item['id']) ?>"><?= e($item['title']) ?></a><?php endforeach; ?>
<a href="#work">Projects</a>
<a href="#contact"><?= $copy('contact_label') ?></a>
</div>
<button class="theme-toggle" type="button" aria-label="Switch to dark mode" aria-pressed="false"><span class="theme-icon" aria-hidden="true">&#9680;</span><span class="theme-label">Dark mode</span></button>
</nav></header>
<main id="main">
<section class="wrap hero" aria-labelledby="hero-title">
<div class="hero-copy">
<p class="eyebrow"><?= $copy('role') ?> <span aria-hidden="true">/</span> <?= $copy('location') ?></p>
<h1 id="hero-title"><?= $copy('headline') ?> <em><?= $copy('headline_accent') ?></em></h1>
<p class="lede"><?= $copy('hero_intro') ?></p>
<div class="actions"><a class="button primary" href="#work"><?= $copy('work_button') ?></a>
<?php if ($asset('resume')): ?><a class="button secondary" href="<?= $asset('resume') ?>" target="_blank" rel="noopener"><?= $copy('resume_button') ?></a><?php endif; ?></div>
<div class="hero-links"><?php foreach ($socials as $label => $url): ?><a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= $label ?></a><?php endforeach; ?></div>
</div>
<figure class="portrait"><img src="<?= $asset('hero_photo') ?>" alt="<?= $copy('name') ?>" fetchpriority="high"><figcaption><?= $copy('name') ?></figcaption></figure>
</section>
<div class="ribbon"><div class="wrap ribbon-inner"><span><?= $copy('availability') ?></span><span><?= $copy('education') ?> &middot; <?= $copy('institution') ?></span></div></div>
<section class="wrap section" id="work"><div class="section-head"><div><p class="section-kicker">Projects</p><h2><?= $copy('work_heading') ?></h2></div><p><?= $copy('work_intro') ?></p></div>
<div class="projects"><?php foreach ($projects as $project):
    $cover = site_asset($project['image'] ?? '');
    $gallery = array_filter($project['gallery'] ?? [], fn($item) => site_asset($item['image'] ?? '') !== '');
    $tags = array_filter(array_map('trim', explode(',', $project['tags'])));
?>
<article class="project"><div class="project-art">
<?php if ($cover): ?><a href="<?= e($cover) ?>" aria-label="Open cover for <?= e($project['title']) ?>"><img loading="lazy" src="<?= e($cover) ?>" alt="<?= e($project['cover_alt'] ?? $project['title']) ?>"></a>
<?php else: ?><div class="project-art-empty"><span><?= e($project['category'] ?: 'Project') ?></span><strong><?= e($project['title']) ?></strong></div><?php endif; ?></div>
<div class="project-body"><p class="kicker"><?= e($project['category']) ?></p><h3><?= e($project['title']) ?></h3>
<p><?= nl2br(e($project['description'])) ?></p>
<ul class="tags"><?php foreach ($tags as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?></ul>
<?php if ($gallery): ?><details><summary>Project gallery (<?= count($gallery) ?>)</summary><div class="gallery">
<?php foreach ($gallery as $item): ?><figure><a href="<?= e($item['image']) ?>"><img loading="lazy" src="<?= e($item['image']) ?>" alt="<?= e($item['caption'] ?: $project['title'] . ' project image') ?>"></a><figcaption><?= e($item['caption']) ?></figcaption></figure><?php endforeach; ?>
</div></details><?php endif; ?>
<div class="links"><?php foreach (['source'=>'Source code','demo'=>'Live demo'] as $field=>$label): if ($url = site_url($project[$field] ?? '')): ?><a href="<?= e($url) ?>"><?= $label ?></a><?php endif; endforeach; ?></div></div></article>
<?php endforeach; ?></div></section>
<?php if ($data['sections']): ?><section class="skills" id="expertise"><div class="wrap section skills-grid"><div><p class="section-kicker">Skills</p><h2><?= $copy('expertise_heading') ?></h2></div>
<div><?php foreach ($data['sections'] as $item): ?><article><h3><?= e($item['title']) ?></h3><p><?= nl2br(e($item['text'])) ?></p><strong><?= e($item['detail']) ?></strong></article><?php endforeach; ?></div></div></section><?php endif; ?>
<section class="wrap section about" id="about"><img src="<?= $asset('about_photo') ?>" alt="<?= $copy('name') ?>" loading="lazy">
<div><p class="section-kicker"><?= $copy('about_label') ?></p><h2><?= $copy('about_heading') ?></h2><p><?= nl2br($copy('about')) ?></p><div class="education"><strong><?= $copy('education') ?></strong><br><?= $copy('institution') ?></div></div></section>
<?php foreach ($data['custom_sections'] as $item): ?>
<section class="wrap section custom-section" id="section-<?= e($item['id']) ?>"><div><h2><?= e($item['title']) ?></h2><p><?= nl2br(e($item['text'])) ?></p><strong><?= e($item['detail']) ?></strong></div>
<?php if ($image = site_asset($item['image'])): ?><img loading="lazy" src="<?= e($image) ?>" alt="<?= e($item['title']) ?>"><?php endif; ?></section>
<?php endforeach; ?>
<section class="contact" id="contact"><div class="wrap section"><p class="section-kicker"><?= $copy('contact_label') ?></p><h2><?= $copy('contact_heading') ?></h2><p><?= nl2br($copy('contact_intro')) ?></p><a class="email" href="mailto:<?= $copy('email') ?>"><?= $copy('email') ?></a><div class="contact-links"><?php foreach ($socials as $label => $url): ?><a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= $label ?></a><?php endforeach; ?></div></div></section></main>
<footer class="wrap"><span><?= $copy('name') ?></span><a href="#top">Back to top</a></footer></body></html>
