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

// Get student's completed evaluations - simple query
$evaluations_query = "
    SELECT e.id, u.full_name as teacher_name, c.name as course_name, c.course_code, e.submitted_at
    FROM evaluations e
    JOIN users u ON e.teacher_id = u.id
    JOIN courses c ON e.course_id = c.id
    WHERE e.student_id = :student_id
    AND e.is_submitted = 1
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
    <link rel="stylesheet" href="completed-evaluations.css?v=8">
    <title>Completed Evaluations - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

        <main class="completed-evaluations-main">
            <h1>Completed Evaluations</h1>
            <p>A record of your submitted evaluations.</p>

            <?php if (count($evaluations) > 0): ?>
                <div class="evaluations-summary-card">
                    <div class="summary-icon">✅</div>
                    <div class="summary-content">
                        <h2><?php echo count($evaluations); ?></h2>
                        <p>Evaluations Submitted</p>
                    </div>
                </div>

                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Teacher</th>
                                <th>Submitted On</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($evaluations as $eval): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($eval['course_code']); ?></strong><br>
                                        <small><?php echo htmlspecialchars($eval['course_name']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($eval['teacher_name']); ?></td>
                                    <td><?php echo $eval['submitted_at'] ? date('M d, Y', strtotime($eval['submitted_at'])) : 'N/A'; ?></td>
                                    <td><span class="status-badge completed">✓ Completed</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="privacy-notice">
                    <p>🔒 Your evaluation responses are kept anonymous and are not displayed here.</p>
                </div>
            <?php else: ?>
                <div class="no-evaluations">
                    <div class="empty-icon">📝</div>
                    <h3>No Evaluations Yet</h3>
                    <p>You haven't submitted any evaluations yet.</p>
                    <a href="student.php" class="btn-primary">Start Evaluating</a>
                </div>
            <?php endif; ?>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

</body>

</html>