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

// Get evaluation periods
$periods_query = "SELECT * FROM evaluation_periods ORDER BY start_date DESC";
$stmt = $db->prepare($periods_query);
$stmt->execute();
$evaluation_periods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected period from URL parameter
$selected_period_id = $_GET['period_id'] ?? null;

// Get evaluations for this teacher and selected period
$evaluations_query = "
    SELECT e.*, u.full_name as student_name, c.name as course_name, c.course_code,
           ep.name as period_name,
           AVG(ea.rating_value) as avg_rating
    FROM evaluations e
    JOIN users u ON e.student_id = u.id
    JOIN courses c ON e.course_id = c.id
    JOIN evaluation_periods ep ON e.evaluation_period_id = ep.id
    LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
    WHERE e.teacher_id = :teacher_id 
    AND e.status = 'submitted'
    " . ($selected_period_id ? " AND e.evaluation_period_id = :period_id" : "") . "
    GROUP BY e.id
    ORDER BY e.submitted_at DESC
";

$stmt = $db->prepare($evaluations_query);
$stmt->bindParam(':teacher_id', $user_id);
if ($selected_period_id) {
    $stmt->bindParam(':period_id', $selected_period_id);
}
$stmt->execute();
$evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get average rating for selected period
$avg_rating_query = "
    SELECT AVG(ea.rating_value) as overall_avg_rating
    FROM evaluations e
    JOIN evaluation_answers ea ON e.id = ea.evaluation_id
    WHERE e.teacher_id = :teacher_id 
    AND e.status = 'submitted'
    " . ($selected_period_id ? " AND e.evaluation_period_id = :period_id" : "");

$stmt = $db->prepare($avg_rating_query);
$stmt->bindParam(':teacher_id', $user_id);
if ($selected_period_id) {
    $stmt->bindParam(':period_id', $selected_period_id);
}
$stmt->execute();
$overall_avg_rating = $stmt->fetch(PDO::FETCH_ASSOC)['overall_avg_rating'];

// Get ratings by criteria for selected period
$criteria_ratings_query = "
    SELECT ec.title, ec.description, AVG(ea.rating_value) as avg_rating, COUNT(ea.rating_value) as count
    FROM evaluation_answers ea
    JOIN evaluation_criteria ec ON ea.criterion_id = ec.id
    JOIN evaluations e ON ea.evaluation_id = e.id
    WHERE e.teacher_id = :teacher_id 
    AND e.status = 'submitted'
    " . ($selected_period_id ? " AND e.evaluation_period_id = :period_id" : "") . "
    GROUP BY ec.id
    ORDER BY ec.order_number
";

$stmt = $db->prepare($criteria_ratings_query);
$stmt->bindParam(':teacher_id', $user_id);
if ($selected_period_id) {
    $stmt->bindParam(':period_id', $selected_period_id);
}
$stmt->execute();
$criteria_ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=6">
    <link rel="stylesheet" href="results.css?v=6">
    <title>My Evaluation Results - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_teacher.php'; ?>

        <main class="teacher-results-main">
            <h1>My Evaluation Results</h1>

            <div class="filters">
                <label for="period-filter">Select Evaluation Period:</label>
                <select id="period-filter" onchange="window.location.href='results.php?period_id=' + this.value">
                    <option value="">All Periods</option>
                    <?php foreach ($evaluation_periods as $period): ?>
                        <option value="<?php echo $period['id']; ?>" <?php echo ($selected_period_id == $period['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($period['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="results-summary">
                <h2>Evaluation Summary</h2>
                <div class="summary-stats">
                    <div class="stat-card">
                        <h3><?php echo number_format((float)$overall_avg_rating, 1); ?>/5</h3>
                        <p>Average Rating</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo count($evaluations); ?></h3>
                        <p>Evaluations Received</p>
                    </div>
                </div>
            </div>

            <div class="criteria-ratings">
                <h2>Ratings by Criteria</h2>
                <?php if (count($criteria_ratings) > 0): ?>
                    <div class="criteria-grid">
                        <?php foreach ($criteria_ratings as $criterion): ?>
                            <div class="criterion-card">
                                <h3><?php echo htmlspecialchars($criterion['title']); ?></h3>
                                <p class="criterion-desc"><?php echo htmlspecialchars($criterion['description']); ?></p>
                                <div class="rating-value"><?php echo number_format((float)$criterion['avg_rating'], 1); ?>/5</div>
                                <div class="rating-bar">
                                    <div class="rating-fill" style="width: <?php echo ($criterion['avg_rating'] / 5) * 100; ?>%"></div>
                                </div>
                                <p class="count">Based on <?php echo $criterion['count']; ?> evaluations</p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No evaluations available for the selected period.</p>
                <?php endif; ?>
            </div>

            <div class="detailed-evaluations">
                <h2>Detailed Evaluations</h2>
                <?php if (count($evaluations) > 0): ?>
                    <div class="evaluations-list">
                        <?php foreach ($evaluations as $eval): ?>
                            <div class="evaluation-item">
                                <div class="evaluation-header">
                                    <h3><?php echo htmlspecialchars($eval['course_code'] . ' - ' . $eval['course_name']); ?></h3>
                                    <p><strong>Period:</strong> <?php echo htmlspecialchars($eval['period_name']); ?></p>
                                    <p><strong>Rating:</strong> <?php echo number_format((float)$eval['avg_rating'], 1); ?>/5</p>
                                    <p><strong>Submitted:</strong> <?php echo $eval['submitted_at'] ? date('F j, Y', strtotime($eval['submitted_at'])) : 'N/A'; ?></p>
                                </div>

                                <?php if ($eval['additional_comments']): ?>
                                    <div class="additional-comments">
                                        <h4>Student Comments:</h4>
                                        <p><?php echo htmlspecialchars($eval['additional_comments']); ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No evaluations available for the selected period.</p>
                <?php endif; ?>
            </div>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

</body>

</html>