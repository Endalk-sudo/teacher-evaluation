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
            $teacher_id = $_POST['teacher_id'];
            $course_id = $_POST['course_id'];
            $section_id = $_POST['section_id'];
            $semester = $_POST['semester'];
            $status = $_POST['status'] ?? 'active';

            // Auto-generate class name if not provided
            $name = $_POST['name'] ?? '';
            if (empty($name)) {
                // Generate name from course code + section name
                $stmt = $db->prepare("SELECT c.course_code, s.name as section_name FROM courses c, sections s WHERE c.id = :cid AND s.id = :sid");
                $stmt->bindParam(':cid', $course_id);
                $stmt->bindParam(':sid', $section_id);
                $stmt->execute();
                $info = $stmt->fetch(PDO::FETCH_ASSOC);
                $name = ($info['course_code'] ?? 'Class') . ' - ' . ($info['section_name'] ?? 'Section');
            }

            if (!empty($id)) {
                $query = "UPDATE classes SET name = :name, teacher_id = :teacher_id, course_id = :course_id, section_id = :section_id, semester = :semester, status = :status WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':id', $id);
            } else {
                $query = "INSERT INTO classes (name, teacher_id, course_id, section_id, semester, status, academic_year_id) VALUES (:name, :teacher_id, :course_id, :section_id, :semester, :status, NULL)";
                $stmt = $db->prepare($query);
            }

            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':teacher_id', $teacher_id);
            $stmt->bindParam(':course_id', $course_id);
            $stmt->bindParam(':section_id', $section_id);
            $stmt->bindParam(':semester', $semester);
            $stmt->bindParam(':status', $status);

            try {
                if ($stmt->execute()) {
                    $message = "Class assignment saved successfully!";
                } else {
                    $error = "Error saving assignment.";
                }
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "A class with this teacher, course, and section combination already exists for this semester.";
                } else {
                    $error = "Database Error: " . $e->getMessage();
                }
            }
        } elseif ($action === 'delete_class') {
            $id = $_POST['id'];
            try {
                $db->beginTransaction();

                // First delete enrollments associated with this class
                $del_enroll = $db->prepare("DELETE FROM student_enrollments WHERE class_id = :id");
                $del_enroll->bindParam(':id', $id);
                $del_enroll->execute();

                // Then delete the class
                $stmt = $db->prepare("DELETE FROM classes WHERE id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->execute();

                $db->commit();
                $message = "Class deleted successfully.";
            } catch (PDOException $e) {
                $db->rollBack();
                if ($e->getCode() == 23000) {
                    $error = "Cannot delete this class because it has existing evaluations or other dependencies.";
                } else {
                    $error = "Deletion Failed: " . $e->getMessage();
                }
            }
        } elseif ($action === 'enroll_students') {
            $assignment_id = $_POST['assignment_id'];
            $section_id = $_POST['section_id']; // Target section

            // Logic: Enroll all active students from the section into this class
            $query = "INSERT IGNORE INTO student_enrollments (student_id, class_id)
                      SELECT id, :class_id
                      FROM users WHERE role = 'student' AND section_id = :section_id AND status = 'active'";

            $stmt = $db->prepare($query);
            $stmt->bindParam(':class_id', $assignment_id);
            $stmt->bindParam(':section_id', $section_id);

            if ($stmt->execute()) {
                $count = $stmt->rowCount();
                $message = "Successfully enrolled $count students into this class.";
            } else {
                $error = "Error enrolling students.";
            }
        } elseif ($action === 'enroll_selected') {
            // Selective enrollment - enroll only selected students
            $assignment_id = $_POST['assignment_id'];
            $student_ids = $_POST['student_ids'] ?? [];

            if (empty($student_ids)) {
                $error = "No students selected for enrollment.";
            } else {
                $enrolled = 0;
                $stmt = $db->prepare("INSERT IGNORE INTO student_enrollments (student_id, class_id) VALUES (:student_id, :class_id)");
                foreach ($student_ids as $sid) {
                    $stmt->bindParam(':student_id', $sid);
                    $stmt->bindParam(':class_id', $assignment_id);
                    if ($stmt->execute()) $enrolled += $stmt->rowCount();
                }
                $message = "Successfully enrolled $enrolled students.";
            }
        } elseif ($action === 'unenroll_student') {
            // Unenroll a single student from a class
            $assignment_id = $_POST['assignment_id'];
            $student_id = $_POST['student_id'];

            $stmt = $db->prepare("DELETE FROM student_enrollments WHERE student_id = :student_id AND class_id = :class_id");
            $stmt->bindParam(':student_id', $student_id);
            $stmt->bindParam(':class_id', $assignment_id);

            if ($stmt->execute()) {
                $message = "Student unenrolled successfully.";
            } else {
                $error = "Error unenrolling student.";
            }
        }
    }
}

