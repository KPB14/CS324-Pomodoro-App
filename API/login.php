<?php
declare(strict_types=1);

header('Cache-Control: no-store');

function loginError(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><title>Login</title><link rel="stylesheet" href="../CSS/buttons.css"><main><h1>Login</h1><p>',
        htmlspecialchars($message, ENT_QUOTES, 'UTF-8'),
        '</p><form class="nav-action" method="get" action="../Pages/login.html"><button type="submit">Return to login</button></form></main></html>';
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

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
try {
    $db = databaseConnection();
    $query = $db->prepare('SELECT users_id, password_hash FROM Users WHERE email = ?');
    $query->execute([$email]);
    $account = $query->fetch(PDO::FETCH_ASSOC);
    // Perform a password check even when the email has no matching account.
    $hash = $account['password_hash'] ?? '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!password_verify($password, $hash) || !$account) {
        loginError(401, $invalid);
    }

    if (!startAppSession()) {
        throw new RuntimeException('Session initialization failed');
    }
    // Serialize token issuance with password changes after verification.
    $db->beginTransaction();
    $check = $db->prepare('SELECT password_hash FROM Users WHERE users_id=? FOR UPDATE');
    $check->execute([$account['users_id']]);
    if ($check->fetchColumn() !== $hash) {
        $db->rollBack();
        loginError(401, $invalid);
    }
    establishLogin($db, (int)$account['users_id']);
    $db->commit();
    if (!session_write_close()) {
        throw new RuntimeException('Session write failed');
    }
} catch (Throwable $error) {
    logAccountFailure('login', $error);
    loginError(503, 'Login is temporarily unavailable. Please try again later.');
}

header('Location: ../Pages/main.php', true, 303);
exit;
