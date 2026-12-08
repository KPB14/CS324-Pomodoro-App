<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$email = $_POST['email'] ?? '';
$base = rtrim((string)getenv('APP_BASE_URL'), '/');
if (!filter_var($base, FILTER_VALIDATE_URL) || !in_array(parse_url($base, PHP_URL_SCHEME), ['http', 'https'], true)) {
    http_response_code(503);
    exit('Password recovery is temporarily unavailable.');
}
try {
    $db = databaseConnection();
    $query = $db->prepare('SELECT users_id, email FROM Users WHERE email=?');
    $query->execute([is_string($email) ? trim($email) : '']);
    $account = $query->fetch(PDO::FETCH_ASSOC);
    if ($account && filter_var($account['email'], FILTER_VALIDATE_EMAIL)) {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $db->prepare('DELETE FROM PasswordResetTokens WHERE expires_at <= UTC_TIMESTAMP()')->execute();
        $db->prepare('INSERT INTO PasswordResetTokens (users_id,token_hash,expires_at) VALUES (?,?,UTC_TIMESTAMP()+INTERVAL 30 MINUTE)')
            ->execute([$account['users_id'], $hash]);
        $link = $base . '/Pages/reset.php#' . $token;
        if (!@mail($account['email'], 'Reset your Pomodoro password', "Use this link within 30 minutes:\r\n" . $link)) {
            error_log('Pomodoro reset email delivery failed.');
            $db->prepare('DELETE FROM PasswordResetTokens WHERE token_hash=?')->execute([$hash]);
        }
    }
} catch (Throwable $error) {
    error_log('Pomodoro reset request failed.');
}
?>
<!doctype html><html lang="en"><title>Password recovery</title><link rel="stylesheet" href="../CSS/buttons.css">
<main><p>If that email is registered, check your inbox for a reset link.</p>
<form class="nav-action" method="get" action="../Pages/login.html"><button type="submit">Return to login</button></form></main></html>
