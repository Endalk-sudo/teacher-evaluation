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

// 1. Fetch Teacher Info
$stmt = $db->prepare("SELECT u.full_name, u.email, d.name as dept_name 
                      FROM users u 
                      LEFT JOIN departments d ON u.department_id = d.id 
                      WHERE u.id = :teacher_id");
$stmt->bindParam(':teacher_id', $teacher_id);
$stmt->execute();
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$teacher) {
    die("Teacher not found.");
}

// 2. Fetch Overall Statistics
$stats_query = "
    SELECT 
        COUNT(DISTINCT e.id) as total_evaluations,
        AVG(ea.rating_value) as overall_avg
    FROM evaluations e
    JOIN evaluation_answers ea ON e.id = ea.evaluation_id
    WHERE e.teacher_id = :teacher_id AND e.is_submitted = 1
";

if ($course_id) {
    $stats_query .= " AND e.course_id = :course_id";
}

$stmt = $db->prepare($stats_query);
$stmt->bindParam(':teacher_id', $teacher_id);
if ($course_id) $stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// 3. Fetch Course Breakdown (if no specific course selected)
$courses = [];
if (!$course_id) {
    $course_query = "
        SELECT 
            c.id, c.name, c.course_code,
            COUNT(DISTINCT e.id) as response_count,
            AVG(ea.rating_value) as avg_rating
        FROM evaluations e
        JOIN courses c ON e.course_id = c.id
        JOIN evaluation_answers ea ON e.id = ea.evaluation_id
        WHERE e.teacher_id = :teacher_id AND e.is_submitted = 1
        GROUP BY c.id, c.name, c.course_code
        ORDER BY avg_rating DESC
    ";
    $stmt = $db->prepare($course_query);
    $stmt->bindParam(':teacher_id', $teacher_id);
    $stmt->execute();
    $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // If course is selected, get its details for the header
    $stmt = $db->prepare("SELECT name, course_code FROM courses WHERE id = :id");
    $stmt->bindParam(':id', $course_id);
    $stmt->execute();
    $selected_course = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 4. Fetch Criteria Breakdown
$breakdown_query = "
    SELECT 
        ec.title as question,
        AVG(ea.rating_value) as avg_rating,
        COUNT(ea.rating_value) as response_count,
        SUM(CASE WHEN ea.rating_value = 5 THEN 1 ELSE 0 END) as count_5,
        SUM(CASE WHEN ea.rating_value = 4 THEN 1 ELSE 0 END) as count_4,
        SUM(CASE WHEN ea.rating_value = 3 THEN 1 ELSE 0 END) as count_3,
        SUM(CASE WHEN ea.rating_value = 2 THEN 1 ELSE 0 END) as count_2,
        SUM(CASE WHEN ea.rating_value = 1 THEN 1 ELSE 0 END) as count_1
    FROM evaluation_answers ea
    JOIN evaluations e ON ea.evaluation_id = e.id
    JOIN evaluation_criteria ec ON ea.criterion_id = ec.id
    WHERE e.teacher_id = :teacher_id AND e.is_submitted = 1
";

if ($course_id) {
    $breakdown_query .= " AND e.course_id = :course_id";
}

$breakdown_query .= " GROUP BY ec.id, ec.title, ec.order_number ORDER BY ec.order_number";

$stmt = $db->prepare($breakdown_query);
$stmt->bindParam(':teacher_id', $teacher_id);
if ($course_id) $stmt->bindParam(':course_id', $course_id);
$stmt->execute();
$breakdown_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group by category (Single category now)
$breakdown = ['Evaluation Criteria' => $breakdown_raw];

// 5. Fetch Comments
$c_query = "
    SELECT e.additional_comments, e.submitted_at, c.course_code
    FROM evaluations e
    LEFT JOIN courses c ON e.course_id = c.id
    WHERE e.teacher_id = :teacher_id 
    AND e.is_submitted = 1 
    AND e.additional_comments IS NOT NULL 
    AND e.additional_comments != ''
";
if ($course_id) $c_query .= " AND e.course_id = :course_id";
$c_query .= " ORDER BY e.submitted_at DESC";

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
    <link rel="stylesheet" href="reports.css?v=2">
    <title>Teacher Evaluation Report</title>
    <style>
        /* Additional inline styles for specific report elements */
        .report-header-card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        .teacher-info h1 { margin: 0; font-size: 1.8rem; color: var(--primary-black); }
        .teacher-info p { margin: 5px 0 0; color: #666; font-size: 1rem; }
        
        .progress-bar-bg {
            width: 100px;
            height: 8px;
            background: #eee;
            border-radius: 4px;
            overflow: hidden;
            display: inline-block;
            vertical-align: middle;
            margin-left: 10px;
        }
        .progress-bar-fill { height: 100%; background: var(--primary-color); }
        
        .course-card {
            background: white;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #eee;
            transition: transform 0.2s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        .course-card:hover { transform: translateY(-2px); border-color: var(--primary-color); box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        
        .rating-box {
            background: #f8f9fa;
            padding: 10px;
            border-radius: 4px;
            text-align: center;
            min-width: 60px;
        }
        .rating-val { font-weight: bold; font-size: 1.2rem; display: block; }
        
        .category-section { margin-top: 30px; }
        .category-title { 
            font-size: 1.2rem; 
            color: var(--primary-black); 
            border-bottom: 2px solid #eee; 
            padding-bottom: 10px; 
            margin-bottom: 15px;
        }
        
        .comment-item {
            background: white;
            border-left: 4px solid var(--primary-color);
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        @media print {
            .sidebar, .back-link, .print-btn-container { display: none !important; }
            .main-content { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
            body { background: white; }
            .report-header-card { box-shadow: none; border: 1px solid #ddd; }
        }
    </style>
</head>

<body>
    <?php include '../includes/header.php'; ?>
    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>
        <main class="reports-main">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <a href="reports.php" class="back-link" style="text-decoration: none; color: #666;">← Back to All Reports</a>
                <div class="print-btn-container">
                    <button onclick="window.print()" class="primary-btn" style="background: #6c757d;">🖨️ Print Report</button>
                </div>
            </div>

            <div class="report-header-card">
                <div class="teacher-info">
                    <h1><?php echo htmlspecialchars($teacher['full_name']); ?></h1>
                    <p><?php echo htmlspecialchars($teacher['dept_name'] ?? 'No Department'); ?> • <?php echo htmlspecialchars($teacher['email']); ?></p>
                    <?php if ($course_id && isset($selected_course)): ?>
                        <div style="margin-top: 10px; display: inline-block; background: #e9ecef; padding: 4px 8px; border-radius: 4px; font-size: 0.9rem;">
                            Current Filter: <strong><?php echo htmlspecialchars($selected_course['course_code'] . ' - ' . $selected_course['name']); ?></strong>
                            <a href="?teacher_id=<?php echo $teacher_id; ?>" style="margin-left: 5px; color: #dc3545; text-decoration: none;">✕</a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="stats-overview" style="display: flex; gap: 30px;">
                    <div style="text-align: center;">
                        <span style="font-size: 2.5rem; font-weight: bold; color: var(--primary-color); display: block;">
                            <?php echo number_format((float)$stats['overall_avg'], 2); ?>
                        </span>
                        <span style="color: #666; font-size: 0.9rem;">Overall Average</span>
                    </div>
                    <div style="text-align: center; border-left: 1px solid #eee; padding-left: 30px;">
                        <span style="font-size: 2.5rem; font-weight: bold; color: #333; display: block;">
                            <?php echo $stats['total_evaluations']; ?>
                        </span>
                        <span style="color: #666; font-size: 0.9rem;">Total Evaluations</span>
                    </div>
                </div>
            </div>

            <?php if (!$course_id && !empty($courses)): ?>
                <div class="courses-breakdown">
                    <h2 style="font-size: 1.3rem; margin-bottom: 15px; color: #444;">Course Performance</h2>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px;">
                        <?php foreach ($courses as $c): ?>
                            <a href="?teacher_id=<?php echo $teacher_id; ?>&course_id=<?php echo $c['id']; ?>" class="course-card">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                    <div>
                                        <div style="font-weight: bold; color: var(--primary-color); margin-bottom: 2px;"><?php echo htmlspecialchars($c['course_code']); ?></div>
                                        <div style="font-size: 0.95rem; margin-bottom: 5px;"><?php echo htmlspecialchars($c['name']); ?></div>
                                        <div style="font-size: 0.85rem; color: #777;"><?php echo $c['response_count']; ?> Responses</div>
                                    </div>
                                    <div class="rating-box">
                                        <span class="rating-val" style="color: <?php echo ($c['avg_rating'] >= 4) ? '#28a745' : (($c['avg_rating'] >= 3) ? '#ffc107' : '#dc3545'); ?>">
                                            <?php echo number_format($c['avg_rating'], 1); ?>
                                        </span>
                                        <span style="font-size: 0.7rem; color: #666;">/ 5.0</span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="detailed-breakdown">
                <h2 style="font-size: 1.3rem; margin: 30px 0 15px; color: #444;">Detailed Criteria Breakdown</h2>
                
                <?php if (empty($breakdown)): ?>
                    <div style="text-align: center; padding: 40px; background: white; border-radius: 8px;">
                        <p style="color: #666;">No evaluation data available yet.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($breakdown as $category => $items): ?>
                        <div class="category-section">
                            <h3 class="category-title"><?php echo htmlspecialchars($category); ?></h3>
                            <div class="table-container">
                                <table class="reports-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 40%;">Question</th>
                                            <th style="width: 15%; text-align: center;">Average</th>
                                            <th style="width: 45%;">Distribution</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['question']); ?></td>
                                                <td style="text-align: center;">
                                                    <span style="font-weight: bold; font-size: 1.1rem; color: <?php echo ($item['avg_rating'] >= 4) ? '#28a745' : (($item['avg_rating'] >= 3) ? '#ffc107' : '#dc3545'); ?>">
                                                        <?php echo number_format($item['avg_rating'], 2); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div style="display: flex; height: 8px; width: 100%; background: #f0f0f0; border-radius: 4px; overflow: hidden;">
                                                        <?php 
                                                            $total = $item['response_count']; 
                                                            if ($total > 0):
                                                                $colors = ['#28a745', '#5cb85c', '#ffc107', '#f0ad4e', '#d9534f']; // 5 to 1
                                                                $counts = [$item['count_5'], $item['count_4'], $item['count_3'], $item['count_2'], $item['count_1']];
                                                                for($i=0; $i<5; $i++): 
                                                                    $pct = ($counts[$i] / $total) * 100;
                                                                    if ($pct > 0):
                                                        ?>
                                                                    <div style="width: <?php echo $pct; ?>%; background: <?php echo $colors[$i]; ?>;" title="<?php echo (5-$i).' Stars: '.$counts[$i]; ?>"></div>
                                                        <?php 
                                                                    endif;
                                                                endfor;
                                                            endif;
                                                        ?>
                                                    </div>
                                                    <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: #888; margin-top: 3px;">
                                                        <span>5★</span>
                                                        <span>1★</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="comments-section">
                <h2 style="font-size: 1.3rem; margin: 40px 0 15px; color: #444;">Student Feedback</h2>
                <?php if (empty($comments)): ?>
                    <p style="color: #666; font-style: italic;">No qualitative feedback provided.</p>
                <?php else: ?>
                    <div style="display: grid; gap: 15px;">
                        <?php foreach ($comments as $c): ?>
                            <div class="comment-item">
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                    <span style="font-weight: bold; color: #555; font-size: 0.9rem;">
                                        <?php echo htmlspecialchars($c['course_code'] ?? 'General'); ?>
                                    </span>
                                    <span style="font-size: 0.8rem; color: #999;">
                                        <?php echo date('M d, Y', strtotime($c['submitted_at'])); ?>
                                    </span>
                                </div>
                                <p style="margin: 0; line-height: 1.5; color: #333;">"<?php echo htmlspecialchars($c['additional_comments']); ?>"</p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="margin-top: 50px; text-align: center; color: #999; font-size: 0.85rem;">
                Report Generated: <?php echo date('Y-m-d H:i:s'); ?>
            </div>
        </main>
    </section>
</body>
</html>