//loads timer settings or uses default duration
// Keep the standalone logic demo's storage separate from the signed-in page.
const demoStorage = document.getElementById("timerConfig") ? null : localStorage;
let timerSettings = JSON.parse(demoStorage?.getItem("timerSettings") ?? "null") || {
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
let sessions = JSON.parse(demoStorage?.getItem("sessions") ?? "null") || [];
let activeFocusSession = null;
let cycleTask = null;
let timerDeadline = null; 
let pausedRemainingMs = null;

//converts remaining time from sections into mm:ss 
function formatTime(seconds) {
    const minutes = Math.floor(seconds / 60);
    const secondsLeft = seconds % 60;
    return String(minutes).padStart(2, "0") + ":" + String(secondsLeft).padStart(2, "0");
}

//updates the remaining time and when the session is complete
function countdown() {
    if (timerStatus !== "running") {
        return;
    }
    const previousTime = remainingTime; 
    remainingTime = Math.max(0, Math.ceil((timerDeadline - Date.now()) / 1000));

    if (remainingTime !== previousTime) {
        console.log(formatTime(remainingTime));
    }
    const finished = remainingTime === 0;
    // Advance from each scheduled boundary, even after a suspended tab or navigation.
    while (remainingTime === 0) {
        const boundary = timerDeadline;
        clearInterval(timerInterval);
        timerInterval = null;
        timerDeadline = null;
        timerStatus = "idle";
        console.log("session completed!");
        recordSession();
        switchMode();
        startTimer(cycleTask, boundary);
        remainingTime = Math.max(0, Math.ceil((timerDeadline - Date.now()) / 1000));
    }
    if (remainingTime !== previousTime || finished) {
        document.dispatchEvent(new Event("timerchange"));
    }
}

//starts the timer and the current session if focused
function startTimer(task = typeof getSelectedTask === "function" ? getSelectedTask() : null, startedAt = Date.now()) {
    if (timerStatus !== "idle") {
        return;
    }

    cycleTask = task;
    if (currentMode === "focus") {
        activeFocusSession = {
            taskId: task?.id ?? null,
            taskTitle: task?.title ?? null,
            durationSeconds: remainingTime,
            startedAt: new Date(startedAt).toISOString(),
        };
    }

    timerStatus = "running";
    timerDeadline = startedAt + remainingTime * 1000;
    console.log(formatTime(remainingTime));
    timerInterval = setInterval(countdown, 200);
}

//pauses the timer and saves the remaining time
function pauseTimer() {
    if (timerStatus !== "running") {
        return;
    }

    countdown();
    if(timerStatus !== "running") {
        return;
    }
    pausedRemainingMs = Math.max(0, timerDeadline - Date.now());
    clearInterval(timerInterval);
    timerInterval = null;
    timerDeadline = null;
    timerStatus = "paused";
    console.log("Timer paused at: " + formatTime(remainingTime));
}

//resumes the timer from where it was paused 
function resumeTimer() {
    if (timerStatus !== "paused") {
        return;
    }

    timerDeadline = Date.now() + pausedRemainingMs;
    pausedRemainingMs = null;
    timerStatus = "running";
    console.log("Resuming timer at: " + formatTime(remainingTime));
    timerInterval = setInterval(countdown, 200);
}

//stops the session and resets the timer to the modes default time 
function stopTimer() {
    const stoppedTime = formatTime(remainingTime);
    clearInterval(timerInterval);
    timerInterval = null;
    timerDeadline = null;
    pausedRemainingMs = null;
    timerStatus = "idle";
    activeFocusSession = null;
    remainingTime = timerSettings[currentMode] * 60;
    console.log("Timer stopped at " + stoppedTime);
    console.log("Timer reset to: " + formatTime(remainingTime));
}

//resets the timer and does not record the session as complete
function resetTimer() {
    stopTimer();
    console.log("Timer reset!");
}

//switches between focus, short break, long break modes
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

//validates and updates the cucstomized timer 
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

    saveTimerSettings();

    remainingTime = timerSettings[currentMode] * 60;
    console.log("Timer settings updated!");
    console.log("Timer set to: " + formatTime(remainingTime));

    return timerSettings;
}

//records the completed focus session for productivity tracking 
function recordSession() {
    if (currentMode !== "focus" || activeFocusSession === null || remainingTime !== 0) {
        return;
    }

    const completedSession = {
        ...activeFocusSession,
        completedAt: new Date().toISOString(),
    };
    sessions.push(completedSession);
    saveSessions();
    activeFocusSession = null;
    console.log("Focus session recorded!");
}

//saves the users timer settings to local storage
function saveTimerSettings() {
    demoStorage?.setItem("timerSettings", JSON.stringify(timerSettings));
}

//saves a completed session to local storage
function saveSessions() {
    demoStorage?.setItem("sessions", JSON.stringify(sessions));
}
