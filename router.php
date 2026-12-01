<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (in_array($path, ['/', '/index.php', '/index.html'], true)) { require __DIR__ . '/index.php'; return true; }
if (in_array($path, ['/owner/', '/owner', '/owner/index.php'], true)) { require __DIR__ . '/owner/index.php'; return true; }
// Serve only public resource types. The checkout can also contain private build and test files.
if (preg_match('~^/(?:assets/(?:[\w-]+/)*[\w.-]+\.(?:webp|png|jpe?g|svg|pdf)|(?:style|owner/owner)(?:\.[a-f0-9]+)?\.css|script(?:\.[a-f0-9]+)?\.js|robots\.txt|sitemap\.xml)$~iD', $path)
    && !str_contains($path, '..') && is_file(__DIR__ . $path)) { return false; }
http_response_code(404);
exit('Not found');
