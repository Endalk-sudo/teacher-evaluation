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

// Get current evaluation period status
$period_query = "SELECT * FROM evaluation_periods WHERE status = 'open' ORDER BY created_at DESC LIMIT 1";
$stmt = $db->prepare($period_query);
$stmt->execute();
$current_period = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if current period is open or closed
$is_evaluation_open = false;
$period_status = 'unknown';
if ($current_period) {
    $is_evaluation_open = ($current_period['status'] === 'open');
    $period_status = $current_period['status'];
}

// Get teacher's assigned classes with academic year info
$classes_query = "
    SELECT cl.id as class_id, cl.name as class_name,
           ay.year_name as academic_year, cl.semester,
           co.name as course_name, co.course_code,
           d.name as department_name,
           (SELECT COUNT(*) FROM student_enrollments se WHERE se.class_id = cl.id) as student_count
    FROM classes cl
    JOIN academic_years ay ON cl.academic_year_id = ay.id
    JOIN courses co ON cl.course_id = co.id
    JOIN departments d ON cl.teacher_id = u.id AND u.department_id = d.id
    JOIN users u ON cl.teacher_id = u.id
    WHERE cl.teacher_id = :teacher_id AND cl.status = 'active'
    ORDER BY ay.start_date DESC
";

$stmt = $db->prepare($classes_query);
$stmt->bindParam(':teacher_id', $user_id);
$stmt->execute();
$classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get evaluation summary for this teacher (only if period is closed)
$eval_summary = null;
$class_evaluations = [];

