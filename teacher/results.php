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

// If user is not a teacher, redirect
if ($user_role !== 'teacher') {
    header("Location: ../index.php");
    exit();
}

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get teacher information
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
    " . ($selected_period_id ? " AND e.evaluation_period_id = :period_id" : "")
;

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
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="results.css">
    <title>My Evaluation Results - Teacher Evaluation System</title>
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
                    <img class="img" src="<?php echo htmlspecialchars($teacher['profile_pic']); ?>" alt="Profile">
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
                    <label class="aside-menu-label"><strong>Teacher</strong></label>
                    <ul class="aside-menu">
                        <li class="menu-item"><a href="dashboard.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M277.8 8.6c-12.3-11.4-31.3-11.4-43.5 0l-224 208c-9.6 9-12.8 22.9-8 35.1S18.8 272 32 272l16 0 0 176c0 35.3 28.7 64 64 64l288 0c35.3 0 64-28.7 64-64l0-176 16 0c13.2 0 25-8.1 29.8-20.3s1.6-26.2-8-35.1l-224-208zM240 320l32 0c26.5 0 48 21.5 48 48l0 96-128 0 0-96c0-26.5 21.5-48 48-48z"/>
                                </svg>
                                Dashboard (Home)</a></li>
                        <li class="menu-item"><a href="results.php" class="menu-link active">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                                    <path d="M448 96c0-35.3-28.7-64-64-64L64 32C28.7 32 0 60.7 0 96L0 416c0 35.3 28.7 64 64 64l320 0c35.3 0 64-28.7 64-64l0-320zM256 152c0 13.3-10.7 24-24 24l-112 0c-13.3 0-24-10.7-24-24s10.7-24 24-24l112 0c13.3 0 24 10.7 24 24zm72 80c13.3 0 24 10.7 24 24s-10.7 24-24 24l-208 0c-13.3 0-24-10.7-24-24s10.7-24 24-24l208 0zM192 360c0 13.3-10.7 24-24 24l-48 0c-13.3 0-24-10.7-24-24s10.7-24 24-24l48 0c13.3 0 24 10.7 24 24z"/>
                                </svg>My Evaluation Results</a></li>
                        <li class="menu-item"><a href="settings.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M195.1 9.5C198.1-5.3 211.2-16 226.4-16l59.8 0c15.2 0 28.3 10.7 31.3 25.5L332 79.5c14.1 6 27.3 13.7 39.3 22.8l67.8-22.5c14.4-4.8 30.2 1.2 37.8 14.4l29.9 51.8c7.6 13.2 4.9 29.8-6.5 39.9L447 233.3c.9 7.4 1.3 15 1.3 22.7s-.5 15.3-1.3 22.7l53.4 47.5c11.4 10.1 14 26.8 6.5 39.9l-29.9 51.8c-7.6 13.1-23.4 19.2-37.8 14.4l-67.8-22.5c-12.1 9.1-25.3 16.7-39.3 22.8l-14.4 69.9c-3.1 14.9-16.2 25.5-31.3 25.5l-59.8 0c-15.2 0-28.3-10.7-31.3-25.5l-14.4-69.9c-14.1-6-27.2-13.7-39.3-22.8L73.5 432.3c-14.4 4.8-30.2-1.2-37.8-14.4L5.8 366.1c-7.6-13.2-4.9-29.8 6.5-39.9l53.4-47.5c-.9-7.4-1.3-15-1.3-22.7s.5-15.3 1.3-22.7L12.3 185.8c-11.4-10.1-14-26.8-6.5-39.9L35.7 94.1c7.6-13.2 23.4-19.2 37.8-14.4l67.8 22.5c12.1-9.1 25.3-16.7 39.3-22.8L195.1 9.5zM256.3 336a80 80 0 1 0 -.6-160 80 80 0 1 0 .6 160z"/>
                                </svg>Settings</a></li>
                    </ul>
                </li>
            </ul>
        </aside>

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
                        <h3><?php echo number_format($overall_avg_rating, 1); ?>/5</h3>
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
                                <div class="rating-value"><?php echo number_format($criterion['avg_rating'], 1); ?>/5</div>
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
                                    <p><strong>Rating:</strong> <?php echo number_format($eval['avg_rating'], 1); ?>/5</p>
                                    <p><strong>Submitted:</strong> <?php echo date('F j, Y', strtotime($eval['submitted_at'])); ?></p>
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
    
    <script src="results.js"></script>
</body>
</html>