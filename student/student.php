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
$enrolled_courses_query = "
    SELECT se.*, c.name as course_name, c.course_code, u.full_name as teacher_name, u.user_id as teacher_id, u.id as teacher_id_pk
    FROM student_enrollments se
    JOIN courses c ON se.course_id = c.id
    JOIN teacher_assignments ta ON ta.course_id = c.id AND ta.section_id = se.section_id
    JOIN users u ON ta.teacher_id = u.id
    WHERE se.student_id = :student_id 
    AND se.status = 'enrolled'
";

$stmt = $db->prepare($enrolled_courses_query);
$stmt->bindParam(':student_id', $user_id);
$stmt->execute();
$enrolled_courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get already submitted evaluations to know which ones are pending
$submitted_evals_query = "
    SELECT e.course_id, e.teacher_id 
    FROM evaluations e 
    WHERE e.student_id = :student_id AND e.status = 'submitted'
";

$stmt = $db->prepare($submitted_evals_query);
$stmt->bindParam(':student_id', $user_id);
$stmt->execute();
$submitted_evals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Create an array of submitted course-teacher pairs
$submitted_pairs = [];
foreach ($submitted_evals as $eval) {
    $submitted_pairs[] = $eval['course_id'] . '_' . $eval['teacher_id'];
}

// Filter out already evaluated courses
$pending_evaluations = [];
foreach ($enrolled_courses as $course) {
    $pair = $course['course_id'] . '_' . $course['teacher_id_pk'];
    if (!in_array($pair, $submitted_pairs)) {
        $pending_evaluations[] = $course;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=7">
    <link rel="stylesheet" href="student.css?v=7">
    <title>Student Dashboard - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

        <main class="student-dashboard-main">
            <h1 class="student-welcome-message">Welcome <?php echo htmlspecialchars($_SESSION['user_fullname'] ?? 'Student'); ?>, 👋</h1>
            <div class="student-profile-detaile-container">
                <div class="student-profile-content">
                    <p><?php echo htmlspecialchars($student['full_name']); ?></p>
                    <p>Student ID: <?php echo htmlspecialchars($student['user_id']); ?></p>
                    <p>Program: <?php echo htmlspecialchars($student['department_id'] ? getDepartmentName($db, $student['department_id']) : 'N/A'); ?></p>
                    <p>Email: <?php echo htmlspecialchars($student['email']); ?></p>
                    <p>Section: <?php echo htmlspecialchars($student['section_id'] ? getSectionName($db, $student['section_id']) : 'N/A'); ?></p>
                </div>
                <div class="student-profile-img-layer">
                    <img src="<?php echo htmlspecialchars($student['profile_pic']); ?>" alt="Profile Picture">
                </div>
            </div>

            <div class="evaluation-list-container">
                <h3>Pending Evaluations</h3>
                <?php if (count($pending_evaluations) > 0): ?>
                    <div class="evaluation-lists">
                        <?php foreach ($pending_evaluations as $course): ?>
                            <div class="evaluation-card">
                                <p><?php echo htmlspecialchars($course['course_name']); ?> - <?php echo htmlspecialchars($course['teacher_name']); ?></p>
                                <button class="evaluate-btn">
                                    <a href="evaluation-page.php?course_id=<?php echo $course['course_id']; ?>&teacher_id=<?php echo $course['teacher_id']; ?>">Evaluate</a>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="no-evaluations">No pending evaluations. All your evaluations are up to date!</p>
                <?php endif; ?>
            </div>

            <div class="evaluation-list-container">
                <h3>Completed Evaluations</h3>
                <?php
                $completed_count = count($submitted_evals);
                if ($completed_count > 0):
                ?>
                    <p>You have completed <?php echo $completed_count; ?> evaluation(s).</p>
                    <a href="completed-evaluations.php" class="view-all-link">View All Completed Evaluations</a>
                <?php else: ?>
                    <p>No evaluations completed yet.</p>
                <?php endif; ?>
            </div>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

</body>

</html>

<?php
// Helper function to get department name
function getDepartmentName($db, $dept_id)
{
    $stmt = $db->prepare("SELECT name FROM departments WHERE id = :dept_id");
    $stmt->bindParam(':dept_id', $dept_id);
    $stmt->execute();
    $dept = $stmt->fetch(PDO::FETCH_ASSOC);
    return $dept ? $dept['name'] : 'N/A';
}

// Helper function to get section name
function getSectionName($db, $section_id)
{
    $stmt = $db->prepare("SELECT name FROM sections WHERE id = :section_id");
    $stmt->bindParam(':section_id', $section_id);
    $stmt->execute();
    $section = $stmt->fetch(PDO::FETCH_ASSOC);
    return $section ? $section['name'] : 'N/A';
}
?>