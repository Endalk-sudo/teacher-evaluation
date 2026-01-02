<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is teacher
checkRole('teacher');

$database = new Database();
$db = $database->getConnection();

// Get teacher information
$user_id = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

// Get teacher's assigned courses
$courses_query = "
    SELECT c.course_code, c.name as course_name, s.name as section_name, 
           COUNT(se.student_id) as student_count
    FROM teacher_assignments ta
    JOIN courses c ON ta.course_id = c.id
    JOIN sections s ON ta.section_id = s.id
    LEFT JOIN student_enrollments se ON se.course_id = c.id AND se.section_id = s.id
    WHERE ta.teacher_id = :teacher_id AND ta.status = 'active'
    GROUP BY c.id, s.id
";

$stmt = $db->prepare($courses_query);
$stmt->bindParam(':teacher_id', $user_id);
$stmt->execute();
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent evaluations for this teacher
$evaluations_query = "
    SELECT e.*, u.full_name as student_name, c.name as course_name, c.course_code,
           AVG(ea.rating_value) as avg_rating
    FROM evaluations e
    JOIN users u ON e.student_id = u.id
    JOIN courses c ON e.course_id = c.id
    LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
    WHERE e.teacher_id = :teacher_id 
    AND e.status = 'submitted'
    GROUP BY e.id
    ORDER BY e.submitted_at DESC
    LIMIT 5
";

$stmt = $db->prepare($evaluations_query);
$stmt->bindParam(':teacher_id', $user_id);
$stmt->execute();
$recent_evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get average rating across all evaluations
$avg_rating_query = "
    SELECT AVG(ea.rating_value) as overall_avg_rating
    FROM evaluations e
    JOIN evaluation_answers ea ON e.id = ea.evaluation_id
    WHERE e.teacher_id = :teacher_id AND e.status = 'submitted'
";

$stmt = $db->prepare($avg_rating_query);
$stmt->bindParam(':teacher_id', $user_id);
$stmt->execute();
$overall_avg_rating = $stmt->fetch(PDO::FETCH_ASSOC)['overall_avg_rating'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=6">
    <link rel="stylesheet" href="dashboard.css?v=6">
    <title>Teacher Dashboard - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_teacher.php'; ?>

        <main class="teacher-dashboard-main">
            <h1 class="teacher-welcome-message">Welcome <?php echo htmlspecialchars($_SESSION['user_fullname'] ?? 'Teacher'); ?>, 👋</h1>
            <div class="teacher-profile-detaile-container">
                <div class="teacher-profile-content">
                    <p><?php echo htmlspecialchars($teacher['full_name']); ?></p>
                    <p>Teacher ID: <?php echo htmlspecialchars($teacher['user_id']); ?></p>
                    <p>Department: <?php echo htmlspecialchars(getDepartmentName($db, $teacher['department_id'])); ?></p>
                    <p>Email: <?php echo htmlspecialchars($teacher['email']); ?></p>
                </div>
                <div class="teacher-profile-img-layer">
                    <img src="<?php echo htmlspecialchars($teacher['profile_pic']); ?>" alt="Profile Picture">
                </div>
            </div>

            <div class="dashboard-stats">
                <div class="stat-card">
                    <h3><?php echo number_format((float)$overall_avg_rating, 1); ?>/5</h3>
                    <p>Average Rating</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo count($courses); ?></h3>
                    <p>Courses</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo array_sum(array_column($courses, 'student_count')); ?></h3>
                    <p>Students</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo count($recent_evaluations); ?></h3>
                    <p>Recent Evaluations</p>
                </div>
            </div>

            <div class="courses-section">
                <h2>My Courses</h2>
                <?php if (count($courses) > 0): ?>
                    <div class="courses-grid">
                        <?php foreach ($courses as $course): ?>
                            <div class="course-card">
                                <h3><?php echo htmlspecialchars($course['course_code']); ?></h3>
                                <p><?php echo htmlspecialchars($course['course_name']); ?></p>
                                <p>Section: <?php echo htmlspecialchars($course['section_name']); ?></p>
                                <p>Students: <?php echo $course['student_count']; ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No courses assigned yet.</p>
                <?php endif; ?>
            </div>

            <div class="recent-evaluations-section">
                <h2>Recent Evaluations</h2>
                <?php if (count($recent_evaluations) > 0): ?>
                    <div class="evaluations-list">
                        <?php foreach ($recent_evaluations as $eval): ?>
                            <div class="evaluation-item">
                                <div class="evaluation-header">
                                    <h4><?php echo htmlspecialchars($eval['course_code'] . ' - ' . $eval['course_name']); ?></h4>
                                    <p>Student: <?php echo htmlspecialchars($eval['student_name']); ?></p>
                                    <p>Rating: <?php echo number_format($eval['avg_rating'], 1); ?>/5</p>
                                    <p>Submitted: <?php echo date('M j, Y', strtotime($eval['submitted_at'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No recent evaluations yet.</p>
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
    if (!$dept_id) return 'N/A';
    $stmt = $db->prepare("SELECT name FROM departments WHERE id = :dept_id");
    $stmt->bindParam(':dept_id', $dept_id);
    $stmt->execute();
    $dept = $stmt->fetch(PDO::FETCH_ASSOC);
    return $dept ? $dept['name'] : 'N/A';
}
?>