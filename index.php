<?php
include 'db.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';

$sql = "SELECT * FROM tasks WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $types .= "ss";
}

if (!empty($statusFilter)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

$totalTasks = $conn->query("SELECT COUNT(*) as total FROM tasks")->fetch_assoc()['total'];
$pendingTasks = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status='Pending'")->fetch_assoc()['total'];
$completedTasks = $conn->query("SELECT COUNT(*) as total FROM tasks WHERE status='Completed'")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Task Manager Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

<div class="cursor-glow" id="cursorGlow"></div>

<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3 fade-up">
        <div>
            <h1 class="fw-bold mb-1 gradient-title">Task Manager</h1>
            <p class="text-muted mb-0">Manage, track, and organize your daily tasks</p>
        </div>
        <a href="add_task.php" class="btn btn-success btn-lg">+ Add New Task</a>
    </div>

    <div class="row g-3 mb-4 fade-up">
        <div class="col-md-4">
            <div class="card shadow-sm border-0 stat-card">
                <div class="card-body">
                    <h6 class="text-muted">Total Tasks</h6>
                    <h2 class="fw-bold glow-number"><?= $totalTasks; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 stat-card">
                <div class="card-body">
                    <h6 class="text-muted">Pending</h6>
                    <h2 class="fw-bold text-warning glow-number"><?= $pendingTasks; ?></h2>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm border-0 stat-card">
                <div class="card-body">
                    <h6 class="text-muted">Completed</h6>
                    <h2 class="fw-bold text-success glow-number"><?= $completedTasks; ?></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4 fade-up">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <input type="text" name="search" class="form-control" placeholder="Search by title or description..." value="<?= htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="Pending" <?= $statusFilter === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="Completed" <?= $statusFilter === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-dark w-100">Apply</button>
                    <a href="index.php" class="btn btn-outline-secondary w-100">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 fade-up">
        <div class="card-body">
            <h4 class="mb-3">Task List</h4>

            <?php if ($result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table align-middle table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Due Date</th>
                                <th>Created</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $row['id']; ?></td>
                                <td class="fw-semibold"><?= htmlspecialchars($row['title']); ?></td>
                                <td><?= htmlspecialchars($row['description']); ?></td>
                                <td>
                                    <?php if ($row['status'] === 'Completed'): ?>
                                        <span class="badge bg-success">Completed</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= !empty($row['due_date']) ? htmlspecialchars($row['due_date']) : '<span class="text-muted">N/A</span>'; ?>
                                </td>
                                <td><?= date("M d, Y", strtotime($row['created_at'])); ?></td>
                                <td class="text-center">
                                    <a href="edit_task.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-danger"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal"
                                        data-id="<?= $row['id']; ?>"
                                        data-title="<?= htmlspecialchars($row['title']); ?>"
                                    >
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <h5 class="mb-2">No tasks found</h5>
                    <p class="text-muted">Try adding a new task or changing your search/filter.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel">Delete Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0">This action cannot be undone.</p>
                <p class="mt-2">Are you sure you want to delete <strong id="taskTitle"></strong>?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmDeleteBtn" class="btn btn-danger">Yes, Delete</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
const glow = document.getElementById('cursorGlow');

document.addEventListener('mousemove', (e) => {
    glow.style.left = e.clientX + 'px';
    glow.style.top = e.clientY + 'px';
});

document.addEventListener('DOMContentLoaded', function () {
    const deleteModal = document.getElementById('deleteModal');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const taskTitle = document.getElementById('taskTitle');

    deleteModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const taskId = button.getAttribute('data-id');
        const title = button.getAttribute('data-title');

        taskTitle.textContent = title;
        confirmDeleteBtn.href = 'delete_task.php?id=' + taskId;
    });
});
</script>

</body>
</html>