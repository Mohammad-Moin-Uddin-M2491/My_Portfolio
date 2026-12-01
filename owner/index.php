<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/auth.php';

$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
$local = preg_match('/^(?:localhost|127\.0\.0\.1)(?::\d+)?$/', $host) === 1;
if (!$local && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
    http_response_code(403);
    exit('Use HTTPS to access the owner panel.');
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
if (!$local) { header('Strict-Transport-Security: max-age=31536000'); }

$configured = is_file(SITE_STORAGE . '/owner.json');
$error = '';
$notice = '';

function content_revision(array $data): string {
    return hash('sha256', serialize($data));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$_POST && !empty($_SERVER['CONTENT_LENGTH'])) {
    $error = 'The upload exceeds the hosting request limit. Send fewer or smaller files at once.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    owner_check_token();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'login') {
        if ($configured && owner_login((string) ($_POST['password'] ?? ''))) { header('Location: /owner/', true, 303); exit; }
        $error = 'Sign in failed. Check your password or try again later.';
    } elseif ($action === 'logout') {
        owner_require();
        $_SESSION = [];
        session_destroy();
        header('Location: /owner/', true, 303); exit;
    } else {
        owner_require();
        try {
            $lock = fopen(SITE_STORAGE . '/editor.lock', 'c');
            if (!$lock || !flock($lock, LOCK_EX)) { throw new RuntimeException('Could not open the editor. Please retry.'); }
            $data = site_data();
            if ($action !== 'password' && !hash_equals(content_revision($data), (string) ($_POST['revision'] ?? ''))) {
                throw new RuntimeException('The portfolio changed in another tab. Review the current content and save again.');
            }
            if ($action === 'layout') {
                foreach (layout_fields() as $fields) {
                    foreach ($fields as $key => $default) {
                        $value = trim((string) ($_POST['layout'][$key] ?? ''));
                        if (strlen($value) > 1200 || ($value === '' && !in_array($key, ['availability', 'headline_accent'], true))) {
                            throw new RuntimeException('Please complete the page content fields.');
                        }
                        $data[$key] = $value;
                    }
                }
                site_save($data);
                $notice = 'Page content updated.';
            } elseif (in_array($action, ['entry', 'custom'], true)) {
                $index = filter_var($_POST['entry'] ?? null, FILTER_VALIDATE_INT);
                $collection = $action === 'custom' ? 'custom_sections' : 'sections';
                $count = count($data[$collection]);
                if ($index === false || $index < 0 || $index > $count) { throw new RuntimeException('Reload the entry list.'); }
                $original = $data[$collection][$index] ?? [];
                if ($index < $count) { array_splice($data[$collection], $index, 1); }
                if (!isset($_POST['remove'])) {
                    $entry = [];
                    foreach (['title'=>150, 'text'=>2000, 'detail'=>500] as $key=>$limit) {
                        $entry[$key] = trim((string) ($_POST[$key] ?? ''));
                        if (strlen($entry[$key]) > $limit*4) { throw new RuntimeException('Entry is too long.'); }
                    }
                    if ($entry['title'] === '') { throw new RuntimeException('Enter an entry title.'); }
                    if ($action === 'custom') {
                        $entry['id'] = $original['id'] ?? bin2hex(random_bytes(8));
                        $entry['image'] = site_upload('section_photo', 'image') ?? (isset($_POST['remove_photo']) ? '' : ($original['image'] ?? ''));
                    }
                    $at = max(0, (int) ($_POST['position'] ?? 1) - 1);
                    array_splice($data[$collection], $at, 0, [$entry]);
                }
                site_save($data);
                header('Location: /owner/#' . $collection, true, 303); exit;
            } elseif ($action === 'profile') {
                foreach (['hero_intro', 'about', 'contact_intro', 'email', 'github', 'linkedin'] as $field) {
                    $data[$field] = trim((string) ($_POST[$field] ?? ''));
                }
                if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('Enter a valid email address.'); }
                foreach (['github', 'linkedin'] as $field) {
                    if ($data[$field] !== '' && site_url($data[$field]) === '') { throw new RuntimeException('Profile links must begin with https://.'); }
                }
                foreach (['hero_intro', 'about', 'contact_intro'] as $field) {
                    if ($data[$field] === '' || strlen($data[$field]) > 3000) { throw new RuntimeException('Please complete the text fields (up to 3000 characters).'); }
                }
                foreach (['hero_photo' => 'image', 'about_photo' => 'image', 'resume' => 'pdf'] as $field => $kind) {
                    $upload = site_upload($field, $kind);
                    if ($upload !== null) { $data[$field] = $upload; }
                }
                site_save($data);
                $notice = 'Profile saved. Your public page is updated.';
            } elseif ($action === 'project') {
                $id = trim((string) ($_POST['id'] ?? ''));
                $project = ['id' => $id ?: bin2hex(random_bytes(8))];
                foreach (['category', 'title', 'description', 'tags', 'source', 'demo'] as $field) { $project[$field] = trim((string) ($_POST[$field] ?? '')); }
                if ($project['title'] === '' || $project['description'] === '' || strlen($project['title']) > 150 || strlen($project['description']) > 2000 || strlen($project['tags']) > 500) {
                    throw new RuntimeException('Enter a title and description within the field limits.');
                }
                foreach (['source', 'demo'] as $field) { if ($project[$field] !== '' && site_url($project[$field]) === '') { throw new RuntimeException('Project links must begin with https://.'); } }
                $project['visible'] = isset($_POST['visible']);
                $project['featured'] = isset($_POST['featured']);
                foreach (project_case_fields() as $field => $label) {
                    $value = trim((string) ($_POST[$field] ?? ''));
                    if (strlen($value) > 8000) { throw new RuntimeException($label . ' is too long.'); }
                    $project[$field] = $value;
                }
                $found = false;
                foreach ($data['projects'] as $key => $old) {
                    if ($old['id'] === $id && $id !== '') {
                        $project['image'] = isset($_POST['remove_cover']) ? '' : ($old['image'] ?? '');
                        $project['gallery'] = $old['gallery'] ?? [];
                        $data['projects'][$key] = $project + $old;
                        $found = true;
                        break;
                    }
                }
                if ($id !== '' && !$found) { throw new RuntimeException('Project could not be found.'); }
                if (!$found) { $project['image'] = ''; $data['projects'][] = $project; $key = count($data['projects']) - 1; }
                $upload = site_upload('project_image', 'image');
                if ($upload !== null) { $data['projects'][$key]['image'] = $upload; }
                $updated = $data['projects'][$key];
                $updated['cover_alt'] = trim((string) ($_POST['cover_alt'] ?? '')) ?: $project['title'];
                $gallery = [];
                $existing = $updated['gallery'] ?? [];
                $order = $_POST['image_order'] ?? [];
                uksort($existing, fn($a, $b) => (int) ($order[$a] ?? $a+1) <=> (int) ($order[$b] ?? $b+1));
                foreach ($existing as $i => $picture) {
                    if (in_array((string) $i, $_POST['remove_images'] ?? [], true)) { continue; }
                    $picture['caption'] = trim((string) ($_POST['captions'][$i] ?? $picture['caption']));
                    $gallery[] = $picture;
                }
                $captions = preg_split('/\R/u', (string) ($_POST['new_captions'] ?? ''));
                $files = $_FILES['gallery'] ?? [];
                foreach ($files['error'] ?? [] as $i => $errorCode) {
                    $file = ['error'=>$errorCode, 'size'=>$files['size'][$i], 'tmp_name'=>$files['tmp_name'][$i]];
                    $path = site_store_upload($file, 'image');
                    if ($path !== null) { $gallery[] = ['image'=>$path, 'caption'=>trim($captions[$i] ?? '')]; }
                }
                $updated['gallery'] = $gallery;
                array_splice($data['projects'], $key, 1);
                $at = max(0, (int) ($_POST['position'] ?? $key + 1) - 1);
                array_splice($data['projects'], $at, 0, [$updated]);
                site_save($data);
                header('Location: /owner/?saved=project', true, 303); exit;
            } elseif ($action === 'delete') {
                $id = (string) ($_POST['id'] ?? '');
                $data['projects'] = array_values(array_filter($data['projects'], fn($p) => ($p['id'] ?? '') !== $id));
                site_save($data);
                header('Location: /owner/?saved=deleted', true, 303); exit;
            } elseif ($action === 'password') {
                $recordFile = SITE_STORAGE . '/owner.json';
                $record = json_decode((string) file_get_contents($recordFile), true);
                $current = (string) ($_POST['current_password'] ?? '');
                $next = (string) ($_POST['new_password'] ?? '');
                if (!password_verify($current, (string) ($record['password_hash'] ?? ''))) { throw new RuntimeException('Current password is incorrect.'); }
                if (strlen($next) < 12 || strlen($next) > 72) { throw new RuntimeException('New password must be between 12 and 72 bytes.'); }
                $record['password_hash'] = password_hash($next, PASSWORD_DEFAULT);
                site_write_record($recordFile, $record);
                session_regenerate_id(true);
                $_SESSION['credential_version'] = hash('sha256', $record['password_hash']);
                $notice = 'Password changed.';
            }
        } catch (RuntimeException $exception) { $error = $exception->getMessage(); }
        catch (Throwable $exception) { error_log('Portfolio save failed: ' . get_class($exception)); $error = 'Could not save your changes. Reload the editor and try again.'; }
        finally { if (isset($lock) && is_resource($lock)) { fclose($lock); } }
    }
}

