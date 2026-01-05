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
            $id = $_POST['id'] ?? '';
            $name = $_POST['name'];
            $teacher_id = $_POST['teacher_id'];
            $course_id = $_POST['course_id'];
            $section_id = $_POST['section_id'];
            $academic_year_id = $_POST['academic_year_id'];
            $semester = $_POST['semester'];
            $status = $_POST['status'] ?? 'active';

            if (!empty($id)) {
                $query = "UPDATE classes SET name = :name, teacher_id = :teacher_id, course_id = :course_id, section_id = :section_id, academic_year_id = :academic_year_id, semester = :semester, status = :status WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
            } else {
                $query = "INSERT INTO classes (name, teacher_id, course_id, section_id, academic_year_id, semester, status) VALUES (:name, :teacher_id, :course_id, :section_id, :academic_year_id, :semester, :status)";
                $stmt = $db->prepare($query);
            }

            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':teacher_id', $teacher_id);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->bindParam(':section_id', $section_id);
            $stmt->bindParam(':academic_year_id', $academic_year_id);
            $stmt->bindParam(':semester', $semester);
            $stmt->bindParam(':status', $status);

            try {
                if ($stmt->execute()) {
                    $message = "Class assignment saved successfully!";
                } else {
                    $error = "Error saving assignment.";
                }
            } catch (PDOException $e) {
                $error = "Error: This assignment might already exist.";
            }
        } elseif ($action === 'delete_class') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM classes WHERE id = :id");
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) $message = "Class deleted.";
        } elseif ($action === 'enroll_students') {
            $assignment_id = $_POST['assignment_id'];
            $section_id = $_POST['section_id']; // Target section
            $course_id = $_POST['course_id'];
            $academic_year_id = $_POST['academic_year_id'];
            $semester = $_POST['semester'];

            // Logic: Enroll all active students from the section into this course for this year/semester
            $query = "INSERT IGNORE INTO student_enrollments (student_id, course_id, section_id, academic_year_id, semester)
                      SELECT id, :course_id, :section_id, :academic_year_id, :semester 
                      FROM users WHERE role = 'student' AND section_id = :section_id AND status = 'active'";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->bindParam(':section_id', $section_id);
            $stmt->bindParam(':academic_year_id', $academic_year_id);
            $stmt->bindParam(':semester', $semester);

            if ($stmt->execute()) {
                $count = $stmt->rowCount();
                $message = "Successfully enrolled $count students into this class.";
            } else {
                $error = "Error enrolling students.";
            }
        }
    }
}

