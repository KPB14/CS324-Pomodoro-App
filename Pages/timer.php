<?php
require_once __DIR__ . '/../API/session.php';
requireSignedInPage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Focus Timer</title>
    <link rel="stylesheet" href="css/timer.css">
    <script src="js/timer.js" defer></script>
</head>
<body>
    <main class="timer-container">
        <h1>Focus Timer</h1>

        <div class="timer-grid">
            <section class="timer-area" id="focus-timer" data-minutes="1" aria-labelledby="focus-heading">
                <h2 id="focus-heading">Focus</h2>
                <p><strong class="time-remaining" role="timer" aria-label="Focus time remaining">1:00</strong></p>
                <div>
                    <button type="button" class="start-pause">Start</button>
                    <button type="button" class="reset">Reset</button>
                </div>
                <p class="timer-status" role="status"></p>
            </section>

            <section class="timer-area" data-minutes="5" aria-labelledby="break-heading">
                <h2 id="break-heading">Break</h2>
                <p><strong class="time-remaining" role="timer" aria-label="Break time remaining">05:00</strong></p>
                <div>
                    <button type="button" class="start-pause">Start</button>
                    <button type="button" class="reset">Reset</button>
                </div>
                <p class="timer-status" role="status"></p>
            </section>
        </div>

        <a href="tasks.html">View Tasks</a>
        <a href="dashboard.html">View Dashboard</a>
    </main>
</body>
</html>
