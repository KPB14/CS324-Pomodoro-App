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
<body class="has-logout">
    <form class="logout-action" action="../API/logout.php" method="get"><button type="submit">Log out</button></form>

    <header>
        <h1>Task Board</h1>
        
        <form class="nav-action" method="get" action="addtask.php"><button type="submit" class="add-task-btn">+ Add Task</button></form>
    </header>

    <div class="toolbar">
        <label for="sort">Sort By:</label>

        <select id="sort">
            <option value="default">Default</option>
            <option value="priority">Priority</option>
            <option value="dueDate">Due Date</option>
        </select>

        <form class="nav-action" method="get" action="timer.php"><button type="submit" class="focus-btn" id="focusBtn">Start Focus Session</button></form>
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
