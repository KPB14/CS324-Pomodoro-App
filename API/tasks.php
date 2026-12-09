<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/timerSettings.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function taskError(int $status, string $message): void
{
    http_response_code($status);
    echo json_encode(['error' => $message]);
    exit;
}

if (!authenticatedUser()) {
    taskError(401, 'Please sign in again.');
}
$owner = $_SESSION['users_id'];
session_write_close();
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    taskError(405, 'Unsupported request.');
}
// Cross-origin forms cannot set this header. This endpoint does not allow CORS.
if ($method === 'POST' && ($_SERVER['HTTP_X_TASK_REQUEST'] ?? '') !== '1') {
    taskError(403, 'Submit changes from the task board.');
}

function taskFields(array $data): array
{
    $title = $data['title'] ?? null;
    $description = $data['description'] ?? '';
    $priority = $data['priority'] ?? 'Medium';
    $date = $data['dueDate'] ?? '';
    if (!is_string($title) || !preg_match('/\A.{1,100}\z/us', trim($title))) {
        taskError(422, 'Enter a task name between 1 and 100 characters.');
    }
    if (!is_string($description) || !preg_match('/\A.{0,255}\z/us', $description)) {
        taskError(422, 'Keep the description within 255 characters.');
    }
    if (!in_array($priority, ['Low', 'Medium', 'High'], true)) {
        taskError(422, 'Select a valid priority.');
    }
    if ($date !== '' && (!is_string($date) || !preg_match('/\A([1-9]\d{3})-(\d{2})-(\d{2})\z/', $date, $parts)
        || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]))) {
        taskError(422, 'Enter a valid due date.');
    }
    return [trim($title), $description, $priority, $date === '' ? null : $date];
}

try {
    $db = databaseConnection();
    // Load this account's task board.
    if ($method === 'GET') {
        $query = $db->prepare("SELECT t.task_id AS id, t.title, t.description,
            COALESCE(t.priority, 'Medium') AS priority, DATE(t.due_date) AS dueDate,
            t.focus_duration, t.short_break_duration, t.long_break_duration,
            CASE WHEN t.is_completed THEN 'completed' WHEN t.is_in_progress THEN 'inprogress' ELSE 'todo' END AS status,
            COALESCE(s.current_task_id = t.task_id, 0) AS focus
            FROM Tasks t LEFT JOIN UserSettings s ON s.users_id = t.users_id
            WHERE t.users_id = ? ORDER BY t.task_id");
        $query->execute([$owner]);
        $tasks = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($tasks as &$task) {
            $task['focus'] = (bool)$task['focus'];
        }
        echo json_encode($tasks, JSON_THROW_ON_ERROR);
        exit;
    }
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        taskError(400, 'Invalid task request.');
    }
    $action = $data['action'] ?? '';
    if ($action === 'create' || $action === 'edit') {
        $fields = taskFields($data);
        $durations = [];
        foreach (TIMER_DEFAULTS as $field => $_) {
            if ($action === 'create' || array_key_exists($field, $data)) { // on edit, an omitted duration preserves existing override. a blank duration clears the override, so task will inherit default
                try {
                    $durations[$field] = timerMinutes($data[$field] ?? null, true);
                } catch (InvalidArgumentException $error) {
                    taskError(422, TIMER_LABELS[$field] . ': ' . $error->getMessage());
                }
            }
        }
    }
    if ($action === 'create') {
        $query = $db->prepare('INSERT INTO Tasks (title, description, priority, due_date, focus_duration, short_break_duration, long_break_duration, users_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute(array_merge($fields, array_values($durations), [$owner]));
        http_response_code(201);
        echo json_encode(['id' => (int)$db->lastInsertId()]);
        exit;
    }
    $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$id || !in_array($action, ['edit', 'delete', 'status', 'select', 'deselect'], true)) {
        taskError(400, 'Invalid task operation.');
    }
    $db->beginTransaction();
    $query = $db->prepare('SELECT is_completed FROM Tasks WHERE users_id = ? AND task_id = ? FOR UPDATE'); // Selecting a task and completing it both lock the same row, so tasks cannot be selected for focus while another request is actively completing it
    $query->execute([$owner, $id]);
    $task = $query->fetch(PDO::FETCH_ASSOC);
    if (!$task) {
        $db->rollBack();
        taskError(404, 'Task no longer available.');
    }
    if ($action === 'edit') {
        $updates = 'title=?, description=?, priority=?, due_date=?';
        foreach (array_keys($durations) as $field) $updates .= ", $field=?";
        $db->prepare("UPDATE Tasks SET $updates WHERE users_id=? AND task_id=?")
            ->execute(array_merge($fields, array_values($durations), [$owner, $id]));
    } elseif ($action === 'delete') {
        $db->prepare('DELETE FROM Tasks WHERE users_id=? AND task_id=?')->execute([$owner, $id]);
    } elseif ($action === 'select') {
        if ($task['is_completed']) {
            $db->rollBack();
            taskError(409, 'Select an open task.');
        }
        $db->prepare('INSERT INTO UserSettings (users_id,current_task_id) VALUES (?,?) ON DUPLICATE KEY UPDATE current_task_id=?')
            ->execute([$owner, $id, $id]);
    } elseif ($action === 'status') {
        $status = $data['status'] ?? null;
        if (!in_array($status, ['todo','inprogress','completed'], true)) {
            $db->rollBack();
            taskError(422, 'Invalid task status.');
        }
        $done = (int)($status === 'completed');
        $db->prepare('UPDATE Tasks SET is_in_progress=?, is_completed=?, completed_at=IF(?,COALESCE(completed_at,CURRENT_TIMESTAMP),NULL) -- Repeating completion preserves OG timestamp, reopening clears it so the task is not included in todays completed statistics
            WHERE users_id=? AND task_id=?')->execute([(int)($status === 'inprogress'), $done, $done, $owner, $id]);
    }
    // Clear focus selection on completion.
    if ($action === 'deselect' || ($action === 'status' && $done)) {
        $db->prepare('UPDATE UserSettings SET current_task_id=NULL WHERE users_id=? AND current_task_id=?')->execute([$owner,$id]);
    }
    $db->commit();
    http_response_code(204);
} catch (Throwable $error) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    taskError(503, 'Task storage is unavailable. Please try again.');
}
