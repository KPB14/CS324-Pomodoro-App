let tasks = [];
const todo = document.getElementById("todo");
const inprogress = document.getElementById("inprogress");
const completed = document.getElementById("completed");
const message = document.getElementById("taskMessage");

function renderTasks() {
    todo.innerHTML = "";
    inprogress.innerHTML = "";
    completed.innerHTML = "";

    let sortType = document.getElementById("sort").value;
    let sortedTasks = [...tasks];

    if (sortType === "priority") {
        const order = { High: 1, Medium: 2, Low: 3 };

        sortedTasks.sort((a, b) =>
            order[a.priority] - order[b.priority]
        );
    }

    if (sortType === "dueDate") {
        sortedTasks.sort((a, b) => {
            if (!a.dueDate) return 1;
            if (!b.dueDate) return -1;

            return a.dueDate.localeCompare(b.dueDate);
        });
    }

    sortedTasks.forEach(task => {
        const card = document.createElement("div");
        card.className = "task";

        const focusCheckbox = document.createElement("input");
        focusCheckbox.type = "checkbox";
        focusCheckbox.className = "focus-checkbox";
        focusCheckbox.checked = task.focus;
        focusCheckbox.disabled = task.status === "completed";

        focusCheckbox.addEventListener("change", () => {
            changeTask({action: focusCheckbox.checked ? "select" : "deselect", id: task.id});
        });

        const focusLabel = document.createElement("label");
        focusLabel.className = "focus-label";
        focusLabel.appendChild(focusCheckbox);
        focusLabel.append(" Select for focus");

        const title = document.createElement("h3");
        title.textContent = task.title;

        const priority = document.createElement("p");
        priority.className = "priority " + task.priority.toLowerCase();
        priority.textContent = "Priority: " + task.priority;

        const dueDate = document.createElement("p");
        dueDate.textContent = "Due: " + (task.dueDate || "No date");

        const buttons = document.createElement("div");
        buttons.className = "task-buttons";

        const editButton = document.createElement("button");
        editButton.textContent = "Edit";
        editButton.addEventListener("click", () => {
            window.location.href = "addtask.php?id=" + encodeURIComponent(task.id);
        });

        const moveButton = document.createElement("button");

        if (task.status === "completed") {
            moveButton.textContent = "Reopen";
        } else {
            moveButton.textContent = "Next Status";
        }

        moveButton.addEventListener("click", () => {
            const next = {todo: "inprogress", inprogress: "completed", completed: "todo"};
            changeTask({action: "status", id: task.id, status: next[task.status]});
        });

        const deleteButton = document.createElement("button");
        deleteButton.textContent = "Delete";
        deleteButton.className = "delete-btn";

        deleteButton.addEventListener("click", () => {
            if (confirm("Delete this task?")) changeTask({action: "delete", id: task.id});
        });

        buttons.append(editButton, moveButton, deleteButton);

        const description = document.createElement("p");
        description.textContent = task.description;
        card.append(
            focusLabel,
            title,
            description,
            priority,
            dueDate,
            buttons
        );

        if (task.status === "todo") {
            todo.appendChild(card);
        } else if (task.status === "inprogress") {
            inprogress.appendChild(card);
        } else {
            completed.appendChild(card);
        }
    });
}

async function refreshBoard() {
    tasks = await taskRequest();
    renderTasks();
}

async function changeTask(change) {
    const board = document.querySelector(".board");
    board.inert = true;
    message.textContent = "";
    try {
        if (change) await taskRequest(change);
        await refreshBoard();
    } catch (error) {
        renderTasks();
        message.textContent = error.message;
    } finally {
        board.inert = false;
        document.getElementById("retry").hidden = !message.textContent;
    }
}

document.getElementById("retry").onclick = () => changeTask();
document.getElementById("sort").addEventListener("change", renderTasks);
changeTask();