if (!$is_evaluation_open && $current_period) {
    // Get overall summary
    $eval_summary_query = "
        SELECT
            COUNT(DISTINCT e.id) as total_evaluations,
            AVG(CASE WHEN ea.is_na = 1 THEN NULL ELSE ea.rating_value END) as overall_avg_rating,
            COUNT(DISTINCT e.student_id) as unique_students
        FROM evaluations e
        LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
        WHERE e.teacher_id = :teacher_id
        AND e.evaluation_period_id = :period_id
        AND e.is_submitted = 1
    ";
    
    $stmt = $db->prepare($eval_summary_query);
    $stmt->bindParam(':teacher_id', $user_id);
    $stmt->bindParam(':period_id', $current_period['id']);
    $stmt->execute();
    $eval_summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // Get per-class evaluation averages
    $class_eval_query = "
        SELECT
            cl.id as class_id,
            cl.name as class_name,
            co.course_code,
            co.name as course_name,
            COUNT(DISTINCT e.id) as evaluation_count,
            AVG(CASE WHEN ea.is_na = 1 THEN NULL ELSE ea.rating_value END) as avg_rating
        FROM classes cl
        JOIN courses co ON cl.course_id = co.id
        LEFT JOIN evaluations e ON e.class_id = cl.id AND e.teacher_id = :teacher_id
            AND e.evaluation_period_id = :period_id AND e.is_submitted = 1
        LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
        WHERE cl.teacher_id = :teacher_id2 AND cl.status = 'active'
        GROUP BY cl.id, cl.name, co.course_code, co.name
    ";
    
    $stmt = $db->prepare($class_eval_query);
    $stmt->bindParam(':teacher_id', $user_id);
    $stmt->bindParam(':period_id', $current_period['id']);
    $stmt->bindParam(':teacher_id2', $user_id);
    $stmt->execute();
    $class_evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get previous period for trend comparison
$prev_avg_rating = null;
if ($current_period) {
    $prev_period_query = "
        SELECT * FROM evaluation_periods 
        WHERE id != :current_id AND status = 'closed'
        ORDER BY end_date DESC LIMIT 1
    ";
    $stmt = $db->prepare($prev_period_query);
    $stmt->bindParam(':current_id', $current_period['id']);
    $stmt->execute();
    $prev_period = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($prev_period) {
        $prev_eval_query = "
            SELECT AVG(CASE WHEN ea.is_na = 1 THEN NULL ELSE ea.rating_value END) as avg_rating
            FROM evaluations e
            JOIN evaluation_answers ea ON e.id = ea.evaluation_id
            WHERE e.teacher_id = :teacher_id
            AND e.evaluation_period_id = :period_id
            AND e.is_submitted = 1
        ";
        $stmt = $db->prepare($prev_eval_query);
        $stmt->bindParam(':teacher_id', $user_id);
        $stmt->bindParam(':period_id', $prev_period['id']);
        $stmt->execute();
        $prev_result = $stmt->fetch(PDO::FETCH_ASSOC);
        $prev_avg_rating = $prev_result['avg_rating'];
    }
}

// Calculate trend
$trend = null;
if ($prev_avg_rating && $eval_summary && $eval_summary['overall_avg_rating']) {
    $diff = $eval_summary['overall_avg_rating'] - $prev_avg_rating;
    if ($diff > 0.1) {
        $trend = 'up';
    } elseif ($diff < -0.1) {
        $trend = 'down';
    } else {
        $trend = 'stable';
    }
}

// Get recent feedback comments (anonymous, random order)
$recent_comments = [];
if (!$is_evaluation_open && $current_period) {
    $comments_query = "
        SELECT e.additional_comments, cl.name as class_name, co.name as course_name,
               e.submitted_at
        FROM evaluations e
        JOIN classes cl ON e.class_id = cl.id
        JOIN courses co ON cl.course_id = co.id
        WHERE e.teacher_id = :teacher_id
        AND e.evaluation_period_id = :period_id
        AND e.is_submitted = 1
        AND e.additional_comments IS NOT NULL AND e.additional_comments != ''
        ORDER BY RAND()
        LIMIT 5
    ";
    $stmt = $db->prepare($comments_query);
    $stmt->bindParam(':teacher_id', $user_id);
    $stmt->bindParam(':period_id', $current_period['id']);
    $stmt->execute();
    $recent_comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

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

// Helper function for star display
function renderStars($rating, $max = 5)
{
    $full_stars = floor($rating);
    $has_half = ($rating - $full_stars) >= 0.5;
    $empty_stars = $max - $full_stars - ($has_half ? 1 : 0);
    
    $html = '';
    for ($i = 0; $i < $full_stars; $i++) {
        $html .= '<span class="star filled">★</span>';
    }
    if ($has_half) {
        $html .= '<span class="star half">★</span>';
    }
    for ($i = 0; $i < $empty_stars; $i++) {
        $html .= '<span class="star">★</span>';
    }
    return $html;
}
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
            
            <!-- Profile Section -->
            <div class="teacher-profile-detaile-container">
                <div class="teacher-profile-content">
                    <p><strong><?php echo htmlspecialchars($teacher['full_name']); ?></strong></p>
                    <p>Teacher ID: <?php echo htmlspecialchars($teacher['user_id']); ?></p>
                    <p>Department: <?php echo htmlspecialchars(getDepartmentName($db, $teacher['department_id'])); ?></p>
                    <p>Email: <?php echo htmlspecialchars($teacher['email']); ?></p>
                </div>
                <div class="teacher-profile-img-layer">
                    <img src="<?php echo htmlspecialchars($teacher['profile_pic'] ?? '../img/profile.png'); ?>" alt="Profile Picture">
                </div>
            </div>

            <!-- Evaluation Period Status Banner -->
            <div class="evaluation-status-banner <?php echo $is_evaluation_open ? 'status-open' : 'status-closed'; ?>">
                <div class="status-icon">
                    <?php if ($is_evaluation_open): ?>
                        <span class="icon">🔓</span>
                    <?php else: ?>
                        <span class="icon">🔒</span>
                    <?php endif; ?>
                </div>
                <div class="status-content">
                    <h3>Evaluation Period: <?php echo ucfirst($period_status); ?></h3>
                    <?php if ($is_evaluation_open): ?>
                        <p>Students are currently submitting evaluations. Results will be available after the period closes.</p>
                    <?php else: ?>
                        <p>Evaluation results are now available for viewing.</p>
                    <?php endif; ?>
                    <?php if ($current_period): ?>
                        <p class="period-dates">
                            <?php echo date('M j, Y', strtotime($current_period['start_date'])); ?> - 
                            <?php echo date('M j, Y', strtotime($current_period['end_date'])); ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="dashboard-stats">
                <div class="stat-card">
                    <h3><?php echo number_format((float)($eval_summary['overall_avg_rating'] ?? 0), 1); ?>/5</h3>
                    <p>Average Rating</p>
                    <?php if ($trend && $eval_summary): ?>
                        <span class="trend-badge trend-<?php echo $trend; ?>">
                            <?php if ($trend === 'up'): ?>↑ Improved
                            <?php elseif ($trend === 'down'): ?>↓ Declined
                            <?php else: ?>→ Stable<?php endif; ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="stat-card">
                    <h3><?php echo count($classes); ?></h3>
                    <p>Classes</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo array_sum(array_column($classes, 'student_count')); ?></h3>
                    <p>Students</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo number_format((float)($eval_summary['total_evaluations'] ?? 0), 0); ?></h3>
                    <p>Evaluations</p>
                </div>
            </div>

            <!-- Results Section (Only visible when period is closed) -->
            <?php if (!$is_evaluation_open && $eval_summary): ?>
                <div class="results-section">
                    <h2>Evaluation Results</h2>
                    
                    <!-- Class-by-Class Results -->
                    <div class="results-grid">
                        <?php foreach ($class_evaluations as $class_eval): ?>
                            <div class="result-card">
                                <div class="result-header">
                                    <h4><?php echo htmlspecialchars($class_eval['course_code']); ?></h4>
                                    <span class="result-subject"><?php echo htmlspecialchars($class_eval['course_name']); ?></span>
                                </div>
                                <div class="result-rating">
                                    <span class="rating-value"><?php echo number_format((float)($class_eval['avg_rating'] ?? 0), 1); ?></span>
                                    <span class="rating-stars"><?php echo renderStars($class_eval['avg_rating'] ?? 0); ?></span>
                                </div>
                                <p class="result-count"><?php echo $class_eval['evaluation_count']; ?> responses</p>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Anonymous Comments -->
                    <?php if (count($recent_comments) > 0): ?>
                        <div class="comments-section">
                            <h3>Student Feedback (Anonymous)</h3>
                            <div class="comments-list">
                                <?php foreach ($recent_comments as $comment): ?>
                                    <div class="comment-item">
                                        <div class="comment-class"><?php echo htmlspecialchars($comment['class_name'] . ' - ' . $comment['course_name']); ?></div>
                                        <p class="comment-text">"<?php echo htmlspecialchars($comment['additional_comments']); ?>"</p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Classes Section -->
            <div class="courses-section">
                <h2>My Classes</h2>
                <?php if (count($classes) > 0): ?>
                    <div class="courses-grid">
                        <?php foreach ($classes as $course): ?>
                            <div class="course-card">
                                <div class="course-header">
                                    <h3><?php echo htmlspecialchars($course['course_code']); ?></h3>
                                    <span class="course-dept"><?php echo htmlspecialchars($course['department_name']); ?></span>
                                </div>
                                <p class="course-name"><?php echo htmlspecialchars($course['class_name']); ?></p>
                                <p class="course-subject"><?php echo htmlspecialchars($course['course_name']); ?></p>
                                <div class="course-meta">
                                    <span class="meta-item">📅 <?php echo htmlspecialchars($course['academic_year']); ?></span>
                                    <span class="meta-item">📝 <?php echo htmlspecialchars($course['semester']); ?></span>
                                    <span class="meta-item">👥 <?php echo $course['student_count']; ?> Students</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-state">No classes assigned yet.</p>
                <?php endif; ?>
            </div>

        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

</body>

</html>
