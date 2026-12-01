<?php // Included inside the signed-in owner dashboard.
?>
<section id="layout" class="panel">
<div class="section-heading"><h2>Page content</h2></div>
<form method="post"><input type="hidden" name="revision" value="<?= e(content_revision($data)) ?>"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>">
<input type="hidden" name="action" value="layout">
<?php foreach (layout_fields() as $group => $fields): ?>
<details class="field-group"><summary><?= e($group) ?></summary><div class="fields">
<?php foreach ($fields as $key => $default): ?><label><?= e(ucfirst(str_replace('_', ' ', $key))) ?>
<input name="layout[<?= e($key) ?>]" value="<?= e($data[$key]) ?>" maxlength="300" <?= in_array($key, ['availability','headline_accent'], true) ? '' : 'required' ?>></label>
<?php endforeach; ?></div></details><?php endforeach; ?>
<button class="primary">Save page content</button></form></section>
<?php foreach (['sections'=>'entry', 'custom_sections'=>'custom'] as $collection=>$action):
    $custom = $action === 'custom';
    $items = $data[$collection]; ?>
<section id="<?= $collection ?>" class="panel"><div class="section-heading"><h2><?= $custom ? 'Additional portfolio sections' : e($data['expertise_heading']) ?></h2></div>
<p><?= $custom ? 'Add a section for experience, awards, or other work. Each appears before Contact and can include a photo.' : 'Manage your expertise entries. Position controls their order.' ?></p>
<?php foreach (array_merge($items, [['title'=>'','text'=>'','detail'=>'']]) as $position => $entry):
    $new = $position === count($items); ?>
<details class="field-group"><summary><?= $new ? 'Add entry' : e($entry['title']) ?></summary>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="revision" value="<?= e(content_revision($data)) ?>"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>"><input type="hidden" name="action" value="<?= $action ?>">
<input type="hidden" name="entry" value="<?= $position ?>">
<label>Title<input name="title" required maxlength="150" value="<?= e($entry['title']) ?>"></label>
<label>Description<textarea name="text" rows="2" maxlength="2000"><?= e($entry['text']) ?></textarea></label>
<label>Additional detail<input name="detail" maxlength="500" value="<?= e($entry['detail']) ?>"></label>
<?php if ($custom): ?><label>Section photo<input type="file" name="section_photo" accept="image/jpeg,image/png,image/webp"></label>
<?php if (!empty($entry['image'])): ?><img class="preview" src="/<?= e(site_asset($entry['image'])) ?>" alt="Current section photo"><label><input type="checkbox" name="remove_photo"> Remove photo</label><?php endif; endif; ?>
<label>Position<input type="number" name="position" min="1" max="<?= count($items) + (int)$new ?>" value="<?= $position+1 ?>"></label>
<button class="primary">Save entry</button>
<?php if (!$new): ?><button name="remove" value="1" class="text-button danger" formnovalidate onclick="return confirm('Delete this entry?')">Delete entry</button><?php endif; ?>
</form></details><?php endforeach; ?></section>

<?php endforeach; ?>
