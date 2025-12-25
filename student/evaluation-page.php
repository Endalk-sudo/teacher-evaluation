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

// Get URL parameters
$teacher_id = $_GET['teacher_id'] ?? null;
$course_id = $_GET['course_id'] ?? null;

if (!$teacher_id || !$course_id) {
    header("Location: student.php");
    exit();
}

// Get teacher and course information
$teacher_query = "SELECT user_id, full_name FROM users WHERE id = :teacher_id AND role = 'teacher'";
$stmt = $db->prepare($teacher_query);
$stmt->bindParam(':teacher_id', $teacher_id);
$stmt->execute();
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

$course_query = "SELECT course_code, name FROM courses WHERE id = :course_id";
$stmt = $db->prepare($course_query);
$stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$course = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher || !$course) {
    header("Location: student.php");
    exit();
}

// Check if student is enrolled in the course
$enrollment_check = "
    SELECT se.id 
    FROM student_enrollments se
    WHERE se.student_id = :student_id 
    AND se.course_id = :course_id
    AND se.status = 'enrolled'
";
$stmt = $db->prepare($enrollment_check);
$stmt->bindParam(':student_id', $user_id);
$stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$is_enrolled = $stmt->fetch();

if (!$is_enrolled) {
    header("Location: student.php");
    exit();
}

// Get active evaluation period
$period_query = "SELECT id, name, start_date, end_date FROM evaluation_periods WHERE status = 'active' LIMIT 1";
$stmt = $db->prepare($period_query);
$stmt->execute();
$evaluation_period = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$evaluation_period) {
    $error = "No active evaluation period. Please check back later.";
} else {
    // Check if evaluation already submitted
    $check_eval_query = "
        SELECT id 
        FROM evaluations 
        WHERE student_id = :student_id 
        AND teacher_id = :teacher_id 
        AND course_id = :course_id 
        AND evaluation_period_id = :period_id
    ";
    $stmt = $db->prepare($check_eval_query);
    $stmt->bindParam(':student_id', $user_id);
    $stmt->bindParam(':teacher_id', $teacher_id);
    $stmt->bindParam(':course_id', $course_id);
    $stmt->bindParam(':period_id', $evaluation_period['id']);
    $stmt->execute();
    $existing_eval = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_eval) {
        header("Location: completed-evaluations.php");
        exit();
    }
}

