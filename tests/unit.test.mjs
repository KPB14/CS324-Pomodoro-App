import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { readFileSync } from "node:fs";
import test from "node:test";
import vm from "node:vm";

const timerScript = readFileSync(new URL("../JS/timer.js", import.meta.url), "utf8");

function fakeTimer() {
    let now = 0;
    const context = vm.createContext({
        Date: class extends Date { static now() { return now; } },
        document: { getElementById: () => ({}), dispatchEvent() {} },
        Event,
        setInterval: () => 1,
        clearInterval() {},
        console: { log() {} },
    });
    vm.runInContext(timerScript, context);
    const run = code => vm.runInContext(code, context);
    return {
        run,
        advance(seconds) {
            now += seconds * 1000;
            run("countdown()");
        },
    };
}

function php(code) {
    const executable = process.env.POMODORO_TEST_PHP ||
        (process.platform === "win32" ? "C:\\xampp\\php\\php.exe" : "php");
    return JSON.parse(execFileSync(executable, ["-r", code], {
        cwd: new URL("..", import.meta.url),
        encoding: "utf8",
    }));
}

test("U1 | Focus records a completion only at zero and starts a short break", () => {
    const timer = fakeTimer();
    timer.run("startTimer()");
    timer.advance(1499);
    assert.equal(timer.run("sessions.length"), 0);
    timer.advance(1);
    assert.equal(timer.run("sessions.length"), 1);
    assert.equal(timer.run("currentMode"), "shortBreak");
    assert.equal(timer.run("timerStatus"), "running");
    assert.equal(timer.run("remainingTime"), 300);
});

test("U2 | The fourth completed focus starts a long break", () => {
    const timer = fakeTimer();
    timer.run("startTimer()");
    for (let focus = 1; focus <= 4; focus++) {
        timer.advance(1500);
        assert.equal(timer.run("currentMode"), focus === 4 ? "longBreak" : "shortBreak");
        assert.equal(timer.run("sessions.length"), focus);
        if (focus < 4) timer.advance(300);
    }
    assert.equal(timer.run("remainingTime"), 900);
});

test("U3 | Stop and Reset restore the duration without counting a completion", () => {
    const timer = fakeTimer();
    for (const control of ["stopTimer", "resetTimer"]) {
        timer.run("startTimer()");
        timer.advance(60);
        timer.run(control + "()");
        assert.equal(timer.run("timerStatus"), "idle");
        assert.equal(timer.run("remainingTime"), 1500);
        assert.equal(timer.run("sessions.length"), 0);
    }
});

test("U4 | Registration password validation enforces the eight-character boundary", () => {
    const [tooShort, allowed] = php("require 'API/password.php'; echo json_encode([passwordProblem('1234567'), passwordProblem('12345678')]);");
    assert.match(tooShort, /at least 8/);
    assert.equal(allowed, null);
});

test("U5 | Timer settings accept whole minutes and allow a blank optional override", () => {
    assert.deepEqual(php("require 'API/timerSettings.php'; " +
        "$result = [timerMinutes('25', false), timerMinutes('', true)]; " +
        "foreach ([0, 1.5, ''] as $bad) { " +
        "try { timerMinutes($bad, false); $result[] = false; } " +
        "catch (InvalidArgumentException) { $result[] = true; } } " +
        "echo json_encode($result);"), [25, null, true, true, true]);
});
