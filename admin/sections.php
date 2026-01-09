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

        if ($action === 'save_section') {
            $id = $_POST['id'] ?? '';
            $name = $_POST['name'];
            $description = $_POST['description'];
            $year_level = $_POST['year_level'];
            $department_id = $_POST['department_id'];

            if (!empty($id)) {
                $query = "UPDATE sections SET name = :name, description = :description, year_level = :year_level, department_id = :department_id WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':year_level', $year_level);
                $stmt->bindParam(':department_id', $department_id);
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) $message = "Section updated successfully!";
                else $error = "Error updating section.";
            } else {
                $query = "INSERT INTO sections (name, description, year_level, department_id) VALUES (:name, :description, :year_level, :department_id)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':year_level', $year_level);
                $stmt->bindParam(':department_id', $department_id);
                if ($stmt->execute()) $message = "Section created successfully!";
                else $error = "Error creating section.";
            }
        } elseif ($action === 'delete_section') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM sections WHERE id = :id");
            $stmt->bindParam(':id', $id);
            try {
                if ($stmt->execute()) $message = "Section deleted successfully!";
                else $error = "Error deleting section.";
            } catch (PDOException $e) {
                $error = "Cannot delete section. It may have students or classes assigned to it.";
            }
        }
    }
}

// Fetch Departments
$depts_stmt = $db->query("SELECT * FROM departments ORDER BY name");
$departments = $depts_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Sections
$query = "SELECT s.*, d.name as dept_name 
          FROM sections s 
          LEFT JOIN departments d ON s.department_id = d.id 
          ORDER BY d.name, s.name";
$sections_stmt = $db->query($query);
$sections = $sections_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Admin - Section Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Section Management</h1>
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
                    <input type="text" id="section-search" placeholder="Search sections...">
                </div>
                <button id="add-section-btn" class="primary-btn">+ Add New Section</button>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Section Name</th>
                            <th>Year Level</th>
                            <th>Description</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sections)): ?>
                            <tr>
                                <td colspan="5" style="text-align:center;">No sections found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sections as $sec): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($sec['dept_name'] ?? 'General'); ?></td>
                                    <td><strong><?php echo htmlspecialchars($sec['name']); ?></strong></td>
                                    <td>Year <?php echo $sec['year_level'] ?? 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($sec['description'] ?? ''); ?></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $sec['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($sec['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($sec['description'] ?? ''); ?>"
                                            data-year-level="<?php echo $sec['year_level'] ?? ''; ?>"
                                            data-dept-id="<?php echo $sec['department_id'] ?? ''; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                                            <input type="hidden" name="action" value="delete_section">
                                            <input type="hidden" name="id" value="<?php echo $sec['id']; ?>">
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

    <!-- Modal -->
    <div id="section-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New Section</h2>
            <form id="section-form" method="POST">
                <input type="hidden" name="action" value="save_section">
                <input type="hidden" name="id" id="form-section-id">
                <div class="form-group">
                    <label>Department</label>
                    <select name="department_id" id="form-dept-id" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Section Name</label>
                    <input type="text" name="name" id="form-name" required placeholder="e.g. Section A">
                </div>
                <div class="form-group">
                    <label>Year Level</label>
                    <select name="year_level" id="form-year-level" required>
                        <option value="1">Year 1</option>
                        <option value="2">Year 2</option>
                        <option value="3">Year 3</option>
                        <option value="4">Year 4</option>
                        <option value="5">Year 5</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="form-description" rows="2" style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px;"></textarea>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Section</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('section-modal');
            const addBtn = document.getElementById('add-section-btn');
            const closeModal = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New Section';
                document.getElementById('form-section-id').value = '';
                document.getElementById('section-form').reset();
                modal.style.display = 'flex';
            });

            closeModal.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });

            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Section';
                    document.getElementById('form-section-id').value = btn.dataset.id;
                    document.getElementById('form-name').value = btn.dataset.name;
                    document.getElementById('form-description').value = btn.dataset.description;
                    document.getElementById('form-year-level').value = btn.dataset.yearLevel;
                    document.getElementById('form-dept-id').value = btn.dataset.deptId;
                    modal.style.display = 'flex';
                });
            });
        });
    </script>
    <script src="../includes/form-validator.js"></script>
    <script>
        new FormValidator('#section-form', {
            department_id: [{
                type: 'required',
                message: 'Please select a department'
            }],
            name: [{
                type: 'required',
                message: 'Section name is required'
            }]
        });
    </script>
</body>

</html>