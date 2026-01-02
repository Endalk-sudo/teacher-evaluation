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
            $teacher_id = $_POST['teacher_id'] ?? null;
            $section_id = $_POST['section_id'] ?? null;
            $acad_year_id = 1; // Default for now
            $semester = 'Semester 1';

            try {
                $db->beginTransaction();

                if (!empty($course_id_pk)) {
                    // Update course
                    $stmt = $db->prepare("UPDATE courses SET name = :name, department_id = :dept_id WHERE id = :id");
                    $stmt->bindParam(':name', $course_name);
                    $stmt->bindParam(':dept_id', $dept_id);
                    $stmt->bindParam(':id', $course_id_pk);
                    $stmt->execute();

                    // Update/Add assignment (For simplicity, we handle one assignment per course-section in this UI)
                    // Check if assignment exists
                    $stmt = $db->prepare("SELECT id FROM teacher_assignments WHERE course_id = :course_id AND section_id = :section_id");
                    $stmt->bindParam(':course_id', $course_id_pk);
                    $stmt->bindParam(':section_id', $section_id);
                    $stmt->execute();
                    $assign_id = $stmt->fetchColumn();

                    if ($assign_id) {
                        $stmt = $db->prepare("UPDATE teacher_assignments SET teacher_id = :teacher_id WHERE id = :id");
                        $stmt->bindParam(':teacher_id', $teacher_id);
                        $stmt->bindParam(':id', $assign_id);
                        $stmt->execute();
                    } else {
                        $stmt = $db->prepare("INSERT INTO teacher_assignments (teacher_id, course_id, section_id, academic_year_id, semester) VALUES (:teacher_id, :course_id, :section_id, :acad_year, :semester)");
                        $stmt->bindParam(':teacher_id', $teacher_id);
                        $stmt->bindParam(':course_id', $course_id_pk);
                        $stmt->bindParam(':section_id', $section_id);
                        $stmt->bindParam(':acad_year', $acad_year_id);
                        $stmt->bindParam(':semester', $semester);
                        $stmt->execute();
                    }
                } else {
                    // Create course
                    if (empty($course_code)) {
                        $course_code = 'CRS-' . strtoupper(substr($course_name, 0, 3)) . rand(100, 999);
                    }
                    $stmt = $db->prepare("INSERT INTO courses (course_code, name, department_id, academic_year_id) VALUES (:code, :name, :dept_id, :acad_year)");
                    $stmt->bindParam(':code', $course_code);
                    $stmt->bindParam(':name', $course_name);
                    $stmt->bindParam(':dept_id', $dept_id);
                    $stmt->bindParam(':acad_year', $acad_year_id);
                    $stmt->execute();
                    $new_course_id = $db->lastInsertId();

                    // Create assignment
                    $stmt = $db->prepare("INSERT INTO teacher_assignments (teacher_id, course_id, section_id, academic_year_id, semester) VALUES (:teacher_id, :course_id, :section_id, :acad_year, :semester)");
                    $stmt->bindParam(':teacher_id', $teacher_id);
                    $stmt->bindParam(':course_id', $new_course_id);
                    $stmt->bindParam(':section_id', $section_id);
                    $stmt->bindParam(':acad_year', $acad_year_id);
                    $stmt->bindParam(':semester', $semester);
                    $stmt->execute();
                }

                $db->commit();
                $message = "Course and assignment saved successfully!";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Error: " . $e->getMessage();
            }
        } elseif ($action === 'delete_assignment') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM teacher_assignments WHERE id = :id");
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $message = "Assignment deleted.";
            }
        } elseif ($action === 'sync_enrollments') {
            $course_id = $_POST['course_id'];
            $section_id = $_POST['section_id'];
            $acad_year = 1; // Default
            $semester = 'Semester 1'; // Default

            // Insert students from section into enrollments
            // Use INSERT IGNORE to avoid duplicates if already enrolled
            $query = "
                INSERT IGNORE INTO student_enrollments (student_id, course_id, section_id, academic_year_id, semester, status)
                SELECT id, :course_id, :section_id, :acad_year, :semester, 'enrolled'
                FROM users 
                WHERE section_id = :section_id AND role = 'student' AND status = 'active'
            ";

            $stmt = $db->prepare($query);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->bindParam(':section_id', $section_id);
            $stmt->bindParam(':acad_year', $acad_year);
            $stmt->bindParam(':semester', $semester);

            if ($stmt->execute()) {
                $count = $stmt->rowCount();
                $message = "Successfully enrolled $count student(s) into this course.";
            } else {
                $error = "Error syncing enrollments.";
            }
        }
    }
}

