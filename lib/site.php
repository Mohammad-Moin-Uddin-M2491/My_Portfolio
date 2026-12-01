<?php
declare(strict_types=1);

const SITE_ROOT = __DIR__ . '/..';
const SITE_STORAGE = SITE_ROOT . '/storage';
require_once __DIR__ . '/layout.php';

function site_data(bool $defaultsOnly = false): array {
    $source = !$defaultsOnly && is_file(SITE_STORAGE . '/content.json') ? SITE_STORAGE . '/content.json' : SITE_ROOT . '/content/default.json';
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
    site_write_record(SITE_STORAGE . '/content.json', $data);
}

function site_write_record(string $target, array $data): void {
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

function site_resource(string $name): string {
    // Release templates use fingerprinted paths. Source checkouts use the file digest.
    return $name . '?v=' . substr(hash_file('sha256', SITE_ROOT . '/' . $name), 0, 12);
}

function site_same_photo(string $first, string $second): bool {
    if ($first === $second) { return true; }
    if (!$first || !$second) { return false; }
    $a = SITE_ROOT . '/' . $first;
    $b = SITE_ROOT . '/' . $second;
    return is_file($a) && is_file($b) && filesize($a) === filesize($b)
        && hash_file('sha256', $a) === hash_file('sha256', $b);
}

function site_icon(string $label): string {
    $paths = [
        'GitHub' => '<path d="m8 6-6 6 6 6m8-12 6 6-6 6m-3-15-2 18"/>',
        'LinkedIn' => '<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7.5 10v7m0-10v.1M12 17v-7m0 3c0-4 5-4 5 0v4"/>',
        'Email' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/>',
        'Document' => '<path d="M5 2h9l5 5v15H5zM14 2v6h5M8 12h8m-8 4h6"/>',
    ];
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round">' . ($paths[$label] ?? '') . '</svg>';
}

function site_url(string $url): string {
    if (filter_var($url, FILTER_VALIDATE_URL) && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https'
        && !isset(parse_url($url)['user']) && !str_contains($url, '\\')) { return $url; }
    return '';
}

function site_asset(string $path): string {
    if (preg_match('~^assets/[a-zA-Z0-9_./-]+$~D', $path) && !str_contains($path, '..')
        && is_file(SITE_ROOT . '/' . $path)) { return $path; }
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
