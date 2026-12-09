<?php
// Import session management and verify user sign in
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
<body class="has-logout">
    <form class="logout-action" action="../API/logout.php" method="get"><button type="submit">Log out</button></form>

    <header>
        <h2>Welcome!</h2>
        <form class="nav-action" method="get" action="profile.php"><button type="submit">Profile</button></form>
        <form class="nav-action" method="get" action="settings.php"><button type="submit">Timer settings</button></form>
        
    </header>

    <main>
        <h1>Pomodoro Timer</h1>
        <h2>Let's get started!</h2>

        <div class="buttons">
            <form class="nav-action" method="get" action="timer.php"><button type="submit" class="button">Start Timer</button></form>
            <form class="nav-action" method="get" action="tasks.php"><button type="submit" class="button">Tasks</button></form>
            <form class="nav-action" method="get" action="dashboard.php"><button type="submit" class="button">Dashboard</button></form>
        </div>
    </main>

</body>
</html>