// Fetch Data for Tables
$query = "
    SELECT ta.id as assign_id, c.id as course_id, c.name as course_name, c.course_code, 
           s.name as section_name, s.id as section_id,
           u.full_name as teacher_name, u.id as teacher_id,
           c.status, d.name as dept_name, d.id as dept_id
    FROM teacher_assignments ta
    JOIN courses c ON ta.course_id = c.id
    JOIN sections s ON ta.section_id = s.id
    JOIN users u ON ta.teacher_id = u.id
    LEFT JOIN departments d ON c.department_id = d.id
";
$stmt = $db->query($query);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch dropdown data
$teachers = $db->query("SELECT id, full_name FROM users WHERE role = 'teacher' AND status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
$sections = $db->query("SELECT id, name FROM sections")->fetchAll(PDO::FETCH_ASSOC);
$departments = $db->query("SELECT id, name FROM departments")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <title>Admin - Course Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Course Management</h1>
                <p>Manage the courses offered and assign teachers to them.</p>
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
                    <input type="text" id="course-search" placeholder="Search by course name or teacher...">
                </div>
                <button id="add-course-btn" class="primary-btn">+ Add New Course Assignment</button>
            </div>

            <!-- Courses Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Course Name</th>
                            <th>Section</th>
                            <th>Teacher</th>
                            <th>Department</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="course-table-body">
                        <?php if (empty($assignments)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center;">No courses assigned yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($assignments as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['course_code']); ?></td>
                                    <td><?php echo htmlspecialchars($a['course_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['section_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['dept_name'] ?? '-'); ?></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-assign-id="<?php echo $a['assign_id']; ?>"
                                            data-course-id="<?php echo $a['course_id']; ?>"
                                            data-name="<?php echo $a['course_name']; ?>"
                                            data-code="<?php echo $a['course_code']; ?>"
                                            data-section="<?php echo $a['section_id']; ?>"
                                            data-teacher="<?php echo $a['teacher_id']; ?>"
                                            data-dept="<?php echo $a['dept_id']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this assignment?')">
                                            <input type="hidden" name="action" value="delete_assignment">
                                            <input type="hidden" name="id" value="<?php echo $a['assign_id']; ?>">
                                            <button type="submit" class="action-btn danger">Delete</button>
                                        </form>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Sync all students from this section? This will enroll them in the course.')">
                                            <input type="hidden" name="action" value="sync_enrollments">
                                            <input type="hidden" name="course_id" value="<?php echo $a['course_id']; ?>">
                                            <input type="hidden" name="section_id" value="<?php echo $a['section_id']; ?>">
                                            <button type="submit" class="action-btn" style="background-color: #17a2b8; color: white;" title="Enroll all students from section">Sync Students</button>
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

    <!-- Add/Edit Course Modal -->
    <div id="course-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New Course Assignment</h2>
            <form id="course-form" method="POST">
                <input type="hidden" name="action" value="save_course">
                <input type="hidden" name="id" id="form-course-id">

                <div class="form-group">
                    <label>Course Name</label>
                    <input type="text" name="name" id="form-course-name" required placeholder="e.g. Mathematics 101">
                </div>

                <div class="form-group">
                    <label>Course Code (Optional)</label>
                    <input type="text" name="course_code" id="form-course-code" placeholder="e.g. MATH-101">
                </div>

                <div class="form-group">
                    <label>Department</label>
                    <select name="department" id="form-dept" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Section/Class</label>
                    <select name="section_id" id="form-section" required>
                        <option value="">Select Section</option>
                        <?php foreach ($sections as $s): ?>
                            <option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Assigned Teacher</label>
                    <select name="teacher_id" id="form-teacher" required>
                        <option value="">Select Teacher</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo $t['id']; ?>"><?php echo htmlspecialchars($t['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" id="save-course-btn" style="width: 100%;">Save Course Assignment</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('course-modal');
            const addBtn = document.getElementById('add-course-btn');
            const closeBtn = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New Course Assignment';
                document.getElementById('form-course-id').value = '';
                document.getElementById('course-form').reset();
                document.getElementById('form-course-code').readOnly = false;
                modal.style.display = 'flex';
            });

            closeBtn.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });

            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Course Assignment';
                    document.getElementById('form-course-id').value = btn.dataset.courseId;
                    document.getElementById('form-course-name').value = btn.dataset.name;
                    document.getElementById('form-course-code').value = btn.dataset.code;
                    document.getElementById('form-course-code').readOnly = true;
                    document.getElementById('form-dept').value = btn.dataset.dept || '';
                    document.getElementById('form-section').value = btn.dataset.section;
                    document.getElementById('form-teacher').value = btn.dataset.teacher;
                    modal.style.display = 'flex';
                });
            });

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
</body>

</html>