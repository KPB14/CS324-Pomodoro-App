function isToday(timestamp) {
    if (!timestamp) {
        return false;
    }
    const date = new Date(timestamp);
    const today = new Date();
    return date.toDateString() === today.toDateString();
}

function countCompletedSessions() {
    return sessions.filter(session => isToday(session.completedAt)).length;
}

function calculateTotalFocusTime() {
    const todaySessions = sessions.filter(session => isToday(session.completedAt));
    const totalSeconds = todaySessions.reduce((total, session) => total + session.durationSeconds, 0);
    return totalSeconds;
}

function formatFocusTime(totalSeconds) {
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    return hours + "h " + minutes + "m " + seconds + "s";
}

function countCompletedTasks() {
    return tasks.filter(task => task.status === "completed" && isToday(task.completedAt)).length;
}