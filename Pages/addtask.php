<?php
require_once __DIR__ . '/../API/session.php';
requireSignedInPage();
require_once __DIR__ . '/../API/timerSettings.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Task</title>
    <link rel="stylesheet" href="../CSS/addtask.css">
</head>
<body class="has-logout">
    <form class="back-action" action="tasks.php" method="get"><button type="submit">Back</button></form>
    <form class="logout-action" action="../API/logout.php" method="get"><button type="submit">Log out</button></form>

    <div class="task-container">
        <h1>Add Task</h1>
        

        <p id="taskMessage" role="alert"></p>
        <form id="taskForm" method="post">

            <label for="title">Task Name:</label>
            <input type="text" id="title" name="title" maxlength="100" required>

            <label for="description">Description:</label>
            <textarea id="description" name="description" maxlength="255"></textarea>

            <label for="priority">Priority:</label>
            <select id="priority" name="priority">
                <option value="Low">Low</option>
                <option value="Medium" selected>Medium</option>
                <option value="High">High</option>
            </select>

            <label for="dueDate">Due Date:</label>
            <input type="date" id="dueDate" name="dueDate">

            <fieldset>
                <legend>Custom timer (minutes)</legend>
                <p>Leave a field blank to use your default.</p>
                <?php foreach (TIMER_LABELS as $field => $label): ?>
                <label for="<?= $field ?>"><?= $label ?></label>
                <input type="number" id="<?= $field ?>" name="<?= $field ?>" min="1" max="2147483647" step="1">
                <?php endforeach; ?>
            </fieldset>

            <button type="submit" disabled>Create Task</button>

        </form>

        <form class="nav-action" method="get" action="tasks.php"><button type="submit">Cancel</button></form>
    </div>

    <script src="../JS/taskApi.js"></script>
    <script src="../JS/addtask.js"></script>
</body>
</html>
