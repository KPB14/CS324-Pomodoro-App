//loads previously saved data from LocalStorage
const savedTaskData = JSON.parse(localStorage.getItem("tasks")) || {}; //stores all tasks

let tasks = savedTaskData.tasks || []; //stores all tasks

let nextTaskId = savedTaskData.nextTaskId || 1; //assigns ID to each task

let selectedTaskId = savedTaskData.selectedTaskId ?? null; //stores selected task 

//saves tasks and focus selection to localStorage
function saveTaskData() {
    const taskData = {
        tasks: tasks,
        nextTaskId: nextTaskId,
        selectedTaskId: selectedTaskId
    };
    localStorage.setItem("tasks", JSON.stringify(taskData));
}

//creates a new task based on user input 
function createTask(title, description = "", priority = "Medium", dueDate = null) {
    title = title.trim(); 

    if (title.length === 0 || title.length > 100) {
        throw new Error("Task title must be between 1 and 100 characters.");
    }

    if (!["Low", "Medium", "High"].includes(priority)) {
        throw new Error("Invalid priority. Must be 'Low', 'Medium', or 'High'.");
    }
    dueDate = validateDueDate(dueDate);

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

    saveTaskData();

    return newTask;
}

//find an existing task by ID and updates the information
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
    dueDate = validateDueDate(dueDate);

    task.title = title;
    task.description = description;
    task.priority = priority;
    task.dueDate = dueDate;

    saveTaskData();

    return task;
}

//deletes a task after getting confirmation from the user 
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

    saveTaskData();

    return true;
}

//marks a task as completed and the date it was completed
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

    saveTaskData();
    return task;
}

//reopens a previously completed task and removed the completed date 
function reopenTask(id) {
    const task = tasks.find(t => t.id === id);

    if (!task) {
        throw new Error("Task not found.");
    }

    task.status = "todo";
    task.completedAt = null;

    saveTaskData();

    return task;
}

//sorts incomplete tasks by priority from highest to lowest
function sortByPriority() {
    const priorityOrder = { "High": 1, "Medium": 2, "Low": 3 };

    return tasks
        .filter(task => task.status !== "completed")
        .sort((a, b) => priorityOrder[a.priority] - priorityOrder[b.priority]);
}

//sorts by the date its due, undated tasks come last
function sortByDueDate() {
    return tasks
        .filter(task => task.status !== "completed")
        .sort((a, b) => {
          const dateA = a.dueDate || "9999-12-31";
          const dateB = b.dueDate || "9999-12-31";
          return dateA.localeCompare(dateB);
        }); 
    }

    //selects a task to focus on and deselects the other ones
function selectTask(id) {
    const task = tasks.find(t => t.id === id);

    if (!task) {
        throw new Error("Task not found.");
    }

    if (task.status === "completed") {
        throw new Error("Cannot select a completed task.");
    }

    tasks.forEach(t => {
        t.focus = false;
    });

    task.focus = true;
    selectedTaskId = id;

    saveTaskData();
    return task;
}
//clears the current focus task
function deselectTask() {
    tasks.forEach(t => {
        t.focus = false;
    });

    selectedTaskId = null;
}

//returns the selected task or null if no task is selected
function getSelectedTask() {
    return tasks.find(t => t.id === selectedTaskId) || null;
}

//checks that the dute date is valid and uses yyyy-mm-dd
function validateDueDate(dueDate) {
    if (dueDate === null || dueDate === "") {
        return null;
    }

    if(!/^\d{4}-\d{2}-\d{2}$/.test(dueDate)) {
        throw new Error("Due date must be in YYYY-MM-DD format.");
    }

    const date = new Date(dueDate);

    if (isNaN(date.getTime()) || date.toISOString().slice(0, 10) !== dueDate) {
        throw new Error("Invalid due date."); 
    }

    saveTaskData();
    return dueDate;
}