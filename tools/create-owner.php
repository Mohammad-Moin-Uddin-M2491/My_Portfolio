<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/site.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!is_dir(SITE_STORAGE) && !mkdir(SITE_STORAGE, 0700, true)) { exit("Cannot create storage directory.\n"); }
if (is_file(SITE_STORAGE . '/owner.json')) { exit("Owner exists. Remove credentials only after creating a secure backup.\n"); }
$password = getenv('PORTFOLIO_OWNER_PASSWORD');
if ($password === false) { exit("Set PORTFOLIO_OWNER_PASSWORD to a unique password of at least 5 characters, then run this command again.\n"); }
if (strlen($password) < 5) { exit("Password must have at least 5 characters.\n"); }
$json = json_encode(['password_hash' => password_hash($password, PASSWORD_DEFAULT)], JSON_THROW_ON_ERROR);
if (file_put_contents(SITE_STORAGE . '/owner.json', $json, LOCK_EX) === false) { exit("Could not save owner credentials.\n"); }
echo "Owner account created. Delete the password from your terminal environment.\n";
