<?php
require_once "includes/config.php";
require_once "includes/auth.php";

$user_id = $_SESSION['user_id'];
$error = "";

// ---- Add new task ----
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_task'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $due_date = $_POST['due_date'];
    $due_time = $_POST['due_time'];
    $priority = $_POST['priority'];

    if ($title === "" || $due_date === "" || $due_time === "") {
        $error = "Title, due date and due time are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, description, due_date, due_time, priority) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $user_id, $title, $description, $due_date, $due_time, $priority);
        $stmt->execute();
        $stmt->close();
        header("Location: index.php");
        exit();
    }
}

// ---- Update status ----
if (isset($_GET['update_status'])) {
    $task_id = intval($_GET['update_status']);
    $new_status = $_GET['status'];
    $allowed = ['Pending', 'In Progress', 'Completed'];
    if (in_array($new_status, $allowed)) {
        $stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE task_id = ? AND user_id = ?");
        $stmt->bind_param("sii", $new_status, $task_id, $user_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: index.php");
    exit();
}

// ---- Delete task ----
if (isset($_GET['delete'])) {
    $task_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM tasks WHERE task_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $task_id, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php");
    exit();
}

// ---- Filter ----
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
$sql = "SELECT * FROM tasks WHERE user_id = ?";
if ($filter !== 'All') {
    $sql .= " AND status = ?";
}
$sql .= " ORDER BY due_date ASC, due_time ASC";

$stmt = $conn->prepare($sql);
if ($filter !== 'All') {
    $stmt->bind_param("is", $user_id, $filter);
} else {
    $stmt->bind_param("i", $user_id);
}
$stmt->execute();
$tasks = $stmt->get_result();

// ---- Stats ----
$stats = $conn->prepare("SELECT status, COUNT(*) as cnt FROM tasks WHERE user_id = ? GROUP BY status");
$stats->bind_param("i", $user_id);
$stats->execute();
$statsResult = $stats->get_result();
$counts = ['Pending' => 0, 'In Progress' => 0, 'Completed' => 0];
while ($row = $statsResult->fetch_assoc()) {
    $counts[$row['status']] = $row['cnt'];
}
$total = array_sum($counts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Task Scheduler - Dashboard</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="topbar">
    <h1>🗓️ Task Scheduler</h1>
    <div class="user-info">
        <span>Hi, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="container">

    <div class="stats">
        <div class="stat-card total"><h3><?= $total ?></h3><p>Total Tasks</p></div>
        <div class="stat-card pending"><h3><?= $counts['Pending'] ?></h3><p>Pending</p></div>
        <div class="stat-card progress"><h3><?= $counts['In Progress'] ?></h3><p>In Progress</p></div>
        <div class="stat-card completed"><h3><?= $counts['Completed'] ?></h3><p>Completed</p></div>
    </div>

    <div class="grid">
        <div class="add-task-panel">
            <h2>Add New Task</h2>
            <?php if ($error): ?><p class="msg error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
            <form method="POST">
                <label>Title</label>
                <input type="text" name="title" required>

                <label>Description</label>
                <textarea name="description" rows="3"></textarea>

                <label>Due Date</label>
                <input type="date" name="due_date" required>

                <label>Due Time</label>
                <input type="time" name="due_time" required>

                <label>Priority</label>
                <select name="priority">
                    <option value="Low">Low</option>
                    <option value="Medium" selected>Medium</option>
                    <option value="High">High</option>
                </select>

                <button type="submit" name="add_task">Add Task</button>
            </form>
        </div>

        <div class="task-list-panel">
            <div class="filter-bar">
                <a href="?filter=All" class="<?= $filter === 'All' ? 'active' : '' ?>">All</a>
                <a href="?filter=Pending" class="<?= $filter === 'Pending' ? 'active' : '' ?>">Pending</a>
                <a href="?filter=In Progress" class="<?= $filter === 'In Progress' ? 'active' : '' ?>">In Progress</a>
                <a href="?filter=Completed" class="<?= $filter === 'Completed' ? 'active' : '' ?>">Completed</a>
            </div>

            <?php if ($tasks->num_rows === 0): ?>
                <p class="empty-msg">No tasks found. Add one on the left to get started!</p>
            <?php else: ?>
                <?php while ($task = $tasks->fetch_assoc()):
                    $isOverdue = (strtotime($task['due_date'] . ' ' . $task['due_time']) < time()) && $task['status'] !== 'Completed';
                ?>
                <div class="task-card priority-<?= strtolower($task['priority']) ?> <?= $isOverdue ? 'overdue' : '' ?>">
                    <div class="task-header">
                        <h3><?= htmlspecialchars($task['title']) ?></h3>
                        <span class="priority-tag"><?= htmlspecialchars($task['priority']) ?></span>
                    </div>
                    <?php if ($task['description']): ?>
                        <p class="task-desc"><?= htmlspecialchars($task['description']) ?></p>
                    <?php endif; ?>
                    <p class="task-due">
                        📅 <?= htmlspecialchars(date("d M Y", strtotime($task['due_date']))) ?>
                        &nbsp; ⏰ <?= htmlspecialchars(date("h:i A", strtotime($task['due_time']))) ?>
                        <?php if ($isOverdue): ?><span class="overdue-tag">Overdue</span><?php endif; ?>
                    </p>
                    <div class="task-footer">
                        <select onchange="location.href='?update_status=<?= $task['task_id'] ?>&status='+this.value">
                            <option value="Pending" <?= $task['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="In Progress" <?= $task['status'] === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                            <option value="Completed" <?= $task['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        </select>
                        <a href="?delete=<?= $task['task_id'] ?>" class="btn-delete" onclick="return confirm('Delete this task?')">Delete</a>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>