// Fetch Dropdowns
$teachers = $db->query("SELECT id, full_name, user_id FROM users WHERE role = 'teacher' AND status = 'active' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);
$courses = $db->query("SELECT id, name, course_code FROM courses WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sections = $db->query("SELECT s.*, d.name as dept_name FROM sections s LEFT JOIN departments d ON s.department_id = d.id ORDER BY d.name, s.name")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Class Assignments (The "Classes")
$query = "
    SELECT c.*, u.full_name as teacher_name, co.name as course_name, co.course_code, s.name as section_name,
           (SELECT COUNT(*) FROM student_enrollments se WHERE se.class_id = c.id) as student_count
    FROM classes c
    JOIN users u ON c.teacher_id = u.id
    JOIN courses co ON c.course_id = co.id
    JOIN sections s ON c.section_id = s.id
    ORDER BY c.semester, co.name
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
    <link rel="stylesheet" href="../includes/form-validator.css">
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
                            <th>Semester</th>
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
                                    <td><?php echo $cls['semester']; ?></td>
                                    <td>
                                        <span class="status-badge active"><?php echo $cls['student_count']; ?> Enrolled</span>
                                        <button class="action-btn manage-enrollment-btn" style="padding: 2px 8px; font-size: 11px; margin-left: 5px;"
                                            data-id="<?php echo $cls['id']; ?>"
                                            data-course="<?php echo htmlspecialchars($cls['course_name']); ?>"
                                            data-section-id="<?php echo $cls['section_id']; ?>"
                                            data-section="<?php echo htmlspecialchars($cls['section_name']); ?>"
                                            title="Manage student enrollment">Manage</button>
                                    </td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $cls['id']; ?>"
                                            data-teacher-id="<?php echo $cls['teacher_id']; ?>"
                                            data-course-id="<?php echo $cls['course_id']; ?>"
                                            data-section-id="<?php echo $cls['section_id']; ?>"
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

    <!-- Enrollment Management Modal -->
    <div id="enrollment-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 600px; max-width: 95%; max-height: 80vh; overflow-y: auto;">
            <span class="close-enrollment-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="enrollment-modal-title">Manage Enrollment</h2>
            <p id="enrollment-modal-subtitle" style="color: #666; margin-bottom: 15px;"></p>

            <form id="enrollment-form" method="POST">
                <input type="hidden" name="action" value="enroll_selected">
                <input type="hidden" name="assignment_id" id="enroll-class-id">

                <div style="margin-bottom: 15px; display: flex; gap: 10px;">
                    <button type="button" id="select-all-btn" class="action-btn" style="padding: 5px 10px;">Select All</button>
                    <button type="button" id="enroll-all-section-btn" class="action-btn" style="padding: 5px 10px; background: #28a745; color: white;">Enroll All from Section</button>
                </div>

                <div id="students-list" style="border: 1px solid #ddd; border-radius: 8px; max-height: 300px; overflow-y: auto;">
                    <p style="padding: 20px; text-align: center; color: #666;">Loading students...</p>
                </div>

                <div class="form-actions" style="margin-top: 20px; display: flex; gap: 10px;">
                    <button type="submit" class="primary-btn" style="flex: 1;">Enroll Selected</button>
                    <button type="button" class="action-btn" onclick="document.getElementById('enrollment-modal').style.display='none'" style="flex: 1;">Close</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('class-modal');
            const enrollmentModal = document.getElementById('enrollment-modal');
            const addBtn = document.getElementById('add-class-btn');
            const closeBtn = document.querySelector('.close-modal');
            const closeEnrollmentBtn = document.querySelector('.close-enrollment-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Assign New Class';
                document.getElementById('form-class-id').value = '';
                document.getElementById('class-form').reset();
                modal.style.display = 'flex';
            });

            closeBtn.addEventListener('click', () => modal.style.display = 'none');
            closeEnrollmentBtn.addEventListener('click', () => enrollmentModal.style.display = 'none');

            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
                if (e.target === enrollmentModal) enrollmentModal.style.display = 'none';
            });

            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Assignment';
                    document.getElementById('form-class-id').value = btn.dataset.id;
                    document.getElementById('form-teacher-id').value = btn.dataset.teacherId;
                    document.getElementById('form-course-id').value = btn.dataset.courseId;
                    document.getElementById('form-section-id').value = btn.dataset.sectionId;
                    document.getElementById('form-semester').value = btn.dataset.semester;
                    modal.style.display = 'flex';
                });
            });

            // Manage Enrollment buttons
            document.querySelectorAll('.manage-enrollment-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const classId = this.dataset.id;
                    const sectionId = this.dataset.sectionId;
                    const courseName = this.dataset.course;
                    const sectionName = this.dataset.section;

                    document.getElementById('enroll-class-id').value = classId;
                    document.getElementById('enrollment-modal-title').textContent = 'Manage Enrollment';
                    document.getElementById('enrollment-modal-subtitle').textContent = courseName + ' - ' + sectionName;

                    // Fetch students via AJAX
                    fetchStudents(classId, sectionId);
                    enrollmentModal.style.display = 'flex';

                    // Store section_id for "Enroll All" button
                    document.getElementById('enroll-all-section-btn').dataset.sectionId = sectionId;
                    document.getElementById('enroll-all-section-btn').dataset.classId = classId;
                });
            });

            // Select All button
            document.getElementById('select-all-btn').addEventListener('click', function() {
                const checkboxes = document.querySelectorAll('#students-list input[type="checkbox"]:not(:checked)');
                checkboxes.forEach(cb => cb.checked = true);
            });

            // Enroll All from Section button
            document.getElementById('enroll-all-section-btn').addEventListener('click', function() {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="enroll_students">
                    <input type="hidden" name="assignment_id" value="${this.dataset.classId}">
                    <input type="hidden" name="section_id" value="${this.dataset.sectionId}">
                `;
                document.body.appendChild(form);
                form.submit();
            });
        });

        function fetchStudents(classId, sectionId) {
            const listContainer = document.getElementById('students-list');
            listContainer.innerHTML = '<p style="padding: 20px; text-align: center; color: #666;">Loading students...</p>';

            // Fetch students from section and their enrollment status
            fetch(`get_students.php?class_id=${classId}&section_id=${sectionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.students.length === 0) {
                        listContainer.innerHTML = '<p style="padding: 20px; text-align: center; color: #666;">No students in this section.</p>';
                        return;
                    }

                    let html = '<table style="width: 100%; border-collapse: collapse;">';
                    html += '<thead><tr style="background: #f1f5f9;"><th style="padding: 10px; text-align: left;">Select</th><th style="padding: 10px; text-align: left;">ID</th><th style="padding: 10px; text-align: left;">Name</th><th style="padding: 10px; text-align: left;">Status</th></tr></thead><tbody>';

                    data.students.forEach(student => {
                        const isEnrolled = student.enrolled;
                        const statusBadge = isEnrolled ?
                            '<span style="background: #d4edda; color: #155724; padding: 2px 8px; border-radius: 4px; font-size: 11px;">Enrolled</span>' :
                            '<span style="background: #f8f9fa; color: #6c757d; padding: 2px 8px; border-radius: 4px; font-size: 11px;">Not Enrolled</span>';

                        const actionBtn = isEnrolled ?
                            `<button type="button" class="unenroll-btn action-btn danger" data-student-id="${student.id}" style="padding: 2px 6px; font-size: 10px;">Unenroll</button>` :
                            `<input type="checkbox" name="student_ids[]" value="${student.id}">`;

                        html += `<tr style="border-bottom: 1px solid #eee;">
                            <td style="padding: 10px;">${actionBtn}</td>
                            <td style="padding: 10px;">${student.user_id}</td>
                            <td style="padding: 10px;">${student.full_name}</td>
                            <td style="padding: 10px;">${statusBadge}</td>
                        </tr>`;
                    });

                    html += '</tbody></table>';
                    listContainer.innerHTML = html;

                    // Attach unenroll handlers
                    document.querySelectorAll('.unenroll-btn').forEach(btn => {
                        btn.addEventListener('click', function() {
                            if (confirm('Unenroll this student?')) {
                                const form = document.createElement('form');
                                form.method = 'POST';
                                form.innerHTML = `
                                    <input type="hidden" name="action" value="unenroll_student">
                                    <input type="hidden" name="assignment_id" value="${classId}">
                                    <input type="hidden" name="student_id" value="${this.dataset.studentId}">
                                `;
                                document.body.appendChild(form);
                                form.submit();
                            }
                        });
                    });
                })
                .catch(err => {
                    listContainer.innerHTML = '<p style="padding: 20px; text-align: center; color: #dc3545;">Error loading students. Try refreshing.</p>';
                });
        }
    </script>
    <script src="../includes/form-validator.js"></script>
    <script>
        new FormValidator('#class-form', {
            teacher_id: [{
                type: 'required',
                message: 'Please select a teacher'
            }],
            course_id: [{
                type: 'required',
                message: 'Please select a course'
            }],
            section_id: [{
                type: 'required',
                message: 'Please select a section'
            }]
        });
    </script>
</body>

</html>