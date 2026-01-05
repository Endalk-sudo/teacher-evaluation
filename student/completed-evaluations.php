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

// Get student's completed evaluations
$evaluations_query = "
    SELECT e.*, u.full_name as teacher_name, c.name as course_name, c.course_code, ep.name as period_name
    FROM evaluations e
    JOIN users u ON e.teacher_id = u.id
    JOIN courses c ON e.course_id = c.id
    JOIN evaluation_periods ep ON e.evaluation_period_id = ep.id
    WHERE e.student_id = :student_id 
    AND e.status = 'submitted'
    ORDER BY e.submitted_at DESC
";

$stmt = $db->prepare($evaluations_query);
$stmt->bindParam(':student_id', $user_id);
$stmt->execute();
$evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=7">
    <link rel="stylesheet" href="completed-evaluations.css?v=7">
    <title>Completed Evaluations - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

        <main class="completed-evaluations-main">
            <h1>Completed Evaluations</h1>
            <p>Here are the evaluations you have submitted:</p>

            <?php if (count($evaluations) > 0): ?>
                <div class="completed-grid">
                    <?php foreach ($evaluations as $evaluation): ?>
                        <div class="evaluation-detail-card">
                            <div class="evaluation-header">
                                <h3><?php echo htmlspecialchars($evaluation['course_code'] . ' - ' . $evaluation['course_name']); ?></h3>
                                <p>🎓 <strong>Teacher:</strong> <?php echo htmlspecialchars($evaluation['teacher_name']); ?></p>
                                <p>📅 <strong>Period:</strong> <?php echo htmlspecialchars($evaluation['period_name']); ?></p>
                                <p>⏱️ <strong>Submitted:</strong> <?php echo ($evaluation['submitted_at'] || $evaluation['created_at']) ? date('M d, Y', strtotime($evaluation['submitted_at'] ?? $evaluation['created_at'])) : 'N/A'; ?></p>
                            </div>

                            <div class="evaluation-summary">
                                <?php
                                // Get average ratings for this evaluation
                                $ratings_query = "
                                    SELECT AVG(ea.rating_value) as avg_rating
                                    FROM evaluation_answers ea
                                    JOIN evaluation_criteria ec ON ea.criterion_id = ec.id
                                    WHERE ea.evaluation_id = :evaluation_id
                                ";
                                $stmt = $db->prepare($ratings_query);
                                $stmt->bindParam(':evaluation_id', $evaluation['id']);
                                $stmt->execute();
                                $avg_rating = $stmt->fetch(PDO::FETCH_ASSOC)['avg_rating'];
                                ?>

                                <div class="rating-summary">
                                    <h4>Performance Score</h4>
                                    <div class="score-badge">
                                        <span><?php echo number_format($avg_rating, 1); ?></span> / 5.0
                                    </div>
                                </div>

                                <?php if ($evaluation['additional_comments']): ?>
                                    <div class="additional-comments">
                                        <h4>Your Feedback:</h4>
                                        <p>"<?php echo htmlspecialchars($evaluation['additional_comments']); ?>"</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-stats">
                    <p>Total evaluations submitted: <?php echo count($evaluations); ?></p>
                </div>
            <?php else: ?>
                <div class="no-evaluations">
                    <p>You haven't submitted any evaluations yet.</p>
                    <a href="student.php" class="btn-primary">Start Evaluating</a>
                </div>
            <?php endif; ?>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

    <script src="completed-evaluations.js"></script>
</body>

</html>