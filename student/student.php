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

// Get active evaluation period and deadline
$period_stmt = $db->query("SELECT * FROM evaluation_periods WHERE status = 'active' LIMIT 1");
$active_period = $period_stmt->fetch(PDO::FETCH_ASSOC);

$days_left = null;
if ($active_period) {
    $end_date = new DateTime($active_period['end_date']);
    $today = new DateTime();
    $interval = $today->diff($end_date);
    $days_left = $interval->format('%r%a');
}

// Progress calculation
$total_to_evaluate = count($enrolled_courses);
$completed_evals_count = count($submitted_evals);
$progress_percent = $total_to_evaluate > 0 ? round(($completed_evals_count / $total_to_evaluate) * 100) : 0;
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
                <div class="profile-main-info">
                    <div class="student-profile-img-layer">
                        <img src="<?php echo getAvatarUrl($student['profile_pic'], $student['full_name']); ?>" alt="Profile Picture">
                    </div>
                    <div class="student-profile-content">
                        <h2 class="student-name"><?php echo htmlspecialchars($student['full_name']); ?></h2>
                        <p class="student-id">ID: <?php echo htmlspecialchars($student['user_id']); ?></p>
                        <div class="student-badges">
                            <span class="badge program"><?php echo htmlspecialchars($student['department_id'] ? getDepartmentName($db, $student['department_id']) : 'N/A'); ?></span>
                            <span class="badge section">Section: <?php echo htmlspecialchars($student['section_id'] ? getSectionName($db, $student['section_id']) : 'N/A'); ?></span>
                        </div>
                    </div>
                </div>
                <div class="profile-stats-grid">
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $total_to_evaluate; ?></span>
                        <span class="stat-label">Total Courses</span>
                    </div>
                    <div class="stat-item highlight">
                        <span class="stat-value"><?php echo $completed_evals_count; ?>/<?php echo $total_to_evaluate; ?></span>
                        <span class="stat-label">Completed</span>
                    </div>
                </div>
            </div>

            <div class="dashboard-stats-row">
                <div class="stat-card progress-card">
                    <div class="card-header">
                        <h3>Evaluation Progress</h3>
                        <span class="percentage"><?php echo $progress_percent; ?>%</span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar" style="width: <?php echo $progress_percent; ?>%;"></div>
                    </div>
                    <p class="stat-hint"><?php echo $completed_evals_count; ?> of <?php echo $total_to_evaluate; ?> teachers evaluated</p>
                </div>

                <div class="stat-card deadline-card <?php echo ($days_left !== null && $days_left <= 3) ? 'urgent' : ''; ?>">
                    <div class="card-header">
                        <h3>Current Period</h3>
                        <span class="status-icon">📅</span>
                    </div>
                    <?php if ($active_period): ?>
                        <p class="period-name"><?php echo htmlspecialchars($active_period['name']); ?></p>
                        <p class="deadline-text">
                            <?php if ($days_left > 0): ?>
                                <strong><?php echo $days_left; ?> Days</strong> left to submit
                            <?php elseif ($days_left == 0): ?>
                                <strong>Last Day</strong> to submit!
                            <?php else: ?>
                                <span class="expired">Period Ended</span>
                            <?php endif; ?>
                        </p>
                    <?php else: ?>
                        <p class="no-period">No active evaluation period</p>
                    <?php endif; ?>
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
                                    <a href="evaluation-page.php?course_id=<?php echo $course['course_id']; ?>&teacher_id=<?php echo $course['teacher_id_pk']; ?>">Evaluate</a>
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