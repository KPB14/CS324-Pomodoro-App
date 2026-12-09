//checks if the timestamp occured today 
function isToday(timestamp) {
    if (!timestamp) {
        return false;
    }
    const date = new Date(timestamp);
    const today = new Date();
    return date.toDateString() === today.toDateString();
}
 
//counts the number of focus sessions completed today 
function countCompletedSessions() {
    return sessions.filter(session => isToday(session.completedAt)).length;
}

//calculates the duration of focus sessions completed in seconds
function calculateTotalFocusTime() {
    const todaySessions = sessions.filter(session => isToday(session.completedAt));
    const totalSeconds = todaySessions.reduce((total, session) => total + session.durationSeconds, 0);
    return totalSeconds;
}

//converts the total focus time in hours, minutes, and seconds 
function formatFocusTime(totalSeconds) {
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;
    return hours + "h " + minutes + "m " + seconds + "s";
}

//counts the number of tasks completed 
function countCompletedTasks() {
    return tasks.filter(task => task.status === "completed" && isToday(task.completedAt)).length;
}

//calculates the focus time for past 7 days 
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

//combines all productivity statistics into one object for the dashboard 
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