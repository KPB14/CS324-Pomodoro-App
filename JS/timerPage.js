const {task: currentTask, effective, scope} = JSON.parse(document.getElementById("timerConfig").textContent);
updateTimerSettings(effective.focus_duration, effective.short_break_duration, effective.long_break_duration);

const panel = document.querySelector(".timer-area");
const start = panel.querySelector(".start-resume");
const pause = panel.querySelector(".pause");
const labels = {focus: "Focus", shortBreak: "Short break", longBreak: "Long break"};

function saveTabTimer() { // Tab storage prevents the timer from resetting when navigating. Session scope keeps a timer saved from one sign in from carrying over to another
    try {
        sessionStorage.setItem("pomodoro.timer", JSON.stringify({
            scope, currentMode, timerStatus, completedCycles, timerDeadline, pausedRemainingMs,
            durationSeconds: activeFocusSession?.durationSeconds
        }));
    } catch { /* The countdown still works when browser storage is unavailable. */ }
}

function restoreTabTimer() {
    let saved;
    try { saved = JSON.parse(sessionStorage.getItem("pomodoro.timer")); } catch { return; }
    if (saved?.scope !== scope || !Object.hasOwn(labels, saved.currentMode)
        || !["idle", "paused", "running"].includes(saved.timerStatus)
        || !Number.isInteger(saved.completedCycles) || saved.completedCycles < 0 || saved.completedCycles > 3) return;

    currentMode = saved.currentMode;
    completedCycles = saved.completedCycles;
    remainingTime = timerSettings[currentMode] * 60;
    if (saved.timerStatus === "idle") return;

    const paused = saved.timerStatus === "paused";
    const time = paused ? saved.pausedRemainingMs : saved.timerDeadline;
    if (!Number.isSafeInteger(time) || time <= 0) return;
    timerStatus = saved.timerStatus;
    cycleTask = currentTask;
    if (currentMode === "focus") {
        const duration = saved.durationSeconds || remainingTime;
        activeFocusSession = {taskId: currentTask?.id ?? null, taskTitle: currentTask?.title ?? null,
            durationSeconds: duration};
    }
    if (paused) {
        pausedRemainingMs = time;
        remainingTime = Math.ceil(time / 1000);
    } else {
        timerDeadline = time;
        timerInterval = setInterval(countdown, 200);
        countdown();
    }
}

function renderTimer() {
    document.getElementById("timer-mode").textContent = labels[currentMode];
    panel.querySelector(".time-remaining").textContent = formatTime(remainingTime);
    start.textContent = {idle: "Start", running: "Running", paused: "Resume"}[timerStatus];
    start.disabled = timerStatus === "running";
    pause.disabled = timerStatus !== "running";
    panel.querySelector(".reset").disabled = timerStatus === "idle";
    panel.querySelector(".timer-status").textContent = {idle: "Ready", paused: "Paused", running: "Running"}[timerStatus];
}

start.onclick = () => {
    if (timerStatus === "paused") resumeTimer();
    else if (timerStatus === "idle") startTimer(currentTask);
    saveTabTimer();
    renderTimer();
};
pause.onclick = () => { pauseTimer(); saveTabTimer(); renderTimer(); };
panel.querySelector(".reset").onclick = () => { resetTimer(); saveTabTimer(); renderTimer(); };
window.addEventListener("pagehide", saveTabTimer);
window.addEventListener("pageshow", event => { if (event.persisted) location.reload(); });
document.addEventListener("timerchange", renderTimer);
restoreTabTimer();
renderTimer();
