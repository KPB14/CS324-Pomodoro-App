const focusPanel = document.getElementById("focus-timer");
const breakPanel = document.getElementById("break-heading").closest("section");
const {task: currentTask, effective} = JSON.parse(document.getElementById("timerConfig").textContent);
updateTimerSettings(effective.focus_duration, effective.short_break_duration, effective.long_break_duration);

function renderTimer() {
    const breakMode = currentMode === "longBreak" ? "longBreak" : "shortBreak";
    document.getElementById("break-heading").textContent = breakMode === "longBreak" ? "Long break" : "Short break";
    for (const [panel, mode] of [[focusPanel, "focus"], [breakPanel, breakMode]]) {
        const active = mode === currentMode;
        const start = panel.querySelector(".start-pause");
        panel.querySelector(".time-remaining").textContent = formatTime(active ? remainingTime : timerSettings[mode] * 60);
        start.disabled = !active;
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
