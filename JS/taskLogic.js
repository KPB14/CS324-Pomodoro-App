let tasks = []; //stores all tasks

let nextTaskId = 1; //assigns ID to each task

let selectedTaskId = null; //stores selected task 

function createTask(title, description = "", priority = "Medium", dueDate = null) {
    title = title.trim(); 

    if (title.length === 0 || title.length > 100) {
        throw new Error("Task title must be between 1 and 100 characters.");
    }

    if (!["Low", "Medium", "High"].includes(priority)) {
        throw new Error("Invalid priority. Must be 'Low', 'Medium', or 'High'.");
    }

    const newTask = {
        id: nextTaskId, 
        title: title, 
        description: description,
        priority: priority, 
        dueDate: dueDate,
        status: "todo",
        focus: false,
        completedAt: null
    }; 

    tasks.push(newTask);

    nextTaskId++;

    return newTask;
}

function editTask(id, title, description, priority, dueDate) {
    const task = tasks.find(t => t.id === id);

    if(!task) {
        throw new Error("Task not found.");
    }

    title = title.trim();

    if (title.length === 0 || title.length > 100) {
        throw new Error("Task title must be between 1 and 100 characters.");
    }

    if (!["Low", "Medium", "High"].includes(priority)) {
        throw new Error("Invalid priority. Must be 'Low', 'Medium', or 'High'.");
    }

    task.title = title;
    task.description = description;
    task.priority = priority;
    task.dueDate = dueDate;

    return task;
}

function deleteTask(id) {
    const index = tasks.findIndex(t => t.id === id);

    if (index === -1) {
        throw new Error("Task not found.");
    }

    if(!confirm("Are you sure you want to delete this task?")) {
        return false;
    }

    tasks.splice(index, 1);

    if (selectedTaskId === id) {
        selectedTaskId = null;
    }

    return true;
}

function completeTask(id) {
    const task = tasks.find(t => t.id === id);

    if (!task) {
        throw new Error("Task not found.");
    }

    if (task.status !== "completed") {
        task.status = "completed";
        task.completedAt = new Date().toISOString();
    }
    
    task.focus = false;

    if(selectedTaskId === id) {
        selectedTaskId = null;
    }
    return task;
}

function reopenTask(id) {
    const task = tasks.find(t => t.id === id);

    if (!task) {
        throw new Error("Task not found.");
    }

    task.status = "todo";
    task.completedAt = null;

    return task;
}