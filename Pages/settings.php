<?php
declare(strict_types=1);
require_once __DIR__ . '/../API/session.php';
require_once __DIR__ . '/../API/feedbackPage.php';
require_once __DIR__ . '/../API/timerSettings.php';
requireSignedInPage();
$_SESSION['settings_token'] ??= bin2hex(random_bytes(32));
$message = '';
try {
    $db = databaseConnection();
    $owner = $_SESSION['users_id'];
    $values = loadTimerConfiguration($db, $owner)['defaults'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['settings_token'], $_POST['token'])) {
            showFeedbackPage(403, 'Timer settings', 'Reopen settings and try again.', 'settings.php', 'Return to settings');
        }
        foreach (TIMER_DEFAULTS as $field => $_) {
            $values[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
        }
        foreach ($values as $field => $value) {
            $values[$field] = timerMinutes($value, false);
        }
        // Save durations without changing task selection.
        $minutes = array_values($values);
        $db->prepare('INSERT INTO UserSettings (users_id, focus_duration, short_break_duration, long_break_duration)
            VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE focus_duration=?, short_break_duration=?, long_break_duration=?')
            ->execute(array_merge([$owner], $minutes, $minutes));
        $_SESSION['timer_saved'] = true;
        header('Location: settings.php', true, 303);
        exit;
    }
    if (!empty($_SESSION['timer_saved'])) {
        $message = 'Timer settings saved.';
        unset($_SESSION['timer_saved']);
    }
} catch (InvalidArgumentException $error) {
    http_response_code(422);
    $message = TIMER_LABELS[$field] . ': ' . $error->getMessage();
} catch (Throwable $error) {
    showFeedbackPage(503, 'Settings unavailable', 'Timer settings are unavailable. Please try again.', 'settings.php', 'Try again');
}
?>
<!doctype html>
<html lang="en"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Timer settings</title><link rel="stylesheet" href="../CSS/login.css">
</head><body class="has-logout">
    <form class="logout-action" action="../API/logout.php" method="get"><button type="submit">Log out</button></form><main class="login-container">
    <h1>Timer settings</h1>
    <p>Default durations in minutes</p>
    <p role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <form method="post">
        <input type="hidden" name="token" value="<?= $_SESSION['settings_token'] ?>">
        <?php foreach (TIMER_LABELS as $field => $label): ?>
        <label for="<?= $field ?>"><?= $label ?></label>
        <input type="number" name="<?= $field ?>" id="<?= $field ?>" min="1" max="2147483647" step="1"
               value="<?= htmlspecialchars((string)$values[$field], ENT_QUOTES, 'UTF-8') ?>" required>
        <?php endforeach; ?>
        <button>Save defaults</button>
    </form>
    <form class="nav-action" method="get" action="timer.php"><button type="submit">Timer</button></form> <form class="nav-action" method="get" action="main.php"><button type="submit">Home</button></form>
</main></body></html>
