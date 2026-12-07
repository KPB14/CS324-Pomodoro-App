<?php
declare(strict_types=1);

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
    if (isset($_COOKIE[session_name()])) {
        if (!startAppSession()) {
            http_response_code(503);
            exit('Unable to open your session. Please try again.');
        }
        if (isset($_SESSION['users_id'])) {
            return;
        }
    }
    header('Location: ../Pages/login.html', true, 303);
    exit;
}