// Fetch Dropdowns
$teachers = $db->query("SELECT id, full_name, user_id FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$courses = $db->query("SELECT id, name, course_code FROM courses WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sections = $db->query("SELECT s.*, d.name as dept_name FROM sections s LEFT JOIN departments d ON s.department_id = d.id ORDER BY d.name, s.name")->fetchAll(PDO::FETCH_ASSOC);
$academic_years = $db->query("SELECT * FROM academic_years ORDER BY year_name DESC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Class Assignments (The "Classes")
$query = "
    SELECT c.*, u.full_name as teacher_name, co.name as course_name, co.course_code, s.name as section_name, ay.year_name,
           (SELECT COUNT(*) FROM student_enrollments se
            WHERE se.course_id = c.course_id
            AND se.section_id = c.section_id
            AND se.academic_year_id = c.academic_year_id
            AND se.semester = c.semester) as student_count
    FROM classes c
    JOIN users u ON c.teacher_id = u.id
    JOIN courses co ON c.course_id = co.id
    JOIN sections s ON c.section_id = s.id
    JOIN academic_years ay ON c.academic_year_id = ay.id
    ORDER BY ay.year_name DESC, c.semester, co.name
";
$classes = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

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
                <h1>Class Management (Assignments)</h1>
                <p>Assign teachers to courses/sections and manage student enrollments.</p>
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
                    <input type="text" id="class-search" placeholder="Search classes...">
                </div>
                <button id="add-class-btn" class="primary-btn">+ Assign New Class</button>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Teacher</th>
                            <th>Section</th>
                            <th>Academic Year</th>
                            <th>Students</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($classes)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center;">No classes assigned yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($classes as $cls): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($cls['course_name']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($cls['course_code']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($cls['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($cls['section_name']); ?></td>
                                    <td><?php echo htmlspecialchars($cls['year_name']); ?> - <?php echo $cls['semester']; ?></td>
                                    <td>
                                        <span class="status-badge active"><?php echo $cls['student_count']; ?> Enrolled</span>
                                        <form method="POST" style="display:inline; margin-left: 5px;">
                                            <input type="hidden" name="action" value="enroll_students">
                                            <input type="hidden" name="assignment_id" value="<?php echo $cls['id']; ?>">
                                            <input type="hidden" name="section_id" value="<?php echo $cls['section_id']; ?>">
                                            <input type="hidden" name="course_id" value="<?php echo $cls['course_id']; ?>">
                                            <input type="hidden" name="academic_year_id" value="<?php echo $cls['academic_year_id']; ?>">
                                            <input type="hidden" name="semester" value="<?php echo $cls['semester']; ?>">
                                            <button type="submit" class="action-btn" style="padding: 2px 5px; font-size: 11px;" title="Enroll all students from this section">Enroll All</button>
                                        </form>
                                    </td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $cls['id']; ?>"
                                            data-teacher-id="<?php echo $cls['teacher_id']; ?>"
                                            data-course-id="<?php echo $cls['course_id']; ?>"
                                            data-section-id="<?php echo $cls['section_id']; ?>"
                                            data-year-id="<?php echo $cls['academic_year_id']; ?>"
                                            data-semester="<?php echo $cls['semester']; ?>"
                                            data-status="<?php echo $cls['status']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this assignment?');">
                                            <input type="hidden" name="action" value="delete_class">
                                            <input type="hidden" name="id" value="<?php echo $cls['id']; ?>">
                                            <button type="submit" class="action-btn danger">Remove</button>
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
    <div id="class-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Assign New Class</h2>
            <form id="class-form" method="POST">
                <input type="hidden" name="action" value="save_class">
                <input type="hidden" name="id" id="form-class-id">
                
                <div class="form-group">
                    <label>Teacher</label>
                    <select name="teacher_id" id="form-teacher-id" required>
                        <option value="">Select Teacher</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Course</label>
                    <select name="course_id" id="form-course-id" required>
                        <option value="">Select Course</option>
                        <?php foreach ($courses as $c): ?>
                            <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?> (<?php echo $c['course_code']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Target Section</label>
                    <select name="section_id" id="form-section-id" required>
                        <option value="">Select Section</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?> (<?php echo $s['dept_name']; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Academic Year</label>
                    <select name="academic_year_id" id="form-year-id" required>
                        <?php foreach ($academic_years as $ay): ?>
                            <option value="<?php echo $ay['id']; ?>" <?php echo $ay['status'] == 'active' ? 'selected' : ''; ?>><?php echo htmlspecialchars($ay['year_name']); ?></option>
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

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Assignment</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('class-modal');
            const addBtn = document.getElementById('add-class-btn');
            const closeBtn = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Assign New Class';
                document.getElementById('form-class-id').value = '';
                document.getElementById('class-form').reset();
                modal.style.display = 'flex';
            });

            closeBtn.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });

            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Assignment';
                    document.getElementById('form-class-id').value = btn.dataset.id;
                    document.getElementById('form-teacher-id').value = btn.dataset.teacherId;
                    document.getElementById('form-course-id').value = btn.dataset.courseId;
                    document.getElementById('form-section-id').value = btn.dataset.sectionId;
                    document.getElementById('form-year-id').value = btn.dataset.yearId;
                    document.getElementById('form-semester').value = btn.dataset.semester;
                    modal.style.display = 'flex';
                });
            });
        });
    </script>
</body>

</html>