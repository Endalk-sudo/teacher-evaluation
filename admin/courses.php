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

        if ($action === 'save_course') {
            $course_id_pk = $_POST['id'] ?? '';
            $course_name = $_POST['name'];
            $course_code = $_POST['course_code'] ?? '';
            $dept_id = $_POST['department'] ?? null;
            $credits = $_POST['credits'] ?? 3;
            $description = $_POST['description'] ?? '';
            $status = $_POST['status'] ?? 'active';

            if (!empty($course_id_pk)) {
                // Update course
                $stmt = $db->prepare("UPDATE courses SET name = :name, course_code = :course_code, department_id = :dept_id, credits = :credits, description = :description, status = :status WHERE id = :id");
                $stmt->bindParam(':name', $course_name);
                $stmt->bindParam(':course_code', $course_code);
                $stmt->bindParam(':dept_id', $dept_id);
                $stmt->bindParam(':credits', $credits);
                $stmt->bindParam(':description', $description);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':id', $course_id_pk);

                if ($stmt->execute()) {
                    $message = "Course updated successfully!";
                } else {
                    $error = "Error updating course.";
                }
            } else {
                // Create course
                if (empty($course_code)) {
                    $course_code = 'CRS-' . strtoupper(substr($course_name, 0, 3)) . rand(100, 999);
                }

                // Check for duplicate code
                $stmt = $db->prepare("SELECT COUNT(*) FROM courses WHERE course_code = :code");
                $stmt->bindParam(':code', $course_code);
                $stmt->execute();
                if ($stmt->fetchColumn() > 0) {
                    $error = "Course code already exists. Please use a different code.";
                } else {
                    $stmt = $db->prepare("INSERT INTO courses (course_code, name, department_id, credits, description, status) VALUES (:code, :name, :dept_id, :credits, :description, :status)");
                    $stmt->bindParam(':code', $course_code);
                    $stmt->bindParam(':name', $course_name);
                    $stmt->bindParam(':dept_id', $dept_id);
                    $stmt->bindParam(':credits', $credits);
                    $stmt->bindParam(':description', $description);
                    $stmt->bindParam(':status', $status);

                    if ($stmt->execute()) {
                        $message = "Course created successfully!";
                    } else {
                        $error = "Error creating course.";
                    }
                }
            }
        } elseif ($action === 'delete_course') {
            $id = $_POST['id'];
            // Check dependencies
            $stmt = $db->prepare("SELECT COUNT(*) FROM classes WHERE course_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $class_count = $stmt->fetchColumn();

            if ($class_count > 0) {
                $delete_error = "Cannot delete. This course has $class_count class(es) assigned.";
                $error = $delete_error; // Keep generic error for fallback or notification count
            } else {
                $stmt = $db->prepare("DELETE FROM courses WHERE id = :id");
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    $message = "Course deleted successfully.";
                }
            }
        } elseif ($action === 'toggle_status') {
            $id = $_POST['id'];
            $new_status = $_POST['current_status'] === 'active' ? 'inactive' : 'active';
            $stmt = $db->prepare("UPDATE courses SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $message = "Course status updated to $new_status.";
            }
        }
    }
}

// Fetch Courses with counts
$query = "
    SELECT c.*, d.name as dept_name,
           (SELECT COUNT(*) FROM classes WHERE course_id = c.id) as class_count
    FROM courses c
    LEFT JOIN departments d ON c.department_id = d.id
    ORDER BY c.name
