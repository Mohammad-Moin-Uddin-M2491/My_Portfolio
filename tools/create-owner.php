<?php
declare(strict_types=1);
require_once __DIR__ . '/../lib/site.php';
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (!is_dir(SITE_STORAGE) && !mkdir(SITE_STORAGE, 0700, true)) { exit("Cannot create storage directory.\n"); }
if (is_file(SITE_STORAGE . '/owner.json')) { exit("Owner exists. Remove credentials only after creating a secure backup.\n"); }
$password = getenv('PORTFOLIO_OWNER_PASSWORD');
if ($password === false) { exit("Set PORTFOLIO_OWNER_PASSWORD to a unique password of 12 to 72 bytes, then run this command again.\n"); }
if (strlen($password) < 12 || strlen($password) > 72) { exit("Password must have 12 to 72 bytes.\n"); }
$json = json_encode(['password_hash' => password_hash($password, PASSWORD_DEFAULT)], JSON_THROW_ON_ERROR);
$handle = fopen(SITE_STORAGE . '/owner.json', 'x');
if (!$handle || fwrite($handle, $json) !== strlen($json)) { exit("Could not save owner credentials.\n"); }
fclose($handle);
echo "Owner account created. Delete the password from your terminal environment.\n";
