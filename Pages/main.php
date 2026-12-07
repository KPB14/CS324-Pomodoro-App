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
    <link rel="stylesheet" href="css/main.css">
</head>
<body>

    <header>
        <h2>Welcome!</h2>
        <a href="login.html" class="login-btn">Log in</a>
        <a href="../API/logout.php">Log out</a>
    </header>

    <main>
        <h1>Pomodoro Timer</h1>
        <h2>Let's get started!</h2>

        <div class="buttons">
            <a href="timer.html" class="button">Start Timer</a>
            <a href="tasks.html" class="button">Tasks</a>
        </div>
    </main>

</body>
</html>
