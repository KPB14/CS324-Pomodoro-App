let timerSettings = {
    focus: 25,
    shortBreak: 5,
    longBreak: 15,
    sessionsBeforeLongBreak: 4
};

let currentMode = "focus";
let remainingTime = timerSettings.focus * 60; 
let timerInterval = null;
let timerStatus = "idle"; 
let completedCycles = 0;
let sessions = [];

function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const secondsLeft = seconds % 60;
    return String(minutes).padStart(2, "0") + ":" + String(secondsLeft).padStart(2, "0");
}

function countdown() {
    if (remainingTime > 0) {
        remainingTime--;
        console.log(formatTime(remainingTime));
    }

    if (remainingTime === 0) {
    clearInterval(timerInterval);
    timerInterval = null;
    timerStatus = "idle";
    console.log("Session completed!");
    switchMode();
    }
}

function startTimer() {
    if (timerStatus !== "idle") {
        return;
    }

    timerStatus = "running";
    console.log(formatTime(remainingTime));
    timerInterval = setInterval(countdown, 1000);
}

function pauseTimer() {
    if (timerStatus !== "running") {
        return;
    }
    clearInterval(timerInterval);
    timerInterval = null;
    timerStatus = "paused";
    console.log("Timer paused at: " + formatTime(remainingTime));
}

function resumeTimer() {
    if (timerStatus !== "paused") {
        return;
    }
    timerStatus = "running";
    console.log("Resuming timer at: " + formatTime(remainingTime));
    timerInterval = setInterval(countdown, 1000);
}

function stopTimer() {
    const stoppedTime = formatTime(remainingTime);
    clearInterval(timerInterval);
    timerInterval = null;
    timerStatus = "idle";
    remainingTime = timerSettings[currentMode] * 60;
    console.log("Timer stopped at " + stoppedTime);
    console.log("Timer reset to: " + formatTime(remainingTime));
}

function resetTimer() {
    stopTimer();
    console.log("Timer reset!");
}

function switchMode() {
    if (currentMode === "focus") {
        completedCycles++;
        if (completedCycles >= timerSettings.sessionsBeforeLongBreak) {
            currentMode = "longBreak";
            completedCycles = 0;
        } else {
            currentMode = "shortBreak";
        }
    } else {
        currentMode = "focus";
    }
    remainingTime = timerSettings[currentMode] * 60;
    console.log("Next Mode: " + currentMode);
    console.log("Timer reset to: " + formatTime(remainingTime));
}
function updateTimerSettings(focus, shortBreak, longBreak) {
    if (timerStatus !== "idle") {
        throw new Error("stop the timer before changing settings.");
    }
    if (!Number.isInteger(focus) || focus <= 0 || !Number.isInteger(shortBreak) || shortBreak <= 0 || !Number.isInteger(longBreak) || longBreak <= 0) {
        throw new Error("Timer duration must be a positive whole numbers.");
    }
    timerSettings.focus = focus;
    timerSettings.shortBreak = shortBreak;
    timerSettings.longBreak = longBreak;

    remainingTime = timerSettings[currentMode] * 60;
    console.log("Timer settings updated!");
    console.log("Timer set to: " + formatTime(remainingTime));

    return timerSettings;
}