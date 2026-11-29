<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
if (preg_match('~^/(?:admin|config|tools|lib|storage|content)(?:/|$)|^/(?:login|setup|test_connection|test_email|test_projects)\.php$|^/assets/uploads/.*\.(?:php[0-9]?|phtml|phar|cgi|pl|py|sh)$~i', $path)) {
    http_response_code(404); exit('Not found');
}
if ($path === '/' || $path === '/index.html') { require __DIR__ . '/index.php'; return true; }
return false;
