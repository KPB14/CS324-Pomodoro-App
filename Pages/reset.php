<?php
declare(strict_types=1);
require_once __DIR__ . '/../API/db.php';
require_once __DIR__ . '/../API/password.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
$token = $_POST['token'] ?? '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? null;
    $error = passwordProblem($password) ?? '';
    if (!is_string($token) || !preg_match('/\A[0-9a-f]{64}\z/', $token)) {
        $error = 'This link is invalid or expired.';
    }
    if ($error === '') {
        try {
            $db = databaseConnection();
            $hash = hash('sha256', $token);
            $db->beginTransaction(); // row lock prevents two requests from redeeming same link. Password change and token revoke are committed together
            $query = $db->prepare('SELECT users_id FROM PasswordResetTokens WHERE token_hash=? AND expires_at > UTC_TIMESTAMP() FOR UPDATE');
            $query->execute([$hash]);
            $owner = $query->fetchColumn();
            if (!$owner) {
                $db->rollBack();
                $error = 'This link is invalid or expired.';
            } else {
                $db->prepare('UPDATE Users SET password_hash=? WHERE users_id=?')->execute([password_hash($password, passwordAlgorithm()), $owner]);
                $db->prepare('DELETE FROM RememberTokens WHERE users_id=?')->execute([$owner]);
                $db->prepare('DELETE FROM PasswordResetTokens WHERE users_id=?')->execute([$owner]);
                $db->commit();
                header('Location: login.html', true, 303);
                exit;
            }
        } catch (Throwable $failure) {
            if (isset($db) && $db->inTransaction()) $db->rollBack();
            http_response_code(503);
            $error = 'Password recovery is temporarily unavailable.';
        }
    }
    if (http_response_code() !== 503) http_response_code(422);
}
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>Reset password</title>
<link rel="stylesheet" href="../CSS/login.css"></head><body><main class="login-container">
<h1>Reset password</h1>
<p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<form method="post">
    <input type="hidden" id="token" name="token" value="<?= htmlspecialchars(is_string($token) ? $token : '', ENT_QUOTES, 'UTF-8') ?>">
    <label for="password">New password</label>
    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
    <button>Save new password</button>
</form><form class="nav-action" method="get" action="forgot.html"><button type="submit">Request another link</button></form></main>
<script>
if (location.hash) { // token starts in the url fragment to keep it out of the initial http request, the form submits it via post when user saves a new password
    document.getElementById('token').value = location.hash.slice(1);
    history.replaceState(null, '', location.pathname);
}
</script></body></html>
