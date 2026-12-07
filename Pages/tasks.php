<?php
require_once __DIR__ . '/../API/session.php';
requireSignedInPage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Board</title>
    <link rel="stylesheet" href="../CSS/tasks.css">
</head>
<body>

    <header>
        <h1>Task Board</h1>
        <a href="../API/logout.php">Log out</a>
        <a href="addtask.php" class="add-task-btn">+ Add Task</a>
    </header>

    <div class="toolbar">
        <label for="sort">Sort By:</label>

        <select id="sort">
            <option value="default">Default</option>
            <option value="priority">Priority</option>
            <option value="dueDate">Due Date</option>
        </select>

        <a href="timer.php" class="focus-btn" id="focusBtn">
            Start Focus Session
        </a>
    </div>

    <p id="taskMessage" role="alert"></p>
    <button id="retry" hidden>Reload board</button>
    <main class="board">

        <section class="column">
            <h2>To Do</h2>
            <div class="task-list" id="todo"></div>
        </section>

        <section class="column">
            <h2>In Progress</h2>
            <div class="task-list" id="inprogress"></div>
        </section>

        <section class="column">
            <h2>Completed</h2>
            <div class="task-list" id="completed"></div>
        </section>

    </main>

    <script src="../JS/taskApi.js"></script>
    <script src="../JS/tasks.js"></script>
</body>
</html>
