<?php
declare(strict_types=1);
require_once __DIR__ . '/feedbackPage.php';

header('Cache-Control: no-store');
header('Content-Security-Policy: frame-ancestors \'none\'; form-action \'self\'');

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

require_once __DIR__ . '/session.php';
requireSignedInPage();

if ($method === 'POST') {
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || !isset($_SESSION['logout_token'])
        || !hash_equals($_SESSION['logout_token'], $token)) {
        showFeedbackPage(403, 'Log out', 'Open the logout page again to confirm.', 'logout.php', 'Return to logout');
    }
    // Revoke persistent sign-in first.
    try {
        databaseConnection()->prepare('DELETE FROM RememberTokens WHERE token_hash=?')->execute([$_SESSION['remember_hash']]);
    } catch (Throwable $error) {
        showFeedbackPage(503, 'Logout unavailable', 'Unable to end your session. Please try again.', 'logout.php', 'Try again');
    }
    // Clear the session and cookies.
    rememberCookie('', 1);
    $cookie = session_get_cookie_params();
    $_SESSION = [];
    if (!session_destroy()) {
        showFeedbackPage(503, 'Logout unavailable', 'Unable to end your session. Please try again.', 'logout.php', 'Try again');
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
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log out</title>
    <link rel="stylesheet" href="../CSS/login.css">
</head>
<body>
    <main class="feedback-container">
        <h1>Log out?</h1>
        <form method="post" action="logout.php">
            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['logout_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Log out</button>
        </form>
        <form class="nav-action" method="get" action="../Pages/main.php"><button type="submit">Cancel</button></form>
    </main>
</body>
</html>
