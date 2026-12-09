<?php
declare(strict_types=1);
require_once __DIR__ . '/../API/session.php';
require_once __DIR__ . '/../API/feedbackPage.php';
requireSignedInPage();

try {
    $db = databaseConnection();
    $owner = $_SESSION['users_id'];
    // Use the database's calendar day.
    $today = new DateTimeImmutable((string)$db->query('SELECT CURRENT_DATE')->fetchColumn());
    $weekStart = $today->modify('-6 days');
    $tomorrow = $today->modify('+1 day')->format('Y-m-d');

    $tasks = $db->prepare('SELECT COUNT(*) FROM Tasks
        WHERE users_id = ? AND is_completed = 1 AND completed_at >= ? AND completed_at < ?');
    $tasks->execute([$owner, $today->format('Y-m-d'), $tomorrow]);
    $completedTasks = (int)$tasks->fetchColumn();

    // Group focus sessions by day.
    $query = $db->prepare('SELECT DATE(completed_at) AS day, COUNT(*) AS sessions, SUM(duration_minutes) AS minutes
        FROM UserSessions WHERE users_id = ? AND completed_at >= ? AND completed_at < ?
        GROUP BY DATE(completed_at)');
    $query->execute([$owner, $weekStart->format('Y-m-d'), $tomorrow]);
    $week = $query->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    $totals = $week[$today->format('Y-m-d')] ?? ['sessions' => 0, 'minutes' => 0];
} catch (Throwable $error) {
    showFeedbackPage(503, 'Dashboard unavailable', 'Your productivity data is temporarily unavailable.', 'dashboard.php', 'Try again');
}

function focusTime(int $minutes): string
{
    return sprintf('%dh %dm', intdiv($minutes, 60), $minutes % 60);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productivity Dashboard</title>
    <link rel="stylesheet" href="../CSS/dashboard.css">
</head>
<body class="has-logout">
    <form class="logout-action" action="../API/logout.php" method="get"><button type="submit">Log out</button></form>
    <main>
        <header>
            <h1>Productivity Dashboard</h1>
            <nav aria-label="Dashboard navigation">
                <form class="nav-action" method="get" action="main.php"><button type="submit" class="dashboard-btn">Home</button></form>
                <form class="nav-action" method="get" action="timer.php"><button type="submit" class="dashboard-btn">Focus Timer</button></form>
                <form class="nav-action" method="get" action="tasks.php"><button type="submit" class="dashboard-btn">Tasks</button></form>
            </nav>
        </header>

        <section aria-labelledby="today-heading">
            <h2 id="today-heading">Today</h2>
            <dl class="metrics">
                <div><dt>Completed sessions</dt><dd id="completed-sessions"><?= (int)$totals['sessions'] ?></dd></div>
                <div><dt>Total focus time</dt><dd id="focus-time"><?= focusTime((int)$totals['minutes']) ?></dd></div>
                <div><dt>Completed tasks</dt><dd id="completed-tasks"><?= $completedTasks ?></dd></div>
            </dl>
            <?php if (!$completedTasks && !$week): ?>
                <p id="empty-history">No tasks completed today or focus sessions recorded in the last seven days.</p>
            <?php endif; ?>
        </section>

        <section aria-labelledby="week-heading">
            <h2 id="week-heading">Focus time over the last 7 days</h2>
            <table>
                <thead><tr><th scope="col">Date</th><th scope="col">Focus time</th></tr></thead>
                <tbody id="weekly-productivity">
                    <?php for ($day = $weekStart; $day <= $today; $day = $day->modify('+1 day')): ?>
                        <tr>
                            <th scope="row"><?= $day->format('M j') ?></th>
                            <td><?= focusTime((int)($week[$day->format('Y-m-d')]['minutes'] ?? 0)) ?></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>
