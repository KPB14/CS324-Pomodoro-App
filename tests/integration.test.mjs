import assert from "node:assert/strict";
import { randomUUID } from "node:crypto";
import test from "node:test";

const site = new URL(process.env.POMODORO_TEST_URL || "http://127.0.0.1:8080");
assert.ok(["127.0.0.1", "localhost", "[::1]"].includes(site.hostname),
    "Integration tests create disposable records. Use a loopback URL with a test database.");

class Client {
    cookies = new Map();

    async request(path, expectedStatus, { form, json } = {}) {
        const headers = { Origin: site.origin };
        if (this.cookies.size) {
            headers.Cookie = [...this.cookies].map(([name, value]) => name + "=" + value).join("; ");
        }
        if (json) {
            headers["Content-Type"] = "application/json";
            headers["X-Task-Request"] = "1";
        }
        const response = await fetch(new URL(path, site), {
            method: form || json ? "POST" : "GET",
            headers,
            body: form ? new URLSearchParams(form) : json ? JSON.stringify(json) : undefined,
            redirect: "manual",
            signal: AbortSignal.timeout(8000),
        });
        assert.equal(response.status, expectedStatus, path);
        for (const cookie of response.headers.getSetCookie()) {
            const [name, ...value] = cookie.split(";")[0].split("=");
            this.cookies.set(name, value.join("="));
        }
        return response;
    }

    task(data, expected = 204) {
        return this.request("/API/tasks.php", expected, { json: data });
    }
}

async function register() {
    const form = { email: "qa-" + randomUUID() + "@example.invalid",
        password: randomUUID(), first_name: "Test", last_name: "Account" };
    await new Client().request("/API/register.php", 303, { form });
    return form;
}

async function login(form) {
    const client = new Client();
    await client.request("/API/login.php", 303, { form });
    return client;
}

async function logout(client) {
    const page = await (await client.request("/API/logout.php", 200)).text();
    const token = page.match(/name="token" value="([a-f0-9]+)"/)?.[1];
    assert.ok(token, "Logout confirmation must contain a CSRF token");
    await client.request("/API/logout.php", 303, { form: { token } });
}

async function createTask(client) {
    const response = await client.task({ action: "create", title: "Temporary QA task" }, 201);
    const { id } = await response.json();
    assert.ok(Number.isInteger(id));
    return id;
}

async function dashboardCount(client, count) {
    const html = await (await client.request("/Pages/dashboard.php", 200)).text();
    assert.equal(html.match(/id="completed-tasks">(\d+)</)?.[1], String(count));
}

test("I1 | Registration, session restoration, task isolation and logout", async () => {
    const credentials = await register();
    const anonymous = new Client();
    await anonymous.request("/API/register.php", 409, { form: credentials });
    await anonymous.request("/API/login.php", 401, { form: { ...credentials, password: "incorrect" } });
    await anonymous.request("/Pages/tasks.php", 303);
    const owner = await login(credentials);
    const other = await login(await register());
    const id = await createTask(owner);
    try {
        const remember = owner.cookies.get("pomodoro_remember");
        assert.ok(remember);
        const restored = new Client();
        restored.cookies.set("pomodoro_remember", remember);
        const page = await restored.request("/Pages/tasks.php", 200);
        assert.ok(page.headers.getSetCookie().some(cookie => cookie.startsWith("PHPSESSID=")));
        assert.ok((await (await restored.request("/API/tasks.php", 200)).json()).some(task => +task.id === id));
        assert.deepEqual(await (await other.request("/API/tasks.php", 200)).json(), []);
        await other.task({ action: "edit", id, title: "Disallowed change" }, 404);
    } finally {
        await owner.task({ action: "delete", id });
    }
    const oldCookies = new Map(owner.cookies);
    await logout(owner);
    owner.cookies = oldCookies;
    await owner.request("/Pages/tasks.php", 303);
    await owner.request("/API/tasks.php", 401);
    await logout(other);
});

test("I2 | Task edits persist and reopening removes the dashboard completion", async () => {
    const credentials = await register();
    let client = await login(credentials);
    const id = await createTask(client);
    try {
        await client.task({ action: "edit", id, title: "Edited QA task", priority: "High" });
        await logout(client);
        client = await login(credentials);
        const task = (await (await client.request("/API/tasks.php", 200)).json()).find(task => +task.id === id);
        assert.equal(task?.title, "Edited QA task");
        assert.equal(task.priority, "High");

        for (const [status, expected] of [[null, 0], ["completed", 1], ["completed", 1], ["todo", 0], ["completed", 1]]) {
            if (status) await client.task({ action: "status", id, status });
            await dashboardCount(client, expected);
        }
    } finally {
        await client.task({ action: "delete", id });
        await logout(client);
    }
});
