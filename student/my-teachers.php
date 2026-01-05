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

// Get student's enrolled courses and teachers
$teachers_query = "
    SELECT DISTINCT u.user_id, u.full_name, u.email, u.id as teacher_id_pk, c.name as course_name, c.course_code, d.name as department_name, u.profile_pic
    FROM student_enrollments se
    JOIN courses c ON se.course_id = c.id
    JOIN teacher_assignments ta ON ta.course_id = c.id AND ta.section_id = se.section_id
    JOIN users u ON ta.teacher_id = u.id
    JOIN departments d ON u.department_id = d.id
    WHERE se.student_id = :student_id 
    AND se.status = 'enrolled'
    AND u.role = 'teacher'
";

$stmt = $db->prepare($teachers_query);
$stmt->bindParam(':student_id', $user_id);
$stmt->execute();
$teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get active evaluation period and deadline
$period_stmt = $db->query("SELECT * FROM evaluation_periods WHERE status = 'active' LIMIT 1");
$active_period = $period_stmt->fetch(PDO::FETCH_ASSOC);

$days_left = null;
if ($active_period) {
    $end_date = new DateTime($active_period['end_date']);
    $today = new DateTime();
    $interval = $today->diff($end_date);
    $days_left = (int)$interval->format('%r%a');
}

// Re-fetch submitted evals with course_id for better matching
$submitted_raw_query = "SELECT course_id, teacher_id FROM evaluations WHERE student_id = :student_id AND status = 'submitted'";
$stmt = $db->prepare($submitted_raw_query);
$stmt->bindParam(':student_id', $user_id);
$stmt->execute();
$submitted_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

$submitted_pairs = [];
foreach ($submitted_raw as $eval) {
    $submitted_pairs[] = $eval['course_id'] . '_' . $eval['teacher_id'];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=7">
    <link rel="stylesheet" href="my-teachers.css?v=7">
    <title>My Teachers - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

        <main class="my-teachers-main">
            <div class="page-header-content">
                <div class="header-text">
                    <h1>My Teachers</h1>
                    <p>Manage and complete your teacher evaluations for the current semester.</p>
                </div>
                <div class="search-box-wrapper">
                    <input type="text" id="teacher-search" placeholder="Search by name or course...">
                    <span class="search-icon">🔍</span>
                </div>
            </div>

            <div class="status-filters">
                <button class="filter-btn active" data-filter="all">All Teachers</button>
                <button class="filter-btn" data-filter="pending">Pending
                    <span class="count-badge pending-total">0</span>
                </button>
                <button class="filter-btn" data-filter="completed">Completed</button>
            </div>

            <?php if ($days_left !== null): ?>
                <div class="evaluation-deadline-banner <?php echo ($days_left <= 3) ? 'urgent' : ''; ?>">
                    <div class="banner-content">
                        <span class="banner-icon">📅</span>
                        <div class="banner-text">
                            <strong><?php echo htmlspecialchars($active_period['name']); ?></strong> is active.
                            <?php if ($days_left > 0): ?>
                                You have <strong><?php echo $days_left; ?> days</strong> remaining.
                            <?php elseif ($days_left == 0): ?>
                                <strong>Evaluation ends today!</strong>
                            <?php else: ?>
                                <span class="expired">Period Ended. Results are being processed.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (count($teachers) > 0): ?>
                <div class="teachers-grid">
                    <?php foreach ($teachers as $teacher):
                        // Get courses for this specific teacher
                        $course_query = "
                            SELECT c.id as course_id, c.name, c.course_code
                            FROM student_enrollments se
                            JOIN courses c ON se.course_id = c.id
                            JOIN teacher_assignments ta ON ta.course_id = c.id AND ta.section_id = se.section_id
                            WHERE se.student_id = :student_id 
                            AND ta.teacher_id = :teacher_id
                            AND se.status = 'enrolled'
                        ";
                        $course_stmt = $db->prepare($course_query);
                        $course_stmt->bindParam(':student_id', $user_id);
                        $course_stmt->bindParam(':teacher_id', $teacher['teacher_id_pk']);
                        $course_stmt->execute();
                        $courses = $course_stmt->fetchAll(PDO::FETCH_ASSOC);

                        $teacher_completed = 0;
                        $teacher_total = count($courses);
                        foreach ($courses as $c) {
                            if (in_array($c['course_id'] . '_' . $teacher['teacher_id_pk'], $submitted_pairs)) {
                                $teacher_completed++;
                            }
                        }
                        $is_fully_evaluated = ($teacher_completed === $teacher_total && $teacher_total > 0);
                    ?>
                        <div class="teacher-card" data-status="<?php echo $is_fully_evaluated ? 'completed' : 'pending'; ?>">
                            <div class="card-top">
                                <div class="teacher-profile-section">
                                    <div class="teacher-avatar">
                                        <img src="<?php echo getAvatarUrl($teacher['profile_pic'], $teacher['full_name']); ?>" alt="">
                                    </div>
                                    <div class="teacher-basic-info">
                                        <h3><?php echo htmlspecialchars($teacher['full_name']); ?></h3>
                                        <span class="dept-tag"><?php echo htmlspecialchars($teacher['department_name']); ?></span>
                                    </div>
                                </div>
                                <div class="completion-stat <?php echo $is_fully_evaluated ? 'full' : ''; ?>">
                                    <span class="stat-num"><?php echo $teacher_completed; ?>/<?php echo $teacher_total; ?></span>
                                    <span class="stat-label">Evaluated</span>
                                </div>
                            </div>

                            <div class="teacher-courses-section">
                                <h4>Assigned Courses</h4>
                                <div class="course-list">
                                    <?php foreach ($courses as $course):
                                        $course_pair = $course['course_id'] . '_' . $teacher['teacher_id_pk'];
                                        $is_course_evaluated = in_array($course_pair, $submitted_pairs);
                                    ?>
                                        <div class="course-row <?php echo $is_course_evaluated ? 'done' : ''; ?>">
                                            <div class="course-info">
                                                <span class="c-code"><?php echo htmlspecialchars($course['course_code']); ?></span>
                                                <span class="c-name"><?php echo htmlspecialchars($course['name']); ?></span>
                                            </div>
                                            <?php if ($is_course_evaluated): ?>
                                                <span class="eval-status-done">✓ Done</span>
                                            <?php else: ?>
                                                <a href="evaluation-page.php?course_id=<?php echo $course['course_id']; ?>&teacher_id=<?php echo $teacher['teacher_id_pk']; ?>" class="eval-now-btn">Evaluate</a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="card-footer">
                                <div class="teacher-contact">
                                    <span class="contact-email"><?php echo htmlspecialchars($teacher['email']); ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-records-card">
                    <div class="no-records-icon">👨‍🏫</div>
                    <h3>No Teachers Found</h3>
                    <p>You are not currently enrolled in any courses that require evaluation.</p>
                </div>
            <?php endif; ?>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

    <script src="my-teachers.js"></script>
</body>

</html>