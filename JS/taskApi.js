async function taskRequest(change) {
    const options = {cache: "no-store"};
    if (change) {
        options.method = "POST";
        options.headers = {"Content-Type": "application/json", "X-Task-Request": "1"};
        options.body = JSON.stringify(change);
    }
    const response = await fetch("../API/tasks.php", options);
    if (!response.ok) {
        const details = await response.json().catch(() => ({}));
        throw new Error(details.error || "Could not reach task storage. Please try again.");
    }
    return response.status === 204 ? null : response.json();
}
