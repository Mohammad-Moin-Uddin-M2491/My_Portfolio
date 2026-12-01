<label class="check"><input name="featured" type="checkbox" <?= !empty($edit['featured']) ? 'checked' : '' ?>> Feature in selected projects</label>
<details class="field-group"><summary>Case study and project status</summary>
<?php foreach (project_case_fields() as $key => $label): ?><label><?= e($label) ?><textarea name="<?= e($key) ?>" rows="2" maxlength="2000"><?= e($edit[$key] ?? '') ?></textarea></label><?php endforeach; ?></details>
<label>Cover image description<input name="cover_alt" maxlength="250" value="<?= e($edit['cover_alt'] ?? '') ?>" placeholder="Describe what visitors can see"></label>
<?php if (!empty($edit['image'])): ?><img class="preview" src="/<?= e(site_asset($edit['image'])) ?>" alt="Current project cover"><label class="check"><input type="checkbox" name="remove_cover"> Remove current cover</label><?php endif; ?>
<fieldset><legend>Project gallery</legend>
<p>Add screenshots or photos in viewing order. A caption can explain the feature or result each image shows.</p>
<?php foreach ($edit['gallery'] ?? [] as $key => $picture): ?>
<div class="gallery-item"><img class="preview" src="/<?= e(site_asset($picture['image'])) ?>" alt="Gallery image <?= $key+1 ?>">
<label>Caption<input name="captions[<?= $key ?>]" maxlength="300" value="<?= e($picture['caption']) ?>"></label>
<label>Gallery position<input type="number" name="image_order[<?= $key ?>]" min="1" max="<?= count($edit['gallery']) ?>" value="<?= $key+1 ?>"></label>
<label class="check"><input type="checkbox" name="remove_images[]" value="<?= $key ?>"> Remove image</label></div>
<?php endforeach; ?>
<label>Add gallery images <small>JPG, PNG or WebP, up to 5 MB each</small><input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple></label>
<label>New image captions <small>One per line, in file order</small><textarea name="new_captions" rows="2"></textarea></label>
</fieldset>
<label>Project position<input type="number" name="position" value="<?= $edit ? array_search($edit, $data['projects'], true)+1 : count($data['projects'])+1 ?>" min="1" max="<?= count($data['projects'])+(int)!$edit ?>"></label>
