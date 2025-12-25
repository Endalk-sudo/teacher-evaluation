<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

// Include database configuration
require_once '../backend/config.php';

// Get user information from session
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$user_fullname = $_SESSION['user_fullname'];

// If user is not a teacher, redirect
if ($user_role !== 'teacher') {
    header("Location: ../index.php");
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get teacher information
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
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="dashboard.css">
    <title>Teacher Dashboard - Teacher Evaluation System</title>
</head>
<body>
    <header class="header-container">
        <div class="app-name">
            <a href="/">
                <span>🧑‍🏫 T-E System</span>
            </a>
        </div>

        <div class="profile-container">
            <div class="profile">
                <div class="img-layer">
                    <img class="img" src="<?php echo htmlspecialchars($teacher['profile_pic']); ?>" alt="Profile">
                </div>
                <span><?php echo htmlspecialchars($user_fullname); ?>
                    <ul class="profile-items">
                        <li class="profile-item"><a class="profile-link" href="../auth/logout.php">Log Out</a></li>
                        <li class="profile-item"><a class="profile-link" href="settings.php">Settings</a></li>
                        <li class="profile-item"><a class="profile-link" href="#">Help</a></li>
                    </ul>
                </span>
            </div>
        </div>
    </header>

    <section class="main-content">
        <aside class="sidebar">
            <ul class="nav-list">
                <li class="nav-item">
                    <label class="aside-menu-label"><strong>Teacher</strong></label>
                    <ul class="aside-menu">
                        <li class="menu-item"><a href="dashboard.php" class="menu-link active">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M277.8 8.6c-12.3-11.4-31.3-11.4-43.5 0l-224 208c-9.6 9-12.8 22.9-8 35.1S18.8 272 32 272l16 0 0 176c0 35.3 28.7 64 64 64l288 0c35.3 0 64-28.7 64-64l0-176 16 0c13.2 0 25-8.1 29.8-20.3s1.6-26.2-8-35.1l-224-208zM240 320l32 0c26.5 0 48 21.5 48 48l0 96-128 0 0-96c0-26.5 21.5-48 48-48z"/>
                                </svg>
                                Dashboard (Home)</a></li>
                        <li class="menu-item"><a href="results.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                                    <path d="M448 96c0-35.3-28.7-64-64-64L64 32C28.7 32 0 60.7 0 96L0 416c0 35.3 28.7 64 64 64l320 0c35.3 0 64-28.7 64-64l0-320zM256 152c0 13.3-10.7 24-24 24l-112 0c-13.3 0-24-10.7-24-24s10.7-24 24-24l112 0c13.3 0 24 10.7 24 24zm72 80c13.3 0 24 10.7 24 24s-10.7 24-24 24l-208 0c-13.3 0-24-10.7-24-24s10.7-24 24-24l208 0zM192 360c0 13.3-10.7 24-24 24l-48 0c-13.3 0-24-10.7-24-24s10.7-24 24-24l48 0c13.3 0 24 10.7 24 24z"/>
                                </svg>My Evaluation Results</a></li>
                        <li class="menu-item"><a href="settings.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M195.1 9.5C198.1-5.3 211.2-16 226.4-16l59.8 0c15.2 0 28.3 10.7 31.3 25.5L332 79.5c14.1 6 27.3 13.7 39.3 22.8l67.8-22.5c14.4-4.8 30.2 1.2 37.8 14.4l29.9 51.8c7.6 13.2 4.9 29.8-6.5 39.9L447 233.3c.9 7.4 1.3 15 1.3 22.7s-.5 15.3-1.3 22.7l53.4 47.5c11.4 10.1 14 26.8 6.5 39.9l-29.9 51.8c-7.6 13.1-23.4 19.2-37.8 14.4l-67.8-22.5c-12.1 9.1-25.3 16.7-39.3 22.8l-14.4 69.9c-3.1 14.9-16.2 25.5-31.3 25.5l-59.8 0c-15.2 0-28.3-10.7-31.3-25.5l-14.4-69.9c-14.1-6-27.2-13.7-39.3-22.8L73.5 432.3c-14.4 4.8-30.2-1.2-37.8-14.4L5.8 366.1c-7.6-13.2-4.9-29.8 6.5-39.9l53.4-47.5c-.9-7.4-1.3-15-1.3-22.7s.5-15.3 1.3-22.7L12.3 185.8c-11.4-10.1-14-26.8-6.5-39.9L35.7 94.1c7.6-13.2 23.4-19.2 37.8-14.4l67.8 22.5c12.1-9.1 25.3-16.7 39.3-22.8L195.1 9.5zM256.3 336a80 80 0 1 0 -.6-160 80 80 0 1 0 .6 160z"/>
                                </svg>Settings</a></li>
                    </ul>
                </li>
            </ul>
        </aside>

        <main class="teacher-dashboard-main">
            <h1 class="teacher-welcome-message">Welcome <?php echo htmlspecialchars($user_fullname); ?>, 👋</h1>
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
                    <h3><?php echo number_format($overall_avg_rating, 1); ?>/5</h3>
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
    
    <script src="dashboard.js"></script>
</body>
</html>

<?php
// Helper function to get department name
function getDepartmentName($db, $dept_id) {
    if (!$dept_id) return 'N/A';
    $stmt = $db->prepare("SELECT name FROM departments WHERE id = :dept_id");
    $stmt->bindParam(':dept_id', $dept_id);
    $stmt->execute();
    $dept = $stmt->fetch(PDO::FETCH_ASSOC);
    return $dept ? $dept['name'] : 'N/A';
}
?>