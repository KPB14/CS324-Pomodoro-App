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

function calculateWeeklyProductivity() {
    const weeklyData = [];
    for (let i = 6; i >= 0; i--) {
        const date = new Date();
        date.setDate(date.getDate() - i);
        const dailysessions = sessions.filter(session => new Date(session.completedAt).toDateString() === date.toDateString());
        const totalSeconds = dailysessions.reduce((total, session) => total + session.durationSeconds, 0);
        weeklyData.push({
            date: date.toLocaleDateString(),
            focusSeconds: totalSeconds,
            focusMinutes: totalSeconds / 60,
        });
    }
    return weeklyData;
}

function getStatistics() {
    const totalFocusTime = calculateTotalFocusTime();
    return {
        completedSessions: countCompletedSessions(),
        totalFocusSeconds: totalFocusTime,
        totalFocusTime: formatFocusTime(totalFocusTime),
        completedTasks: countCompletedTasks(),
        weeklyProductivity: calculateWeeklyProductivity(),
        hasHistory: sessions.length > 0 || tasks.some(task => task.status === "completed"),
    };
}