<?php
declare(strict_types=1);
require_once __DIR__ . '/site.php';

function owner_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    $sessions = SITE_STORAGE . '/sessions';
    if (!is_dir($sessions) && !mkdir($sessions, 0700, true) && !is_dir($sessions)) { throw new RuntimeException('Session storage is not writable.'); }
    session_save_path($sessions);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('portfolio_owner');
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Strict', 'path' => '/']);
    session_start();
}

function owner_logged_in(): bool {
    owner_session();
    $record = is_file(SITE_STORAGE . '/owner.json') ? json_decode((string) file_get_contents(SITE_STORAGE . '/owner.json'), true) : null;
    $hash = is_array($record) ? ($record['password_hash'] ?? '') : '';
    return ($_SESSION['owner'] ?? false) === true
        && ($_SESSION['last_seen'] ?? 0) > time() - 3600
        && is_string($hash) && $hash !== ''
        && hash_equals(hash('sha256', $hash), (string) ($_SESSION['credential_version'] ?? ''));
}

function owner_require(): void {
    if (!owner_logged_in()) { header('Location: /owner/', true, 303); exit; }
    $_SESSION['last_seen'] = time();
}

function owner_token(): string {
    owner_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function owner_check_token(): void {
    if (!hash_equals(owner_token(), (string) ($_POST['csrf'] ?? ''))) { http_response_code(400); exit('Invalid form token. Reload and try again.'); }
}

function owner_login(string $password): bool {
    owner_session();
    $path = SITE_STORAGE . '/owner.json';
    $record = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
    if (!is_array($record) || !isset($record['password_hash'])) { return false; }
    $stateFile = SITE_STORAGE . '/login-limit.json';
    $ip = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $state = is_file($stateFile) ? json_decode((string) file_get_contents($stateFile), true) : [];
    if (!is_array($state)) { $state = []; }
    $attempts = $state[$ip] ?? ['count' => 0, 'until' => 0];
    if (($attempts['until'] ?? 0) > time()) { return false; }
    if (!password_verify($password, $record['password_hash'])) {
        $count = ($attempts['count'] ?? 0) + 1;
        $state[$ip] = $count >= 5 ? ['count' => 0, 'until' => time() + 900] : ['count' => $count, 'until' => 0];
        file_put_contents($stateFile, json_encode($state), LOCK_EX);
        return false;
    }
    unset($state[$ip]);
    file_put_contents($stateFile, json_encode($state), LOCK_EX);
    session_regenerate_id(true);
    $_SESSION['owner'] = true;
    $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['credential_version'] = hash('sha256', $record['password_hash']);
    return true;
}
