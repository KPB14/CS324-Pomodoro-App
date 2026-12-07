<?php
declare(strict_types=1);

header('Cache-Control: no-store');

function loginError(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><title>Login</title><main><h1>Login</h1><p>',
        htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
        '</p><a href="../Pages/login.html">Return to login</a></main></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    loginError(405, 'Submit the login form to sign in.');
}

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$origin = ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'];
if (($_SERVER['HTTP_ORIGIN'] ?? '') !== $origin) {
    loginError(403, 'Open the login page and try again.');
}

$email = $_POST['email'] ?? null;
$password = $_POST['password'] ?? null;
$invalid = 'Invalid email or password.';
if (!is_string($email) || !is_string($password) || $password === '') {
    loginError(401, $invalid);
}
$email = trim($email);
if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    loginError(401, $invalid);
}

try {
    $dsn = getenv('DB_DSN');
    $user = getenv('DB_USER');
    $secret = getenv('DB_PASSWORD');
    if (!$dsn || !$user || $secret === false) {
        throw new RuntimeException('Missing database configuration');
    }
    $db = new PDO($dsn, $user, $secret, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $query = $db->prepare('SELECT users_id, password_hash FROM Users WHERE email = ?');
    $query->execute([$email]);
    $account = $query->fetch(PDO::FETCH_ASSOC);
    // Perform a password check even when the email has no matching account.
    $hash = $account['password_hash'] ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!password_verify($password, $hash) || !$account) {
        loginError(401, $invalid);
    }

    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_httponly' => true,
        'cookie_secure' => $https,
        'cookie_samesite' => 'Lax',
    ]) || !session_regenerate_id(true)) {
        throw new RuntimeException('Session initialization failed');
    }
    $_SESSION = ['users_id' => (int) $account['users_id']];
    if (!session_write_close()) {
        throw new RuntimeException('Session write failed');
    }
} catch (Throwable $error) {
    loginError(503, 'Login is temporarily unavailable. Please try again later.');
}

header('Location: ../Pages/main.html', true, 303);
exit;
