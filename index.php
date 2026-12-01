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
<a class="brand" href="#top"><b aria-hidden="true">/</b><?= $copy('brand') ?></a>
<button class="menu-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="nav-links">Menu</button>
<div class="nav-links" id="nav-links">
<?php foreach (['work','expertise','about','contact'] as $section): if ($section === 'expertise' && !$data['sections']) continue; ?>
<a href="#<?= $section ?>"><?= $copy($section . '_label') ?></a><?php endforeach; ?>
</div></nav></header>
<main id="main">
<section class="wrap hero">
<div class="hero-copy"><p class="eyebrow"><i></i><?= $copy('role') ?> · <?= $copy('location') ?></p>
<h1><?= $copy('headline') ?> <em><?= $copy('headline_accent') ?></em></h1>
<p class="lede"><?= $copy('hero_intro') ?></p>
<div class="actions"><a class="button primary" href="#work"><?= $copy('work_button') ?></a>
<?php if ($asset('resume')): ?><a class="button secondary" href="<?= $asset('resume') ?>" target="_blank" rel="noopener"><?= $copy('resume_button') ?></a><?php endif; ?></div></div>
<figure class="portrait"><img src="<?= $asset('hero_photo') ?>" alt="<?= $copy('name') ?>" fetchpriority="high">
<figcaption><strong><?= $copy('name') ?></strong><span><?= $copy('role') ?></span></figcaption></figure></section>
<div class="ribbon"><div class="wrap ribbon-inner"><span><?= $copy('availability') ?></span><div class="socials"><?php foreach ($socials as $label => $url): ?><a href="<?= e($url) ?>"><?= $label ?></a><?php endforeach; ?></div></div></div>
<section class="wrap section" id="work"><div class="section-head"><h2><?= $copy('work_heading') ?></h2><p><?= $copy('work_intro') ?></p></div>
<div class="projects"><?php foreach ($projects as $project):
    $cover = site_asset($project['image'] ?? '');
    $gallery = array_filter($project['gallery'] ?? [], fn($item) => site_asset($item['image'] ?? '') !== '');
    $tags = array_filter(array_map('trim', explode(',', $project['tags'])));
?>
<article class="project"><div class="project-art">
<?php if ($cover): ?><a href="<?= e($cover) ?>" aria-label="Open cover for <?= e($project['title']) ?>"><img loading="lazy" src="<?= e($cover) ?>" alt="<?= e($project['cover_alt'] ?? $project['title']) ?>"></a>
<?php else: include __DIR__ . '/content/project-art.php'; endif; ?></div>
<div class="project-body"><p class="kicker"><?= e($project['category']) ?></p><h3><?= e($project['title']) ?></h3>
<p><?= nl2br(e($project['description'])) ?></p>
<ul class="tags"><?php foreach ($tags as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?></ul>
<?php if ($gallery): ?><details><summary>Project gallery (<?= count($gallery) ?>)</summary><div class="gallery">
<?php foreach ($gallery as $item): ?><figure><a href="<?= e($item['image']) ?>"><img loading="lazy" src="<?= e($item['image']) ?>" alt="<?= e($item['caption'] ?: $project['title'] . ' project image') ?>"></a><figcaption><?= e($item['caption']) ?></figcaption></figure><?php endforeach; ?>
</div></details><?php endif; ?>
<div class="links"><?php foreach (['source'=>'Source code','demo'=>'Live demo'] as $field=>$label): if ($url = site_url($project[$field] ?? '')): ?><a href="<?= e($url) ?>"><?= $label ?></a><?php endif; endforeach; ?></div></div></article>
<?php endforeach; ?></div></section>
<?php if ($data['sections']): ?><section class="skills" id="expertise"><div class="wrap section skills-grid"><h2><?= $copy('expertise_heading') ?></h2>
<div><?php foreach ($data['sections'] as $item): ?><article><h3><?= e($item['title']) ?></h3><p><?= nl2br(e($item['text'])) ?></p><strong><?= e($item['detail']) ?></strong></article><?php endforeach; ?></div></div></section><?php endif; ?>
<section class="wrap section about" id="about"><img src="<?= $asset('about_photo') ?>" alt="<?= $copy('name') ?>" loading="lazy">
<div><h2><?= $copy('about_heading') ?></h2><p><?= nl2br($copy('about')) ?></p><div class="education"><strong><?= $copy('education') ?></strong><br><?= $copy('institution') ?></div></div></section>
<?php foreach ($data['custom_sections'] as $item): ?>
<section class="wrap section custom-section" id="section-<?= e($item['id']) ?>"><div><h2><?= e($item['title']) ?></h2><p><?= nl2br(e($item['text'])) ?></p><strong><?= e($item['detail']) ?></strong></div>
<?php if ($image = site_asset($item['image'])): ?><img loading="lazy" src="<?= e($image) ?>" alt="<?= e($item['title']) ?>"><?php endif; ?></section>
<?php endforeach; ?>
<section class="contact"  id="contact"><div class="wrap section"><h2><?= $copy('contact_heading') ?></h2><p><?= nl2br($copy('contact_intro')) ?></p><a class="email" href="mailto:<?= $copy('email') ?>"><?= $copy('email') ?></a></div></section></main>
<footer class="wrap"><span><?= $copy('name') ?></span><a href="#top">Back to top</a><a href="owner/">Owner</a></footer></body></html>
