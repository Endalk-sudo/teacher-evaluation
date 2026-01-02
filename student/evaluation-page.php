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
    <link rel="stylesheet" href="../style.css?v=7">
    <link rel="stylesheet" href="evaluation-page.css?v=7">
    <title>Evaluate Teacher - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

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

                <div class="evaluation-progress">
                    <div class="progress-header">
                        <h3>Evaluation Progress</h3>
                        <span class="progress-count">0 of <?php echo count($criteria); ?> completed</span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill" id="progress-fill" style="width: 0%;"></div>
                    </div>
                </div>

                <form id="evaluation-form" method="POST" action="">
                    <div class="evaluation-form">
                        <?php foreach ($criteria as $index => $criterion): ?>
                            <div class="criterion" data-criterion-id="<?php echo $criterion['id']; ?>">
                                <div class="criterion-header">
                                    <div class="criterion-number"><?php echo $index + 1; ?></div>
                                    <h3><?php echo htmlspecialchars($criterion['title']); ?></h3>
                                </div>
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

    <script>
        // Handle rating option selection styling and progress tracking
        document.addEventListener('DOMContentLoaded', function() {
            const ratingOptions = document.querySelectorAll('.rating-option input[type="radio"]');
            const totalCriteria = <?php echo count($criteria); ?>;
            const progressFill = document.getElementById('progress-fill');
            const progressCount = document.querySelector('.progress-count');

            function updateProgress() {
                const completedCriteria = new Set();
                ratingOptions.forEach(function(radio) {
                    if (radio.checked) {
                        const criterionId = radio.closest('.criterion').dataset.criterionId;
                        completedCriteria.add(criterionId);
                    }
                });

                const completedCount = completedCriteria.size;
                const progressPercent = (completedCount / totalCriteria) * 100;

                progressFill.style.width = progressPercent + '%';
                progressCount.textContent = completedCount + ' of ' + totalCriteria + ' completed';
            }

            ratingOptions.forEach(function(radio) {
                radio.addEventListener('change', function() {
                    // Remove selected class from all options in the same group
                    const groupName = this.name;
                    const groupOptions = document.querySelectorAll(`input[name="${groupName}"]`);

                    groupOptions.forEach(function(option) {
                        option.closest('.rating-option').classList.remove('selected');
                    });

                    // Add selected class to the checked option
                    if (this.checked) {
                        this.closest('.rating-option').classList.add('selected');
                    }

                    // Update progress
                    updateProgress();
                });
            });

            // Initial progress update
            updateProgress();
        });
    </script>

</body>

</html>