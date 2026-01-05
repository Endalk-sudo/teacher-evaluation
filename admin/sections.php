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
            $section_id = $_POST['id'] ?? '';
            $name = $_POST['name'];
            $description = $_POST['description'];
            $department_id = $_POST['department'] ?? null;
            $academic_year_id = $_POST['academic_year'] ?? null;
            $status = $_POST['status'] ?? 'active';

            if (!empty($section_id)) {
                // Update
                $stmt = $db->prepare("UPDATE sections SET name = :name, description = :description, department_id = :dept_id, academic_year_id = :acad_id, status = :status WHERE id = :id");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':dept_id', $department_id);
                $stmt->bindParam(':acad_id', $academic_year_id);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':id', $section_id);

                if ($stmt->execute()) {
                    $message = "Section updated successfully!";
                } else {
                    $error = "Error updating section.";
                }
            } else {
                // Create
                $stmt = $db->prepare("INSERT INTO sections (name, description, department_id, academic_year_id, status) VALUES (:name, :description, :dept_id, :acad_id, :status)");
                $stmt->bindParam(':name', $name);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':dept_id', $department_id);
                $stmt->bindParam(':acad_id', $academic_year_id);
                $stmt->bindParam(':status', $status);

                if ($stmt->execute()) {
                    $message = "Section created successfully!";
                } else {
                    $error = "Error creating section.";
                }
            }
        } elseif ($action === 'toggle_status') {
            $id = $_POST['id'];
            $new_status = $_POST['current_status'] === 'active' ? 'inactive' : 'active';
            $stmt = $db->prepare("UPDATE sections SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $message = "Section status updated to $new_status.";
            }
        } elseif ($action === 'delete_section') {
            $id = $_POST['id'];
            // Check dependencies
            $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE section_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $student_count = $stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COUNT(*) FROM classes WHERE section_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $class_count = $stmt->fetchColumn();

            if ($student_count > 0 || $class_count > 0) {
                $error = "Cannot delete. Section has $student_count students and $class_count classes.";
            } else {
                $stmt = $db->prepare("DELETE FROM sections WHERE id = :id");
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    $message = "Section deleted successfully.";
                }
            }
        }
    }
}

// Fetch Sections with counts
$query = "
    SELECT s.*, d.name as dept_name, ay.year_name,
           (SELECT COUNT(*) FROM users WHERE section_id = s.id AND role = 'student' AND status = 'active') as student_count,
           (SELECT COUNT(*) FROM classes WHERE section_id = s.id) as class_count
    FROM sections s
    LEFT JOIN departments d ON s.department_id = d.id
    LEFT JOIN academic_years ay ON s.academic_year_id = ay.id
    ORDER BY s.name
";
$stmt = $db->query($query);
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch dropdown data
$departments = $db->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$academic_years = $db->query("SELECT id, year_name FROM academic_years ORDER BY start_date DESC")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <title>Admin - Section Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Section Management</h1>
                <p>Manage student sections/classes within departments.</p>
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
                    <input type="text" id="section-search" placeholder="Search sections...">
                </div>
                <button id="add-section-btn" class="primary-btn">+ Add New Section</button>
            </div>

            <!-- Sections Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Section Name</th>
                            <th>Department</th>
                            <th>Academic Year</th>
                            <th>Students</th>
                            <th>Classes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($sections)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">No sections found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($sections as $section): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($section['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($section['dept_name'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($section['year_name'] ?? '-'); ?></td>
                                    <td><span class="status-badge active"><?php echo $section['student_count']; ?></span></td>
                                    <td><?php echo $section['class_count']; ?></td>
                                    <td><span class="status-badge <?php echo $section['status']; ?>"><?php echo ucfirst($section['status']); ?></span></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $section['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($section['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($section['description'] ?? ''); ?>"
                                            data-dept="<?php echo $section['department_id']; ?>"
                                            data-acad="<?php echo $section['academic_year_id']; ?>"
                                            data-status="<?php echo $section['status']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Change status?')">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $section['id']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $section['status']; ?>">
                                            <button type="submit" class="action-btn <?php echo $section['status'] == 'active' ? 'warning' : 'success'; ?>">
                                                <?php echo $section['status'] == 'active' ? 'Disable' : 'Enable'; ?>
                                            </button>
                                        </form>
                                        <button class="action-btn danger delete-btn"
                                            data-id="<?php echo $section['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($section['name']); ?>"
                                            data-count="<?php echo $section['student_count'] + $section['class_count']; ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <!-- Add/Edit Section Modal -->
    <div id="section-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New Section</h2>
            <form id="section-form" method="POST">
                <input type="hidden" name="action" value="save_section">
                <input type="hidden" name="id" id="form-section-id">

                <div class="form-group">
                    <label>Section Name</label>
                    <input type="text" name="name" id="form-section-name" required placeholder="e.g., Section A, Year 1 Class">
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="form-section-description" rows="2" placeholder="Brief description"></textarea>
                </div>

                <div class="form-group">
                    <label>Department (Optional)</label>
                    <select name="department" id="form-dept">
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Academic Year (Optional)</label>
                    <select name="academic_year" id="form-acad">
                        <option value="">Select Academic Year</option>
                        <?php foreach ($academic_years as $year): ?>
                            <option value="<?php echo $year['id']; ?>"><?php echo htmlspecialchars($year['year_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="form-status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Section</button>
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
                <input type="hidden" name="action" value="delete_section">
                <input type="hidden" name="id" id="delete-section-id">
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
            const modal = document.getElementById('section-modal');
            const deleteModal = document.getElementById('delete-modal');
            const addBtn = document.getElementById('add-section-btn');
            const closeBtn = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New Section';
                document.getElementById('form-section-id').value = '';
                document.getElementById('section-form').reset();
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
                    document.getElementById('modal-title').textContent = 'Edit Section';
                    document.getElementById('form-section-id').value = btn.dataset.id;
                    document.getElementById('form-section-name').value = btn.dataset.name;
                    document.getElementById('form-section-description').value = btn.dataset.description;
                    document.getElementById('form-dept').value = btn.dataset.dept || '';
                    document.getElementById('form-acad').value = btn.dataset.acad || '';
                    document.getElementById('form-status').value = btn.dataset.status;
                    modal.style.display = 'flex';
                });
            });

            // Delete buttons
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('delete-section-id').value = btn.dataset.id;
                    const count = parseInt(btn.dataset.count);
                    if (count > 0) {
                        document.getElementById('delete-message').innerHTML = 
                            `<strong>${btn.dataset.name}</strong> has students or classes. Delete anyway?`;
                    } else {
                        document.getElementById('delete-message').innerHTML = 
                            `Are you sure you want to delete <strong>${btn.dataset.name}</strong>?`;
                    }
                    deleteModal.style.display = 'flex';
                });
            });

            // Search filtering
            const searchInput = document.getElementById('section-search');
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
