<?php
declare(strict_types=1);

header('Cache-Control: no-store');
header('Content-Security-Policy: frame-ancestors \'none\'; form-action \'self\'');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

if (!isset($_COOKIE[session_name()])) {
    header('Location: ../Pages/login.html', true, 303);
    exit;
}

if (!session_start([
    'use_strict_mode' => 1,
    'use_only_cookies' => 1,
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
])) {
    http_response_code(503);
    exit('Unable to open your session. Please try again.');
}
if (!isset($_SESSION['users_id'])) {
    header('Location: ../Pages/login.html', true, 303);
    exit;
}

if ($method === 'POST') {
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || !isset($_SESSION['logout_token'])
        || !hash_equals($_SESSION['logout_token'], $token)) {
        http_response_code(403);
        exit('Open the logout page again to confirm.');
    }
    $cookie = session_get_cookie_params();
    $_SESSION = [];
    if (!session_destroy()) {
        http_response_code(503);
        exit('Unable to end your session. Please try again.');
    }
    setcookie(session_name(), '', [
        'expires' => time() - 3600,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
    header('Location: ../Pages/login.html', true, 303);
    exit;
}

$_SESSION['logout_token'] ??= bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Log out</title></head>
<body>
    <main>
        <h1>Log out?</h1>
        <form method="post" action="logout.php">
            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['logout_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Log out</button>
            <a href="../Pages/main.html">Cancel</a>
        </form>
    </main>
</body>
</html>
