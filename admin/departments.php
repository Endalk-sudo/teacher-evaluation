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

        if ($action === 'save_dept') {
            $id = $_POST['id'] ?? '';
            $name = $_POST['name'];
            $description = $_POST['description'];
            $head_id = !empty($_POST['head_id']) ? $_POST['head_id'] : null;

            if (!empty($id)) {
                // Update
                $query = "UPDATE departments SET name = :name, description = :description, head_id = :head_id WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':head_id', $head_id);
                $stmt->bindParam(':id', $id);

                if ($stmt->execute()) {
                    $message = "Department updated successfully!";
                } else {
                    $error = "Error updating department.";
                }
            } else {
                // Create
                $query = "INSERT INTO departments (name, description, head_id) VALUES (:name, :description, :head_id)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':head_id', $head_id);

                if ($stmt->execute()) {
                    $message = "Department created successfully!";
                } else {
                    $error = "Error creating department.";
                }
            }
        } elseif ($action === 'delete_dept') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM departments WHERE id = :id");
            $stmt->bindParam(':id', $id);
            try {
                if ($stmt->execute()) {
                    $message = "Department deleted successfully!";
                } else {
                    $error = "Error deleting department.";
                }
            } catch (PDOException $e) {
                $error = "Cannot delete department. It may have users or courses assigned to it.";
            }
        }
    }
}

// Fetch Teachers for Head selection
$teachers_stmt = $db->query("SELECT id, full_name, user_id FROM users WHERE role = 'teacher' ORDER BY full_name");
$teachers = $teachers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Departments
$query = "SELECT d.*, u.full_name as head_name 
          FROM departments d 
          LEFT JOIN users u ON d.head_id = u.id 
          ORDER BY d.name";
$depts_stmt = $db->query($query);
$departments = $depts_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css"> <!-- Reusing users.css for similar layout -->
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Admin - Department Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Department Management</h1>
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

            <div class="actions-bar">
                <div class="search-box">
                    <input type="text" id="dept-search" placeholder="Search departments...">
                </div>
                <button id="add-dept-btn" class="primary-btn">+ Add New Department</button>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Department Name</th>
                            <th>Description</th>
                            <th>Department Head</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($departments)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center;">No departments found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($departments as $dept): ?>
                                <tr>
                                    <td><?php echo $dept['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($dept['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($dept['description'] ?? ''); ?></td>
                                    <td><?php echo htmlspecialchars($dept['head_name'] ?? 'Not Assigned'); ?></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $dept['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($dept['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($dept['description'] ?? ''); ?>"
                                            data-head-id="<?php echo $dept['head_id']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this department?');">
                                            <input type="hidden" name="action" value="delete_dept">
                                            <input type="hidden" name="id" value="<?php echo $dept['id']; ?>">
                                            <button type="submit" class="action-btn danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <!-- Add/Edit Modal -->
    <div id="dept-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New Department</h2>
            <form id="dept-form" method="POST">
                <input type="hidden" name="action" value="save_dept">
                <input type="hidden" name="id" id="form-dept-id">
                <div class="form-group">
                    <label>Department Name</label>
                    <input type="text" name="name" id="form-name" required placeholder="e.g. Computer Science">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="form-description" rows="3" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
                </div>
                <div class="form-group">
                    <label>Department Head (Teacher)</label>
                    <select name="head_id" id="form-head-id">
                        <option value="">Select Head</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['full_name'] . ' (' . $t['user_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Department</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="../includes/form-validator.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize form validation
            new FormValidator('#dept-form', {
                name: [{
                    type: 'required',
                    message: 'Department name is required'
                }]
            });

            const modal = document.getElementById('dept-modal');
            const addBtn = document.getElementById('add-dept-btn');
            const closeModal = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New Department';
                document.getElementById('form-dept-id').value = '';
                document.getElementById('dept-form').reset();
                modal.style.display = 'flex';
            });

            closeModal.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });

            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Department';
                    document.getElementById('form-dept-id').value = btn.dataset.id;
                    document.getElementById('form-name').value = btn.dataset.name;
                    document.getElementById('form-description').value = btn.dataset.description;
                    document.getElementById('form-head-id').value = btn.dataset.headId || '';
                    modal.style.display = 'flex';
                });
            });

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