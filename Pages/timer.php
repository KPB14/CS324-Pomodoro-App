<?php
require_once __DIR__ . '/../API/session.php';
require_once __DIR__ . '/../API/feedbackPage.php';
requireSignedInPage();
require_once __DIR__ . '/../API/timerSettings.php';
try {
    $config = loadTimerConfiguration(databaseConnection(), $_SESSION['users_id']);
    // Bind saved timers to this session.
    $_SESSION['timer_scope'] ??= bin2hex(random_bytes(16));
    $config['scope'] = $_SESSION['timer_scope'];
} catch (Throwable $error) {
    showFeedbackPage(503, 'Timer unavailable', 'Timer settings are unavailable. Please try again.', 'timer.php', 'Try again');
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
    <script src="../JS/timer.js?v=tab" defer></script>
    <script src="../JS/timerPage.js?v=pause" defer></script>
</head>
<body class="has-logout">
    <form class="logout-action" action="../API/logout.php" method="get"><button type="submit">Log out</button></form>
    <main class="timer-container">
        <h1>Focus Timer</h1>
        <p id="currentTask" role="status"><?= $config['task'] ? 'Current task: ' . htmlspecialchars($config['task']['title'], ENT_QUOTES, 'UTF-8') : 'No task selected' ?></p>

        <section class="timer-area" aria-labelledby="timer-mode">
            <h2 id="timer-mode">Focus</h2>
            <p><strong class="time-remaining" role="timer" aria-labelledby="timer-mode"><?= sprintf('%02d:00', $config['effective']['focus_duration']) ?></strong></p>
            <div>
                <button type="button" class="start-resume">Start</button>
                <button type="button" class="pause" disabled>Pause</button>
                <button type="button" class="reset">Reset</button>
            </div>
            <p class="timer-status" role="status"></p>
        </section>

        <form class="nav-action" method="get" action="tasks.php"><button type="submit">View Tasks</button></form>
        <form class="nav-action" method="get" action="main.php"><button type="submit">Home</button></form>
        <form class="nav-action" method="get" action="settings.php"><button type="submit">Timer settings</button></form>
        
    </main>
</body>
</html>