";
$stmt = $db->query($query);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch dropdown data
$departments = $db->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Admin - Course Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Course Management</h1>
                <p>Manage the course catalog offered by the institution.</p>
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
                    <input type="text" id="course-search" placeholder="Search by course name or code...">
                </div>
                <button id="add-course-btn" class="primary-btn">+ Add New Course</button>
            </div>

            <!-- Courses Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course Name</th>
                            <th>Credits</th>
                            <th>Department</th>
                            <th>Classes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="course-table-body">
                        <?php if (empty($courses)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">No courses found. Add your first course!</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($course['course_code']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($course['name']); ?><br><small><?php echo htmlspecialchars($course['description'] ?? ''); ?></small></td>
                                    <td><?php echo $course['credits']; ?></td>
                                    <td><?php echo htmlspecialchars($course['dept_name'] ?? '-'); ?></td>
                                    <td><span class="status-badge active"><?php echo $course['class_count']; ?></span></td>
                                    <td><span class="status-badge <?php echo $course['status']; ?>"><?php echo ucfirst($course['status']); ?></span></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $course['id']; ?>"
                                            data-code="<?php echo htmlspecialchars($course['course_code']); ?>"
                                            data-name="<?php echo htmlspecialchars($course['name']); ?>"
                                            data-description="<?php echo htmlspecialchars($course['description'] ?? ''); ?>"
                                            data-credits="<?php echo $course['credits']; ?>"
                                            data-dept="<?php echo $course['department_id']; ?>"
                                            data-status="<?php echo $course['status']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Change status?')">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $course['id']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $course['status']; ?>">
                                            <button type="submit" class="action-btn <?php echo $course['status'] == 'active' ? 'warning' : 'success'; ?>">
                                                <?php echo $course['status'] == 'active' ? 'Disable' : 'Enable'; ?>
                                            </button>
                                        </form>
                                        <button class="action-btn danger delete-btn"
                                            data-id="<?php echo $course['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['name']); ?>"
                                            data-count="<?php echo $course['class_count']; ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <!-- Add/Edit Course Modal -->
    <div id="course-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New Course</h2>
            <form id="course-form" method="POST">
                <input type="hidden" name="action" value="save_course">
                <input type="hidden" name="id" id="form-course-id">

                <div class="form-group">
                    <label>Course Code</label>
                    <input type="text" name="course_code" id="form-course-code" required placeholder="e.g., CS101">
                </div>

                <div class="form-group">
                    <label>Course Name</label>
                    <input type="text" name="name" id="form-course-name" required placeholder="e.g., Introduction to Programming">
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="form-course-description" rows="3" placeholder="Brief description of the course"></textarea>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Credits</label>
                        <input type="number" name="credits" id="form-credits" value="3" min="1" max="10">
                    </div>

                    <div class="form-group">
                        <label>Department</label>
                        <select name="department" id="form-dept">
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="form-status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Course</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 400px; max-width: 90%;">
            <h2 style="color: #dc3545;">Confirm Delete</h2>
            <div id="delete-error-msg" style="display: <?php echo isset($delete_error) ? 'block' : 'none'; ?>; background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 15px; border-radius: 4px;">
                <?php echo isset($delete_error) ? $delete_error : ''; ?>
            </div>
            <p id="delete-message"></p>
            <form id="delete-form" method="POST">
                <input type="hidden" name="action" value="delete_course">
                <input type="hidden" name="id" id="delete-course-id" value="<?php echo isset($_POST['id']) && $action === 'delete_course' ? htmlspecialchars($_POST['id']) : ''; ?>">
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
            const modal = document.getElementById('course-modal');
            const deleteModal = document.getElementById('delete-modal');

            // Auto-open delete modal if there was an error
            <?php if (isset($delete_error)): ?>
                deleteModal.style.display = 'flex';
            <?php endif; ?>

            const addBtn = document.getElementById('add-course-btn');
            const closeBtn = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New Course';
                document.getElementById('form-course-id').value = '';
                document.getElementById('course-form').reset();
                document.getElementById('form-course-code').readOnly = false;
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
                    document.getElementById('modal-title').textContent = 'Edit Course';
                    document.getElementById('form-course-id').value = btn.dataset.id;
                    document.getElementById('form-course-code').value = btn.dataset.code;
                    document.getElementById('form-course-code').readOnly = true;
                    document.getElementById('form-course-name').value = btn.dataset.name;
                    document.getElementById('form-course-description').value = btn.dataset.description;
                    document.getElementById('form-credits').value = btn.dataset.credits;
                    document.getElementById('form-dept').value = btn.dataset.dept || '';
                    document.getElementById('form-status').value = btn.dataset.status;
                    modal.style.display = 'flex';
                });
            });

            // Delete buttons
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('delete-course-id').value = btn.dataset.id;
                    const count = parseInt(btn.dataset.count);
                    if (count > 0) {
                        document.getElementById('delete-message').innerHTML =
                            `<strong>${btn.dataset.name}</strong> has ${count} class(es). Delete anyway?`;
                    } else {
                        document.getElementById('delete-message').innerHTML =
                            `Are you sure you want to delete <strong>${btn.dataset.name}</strong>?`;
                    }
                    deleteModal.style.display = 'flex';
                });
            });

            // Search filtering
            const searchInput = document.getElementById('course-search');
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                document.querySelectorAll('.data-table tbody tr').forEach(tr => {
                    const text = tr.textContent.toLowerCase();
                    tr.style.display = text.includes(query) ? '' : 'none';
                });
            });
        });
    </script>
    <script src="../includes/form-validator.js"></script>
    <script>
        new FormValidator('#course-form', {
            course_code: [{
                type: 'required',
                message: 'Course code is required'
            }],
            name: [{
                type: 'required',
                message: 'Course name is required'
            }]
        });
    </script>
</body>

</html>