<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'save_department') {
            $dept_id = $_POST['id'] ?? '';
            $name = $_POST['name'];
            $description = $_POST['description'];
            $status = $_POST['status'] ?? 'active';

            if (!empty($dept_id)) {
                // Update
                $stmt = $db->prepare("UPDATE departments SET name = :name, description = :description, status = :status WHERE id = :id");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':id', $dept_id);

                if ($stmt->execute()) {
                    $message = "Department updated successfully!";
                } else {
                    $error = "Error updating department.";
                }
            } else {
                // Create
                $stmt = $db->prepare("INSERT INTO departments (name, description, status) VALUES (:name, :description, :status)");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':status', $status);

                if ($stmt->execute()) {
                    $message = "Department created successfully!";
                } else {
                    $error = "Error creating department. Name may already exist.";
                }
            }
        } elseif ($action === 'toggle_status') {
            $id = $_POST['id'];
            $new_status = $_POST['current_status'] === 'active' ? 'inactive' : 'active';
            $stmt = $db->prepare("UPDATE departments SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $message = "Department status updated to $new_status.";
            }
        } elseif ($action === 'delete_department') {
            $id = $_POST['id'];
            // Check if department has associated users or courses
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE department_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $user_count = $stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COUNT(*) FROM courses WHERE department_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $course_count = $stmt->fetchColumn();

            if ($user_count > 0 || $course_count > 0) {
                $error = "Cannot delete department. It has $user_count users and $course_count courses assigned.";
            } else {
                $stmt = $db->prepare("DELETE FROM departments WHERE id = :id");
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    $message = "Department deleted successfully.";
                }
            }
        }
    }
}

// Fetch Departments with counts
$query = "
    SELECT d.*, 
           (SELECT COUNT(*) FROM users WHERE department_id = d.id AND role = 'teacher') as teacher_count,
           (SELECT COUNT(*) FROM users WHERE department_id = d.id AND role = 'student') as student_count,
           (SELECT COUNT(*) FROM courses WHERE department_id = d.id) as course_count
    FROM departments d
    ORDER BY d.name
";
$stmt = $db->query($query);
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <title>Admin - Department Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Department Management</h1>
                <p>Manage organizational departments and their assignments.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Actions Bar -->
            <div class="actions-bar">
                <div class="search-box">
                    <input type="text" id="dept-search" placeholder="Search departments...">
                </div>
                <button id="add-dept-btn" class="primary-btn">+ Add New Department</button>
            </div>

            <!-- Departments Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Department Name</th>
                            <th>Description</th>
                            <th>Teachers</th>
                            <th>Students</th>
                            <th>Courses</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($departments)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">No departments found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($departments as $dept): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($dept['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($dept['description'] ?? '-'); ?></td>
                                    <td><span class="status-badge active"><?php echo $dept['teacher_count']; ?></span></td>
                                    <td><?php echo $dept['student_count']; ?></td>
                                    <td><?php echo $dept['course_count']; ?></td>
                                    <td><span class="status-badge <?php echo $dept['status']; ?>"><?php echo ucfirst($dept['status']); ?></span></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $dept['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($dept['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($dept['description'] ?? ''); ?>"
                                            data-status="<?php echo $dept['status']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Change status?')">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $dept['id']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $dept['status']; ?>">
                                            <button type="submit" class="action-btn <?php echo $dept['status'] == 'active' ? 'warning' : 'success'; ?>">
                                                <?php echo $dept['status'] == 'active' ? 'Disable' : 'Enable'; ?>
                                            </button>
                                        </form>
                                        <button class="action-btn danger delete-btn"
                                            data-id="<?php echo $dept['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($dept['name']); ?>"
                                            data-count="<?php echo $dept['teacher_count'] + $dept['student_count'] + $dept['course_count']; ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <!-- Add/Edit Department Modal -->
    <div id="dept-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New Department</h2>
            <form id="dept-form" method="POST">
                <input type="hidden" name="action" value="save_department">
                <input type="hidden" name="id" id="form-dept-id">

                <div class="form-group">
                    <label>Department Name</label>
                    <input type="text" name="name" id="form-dept-name" required placeholder="e.g., Computer Science">
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="form-dept-description" rows="3" placeholder="Brief description of the department"></textarea>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="form-dept-status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Department</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 400px; max-width: 90%;">
            <h2 style="color: #dc3545;">Confirm Delete</h2>
            <p id="delete-message"></p>
            <form id="delete-form" method="POST">
                <input type="hidden" name="action" value="delete_department">
                <input type="hidden" name="id" id="delete-dept-id">
                <div class="form-actions" style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="button" class="action-btn" onclick="document.getElementById('delete-modal').style.display='none'">Cancel</button>
                    <button type="submit" class="action-btn danger" style="background: #dc3545; color: white;">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('dept-modal');
            const deleteModal = document.getElementById('delete-modal');
            const addBtn = document.getElementById('add-dept-btn');
            const closeBtn = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New Department';
                document.getElementById('form-dept-id').value = '';
                document.getElementById('dept-form').reset();
                modal.style.display = 'flex';
            });

            closeBtn.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
                if (e.target === deleteModal) deleteModal.style.display = 'none';
            });

            // Edit buttons
            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Department';
                    document.getElementById('form-dept-id').value = btn.dataset.id;
                    document.getElementById('form-dept-name').value = btn.dataset.name;
                    document.getElementById('form-dept-description').value = btn.dataset.description;
                    document.getElementById('form-dept-status').value = btn.dataset.status;
                    modal.style.display = 'flex';
                });
            });

            // Delete buttons
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('delete-dept-id').value = btn.dataset.id;
                    const count = parseInt(btn.dataset.count);
                    if (count > 0) {
                        document.getElementById('delete-message').innerHTML = 
                            `<strong>${btn.dataset.name}</strong> has users or courses assigned. Are you sure you want to delete?`;
                    } else {
                        document.getElementById('delete-message').innerHTML = 
                            `Are you sure you want to delete <strong>${btn.dataset.name}</strong>?`;
                    }
                    deleteModal.style.display = 'flex';
                });
            });

            // Search filtering
            const searchInput = document.getElementById('dept-search');
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                document.querySelectorAll('.data-table tbody tr').forEach(tr => {
                    const text = tr.textContent.toLowerCase();
                    tr.style.display = text.includes(query) ? '' : 'none';
                });
            });
        });
    </script>
</body>

</html>
