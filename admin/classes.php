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

        if ($action === 'save_class') {
            $class_id = $_POST['id'] ?? '';
            $name = $_POST['name'];
            $course_id = $_POST['course'];
            $teacher_id = $_POST['teacher'];
            $section_id = $_POST['section'];
            $academic_year_id = $_POST['academic_year'];
            $semester = $_POST['semester'] ?? 'Semester 1';
            $max_students = $_POST['max_students'] ?? 50;
            $status = $_POST['status'] ?? 'active';

            try {
                $db->beginTransaction();

                if (!empty($class_id)) {
                    // Update class
                    $stmt = $db->prepare("
                        UPDATE classes SET name = :name, course_id = :course_id, teacher_id = :teacher_id, 
                        section_id = :section_id, academic_year_id = :acad_id, semester = :semester, 
                        max_students = :max_students, status = :status WHERE id = :id
                    ");
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':course_id', $course_id);
                    $stmt->bindParam(':teacher_id', $teacher_id);
                    $stmt->bindParam(':section_id', $section_id);
                    $stmt->bindParam(':acad_id', $academic_year_id);
                    $stmt->bindParam(':semester', $semester);
                    $stmt->bindParam(':max_students', $max_students);
                    $stmt->bindParam(':status', $status);
                    $stmt->bindParam(':id', $class_id);
                    $stmt->execute();

                    // Update teacher assignment
                    $stmt = $db->prepare("UPDATE teacher_assignments SET teacher_id = :teacher_id WHERE class_id = :class_id");
                    $stmt->bindParam(':teacher_id', $teacher_id);
                    $stmt->bindParam(':class_id', $class_id);
                    $stmt->execute();

                    $message = "Class updated successfully!";
                } else {
                    // Create new class
                    $stmt = $db->prepare("
                        INSERT INTO classes (name, course_id, teacher_id, section_id, academic_year_id, semester, max_students, status)
                        VALUES (:name, :course_id, :teacher_id, :section_id, :acad_id, :semester, :max_students, :status)
                    ");
                    $stmt->bindParam(':name', $name);
                    $stmt->bindParam(':course_id', $course_id);
                    $stmt->bindParam(':teacher_id', $teacher_id);
                    $stmt->bindParam(':section_id', $section_id);
                    $stmt->bindParam(':acad_id', $academic_year_id);
                    $stmt->bindParam(':semester', $semester);
                    $stmt->bindParam(':max_students', $max_students);
                    $stmt->bindParam(':status', $status);
                    $stmt->execute();
                    $new_class_id = $db->lastInsertId();

                    // Create teacher assignment
                    $stmt = $db->prepare("
                        INSERT INTO teacher_assignments (teacher_id, class_id, assigned_at, status)
                        VALUES (:teacher_id, :class_id, NOW(), 'active')
                    ");
                    $stmt->bindParam(':teacher_id', $teacher_id);
                    $stmt->bindParam(':class_id', $new_class_id);
                    $stmt->execute();

                    $message = "Class created successfully!";
                }

                $db->commit();
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        } elseif ($action === 'enroll_students') {
            $class_id = $_POST['class_id'];
            
            // Get class details
            $stmt = $db->prepare("SELECT section_id, academic_year_id, semester FROM classes WHERE id = :id");
            $stmt->bindParam(':id', $class_id);
            $stmt->execute();
            $class = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($class) {
                // Enroll students from section
                $query = "
                    INSERT IGNORE INTO student_enrollments (student_id, class_id, section_id, academic_year_id, semester, status, enrollment_date)
                    SELECT u.id, :class_id, :section_id, :acad_id, :semester, 'enrolled', NOW()
                    FROM users u
                    WHERE u.section_id = :section_id2 AND u.role = 'student' AND u.status = 'active'
                ";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':class_id', $class_id);
                $stmt->bindParam(':section_id', $class['section_id']);
                $stmt->bindParam(':section_id2', $class['section_id']);
                $stmt->bindParam(':acad_id', $class['academic_year_id']);
                $stmt->bindParam(':semester', $class['semester']);
                $stmt->execute();
                
                $count = $stmt->rowCount();
                $message = "Successfully enrolled $count student(s) into this class.";
            }
        } elseif ($action === 'toggle_status') {
            $id = $_POST['id'];
            $new_status = $_POST['current_status'] === 'active' ? 'inactive' : 'active';
            $stmt = $db->prepare("UPDATE classes SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $message = "Class status updated to $new_status.";
            }
        } elseif ($action === 'delete_class') {
            $id = $_POST['id'];
            // Check dependencies
            $stmt = $db->prepare("SELECT COUNT(*) FROM student_enrollments WHERE class_id = :id AND status = 'enrolled'");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $enrollment_count = $stmt->fetchColumn();

            $stmt = $db->prepare("SELECT COUNT(*) FROM evaluations WHERE class_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $eval_count = $stmt->fetchColumn();

            if ($enrollment_count > 0 || $eval_count > 0) {
                $error = "Cannot delete. Class has $enrollment_count active enrollments and $eval_count evaluations.";
            } else {
                // Delete enrollments first
                $stmt = $db->prepare("DELETE FROM student_enrollments WHERE class_id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                
                // Delete teacher assignments
                $stmt = $db->prepare("DELETE FROM teacher_assignments WHERE class_id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                
                // Delete class
                $stmt = $db->prepare("DELETE FROM classes WHERE id = :id");
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    $message = "Class deleted successfully.";
                }
            }
        }
    }
}

// Fetch Classes with details
$query = "
    SELECT c.*, 
           co.course_code, co.name as course_name,
           u.full_name as teacher_name,
           s.name as section_name,
           ay.year_name,
           (SELECT COUNT(*) FROM student_enrollments WHERE class_id = c.id AND status = 'enrolled') as enrolled_count,
           (SELECT COUNT(*) FROM evaluations WHERE class_id = c.id AND is_submitted = 1) as completed_evals
    FROM classes c
    JOIN courses co ON c.course_id = co.id
    JOIN users u ON c.teacher_id = u.id
    JOIN sections s ON c.section_id = s.id
    JOIN academic_years ay ON c.academic_year_id = ay.id
    ORDER BY c.created_at DESC
";
$stmt = $db->query($query);
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch dropdown data
$courses = $db->query("SELECT id, course_code, name FROM courses WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$teachers = $db->query("SELECT id, full_name, department_id FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$sections = $db->query("SELECT id, name FROM sections WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$academic_years = $db->query("SELECT id, year_name FROM academic_years ORDER BY start_date DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get active academic year
$active_acad_year = $db->query("SELECT id FROM academic_years WHERE status = 'active' LIMIT 1")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <title>Admin - Class Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Class Management</h1>
                <p>Create classes, assign teachers, and enroll students.</p>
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
                    <input type="text" id="class-search" placeholder="Search classes by name, course, or teacher...">
                </div>
                <button id="add-class-btn" class="primary-btn">+ Create New Class</button>
            </div>

            <!-- Classes Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Course</th>
                            <th>Teacher</th>
                            <th>Section</th>
                            <th>Academic Year</th>
                            <th>Students</th>
                            <th>Evals</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($classes)): ?>
                            <tr>
                                <td colspan="9" style="text-align:center;">No classes found. Create your first class!</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($classes as $cls): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($cls['name']); ?></strong><br><small><?php echo htmlspecialchars($cls['semester']); ?></small></td>
                                    <td><?php echo htmlspecialchars($cls['course_code']); ?><br><small><?php echo htmlspecialchars($cls['course_name']); ?></small></td>
                                    <td><?php echo htmlspecialchars($cls['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($cls['section_name']); ?></td>
                                    <td><?php echo htmlspecialchars($cls['year_name']); ?></td>
                                    <td>
                                        <span class="status-badge active"><?php echo $cls['enrolled_count']; ?></span>
                                        <?php if ($cls['enrolled_count'] == 0): ?>
                                            <form method="POST" style="display:inline; margin-left: 5px;" onsubmit="return confirm('Enroll all students from the section?')">
                                                <input type="hidden" name="action" value="enroll_students">
                                                <input type="hidden" name="class_id" value="<?php echo $cls['id']; ?>">
                                                <button type="submit" class="action-btn" style="font-size: 10px; padding: 2px 6px; background: #17a2b8; color: white;">+ Enroll</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $cls['completed_evals']; ?></td>
                                    <td><span class="status-badge <?php echo $cls['status']; ?>"><?php echo ucfirst($cls['status']); ?></span></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $cls['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cls['name']); ?>"
                                            data-course="<?php echo $cls['course_id']; ?>"
                                            data-teacher="<?php echo $cls['teacher_id']; ?>"
                                            data-section="<?php echo $cls['section_id']; ?>"
                                            data-acad="<?php echo $cls['academic_year_id']; ?>"
                                            data-semester="<?php echo $cls['semester']; ?>"
                                            data-max="<?php echo $cls['max_students']; ?>"
                                            data-status="<?php echo $cls['status']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Change status?')">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $cls['id']; ?>">
                                            <input type="hidden" name="current_status" value="<?php echo $cls['status']; ?>">
                                            <button type="submit" class="action-btn <?php echo $cls['status'] == 'active' ? 'warning' : 'success'; ?>">
                                                <?php echo $cls['status'] == 'active' ? 'Close' : 'Open'; ?>
                                            </button>
                                        </form>
                                        <button class="action-btn danger delete-btn"
                                            data-id="<?php echo $cls['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($cls['name']); ?>"
                                            data-count="<?php echo $cls['enrolled_count'] + $cls['completed_evals']; ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <!-- Add/Edit Class Modal -->
    <div id="class-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 550px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Create New Class</h2>
            <form id="class-form" method="POST">
                <input type="hidden" name="action" value="save_class">
                <input type="hidden" name="id" id="form-class-id">

                <div class="form-group">
                    <label>Class Name</label>
                    <input type="text" name="name" id="form-class-name" required placeholder="e.g., CS101 - Section A">
                </div>

                <div class="form-group">
                    <label>Course</label>
                    <select name="course" id="form-course" required>
                        <option value="">Select Course</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['id']; ?>"><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Assigned Teacher</label>
                    <select name="teacher" id="form-teacher" required>
                        <option value="">Select Teacher</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Section/Class</label>
                    <select name="section" id="form-section" required>
                        <option value="">Select Section</option>
                        <?php foreach ($sections as $section): ?>
                            <option value="<?php echo $section['id']; ?>"><?php echo htmlspecialchars($section['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Academic Year</label>
                        <select name="academic_year" id="form-acad" required>
                            <option value="">Select Year</option>
                            <?php foreach ($academic_years as $year): ?>
                                <option value="<?php echo $year['id']; ?>" <?php echo ($active_acad_year == $year['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($year['year_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Semester</label>
                        <select name="semester" id="form-semester">
                            <option value="Semester 1">Semester 1</option>
                            <option value="Semester 2">Semester 2</option>
                            <option value="Semester 3">Semester 3</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Max Students</label>
                    <input type="number" name="max_students" id="form-max" value="50" min="1" max="500">
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="form-status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Create Class</button>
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
                <input type="hidden" name="action" value="delete_class">
                <input type="hidden" name="id" id="delete-class-id">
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
            const modal = document.getElementById('class-modal');
            const deleteModal = document.getElementById('delete-modal');
            const addBtn = document.getElementById('add-class-btn');
            const closeBtn = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Create New Class';
                document.getElementById('form-class-id').value = '';
                document.getElementById('class-form').reset();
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
                    document.getElementById('modal-title').textContent = 'Edit Class';
                    document.getElementById('form-class-id').value = btn.dataset.id;
                    document.getElementById('form-class-name').value = btn.dataset.name;
                    document.getElementById('form-course').value = btn.dataset.course;
                    document.getElementById('form-teacher').value = btn.dataset.teacher;
                    document.getElementById('form-section').value = btn.dataset.section;
                    document.getElementById('form-acad').value = btn.dataset.acad;
                    document.getElementById('form-semester').value = btn.dataset.semester;
                    document.getElementById('form-max').value = btn.dataset.max;
                    document.getElementById('form-status').value = btn.dataset.status;
                    modal.style.display = 'flex';
                });
            });

            // Delete buttons
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('delete-class-id').value = btn.dataset.id;
                    const count = parseInt(btn.dataset.count);
                    if (count > 0) {
                        document.getElementById('delete-message').innerHTML = 
                            `<strong>${btn.dataset.name}</strong> has enrollments or evaluations. Delete anyway?`;
                    } else {
                        document.getElementById('delete-message').innerHTML = 
                            `Are you sure you want to delete <strong>${btn.dataset.name}</strong>?`;
                    }
                    deleteModal.style.display = 'flex';
                });
            });

            // Search filtering
            const searchInput = document.getElementById('class-search');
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
