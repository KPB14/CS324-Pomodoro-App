<?php
require_once __DIR__ . '/../API/session.php';
requireSignedInPage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Focus Timer</title>
    <link rel="stylesheet" href="../CSS/timer.css">
</head>
<body>

    <div class="timer-container">
        <h1>Focus Timer</h1>
        <p id="currentTask" role="status"></p>
        <a href="../API/logout.php">Log out</a>

        <div class="timer-area">
            <!-- Timer graphic and logic will go here -->
        </div>

        <a href="tasks.php">View Tasks</a>
    </div>

    <script src="../JS/taskApi.js"></script>
    <script>
        const currentTask = document.getElementById("currentTask");
        taskRequest().then(tasks => {
            const selected = tasks.find(task => task.focus);
            currentTask.textContent = selected ? "Current task: " + selected.title : "No task selected";
        }).catch(error => { currentTask.textContent = error.message; });
    </script>
</body>
</html>
