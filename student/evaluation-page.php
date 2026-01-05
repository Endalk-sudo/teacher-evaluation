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

        $academic_year_id = $student['academic_year_id'] ?? 1;
        $stmt->bindParam(':academic_year_id', $academic_year_id);

        $period_id = $evaluation_period['id'];
        $stmt->bindParam(':period_id', $period_id);
        $stmt->execute();

        $evaluation_id = $db->lastInsertId();

        // Insert evaluation answers
        $insert_answer_query = "
            INSERT INTO evaluation_answers 
            (evaluation_id, criterion_id, rating_value) 
            VALUES (:evaluation_id, :criterion_id, :rating_value)
        ";
        $answer_stmt = $db->prepare($insert_answer_query);

        foreach ($criteria as $criterion) {
            $answer_key = 'criterion_' . $criterion['id'];
            $answer_value = $_POST[$answer_key] ?? null;

            if ($answer_value !== null) {
                $answer_stmt->bindValue(':evaluation_id', $evaluation_id);
                $answer_stmt->bindValue(':criterion_id', $criterion['id']);
                $answer_stmt->bindValue(':rating_value', $answer_value);
                $answer_stmt->execute();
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
            <div class="evaluation-breadcrumb">
                <a href="student.php">Dashboard</a> / <a href="my-teachers.php">My Teachers</a> / <span>Evaluation</span>
            </div>

            <?php if (isset($error)): ?>
                <div class="error-container">
                    <div class="error-icon">⚠️</div>
                    <h2>Oops! Evaluation Unvailable</h2>
                    <p><?php echo htmlspecialchars($error); ?></p>
                    <a href="student.php" class="btn-primary">Return to Dashboard</a>
                </div>
            <?php else: ?>
                <!-- Sticky Header -->
                <div class="sticky-evaluation-header">
                    <div class="header-top">
                        <div class="teacher-mini-profile">
                            <div class="mini-avatar">
                                <img src="<?php echo getAvatarUrl($teacher['profile_pic'] ?? null, $teacher['full_name']); ?>" alt="">
                            </div>
                            <div class="mini-details">
                                <h3><?php echo htmlspecialchars($teacher['full_name']); ?></h3>
                                <p><?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['name']); ?></p>
                            </div>
                        </div>
                        <div class="anonymous-badge">
                            <span class="lock-icon">🔒</span>
                            <span class="badge-text">Anonymous Evaluation</span>
                        </div>
                    </div>
                    <div class="header-progress">
                        <div class="progress-info">
                            <span class="progress-label">Your Progress</span>
                            <span class="progress-percentage" id="progress-pct">0%</span>
                        </div>
                        <div class="progress-bar-container">
                            <div class="progress-bar-fill" id="progress-fill" style="width: 0%;"></div>
                        </div>
                    </div>
                </div>

                <div class="evaluation-intro">
                    <h1>Teacher Evaluation</h1>
                    <p>Your honest feedback helps us improve the quality of education. Remember, this evaluation is <strong>completely anonymous</strong>.</p>
                </div>

                <?php if (isset($form_error)): ?>
                    <div class="error-message"><?php echo htmlspecialchars($form_error); ?></div>
                <?php endif; ?>

                <form id="evaluation-form" method="POST" action="">
                    <div class="criteria-container">
                        <?php foreach ($criteria as $index => $criterion): ?>
                            <div class="criterion-card" id="criterion-<?php echo $criterion['id']; ?>" data-criterion-id="<?php echo $criterion['id']; ?>">
                                <div class="criterion-number">Step <?php echo $index + 1; ?></div>
                                <div class="criterion-content">
                                    <h3><?php echo htmlspecialchars($criterion['title']); ?></h3>
                                    <p class="description"><?php echo htmlspecialchars($criterion['description']); ?></p>

                                    <div class="rating-strip">
                                        <?php for ($i = $criterion['rating_scale_min']; $i <= $criterion['rating_scale_max']; $i++): ?>
                                            <label class="rating-item">
                                                <input type="radio" name="criterion_<?php echo $criterion['id']; ?>" value="<?php echo $i; ?>" required>
                                                <div class="rating-box">
                                                    <span class="rating-num"><?php echo $i; ?></span>
                                                    <span class="rating-text">
                                                        <?php
                                                        if ($i == $criterion['rating_scale_min']) echo "Poor";
                                                        elseif ($i == $criterion['rating_scale_max']) echo "Excellent";
                                                        else echo $i;
                                                        ?>
                                                    </span>
                                                </div>
                                            </label>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="criterion-card comments-card">
                            <div class="criterion-number">+</div>
                            <div class="criterion-content">
                                <h3>Additional Comments</h3>
                                <p class="description">Do you have any other feedback or specific examples of this teacher's performance? (Optional)</p>
                                <div class="textarea-wrapper">
                                    <textarea name="additional_comments" id="additional_comments" placeholder="Write your comments here..."></textarea>
                                    <div class="char-count"><span id="current-chars">0</span>/500</div>
                                </div>
                            </div>
                        </div>

                        <div class="form-footer-actions">
                            <p class="privacy-note">By clicking submit, your evaluation will be recorded anonymously.</p>
                            <div class="button-group">
                                <a href="my-teachers.php" class="btn-cancel">Cancel</a>
                                <button type="button" id="pre-submit-btn" class="btn-submit">Submit Evaluation</button>
                            </div>
                        </div>
                    </div>
                </form>

                <!-- Confirmation Modal -->
                <div id="confirm-modal" class="modal">
                    <div class="modal-content">
                        <div class="modal-icon">📤</div>
                        <h2>Ready to Submit?</h2>
                        <p>You have answered <span id="answered-count">0</span> out of <?php echo count($criteria); ?> questions.</p>
                        <p class="modal-confirm-text">Once submitted, you cannot change your evaluation.</p>
                        <div class="modal-actions">
                            <button type="button" class="btn-secondary" id="close-modal">Wait, I'm not done</button>
                            <button type="button" class="btn-primary" id="final-submit-btn">Yes, Submit Now</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('evaluation-form');
            const ratingInputs = document.querySelectorAll('.rating-item input[type="radio"]');
            const progressFill = document.getElementById('progress-fill');
            const progressPct = document.getElementById('progress-pct');
            const totalCriteria = <?php echo count($criteria); ?>;
            const preSubmitBtn = document.getElementById('pre-submit-btn');
            const confirmModal = document.getElementById('confirm-modal');
            const closeModal = document.getElementById('close-modal');
            const finalSubmitBtn = document.getElementById('final-submit-btn');
            const answeredCountSpan = document.getElementById('answered-count');
            const commentsTextarea = document.getElementById('additional_comments');
            const currentCharSpan = document.getElementById('current-chars');

            // Progress tracking
            function updateProgress() {
                const answered = new Set();
                ratingInputs.forEach(input => {
                    if (input.checked) {
                        answered.add(input.name);
                    }
                });

                const count = answered.size;
                const percent = Math.round((count / totalCriteria) * 100);

                progressFill.style.width = percent + '%';
                progressPct.textContent = percent + '%';
                answeredCountSpan.textContent = count;

                return count;
            }

            ratingInputs.forEach(input => {
                input.addEventListener('change', function() {
                    // Visual feedback for selected item
                    const card = this.closest('.criterion-card');
                    card.classList.add('answered');

                    // Remove active from all in same strip
                    this.closest('.rating-strip').querySelectorAll('.rating-item').forEach(item => {
                        item.classList.remove('selected');
                    });
                    this.parentElement.classList.add('selected');

                    updateProgress();
                });
            });

            // Character count for comments
            commentsTextarea.addEventListener('input', function() {
                const length = this.value.length;
                currentCharSpan.textContent = length;
                if (length > 500) {
                    this.value = this.value.substring(0, 500);
                    currentCharSpan.textContent = 500;
                }
            });

            // Modal logic
            preSubmitBtn.addEventListener('click', function() {
                const answered = updateProgress();
                if (answered < totalCriteria) {
                    // Find first unanswered and scroll to it
                    const unanswered = Array.from(document.querySelectorAll('.criterion-card')).find(card => {
                        return !card.querySelector('input:checked') && !card.classList.contains('comments-card');
                    });

                    if (unanswered) {
                        unanswered.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                        unanswered.classList.add('highlight-error');
                        setTimeout(() => unanswered.classList.remove('highlight-error'), 2000);
                    }

                    alert('Please answer all evaluation questions before submitting.');
                    return;
                }
                confirmModal.classList.add('active');
            });

            closeModal.addEventListener('click', () => confirmModal.classList.remove('active'));

            finalSubmitBtn.addEventListener('click', function() {
                this.disabled = true;
                this.textContent = 'Submitting...';
                form.submit();
            });

            // Close modal on outside click
            window.addEventListener('click', (e) => {
                if (e.target === confirmModal) confirmModal.classList.remove('active');
            });

            // Initial call
            updateProgress();
        });
    </script>

</body>

</html>