$loggedIn = $configured && owner_logged_in();
if ($loggedIn) { $data = site_data(); }
$edit = null;
if ($loggedIn && isset($_GET['edit'])) {
    foreach ($data['projects'] as $project) { if ($project['id'] === $_GET['edit']) { $edit = $project; break; } }
}
if (isset($_GET['saved'])) { $notice = $_GET['saved'] === 'deleted' ? 'Project deleted.' : 'Project saved. Your public page is updated.'; }
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Portfolio owner</title><link rel="stylesheet" href="/<?= e(site_resource('owner/owner.css')) ?>"></head>
<body>
<header class="top"><div class="shell top-row"><a class="logo" href="/owner/">M. <span>Portfolio owner</span></a><div><a href="/" target="_blank" rel="noopener">View site ↗</a><?php if ($loggedIn): ?><form method="post" class="inline"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>"><input type="hidden" name="action" value="logout"><button type="submit" class="text-button">Sign out</button></form><?php endif; ?></div></div></header>
<main class="shell">
<?php if (!$configured): ?>
<div class="panel narrow"><h1>Set up your owner account</h1><p>Run <code>php tools/create-owner.php</code> with the <code>PORTFOLIO_OWNER_PASSWORD</code> environment variable set to a unique password of at least 12 characters. Then refresh this page.</p></div>
<?php elseif (!$loggedIn): ?>
<div class="panel narrow"><p class="eyebrow">PRIVATE ACCESS</p><h1>Welcome back</h1><p>Sign in to update your portfolio.</p><?php if ($error): ?><p role="alert" class="alert error"><?= e($error) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>"><input type="hidden" name="action" value="login"><label>Password<input type="password" name="password" autocomplete="current-password" required autofocus></label><button class="primary">Sign in</button></form></div>
<?php else: ?>
<div class="heading"><div><p class="eyebrow">CONTENT MANAGEMENT</p><h1>Your portfolio</h1><p>Changes are published to the website when you save.</p></div><a class="primary link-button" href="/owner/#project-form">Add project</a></div>
<?php if ($error): ?><p role="alert" class="alert error"><?= e($error) ?></p><?php endif; ?><?php if ($notice): ?><p role="status" class="alert success"><?= e($notice) ?></p><?php endif; ?>
<div class="workspace"><nav class="tabs" aria-label="Editor sections"><a href="#projects">Projects</a><a href="#profile">Profile and photos</a><a href="#layout">Page content</a><a href="#sections">Expertise</a><a href="#custom_sections">Extra sections</a><a href="#security">Security</a></nav><div class="panels">
<section id="projects" class="panel"><div class="section-heading"><h2>Projects</h2><span><?= count($data['projects']) ?> total</span></div><div class="project-list">
<?php foreach ($data['projects'] as $project): ?><div class="project-row"><div class="thumb"><?php if (site_asset((string) ($project['image'] ?? ''))): ?><img src="/<?= e($project['image']) ?>" alt=""><?php else: ?><span>⌘</span><?php endif; ?></div><div class="project-info"><strong><?= e((string) $project['title']) ?></strong><small><?= e((string) $project['category']) ?> <span class="state"><?= !empty($project['visible']) ? 'Published' : 'Hidden' ?></span><?= !empty($project['featured']) ? ' · Selected' : '' ?></small></div><div class="row-actions"><a href="?edit=<?= e((string) $project['id']) ?>#project-form">Edit</a><form method="post" onsubmit="return confirm('Delete this project?')"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>"><input type="hidden" name="revision" value="<?= e(content_revision($data)) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e((string) $project['id']) ?>"><button class="text-button danger">Delete</button></form></div></div><?php endforeach; ?>
</div></section>
<section id="project-form" class="panel"><div class="section-heading"><h2><?= $edit ? 'Edit project' : 'Add project' ?></h2><?php if ($edit): ?><a href="/owner/#project-form">Cancel editing</a><?php endif; ?></div><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>"><input type="hidden" name="revision" value="<?= e(content_revision($data)) ?>"><input type="hidden" name="action" value="project"><input type="hidden" name="id" value="<?= e((string) ($edit['id'] ?? '')) ?>"><div class="fields"><label>Title<input name="title" maxlength="150" value="<?= e((string) ($edit['title'] ?? '')) ?>" required></label><label>Category<input name="category" maxlength="100" value="<?= e((string) ($edit['category'] ?? '')) ?>" placeholder="WEB APPLICATION"></label></div><label>Description<textarea name="description" maxlength="2000" rows="4" required><?= e((string) ($edit['description'] ?? '')) ?></textarea></label><label>Technologies <small>Separate with commas</small><input name="tags" maxlength="500" value="<?= e((string) ($edit['tags'] ?? '')) ?>" placeholder="PHP, JavaScript, CSS"></label><div class="fields"><label>Source URL<input type="url" name="source" value="<?= e((string) ($edit['source'] ?? '')) ?>" placeholder="https://github.com/..."></label><label>Live demo URL<input type="url" name="demo" value="<?= e((string) ($edit['demo'] ?? '')) ?>" placeholder="https://..."></label></div><label>Project image <small>JPG, PNG or WebP, up to 5 MB</small><input type="file" name="project_image" accept="image/jpeg,image/png,image/webp"></label><?php include __DIR__ . '/project-media.php'; ?><label class="check"><input type="checkbox" name="visible" <?= !$edit || !empty($edit['visible']) ? 'checked' : '' ?>> Show on public site</label><button class="primary">Save project</button></form></section>
<section id="profile" class="panel"><div class="section-heading"><h2>Profile and photos</h2></div><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>"><input type="hidden" name="revision" value="<?= e(content_revision($data)) ?>"><input type="hidden" name="action" value="profile"><label>Introduction<textarea name="hero_intro" rows="3" maxlength="3000" required><?= e((string) $data['hero_intro']) ?></textarea></label><label>About me<textarea name="about" rows="4" maxlength="3000" required><?= e((string) $data['about']) ?></textarea></label><label>Contact message<textarea name="contact_intro" rows="3" maxlength="3000" required><?= e((string) $data['contact_intro']) ?></textarea></label><div class="fields"><label>Email<input type="email" name="email" value="<?= e((string) $data['email']) ?>" required></label><label>GitHub URL<input type="url" name="github" value="<?= e((string) $data['github']) ?>"></label><label>LinkedIn URL<input type="url" name="linkedin" value="<?= e((string) $data['linkedin']) ?>"></label></div><div class="fields"><label>Main photo <small>JPG, PNG or WebP, up to 5 MB</small><img class="preview" src="/<?= e(site_asset($data['hero_photo'])) ?>" alt="Current main photo"><input type="file" name="hero_photo" accept="image/jpeg,image/png,image/webp"></label><label>About photo <small>JPG, PNG or WebP, up to 5 MB</small><img class="preview" src="/<?= e(site_asset($data['about_photo'])) ?>" alt="Current about photo"><input type="file" name="about_photo" accept="image/jpeg,image/png,image/webp"></label><label>Résumé <small>PDF, up to 5 MB</small><input type="file" name="resume" accept="application/pdf"></label></div><button class="primary">Save profile</button></form></section>
<?php include __DIR__ . '/content-fields.php'; ?>
<section id="security"  class="panel"><div class="section-heading"><h2>Change password</h2></div><form method="post"><input type="hidden" name="csrf" value="<?= e(owner_token()) ?>"><input type="hidden" name="action" value="password"><div class="fields"><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>New password <small>12–72 bytes</small><input type="password" name="new_password" minlength="12" maxlength="72" autocomplete="new-password" required></label></div><button class="primary">Update password</button></form></section></div></div>
<?php endif; ?></main></body></html>
