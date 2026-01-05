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

// Check if results are available (period must be closed)
$results_available = false;
$period_status = 'unknown';

if ($current_period) {
    $period_status = $current_period['status'];
    $results_available = ($period_status === 'closed');
}

// Get all evaluation periods for the teacher
$periods_query = "SELECT * FROM evaluation_periods WHERE status = 'closed' ORDER BY end_date DESC";
$stmt = $db->prepare($periods_query);
$stmt->execute();
$all_periods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected period (from URL param or current closed period)
$selected_period_id = null;
if (isset($_GET['period_id']) && is_numeric($_GET['period_id'])) {
    $selected_period_id = (int)$_GET['period_id'];
} elseif ($current_period && $current_period['status'] === 'closed') {
    $selected_period_id = $current_period['id'];
}

// Get detailed results for selected period
$detailed_results = [];
if ($selected_period_id) {
    // Get per-class detailed results with criteria breakdown
    $class_results_query = "
        SELECT
            cl.id as class_id,
            cl.name as class_name,
            co.course_code,
            co.name as course_name,
            d.name as department_name,
            (SELECT COUNT(*) FROM student_enrollments se WHERE se.class_id = cl.id) as total_students,
            COUNT(DISTINCT e.id) as evaluation_count,
            ROUND((COUNT(DISTINCT e.id) * 100.0 / NULLIF((SELECT COUNT(*) FROM student_enrollments se WHERE se.class_id = cl.id), 0)), 1) as response_rate
        FROM classes cl
        JOIN courses co ON cl.course_id = co.id
        JOIN users u ON cl.teacher_id = u.id
        JOIN departments d ON u.department_id = d.id
        LEFT JOIN evaluations e ON e.class_id = cl.id AND e.teacher_id = :teacher_id
            AND e.evaluation_period_id = :period_id AND e.is_submitted = 1
        WHERE cl.teacher_id = :teacher_id2 AND cl.status = 'active'
        GROUP BY cl.id, cl.name, co.course_code, co.name, d.name
        ORDER BY cl.name ASC
    ";
    
    $stmt = $db->prepare($class_results_query);
    $stmt->bindParam(':teacher_id', $user_id);
    $stmt->bindParam(':teacher_id2', $user_id);
    $stmt->bindParam(':period_id', $selected_period_id);
    $stmt->execute();
    $class_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get criteria-level averages for this period
    $criteria_results_query = "
        SELECT
            ec.id as criteria_id,
            ec.title as criteria_name,
            ec.description,
            AVG(CASE WHEN ea.is_na = 1 THEN NULL ELSE ea.rating_value END) as avg_rating,
            COUNT(CASE WHEN ea.rating_value IS NOT NULL AND ea.is_na = 0 THEN 1 END) as rating_count,
            COUNT(CASE WHEN ea.is_na = 1 THEN 1 END) as na_count
        FROM evaluation_criteria ec
        LEFT JOIN evaluation_answers ea ON ec.id = ea.criterion_id
        LEFT JOIN evaluations e ON ea.evaluation_id = e.id
        WHERE e.teacher_id = :teacher_id
            AND e.evaluation_period_id = :period_id2
            AND e.is_submitted = 1
        GROUP BY ec.id, ec.title, ec.description, ec.order_number
        ORDER BY ec.order_number ASC
    ";
    
    $stmt = $db->prepare($criteria_results_query);
    $stmt->bindParam(':teacher_id', $user_id);
    $stmt->bindParam(':period_id2', $selected_period_id);
    $stmt->execute();
    $criteria_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculate overall average
    $overall_query = "
        SELECT
            COUNT(DISTINCT e.id) as total_evaluations,
            COUNT(DISTINCT e.student_id) as unique_students,
            AVG(CASE WHEN ea.is_na = 1 THEN NULL ELSE ea.rating_value END) as overall_avg,
            COUNT(CASE WHEN ea.rating_value IS NOT NULL AND ea.is_na = 0 THEN 1 END) as total_ratings
        FROM evaluations e
        LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
        WHERE e.teacher_id = :teacher_id2
            AND e.evaluation_period_id = :period_id3
            AND e.is_submitted = 1
    ";
    
    $stmt = $db->prepare($overall_query);
    $stmt->bindParam(':teacher_id', $user_id);
    $stmt->bindParam(':period_id', $selected_period_id);
    $stmt->bindParam(':teacher_id2', $user_id);
    $stmt->bindParam(':period_id3', $selected_period_id);
    $stmt->execute();
    $overall_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get anonymous comments for this period
    $comments_query = "
        SELECT e.additional_comments, cl.name as class_name, co.name as course_name,
                e.submitted_at
        FROM evaluations e
        JOIN classes cl ON e.class_id = cl.id
        JOIN courses co ON cl.course_id = co.id
        WHERE e.teacher_id = :teacher_id3
            AND e.evaluation_period_id = :period_id4
            AND e.is_submitted = 1
            AND e.additional_comments IS NOT NULL AND e.additional_comments != ''
        ORDER BY RAND()
    ";
    
    $stmt = $db->prepare($comments_query);
    $stmt->bindParam(':teacher_id', $user_id);
    $stmt->bindParam(':period_id', $selected_period_id);
    $stmt->bindParam(':teacher_id3', $user_id);
    $stmt->bindParam(':period_id4', $selected_period_id);
    $stmt->execute();
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $detailed_results = [
        'class_results' => $class_results,
        'criteria_results' => $criteria_results,
        'overall_stats' => $overall_stats,
        'comments' => $comments
    ];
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

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=6">
    <link rel="stylesheet" href="results.css?v=6">
    <title>My Results - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_teacher.php'; ?>

        <main class="teacher-results-main">
            <div class="page-header">
                <h1>Evaluation Results</h1>
                <p>View detailed performance metrics and student feedback from evaluation periods.</p>
            </div>

            <!-- Period Selection -->
            <?php if (count($all_periods) > 0): ?>
                <div class="filter-bar" style="background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap;">
                    <form method="GET" action="">
                        <div class="form-group" style="margin: 0;">
                            <label style="font-size: 12px;">Select Evaluation Period:</label>
                            <select name="period_id" id="period_id" onchange="this.form.submit()" style="padding: 8px; border-radius: 4px; border: 1px solid #ddd;">
                                <?php foreach ($all_periods as $period): ?>
                                    <option value="<?php echo $period['id']; ?>"
                                        <?php echo ($selected_period_id == $period['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($period['name']); ?>
                                        (<?php echo date('M j, Y', strtotime($period['end_date'])); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

            <?php if (!$results_available && !$selected_period_id): ?>
                <!-- Results Not Available -->
                <div class="results-locked">
                    <div class="lock-icon">🔒</div>
                    <h2>Results Not Available</h2>
                    <p>Evaluation results become available only after the evaluation period is closed by the administrator.</p>
                    <p>Please check back later.</p>
                    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
                </div>
            <?php elseif (!$selected_period_id && $current_period && $current_period['status'] === 'open'): ?>
                <!-- Currently Active Period -->
                <div class="results-locked">
                    <div class="lock-icon">🔓</div>
                    <h2>Evaluation Period is Active</h2>
                    <p>Students are currently submitting evaluations.</p>
                    <p>Results will be available once the period is closed.</p>
                    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
                </div>
            <?php elseif ($selected_period_id && isset($detailed_results['overall_stats'])): ?>
                <!-- Results Available -->
                
                <!-- Overall Statistics -->
                <div class="overall-stats-section">
                    <h2>Overall Performance</h2>
                    <div class="overall-stats-grid">
                        <div class="overall-stat-card main-stat">
                            <div class="stat-circle">
                                <span class="stat-number"><?php echo number_format((float)($detailed_results['overall_stats']['overall_avg'] ?? 0), 2); ?></span>
                                <span class="stat-max">/5</span>
                            </div>
                            <p class="stat-label">Overall Average Rating</p>
                        </div>
                        <div class="overall-stat-card">
                            <span class="stat-value"><?php echo number_format((float)($detailed_results['overall_stats']['total_evaluations'] ?? 0), 0); ?></span>
                            <p class="stat-label">Total Evaluations</p>
                        </div>
                        <div class="overall-stat-card">
                            <span class="stat-value"><?php echo number_format((float)($detailed_results['overall_stats']['unique_students'] ?? 0), 0); ?></span>
                            <p class="stat-label">Unique Students</p>
                        </div>
                        <div class="overall-stat-card">
                            <span class="stat-value"><?php echo count($detailed_results['class_results']); ?></span>
                            <p class="stat-label">Classes Evaluated</p>
                        </div>
                    </div>
                </div>

                <!-- Criteria Breakdown -->
                <div class="criteria-section">
                    <h2>Criteria Breakdown</h2>
                    <div class="criteria-table-container">
                        <table class="criteria-table">
                            <thead>
                                <tr>
                                    <th>Criteria</th>
                                    <th>Description</th>
                                    <th>Average Rating</th>
                                    <th>Responses</th>
                                    <th>Distribution</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detailed_results['criteria_results'] as $criteria): ?>
                                    <?php
                                    $avg = (float)($criteria['avg_rating'] ?? 0);
                                    $rating_count = (int)($criteria['rating_count'] ?? 0);
                                    $na_count = (int)($criteria['na_count'] ?? 0);
                                    $total_possible = $rating_count + $na_count;
                                    ?>
                                    <tr>
                                        <td class="criteria-name"><?php echo htmlspecialchars($criteria['criteria_name']); ?></td>
                                        <td class="criteria-desc"><?php echo htmlspecialchars($criteria['description']); ?></td>
                                        <td class="criteria-rating">
                                            <span class="rating-value"><?php echo number_format($avg, 2); ?></span>
                                            <span class="rating-stars"><?php echo renderStars($avg); ?></span>
                                        </td>
                                        <td class="criteria-count">
                                            <?php if ($total_possible > 0): ?>
                                                <?php echo $rating_count; ?>
                                                <?php if ($na_count > 0): ?>
                                                    <span class="na-badge"><?php echo $na_count; ?> N/A</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                -
                                            <?php endif; ?>
                                        </td>
                                        <td class="criteria-bar">
                                            <div class="bar-container">
                                                <?php
                                                // Calculate percentage for 5-star to 1-star distribution
                                                $dist_query = "
                                                    SELECT 
                                                        SUM(CASE WHEN ea.rating_value = 5 THEN 1 ELSE 0 END) as five_star,
                                                        SUM(CASE WHEN ea.rating_value = 4 THEN 1 ELSE 0 END) as four_star,
                                                        SUM(CASE WHEN ea.rating_value = 3 THEN 1 ELSE 0 END) as three_star,
                                                        SUM(CASE WHEN ea.rating_value = 2 THEN 1 ELSE 0 END) as two_star,
                                                        SUM(CASE WHEN ea.rating_value = 1 THEN 1 ELSE 0 END) as one_star
                                                    FROM evaluation_answers ea
                                                    JOIN evaluations e ON ea.evaluation_id = e.id
                                                    WHERE e.teacher_id = :teacher_id 
                                                        AND e.evaluation_period_id = :period_id
                                                        AND ea.criteria_id = :criteria_id
                                                        AND ea.rating_value > 0
                                                ";
                                                $stmt = $db->prepare($dist_query);
                                                $stmt->bindParam(':teacher_id', $user_id);
                                                $stmt->bindParam(':period_id', $selected_period_id);
                                                $stmt->bindParam(':criteria_id', $criteria['criteria_id']);
                                                $stmt->execute();
                                                $dist = $stmt->fetch(PDO::FETCH_ASSOC);
                                                
                                                $total_dist = array_sum(array_map('intval', [
                                                    $dist['five_star'] ?? 0,
                                                    $dist['four_star'] ?? 0,
                                                    $dist['three_star'] ?? 0,
                                                    $dist['two_star'] ?? 0,
                                                    $dist['one_star'] ?? 0
                                                ]));
                                                
                                                $bars = [];
                                                $colors = ['#22c55e', '#84cc16', '#eab308', '#f97316', '#ef4444'];
                                                $stars = ['five_star', 'four_star', 'three_star', 'two_star', 'one_star'];
                                                
                                                for ($i = 0; $i < 5; $i++) {
                                                    $count = (int)($dist[$stars[$i]] ?? 0);
                                                    $pct = $total_dist > 0 ? ($count / $total_dist * 100) : 0;
                                                    $bars[] = '<div class="bar-segment" style="width: ' . $pct . '%; background-color: ' . $colors[$i] . ';" title="' . ($i + 1) . ' star: ' . $count . '"></div>';
                                                }
                                                ?>
                                                <div class="bar-wrapper">
                                                    <?php echo implode('', $bars); ?>
                                                </div>
                                                <div class="bar-labels">
                                                    <span>5★</span><span>4★</span><span>3★</span><span>2★</span><span>1★</span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Class-by-Class Results -->
                <div class="class-results-section">
                    <h2>Results by Class</h2>
                    <div class="class-results-grid">
                        <?php foreach ($detailed_results['class_results'] as $class): ?>
                            <div class="class-result-card">
                                <div class="class-result-header">
                                    <h3><?php echo htmlspecialchars($class['course_code']); ?></h3>
                                    <span class="class-dept"><?php echo htmlspecialchars($class['department_name']); ?></span>
                                </div>
                                <p class="class-name"><?php echo htmlspecialchars($class['class_name']); ?></p>
                                <p class="class-subject"><?php echo htmlspecialchars($class['course_name']); ?></p>
                                
                                <?php
                                // Get per-class criteria averages
                                $class_criteria_query = "
                                    SELECT 
                                        ec.title as criteria_name,
                                        AVG(CASE WHEN ea.rating_value = 0 THEN NULL ELSE ea.rating_value END) as avg_rating
                                    FROM evaluation_criteria ec
                                    LEFT JOIN evaluation_answers ea ON ec.id = ea.criterion_id
                                    LEFT JOIN evaluations e ON ea.evaluation_id = e.id
                                    WHERE e.teacher_id = :teacher_id
                                        AND e.evaluation_period_id = :period_id
                                        AND e.class_id = :class_id
                                        AND e.is_submitted = 1
                                    GROUP BY ec.id, ec.title, ec.order_number
                                    ORDER BY ec.order_number ASC
                                    LIMIT 3
                                ";
                                $stmt = $db->prepare($class_criteria_query);
                                $stmt->bindParam(':teacher_id', $user_id);
                                $stmt->bindParam(':period_id', $selected_period_id);
                                $stmt->bindParam(':class_id', $class['class_id']);
                                $stmt->execute();
                                $class_criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                // Calculate class average
                                $class_avg_query = "
                                    SELECT AVG(CASE WHEN ea.rating_value = 0 THEN NULL ELSE ea.rating_value END) as avg_rating
                                    FROM evaluations e
                                    LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
                                    WHERE e.teacher_id = :teacher_id2
                                        AND e.evaluation_period_id = :period_id2
                                        AND e.class_id = :class_id2
                                        AND e.is_submitted = 1
                                ";
                                $stmt = $db->prepare($class_avg_query);
                                $stmt->bindParam(':teacher_id', $user_id);
                                $stmt->bindParam(':period_id', $selected_period_id);
                                $stmt->bindParam(':class_id', $class['class_id']);
                                $stmt->bindParam(':teacher_id2', $user_id);
                                $stmt->bindParam(':period_id2', $selected_period_id);
                                $stmt->bindParam(':class_id2', $class['class_id']);
                                $stmt->execute();
                                $class_avg = $stmt->fetch(PDO::FETCH_ASSOC);
                                ?>
                                
                                <div class="class-rating-main">
                                    <span class="rating-num"><?php echo number_format((float)($class_avg['avg_rating'] ?? 0), 2); ?></span>
                                    <span class="rating-stars"><?php echo renderStars($class_avg['avg_rating'] ?? 0); ?></span>
                                </div>
                                
                                <div class="class-stats">
                                    <span><?php echo $class['evaluation_count']; ?> / <?php echo $class['total_students']; ?> responses</span>
                                    <span><?php echo $class['response_rate']; ?>%</span>
                                </div>
                                
                                <?php if (count($class_criteria) > 0): ?>
                                    <div class="class-top-criteria">
                                        <p class="mini-header">Top Criteria:</p>
                                        <?php foreach ($class_criteria as $cc): ?>
                                            <div class="mini-criteria">
                                                <span><?php echo htmlspecialchars($cc['criteria_name']); ?></span>
                                                <span class="mini-rating"><?php echo number_format((float)($cc['avg_rating'] ?? 0), 1); ?>★</span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Anonymous Comments -->
                <?php if (count($detailed_results['comments']) > 0): ?>
                    <div class="comments-section">
                        <h2>Student Feedback (Anonymous)</h2>
                        <p class="privacy-note">Comments are displayed in random order to protect student anonymity.</p>
                        <div class="comments-list">
                            <?php foreach ($detailed_results['comments'] as $comment): ?>
                                <div class="comment-card">
                                    <div class="comment-header">
                                        <span class="comment-class"><?php echo htmlspecialchars($comment['class_name']); ?> - <?php echo htmlspecialchars($comment['course_name']); ?></span>
                                        <span class="comment-date"><?php echo date('M j, Y', strtotime($comment['submitted_at'])); ?></span>
                                    </div>
                                    <p class="comment-text">"<?php echo htmlspecialchars($comment['additional_comments']); ?>"</p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <div class="actions-bar">
                    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
                    <button onclick="window.print()" class="btn-print">🖨️ Print Results</button>
                </div>
            <?php else: ?>
                <div class="results-locked">
                    <div class="lock-icon">📊</div>
                    <h2>No Results Available</h2>
                    <p>No evaluation data found for the selected period.</p>
                    <a href="dashboard.php" class="btn-back">← Back to Dashboard</a>
                </div>
            <?php endif; ?>

        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

</body>

</html>
