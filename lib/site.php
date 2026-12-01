<?php
declare(strict_types=1);

const SITE_ROOT = __DIR__ . '/..';
const SITE_STORAGE = SITE_ROOT . '/storage';
require_once __DIR__ . '/layout.php';

function site_data(): array {
    $source = is_file(SITE_STORAGE . '/content.json') ? SITE_STORAGE . '/content.json' : SITE_ROOT . '/content/default.json';
    $data = json_decode((string) file_get_contents($source), true);
    if (!is_array($data)) { throw new RuntimeException('Content could not be loaded.'); }
    // Resolve the original cover path in previously saved owner content.
    foreach ($data['projects'] as &$project) {
        if (in_array($project['image'] ?? '', ['assets/project-1.png', 'assets/portfolio-cover.png'], true)) {
            $project['image'] = 'assets/portfolio-cover.webp';
        }
    }
    unset($project);
    return $data + array_merge(...array_values(layout_fields())) + ['sections' => default_sections(), 'custom_sections' => []];
}

function site_save(array $data): void {
    if (!is_dir(SITE_STORAGE) && !mkdir(SITE_STORAGE, 0700, true) && !is_dir(SITE_STORAGE)) {
        throw new RuntimeException('Storage directory is not writable.');
    }
    $target = SITE_STORAGE . '/content.json';
    $temp = tempnam(SITE_STORAGE, 'content-');
    if ($temp === false) { throw new RuntimeException('Could not save content.'); }
    try {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (file_put_contents($temp, $json, LOCK_EX) === false || !rename($temp, $target)) {
            throw new RuntimeException('Could not save content.');
        }
    } finally {
        if (is_file($temp)) { unlink($temp); }
    }
}

function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function site_url(string $url): string {
    if ($url === '' || preg_match('~^https://[^\s"<>]+$~i', $url)) { return $url; }
    return '';
}

function site_asset(string $path): string {
    if (preg_match('~^assets/[a-zA-Z0-9_./-]+$~', $path) && !str_contains($path, '..')) { return $path; }
    return '';
}

function site_upload(string $field, string $kind): ?string {
    return site_store_upload($_FILES[$field] ?? [], $kind);
}

function site_store_upload(array $file, string $kind): ?string {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) { return null; }
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024 || $file['size'] < 1 || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Upload failed or the file exceeds 5 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $types = $kind === 'pdf' ? ['application/pdf' => 'pdf'] : ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($types[$mime]) || ($kind !== 'pdf' && getimagesize($file['tmp_name']) === false)) {
        throw new RuntimeException($kind === 'pdf' ? 'Please upload a PDF.' : 'Please upload a JPG, PNG, or WebP image.');
    }
    $dir = SITE_ROOT . '/assets/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) { throw new RuntimeException('Upload directory is not writable.'); }
    $name = bin2hex(random_bytes(16)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) { throw new RuntimeException('Could not store the upload.'); }
    return 'assets/uploads/' . $name;
}
