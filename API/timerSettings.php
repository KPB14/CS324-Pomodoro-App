<?php
declare(strict_types=1);

const TIMER_DEFAULTS = ['focus_duration' => 25, 'short_break_duration' => 5, 'long_break_duration' => 15];
const TIMER_LABELS = ['focus_duration' => 'Focus', 'short_break_duration' => 'Short break', 'long_break_duration' => 'Long break'];

function timerMinutes($value, bool $optional): ?int
{
    if ($optional && ($value === null || $value === '')) return null;
    if ((!is_string($value) && !is_int($value)) || !preg_match('/\A[0-9]+\z/', (string)$value)
        || (float)$value < 1 || (float)$value > 2147483647) {
        throw new InvalidArgumentException('Enter a positive whole number of minutes.');
    }
    return (int)$value;
}

function loadTimerConfiguration(PDO $db, int $owner): array
{
    $query = $db->prepare('SELECT s.focus_duration, s.short_break_duration, s.long_break_duration,
        t.task_id, t.title, t.focus_duration AS task_focus_duration,
        t.short_break_duration AS task_short_break_duration, t.long_break_duration AS task_long_break_duration
        FROM UserSettings s LEFT JOIN Tasks t ON t.task_id=s.current_task_id AND t.users_id=s.users_id AND t.is_completed=0
        WHERE s.users_id=?');
    $query->execute([$owner]); // Each duration falls back idependently from task settings, to custom user settings, to the built in default
    $row = $query->fetch(PDO::FETCH_ASSOC) ?: [];
    foreach (TIMER_DEFAULTS as $field => $initial) {
        $defaults[$field] = (int)($row[$field] ?? $initial);
        $effective[$field] = (int)($row['task_' . $field] ?? $defaults[$field]);
    }
    return ['defaults' => $defaults, 'effective' => $effective,
        'task' => isset($row['task_id']) ? ['id' => (int)$row['task_id'], 'title' => $row['title']] : null];
}
