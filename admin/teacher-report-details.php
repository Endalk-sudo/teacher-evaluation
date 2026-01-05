<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

checkRole('admin');

$db = (new Database())->getConnection();

$teacher_id = $_GET['teacher_id'] ?? null;
$course_id = $_GET['course_id'] ?? null;

if (!$teacher_id) {
    header("Location: reports.php");
    exit();
}

// Fetch Teacher and Course info
$stmt = $db->prepare("SELECT u.full_name as teacher_name, c.name as course_name, c.course_code 
                      FROM users u 
                      LEFT JOIN courses c ON c.id = :course_id 
                      WHERE u.id = :teacher_id");
$stmt->bindParam(':teacher_id', $teacher_id);
$stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$info = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch Breakdown by Criteria
$query = "
    SELECT ec.category, ec.title as question,
           AVG(ea.rating_value) as avg_rating,
           COUNT(ea.rating_value) as response_count
    FROM evaluation_answers ea
    JOIN evaluations e ON ea.evaluation_id = e.id
    JOIN evaluation_criteria ec ON ea.criterion_id = ec.id
    WHERE e.teacher_id = :teacher_id AND e.status = 'submitted'
";

if ($course_id) {
    $query .= " AND e.course_id = :course_id";
}

$query .= " GROUP BY ec.id ORDER BY ec.category, ec.order_number";

$stmt = $db->prepare($query);
$stmt->bindParam(':teacher_id', $teacher_id);
if ($course_id) $stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$breakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Comments
$c_query = "SELECT additional_comments, submitted_at FROM evaluations WHERE teacher_id = :teacher_id AND status = 'submitted' AND additional_comments IS NOT NULL AND additional_comments != ''";
if ($course_id) $c_query .= " AND course_id = :course_id";
$c_query .= " ORDER BY submitted_at DESC";

$stmt = $db->prepare($c_query);
$stmt->bindParam(':teacher_id', $teacher_id);
if ($course_id) $stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="reports.css">
    <title>Report Details</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>
    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>
        <main class="reports-main" style="padding: 20px; width: 100%;">
            <a href="reports.php" class="back-link">← Back to Summaries</a>

            <div class="report-header">
                <h1>Report Details: <?php echo htmlspecialchars($info['teacher_name']); ?></h1>
                <?php if ($course_id): ?>
                    <h2 style="color: #666; font-size: 1.2rem;"><?php echo htmlspecialchars($info['course_code'] . ' - ' . $info['course_name']); ?></h2>
                <?php else: ?>
                    <h2 style="color: #666; font-size: 1.2rem;">All Courses</h2>
                <?php endif; ?>
            </div>

            <div class="table-container" style="margin-top: 30px;">
                <h3>Criteria Breakdown</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Question</th>
                            <th>Responses</th>
                            <th>Average Rating</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($breakdown as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['category']); ?></td>
                                <td><?php echo htmlspecialchars($row['question']); ?></td>
                                <td><?php echo $row['response_count']; ?></td>
                                <td style="font-weight: bold;"><?php echo number_format($row['avg_rating'], 2); ?> / 5.0</td>
                                <td>
                                    <?php
                                    $score = $row['avg_rating'];
                                    $color = ($score >= 4) ? '#28a745' : (($score >= 3) ? '#ffc107' : '#dc3545');
                                    ?>
                                    <div style="width: 100px; height: 10px; background: #e9ecef; border-radius: 5px; overflow: hidden;">
                                        <div style="width: <?php echo ($score / 5) * 100; ?>%; height: 100%; background: <?php echo $color; ?>;"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="comments-section" style="margin-top: 40px;">
                <h3>Qualitative Feedback</h3>
                <?php if (count($comments) > 0): ?>
                    <div style="display: grid; gap: 15px;">
                        <?php foreach ($comments as $c): ?>
                            <div class="comment-card" style="background: white; padding: 15px; border-left: 4px solid var(--primary-color); border-radius: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                                <p>"<?php echo htmlspecialchars($c['additional_comments']); ?>"</p>
                                <span style="font-size: 0.8rem; color: #999;">Submitted on <?php echo date('M d, Y', strtotime($c['submitted_at'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>No qualitative feedback provided.</p>
                <?php endif; ?>
            </div>
        </main>
    </section>
</body>

</html>