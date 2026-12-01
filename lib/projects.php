<?php // Render one ordered group of visible projects. ?>
<div class="projects">
<?php foreach ($collection as $project):
    $cover = site_asset($project['image'] ?? '');
    $gallery = array_filter($project['gallery'] ?? [], fn($picture) => site_asset($picture['image'] ?? '') !== '');
    $tags = array_filter(array_map('trim', explode(',', $project['tags'] ?? '')));
    $case = array_filter(array_intersect_key($project, project_case_fields()), fn($v) => trim((string) $v) !== '');
?>
<article class="project<?= $cover ? ' has-cover' : '' ?>" id="project-<?= e($project['id']) ?>">
<?php if ($cover): ?><a class="project-art" data-view href="<?= e($cover) ?>"><img src="<?= e($cover) ?>" loading="lazy" alt="<?= e(($project['cover_alt'] ?? '') ?: $project['title']) ?>"></a><?php endif; ?>
<div class="project-body"><p class="eyebrow"><?= e($project['category'] ?? '') ?></p><h3><?= e($project['title']) ?></h3>
<p><?= nl2br(e($project['description'])) ?></p>
<?php if ($tags): ?><ul class="tags"><?php foreach ($tags as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ($case): ?><details><summary>Project details</summary><dl><?php foreach (project_case_fields() as $field => $label): if (isset($case[$field])): ?><dt><?= e($label) ?></dt><dd><?= nl2br(e($case[$field])) ?></dd><?php endif; endforeach; ?></dl></details><?php endif; ?>
<?php if ($gallery): ?><details><summary>Gallery (<?= count($gallery) ?>)</summary><div class="gallery">
<?php foreach ($gallery as $item): ?><figure><a data-view href="<?= e($item['image']) ?>"><img loading="lazy" src="<?= e($item['image']) ?>" alt="<?= e($item['caption'] ?: $project['title'] . ' screenshot') ?>"></a><figcaption><?= e($item['caption']) ?></figcaption></figure><?php endforeach; ?>
</div></details><?php endif; ?>
<div class="links"><?php foreach (['source'=>'Source code', 'demo'=>'Live demo'] as $field=>$label): if ($url = site_url($project[$field] ?? '')): ?><a href="<?= e($url) ?>"><?= e($label) ?> ↗</a><?php endif; endforeach; ?></div></div></article>
<?php endforeach; ?></div>
