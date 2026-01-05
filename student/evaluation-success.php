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

// If user is not a student, redirect
if ($user_role !== 'student') {
    header("Location: ../index.php");
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get student information
$stmt = $db->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

$evaluation_id = $_GET['evaluation_id'] ?? null;

if (!$evaluation_id) {
    header("Location: student.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=20">
    <link rel="stylesheet" href="evaluation-success.css?v=20">
    <title>Evaluation Submitted - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

        <main class="evaluation-success-main">
            <div class="success-card">
                <div class="success-icon-wrapper">
                    <span role="img" aria-label="success">✅</span>
                </div>
                <h1>Submission Successful!</h1>
                <p>Thank you for your feedback. Your evaluation has been recorded anonymously and will help improve our teaching standards.</p>

                <div class="success-actions">
                    <a href="student.php" class="btn-black">Return to Dashboard</a>
                    <a href="my-teachers.php" class="btn-outline">Evaluate Another Teacher</a>
                    <a href="completed-evaluations.php" class="btn-outline">View My Submissions</a>
                </div>
            </div>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>
</body>

</html>