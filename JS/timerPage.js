const focusPanel = document.getElementById("focus-timer");
const breakPanel = document.getElementById("break-heading").closest("section");
let currentTask = null;
let loadingTask = true;

function renderTimer() {
    const breakMode = currentMode === "longBreak" ? "longBreak" : "shortBreak";
    document.getElementById("break-heading").textContent = breakMode === "longBreak" ? "Long break" : "Short break";
    for (const [panel, mode] of [[focusPanel, "focus"], [breakPanel, breakMode]]) {
        const active = mode === currentMode;
        const start = panel.querySelector(".start-pause");
        panel.querySelector(".time-remaining").textContent = formatTime(active ? remainingTime : timerSettings[mode] * 60);
        start.disabled = loadingTask || !active;
        start.textContent = active && timerStatus === "running" ? "Pause" : active && timerStatus === "paused" ? "Resume" : "Start";
        panel.querySelector(".stop").disabled = panel.querySelector(".reset").disabled = !active || timerStatus === "idle";
        panel.querySelector(".timer-status").textContent = active ? {idle: "Ready", paused: "Paused", running: "Running"}[timerStatus] : "";
    }
}

for (const panel of [focusPanel, breakPanel]) {
    panel.querySelector(".start-pause").onclick = () => {
        if (timerStatus === "running") pauseTimer();
        else if (timerStatus === "paused") resumeTimer();
        else startTimer(currentTask);
        renderTimer();
    };
    panel.querySelector(".stop").onclick = () => { stopTimer(); renderTimer(); };
    panel.querySelector(".reset").onclick = () => { resetTimer(); renderTimer(); };
}
document.addEventListener("timerchange", renderTimer);
renderTimer();

const taskLabel = document.getElementById("currentTask");
taskRequest().then(tasks => {
    currentTask = tasks.find(task => task.focus) ?? null;
    taskLabel.textContent = currentTask ? "Current task: " + currentTask.title : "No task selected";
}).catch(error => {
    taskLabel.textContent = error.message + " You can still use the timer without a task.";
}).finally(() => {
    loadingTask = false;
    renderTimer();
});
