<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is student
checkRole('student');

$database = new Database();
$db = $database->getConnection();

// Get student information
$user_id = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

// Get student's enrolled courses and teachers
$teachers_query = "
    SELECT DISTINCT u.user_id, u.full_name, u.email, u.id as teacher_id_pk, c.name as course_name, c.course_code, d.name as department_name, u.profile_pic
    FROM student_enrollments se
    JOIN courses c ON se.course_id = c.id
    JOIN teacher_assignments ta ON ta.course_id = c.id AND ta.section_id = se.section_id
    JOIN users u ON ta.teacher_id = u.id
    JOIN departments d ON u.department_id = d.id
    WHERE se.student_id = :student_id 
    AND se.status = 'enrolled'
    AND u.role = 'teacher'
";

$stmt = $db->prepare($teachers_query);
$stmt->bindParam(':student_id', $user_id);
$stmt->execute();
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Re-fetch submitted evals with course_id for better matching
$submitted_raw_query = "SELECT course_id, teacher_id FROM evaluations WHERE student_id = :student_id AND status = 'submitted'";
$stmt = $db->prepare($submitted_raw_query);
$stmt->bindParam(':student_id', $user_id);
$stmt->execute();
$submitted_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

$submitted_pairs = [];
foreach ($submitted_raw as $eval) {
    $submitted_pairs[] = $eval['course_id'] . '_' . $eval['teacher_id'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=7">
    <link rel="stylesheet" href="my-teachers.css?v=7">
    <title>My Teachers - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

        <main class="my-teachers-main">
            <h1>My Teachers</h1>
            <div class="page-header-actions">
                <p>Here are the teachers you are currently taking courses from:</p>
                <div class="search-container">
                    <input type="text" id="teacher-search" placeholder="Search by name or course...">
                </div>
            </div>

            <?php if (count($teachers) > 0): ?>
                <div class="teachers-grid">
                    <?php foreach ($teachers as $teacher): ?>
                        <div class="teacher-card">
                            <div class="teacher-info">
                                <div class="teacher-img-layer">
                                    <img src="<?php echo getAvatarUrl($teacher['profile_pic'], $teacher['full_name']); ?>" alt="Teacher Profile">
                                </div>
                                <div class="teacher-details">
                                    <h3><?php echo htmlspecialchars($teacher['full_name']); ?></h3>
                                    <p><strong>Teacher ID:</strong> <?php echo htmlspecialchars($teacher['user_id']); ?></p>
                                    <p><strong>Department:</strong> <?php echo htmlspecialchars($teacher['department_name']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($teacher['email']); ?></p>
                                </div>
                            </div>

                            <div class="teacher-courses">
                                <h4>Courses:</h4>
                                <ul class="course-eval-list">
                                    <?php
                                    // Get courses for this specific teacher
                                    $course_query = "
                                        SELECT c.id as course_id, c.name, c.course_code
                                        FROM student_enrollments se
                                        JOIN courses c ON se.course_id = c.id
                                        JOIN teacher_assignments ta ON ta.course_id = c.id AND ta.section_id = se.section_id
                                        WHERE se.student_id = :student_id 
                                        AND ta.teacher_id = :teacher_id
                                        AND se.status = 'enrolled'
                                    ";
                                    $course_stmt = $db->prepare($course_query);
                                    $course_stmt->bindParam(':student_id', $user_id);
                                    $course_stmt->bindParam(':teacher_id', $teacher['teacher_id_pk']);
                                    $course_stmt->execute();
                                    $courses = $course_stmt->fetchAll(PDO::FETCH_ASSOC);

                                    foreach ($courses as $course):
                                        $course_pair = $course['course_id'] . '_' . $teacher['teacher_id_pk'];
                                        $is_course_evaluated = in_array($course_pair, $submitted_pairs);
                                    ?>
                                        <li class="course-item">
                                            <span class="course-info"><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['name']); ?></span>
                                            <?php if ($is_course_evaluated): ?>
                                                <span class="status-tag evaluated">✓ Done</span>
                                            <?php else: ?>
                                                <a href="evaluation-page.php?course_id=<?php echo $course['course_id']; ?>&teacher_id=<?php echo $teacher['teacher_id_pk']; ?>" class="mini-eval-btn">Evaluate</a>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-teachers">
                    <p>You are not currently enrolled in any courses with teachers.</p>
                </div>
            <?php endif; ?>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

    <script src="my-teachers.js"></script>
</body>

</html>