const form = document.getElementById("taskForm");
const message = document.getElementById("taskMessage");
const submit = form.querySelector("button");
const id = new URLSearchParams(location.search).get("id");

async function loadEdit() {
    submit.disabled = true;
    document.querySelector("h1").textContent = "Edit Task";
    submit.textContent = "Save Changes";
    try {
        const tasks = await taskRequest();
        const task = tasks.find(item => String(item.id) === id);
        if (!task) throw new Error("Task no longer available.");
        for (const field of ["title", "description", "priority", "dueDate", "focus_duration", "short_break_duration", "long_break_duration"]) {
            form.elements[field].value = task[field] ?? "";
        }
        submit.disabled = false;
    } catch (error) {
        message.textContent = error.message + " Reload to try again.";
    }
}

form.addEventListener("submit", async event => {
    event.preventDefault();
    submit.disabled = true;
    message.textContent = "";
    try {
        const fields = Object.fromEntries(new FormData(form));
        await taskRequest({...fields, action: id ? "edit" : "create", id});
        location.href = "tasks.php";
    } catch (error) {
        message.textContent = error.message;
        submit.disabled = false;
    }
});

if (id !== null) loadEdit();
else submit.disabled = false;
