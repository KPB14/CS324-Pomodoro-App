<?php
require_once __DIR__ . '/../API/session.php';
requireSignedInPage();
require_once __DIR__ . '/../API/timerSettings.php';
try {
    $config = loadTimerConfiguration(databaseConnection(), $_SESSION['users_id']);
} catch (Throwable $error) {
    http_response_code(503);
    exit('Timer settings are unavailable. Please reload to try again.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Focus Timer</title>
    <link rel="stylesheet" href="../CSS/timer.css">
    <script id="timerConfig" type="application/json"><?= json_encode($config, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
    <script src="../JS/timer.js" defer></script>
    <script src="../JS/timerPage.js" defer></script>
</head>
<body>
    <main class="timer-container">
        <h1>Focus Timer</h1>
        <p id="currentTask" role="status"><?= $config['task'] ? 'Current task: ' . htmlspecialchars($config['task']['title'], ENT_QUOTES, 'UTF-8') : 'No task selected' ?></p>

        <div class="timer-grid">
            <section class="timer-area" id="focus-timer" aria-labelledby="focus-heading">
                <h2 id="focus-heading">Focus</h2>
                <p><strong class="time-remaining" role="timer" aria-label="Focus time remaining"><?= sprintf('%02d:00', $config['effective']['focus_duration']) ?></strong></p>
                <div>
                    <button type="button" class="start-pause">Start</button>
                    <button type="button" class="stop">Stop</button>
                    <button type="button" class="reset">Reset</button>
                </div>
                <p class="timer-status" role="status"></p>
            </section>

            <section class="timer-area" aria-labelledby="break-heading">
                <h2 id="break-heading">Short break</h2>
                <p><strong class="time-remaining" role="timer" aria-label="Break time remaining"><?= sprintf('%02d:00', $config['effective']['short_break_duration']) ?></strong></p>
                <div>
                    <button type="button" class="start-pause">Start</button>
                    <button type="button" class="stop">Stop</button>
                    <button type="button" class="reset">Reset</button>
                </div>
                <p class="timer-status" role="status"></p>
            </section>
        </div>

        <a href="tasks.php">View Tasks</a>
        <a href="settings.php">Timer settings</a>
        <a href="../API/logout.php">Log out</a>
    </main>
</body>
</html>
