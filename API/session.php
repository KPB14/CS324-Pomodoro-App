<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

function rememberCookie(string $value, int $expires): void
{
    setcookie('pomodoro_remember', $value, [
        'expires' => $expires, 'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Lax',
    ]);
}

function establishLogin(PDO $db, int $userId): void
{
    // Issue a fresh sign-in token.
    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Session rotation failed');
    }
    $old = $_COOKIE['pomodoro_remember'] ?? '';
    if (is_string($old) && $old !== '') {
        $db->prepare('DELETE FROM RememberTokens WHERE token_hash=?')->execute([hash('sha256', $old)]);
    }
    $db->prepare('DELETE FROM RememberTokens WHERE expires_at <= UTC_TIMESTAMP()')->execute();
    $db->prepare('INSERT INTO RememberTokens VALUES (?, ?, UTC_TIMESTAMP() + INTERVAL 30 DAY)')
        ->execute([$hash, $userId]);
    $_SESSION = ['users_id' => $userId, 'remember_hash' => $hash];
    rememberCookie($token, time() + 30 * 86400);
}

function authenticatedUser(): bool
{
    $token = $_COOKIE['pomodoro_remember'] ?? '';
    if (!is_string($token) || !preg_match('/\A[0-9a-f]{64}\z/', $token)) {
        return false;
    }
    try {
        if (!startAppSession()) {
            throw new RuntimeException('Session unavailable');
        }  // Checks persistent token on each protected request, so lgout and password reset will revoke access, even if the browser has a php session cookie 
        $hash = hash('sha256', $token);
        $query = databaseConnection()->prepare('SELECT users_id FROM RememberTokens WHERE token_hash=? AND expires_at > UTC_TIMESTAMP()');
        $query->execute([$hash]);
        $id = $query->fetchColumn();
        if (!$id) {
            $_SESSION = [];
            rememberCookie('', 1);
            return false;
        }
        // Restore a missing or stale session.
        if (($_SESSION['remember_hash'] ?? '') !== $hash) {
            if (!session_regenerate_id(true)) {
                throw new RuntimeException('Session rotation failed');
            }
            $_SESSION = ['users_id' => (int)$id, 'remember_hash' => $hash];
        }
        return true;
    } catch (Throwable $error) {
        http_response_code(503);
        exit('Authentication is temporarily unavailable.');
    }
}

function startAppSession(): bool
{
    return session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_samesite' => 'Lax',
        'cache_limiter' => '',
    ]);
}

function requireSignedInPage(): void
{
    header('Cache-Control: no-store');
    if (authenticatedUser()) {
        return;
    }
    header('Location: ../Pages/login.html', true, 303);
    exit;
}