// Get evaluation criteria
$criteria_query = "SELECT * FROM evaluation_criteria WHERE status = 'active' ORDER BY order_number";
$stmt = $db->prepare($criteria_query);
$stmt->execute();
$criteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($evaluation_period)) {
    try {
        $db->beginTransaction();
        
        // Insert evaluation record
        $insert_eval_query = "
            INSERT INTO evaluations 
            (student_id, teacher_id, course_id, section_id, academic_year_id, evaluation_period_id, status) 
            VALUES (:student_id, :teacher_id, :course_id, :section_id, :academic_year_id, :period_id, 'submitted')
        ";
        
        $stmt = $db->prepare($insert_eval_query);
        $stmt->bindParam(':student_id', $user_id);
        $stmt->bindParam(':teacher_id', $teacher_id);
        $stmt->bindParam(':course_id', $course_id);
        $stmt->bindParam(':section_id', $student['section_id']);
        $stmt->bindParam(':academic_year_id', $student['academic_year_id'] ?? 1); // Default to first academic year
        $stmt->bindParam(':period_id', $evaluation_period['id']);
        $stmt->execute();
        
        $evaluation_id = $db->lastInsertId();
        
        // Insert evaluation answers
        foreach ($criteria as $criterion) {
            $answer_key = 'criterion_' . $criterion['id'];
            $answer_value = $_POST[$answer_key] ?? null;
            
            if ($answer_value !== null) {
                $insert_answer_query = "
                    INSERT INTO evaluation_answers 
                    (evaluation_id, criterion_id, rating_value) 
                    VALUES (:evaluation_id, :criterion_id, :rating_value)
                ";
                
                $stmt = $db->prepare($insert_answer_query);
                $stmt->bindParam(':evaluation_id', $evaluation_id);
                $stmt->bindParam(':criterion_id', $criterion['id']);
                $stmt->bindParam(':rating_value', $answer_value);
                $stmt->execute();
            }
        }
        
        // Add any additional comments
        $additional_comments = trim($_POST['additional_comments'] ?? '');
        if (!empty($additional_comments)) {
            $update_comments_query = "
                UPDATE evaluations 
                SET additional_comments = :comments 
                WHERE id = :evaluation_id
            ";
            $stmt = $db->prepare($update_comments_query);
            $stmt->bindParam(':comments', $additional_comments);
            $stmt->bindParam(':evaluation_id', $evaluation_id);
            $stmt->execute();
        }
        
        $db->commit();
        
        // Redirect to success page
        header("Location: evaluation-success.php?evaluation_id=" . $evaluation_id);
        exit();
        
    } catch (Exception $e) {
        $db->rollback();
        $form_error = "Error submitting evaluation: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="evaluation-page.css">
    <title>Evaluate Teacher - Teacher Evaluation System</title>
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
                    <img class="img" src="<?php echo htmlspecialchars($student['profile_pic']); ?>" alt="Profile">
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
                    <label class="aside-menu-label"><strong>Student</strong></label>
                    <ul class="aside-menu">
                        <li class="menu-item"><a href="student.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M277.8 8.6c-12.3-11.4-31.3-11.4-43.5 0l-224 208c-9.6 9-12.8 22.9-8 35.1S18.8 272 32 272l16 0 0 176c0 35.3 28.7 64 64 64l288 0c35.3 0 64-28.7 64-64l0-176 16 0c13.2 0 25-8.1 29.8-20.3s1.6-26.2-8-35.1l-224-208zM240 320l32 0c26.5 0 48 21.5 48 48l0 96-128 0 0-96c0-26.5 21.5-48 48-48z"/>
                                </svg>
                                Dashboard (Home)</a></li>
                        <li class="menu-item"><a href="my-teachers.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512">
                                    <path d="M320 16a104 104 0 1 1 0 208 104 104 0 1 1 0-208zM96 88a72 72 0 1 1 0 144 72 72 0 1 1 0-144zM0 416c0-70.7 57.3-128 128-128 12.8 0 25.2 1.9 36.9 5.4-32.9 36.8-52.9 85.4-52.9 138.6l0 16c0 11.4 2.4 22.2 6.7 32L32 480c-17.7 0-32-14.3-32-32l0-32zm521.3 64c4.3-9.8 6.7-20.6 6.7-32l0-16c0-53.2-20-101.8-52.9-138.6 11.7-3.5 24.1-5.4 36.9-5.4 70.7 0 128 57.3 128 128l0 32c0 17.7-14.3 32-32 32l-86.7 0zM472 160a72 72 0 1 1 144 0 72 72 0 1 1 -144 0zM160 432c0-88.4 71.6-160 160-160s160 71.6 160 160l0 16c0 17.7-14.3 32-32 32l-256 0c-17.7 0-32-14.3-32-32l0-16z"/>
                                </svg> My Teachers</a></li>
                        <li class="menu-item"><a href="completed-evaluations.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M133.8 36.3c10.9 7.6 13.5 22.6 5.9 33.4l-56 80c-4.1 5.8-10.5 9.5-17.6 10.1S52 158 47 153L7 113C-2.3 103.6-2.3 88.4 7 79S31.6 69.7 41 79l19.8 19.8 39.6-56.6c7.6-10.9 22.6-13.5 33.4-5.9zm0 160c10.9 7.6 13.5 22.6 5.9 33.4l-56 80c-4.1 5.8-10.5 9.5-17.6 10.1S52 318 47 313L7 273c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l19.8 19.8 39.6-56.6c7.6-10.9 22.6-13.5 33.4-5.9zM224 96c0-17.7 14.3-32 32-32l224 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-224 0c-17.7 0-32-14.3-32-32zm0 160c0-17.7 14.3-32 32-32l224 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-224 0c-17.7 0-32-14.3-32-32zM160 416c0-17.7 14.3-32 32-32l288 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-288 0c-17.7 0-32-14.3-32-32zM64 376a40 40 0 1 1 0 80 40 40 0 1 1 0-80z"/>
                                </svg>Completed Evaluations</a></li>
                        <li class="menu-item"><a href="settings.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M195.1 9.5C198.1-5.3 211.2-16 226.4-16l59.8 0c15.2 0 28.3 10.7 31.3 25.5L332 79.5c14.1 6 27.3 13.7 39.3 22.8l67.8-22.5c14.4-4.8 30.2 1.2 37.8 14.4l29.9 51.8c7.6 13.2 4.9 29.8-6.5 39.9L447 233.3c.9 7.4 1.3 15 1.3 22.7s-.5 15.3-1.3 22.7l53.4 47.5c11.4 10.1 14 26.8 6.5 39.9l-29.9 51.8c-7.6 13.1-23.4 19.2-37.8 14.4l-67.8-22.5c-12.1 9.1-25.3 16.7-39.3 22.8l-14.4 69.9c-3.1 14.9-16.2 25.5-31.3 25.5l-59.8 0c-15.2 0-28.3-10.7-31.3-25.5l-14.4-69.9c-14.1-6-27.2-13.7-39.3-22.8L73.5 432.3c-14.4 4.8-30.2-1.2-37.8-14.4L5.8 366.1c-7.6-13.2-4.9-29.8 6.5-39.9l53.4-47.5c-.9-7.4-1.3-15-1.3-22.7s.5-15.3 1.3-22.7L12.3 185.8c-11.4-10.1-14-26.8-6.5-39.9L35.7 94.1c7.6-13.2 23.4-19.2 37.8-14.4l67.8 22.5c12.1-9.1 25.3-16.7 39.3-22.8L195.1 9.5zM256.3 336a80 80 0 1 0 -.6-160 80 80 0 1 0 .6 160z"/>
                                </svg>Settings</a></li>
                    </ul>
                </li>
            </ul>
        </aside>

        <main class="evaluation-page-main">
            <h1>Evaluate Teacher</h1>
            
            <?php if (isset($error)): ?>
                <div class="error-message">
                    <p><?php echo htmlspecialchars($error); ?></p>
                    <a href="student.php">Return to Dashboard</a>
                </div>
            <?php else: ?>
                <div class="evaluation-header">
                    <h2>Evaluating: <?php echo htmlspecialchars($teacher['full_name']); ?></h2>
                    <p><strong>Course:</strong> <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['name']); ?></p>
                    <p><strong>Evaluation Period:</strong> <?php echo htmlspecialchars($evaluation_period['name']); ?></p>
                </div>
                
                <?php if (isset($form_error)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($form_error); ?></div>
                <?php endif; ?>
                
                <form id="evaluation-form" method="POST" action="">
                    <div class="evaluation-form">
                        <?php foreach ($criteria as $criterion): ?>
                            <div class="criterion">
                                <h3><?php echo htmlspecialchars($criterion['title']); ?></h3>
                                <p class="criterion-description"><?php echo htmlspecialchars($criterion['description']); ?></p>
                                
                                <div class="rating-scale">
                                    <?php for ($i = $criterion['rating_scale_min']; $i <= $criterion['rating_scale_max']; $i++): ?>
                                        <label class="rating-option">
                                            <input type="radio" name="criterion_<?php echo $criterion['id']; ?>" value="<?php echo $i; ?>" required>
                                            <span class="rating-value"><?php echo $i; ?></span>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                                
                                <div class="rating-labels">
                                    <span class="low-label">Poor</span>
                                    <span class="high-label">Excellent</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="additional-comments">
                            <h3>Additional Comments</h3>
                            <textarea name="additional_comments" placeholder="Share any additional feedback or comments about this teacher (optional)"></textarea>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="submit-btn">Submit Evaluation</button>
                            <a href="student.php" class="cancel-btn">Cancel</a>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>
    
    <script src="evaluation-page.js"></script>
</body>
</html>