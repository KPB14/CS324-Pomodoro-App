<?php
declare(strict_types=1);
require_once __DIR__ . '/../API/session.php';
require_once __DIR__ . '/../API/feedbackPage.php';
requireSignedInPage();
$_SESSION['profile_token'] ??= bin2hex(random_bytes(32));
$name = '';
$message = '';
try {
    $db = databaseConnection();
    $owner = $_SESSION['users_id'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['profile_token'], $token)) {
            showFeedbackPage(403, 'Profile', 'Reopen your profile and try again.', 'profile.php', 'Return to profile');
        }
        $name = is_string($_POST['display_name'] ?? null) ? trim($_POST['display_name']) : '';
        if (!preg_match('/\A.{1,50}\z/u', $name)) {
            http_response_code(422);
            $message = 'Enter a display name of 1 to 50 characters.';
        } else {
            $db->prepare('UPDATE Users SET display_name=? WHERE users_id=?')->execute([$name,$owner]);
            $_SESSION['profile_saved'] = true;
            header('Location: profile.php', true, 303);
            exit;
        }
    } else {
        $query = $db->prepare('SELECT display_name FROM Users WHERE users_id=?');
        $query->execute([$owner]);
        $name = (string)$query->fetchColumn();
        if (!empty($_SESSION['profile_saved'])) {
            $message = 'Display name saved.';
            unset($_SESSION['profile_saved']);
        }
    }
} catch (Throwable $failure) {
    showFeedbackPage(503, 'Profile unavailable', 'Your profile is temporarily unavailable.', 'profile.php', 'Try again');
}
?>
<!doctype html><html lang="en"><head><meta charset="UTF-8"><title>Profile</title>
<link rel="stylesheet" href="../CSS/login.css"></head><body class="has-logout">
    <form class="logout-action" action="../API/logout.php" method="get"><button type="submit">Log out</button></form><main class="login-container">
<h1>Profile</h1><p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<form method="post">
    <input type="hidden" name="token" value="<?= $_SESSION['profile_token'] ?>">
    <label for="display_name">Display name</label>
    <input id="display_name" name="display_name" maxlength="50" required value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
    <button>Save display name</button>
</form><form class="nav-action" method="get" action="main.php"><button type="submit">Home</button></form>
</main></body></html>
