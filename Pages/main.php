<?php
require_once __DIR__ . '/../API/session.php';
requireSignedInPage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pomodoro Timer</title>
    <link rel="stylesheet" href="../CSS/main.css">
</head>
<body>

    <header>
        <h2>Welcome!</h2>
        <a href="profile.php">Profile</a>
        <a href="settings.php">Timer settings</a>
        <a href="../API/logout.php">Log out</a>
    </header>

    <main>
        <h1>Pomodoro Timer</h1>
        <h2>Let's get started!</h2>

        <div class="buttons">
            <a href="timer.php" class="button">Start Timer</a>
            <a href="tasks.php" class="button">Tasks</a>
        </div>
    </main>

</body>
</html>
