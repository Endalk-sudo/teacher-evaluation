<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$db = (new Database())->getConnection();

// Fetch stats
// Total Teachers
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'");
$total_teachers = $stmt->fetchColumn();

// Total Students
$stmt = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
$total_students = $stmt->fetchColumn();

// Active Evaluations count (or status)
$stmt = $db->query("SELECT COUNT(*) FROM evaluation_periods WHERE status = 'active'");
$active_evaluations = $stmt->fetchColumn();
$eval_status = ($active_evaluations > 0) ? "Active ($active_evaluations)" : "No Active Periods";

?>
<!DOCTYPE html>
<html lang="en">
<!-- Admin Dashboard Page -->

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="dashboard.css">
    <title>Admin - Dashboard</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">

        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-dashboard-main">
            <div class="dashboard-header">
                <h1>Admin Dashboard</h1>
                <p>Welcome back, Admin. Here's an overview of the system.</p>
            </div>

            <div class="stats-container">
                <div class="stat-card">
                    <div class="stat-icon teacher-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512">
                            <path d="M320 16a104 104 0 1 1 0 208 104 104 0 1 1 0-208zM96 88a72 72 0 1 1 0 144 72 72 0 1 1 0-144zM0 416c0-70.7 57.3-128 128-128 12.8 0 25.2 1.9 36.9 5.4-32.9 36.8-52.9 85.4-52.9 138.6l0 16c0 11.4 2.4 22.2 6.7 32L32 480c-17.7 0-32-14.3-32-32l0-32zm521.3 64c4.3-9.8 6.7-20.6 6.7-32l0-16c0-53.2-20-101.8-52.9-138.6 11.7-3.5 24.1-5.4 36.9-5.4 70.7 0 128 57.3 128 128l0 32c0 17.7-14.3 32-32 32l-86.7 0zM472 160a72 72 0 1 1 144 0 72 72 0 1 1 -144 0zM160 432c0-88.4 71.6-160 160-160s160 71.6 160 160l0 16c0 17.7-14.3 32-32 32l-256 0c-17.7 0-32-14.3-32-32l0-16z" />
                        </svg>
                    </div>
                    <div class="stat-info">
                        <h3>Total Teachers</h3>
                        <p class="stat-number" id="total-teachers"><?php echo $total_teachers; ?></p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon student-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                            <path d="M224 256A128 128 0 1 0 224 0a128 128 0 1 0 0 256zm-45.7 48C79.8 304 0 383.8 0 482.3C0 498.7 13.3 512 29.7 512H418.3c16.4 0 29.7-13.3 29.7-29.7C448 383.8 368.2 304 269.7 304H178.3z" />
                        </svg>
                    </div>
                    <div class="stat-info">
                        <h3>Total Students</h3>
                        <p class="stat-number" id="total-students"><?php echo $total_students; ?></p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon eval-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                            <path d="M40 48C26.7 48 16 58.7 16 72l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24L40 48zM192 64c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L192 64zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zM16 232l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24l-48 0c-13.3 0-24 10.7-24 24zM40 368c-13.3 0-24 10.7-24 24l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24l-48 0z" />
                        </svg>
                    </div>
                    <div class="stat-info">
                        <h3>Evaluations</h3>
                        <p class="stat-number" id="active-eval-status"><?php echo $eval_status; ?></p>
                    </div>
                </div>
            </div>

            <div class="quick-actions">
                <h2>Quick Actions</h2>
                <div class="actions-grid">
                    <a href="evaluations.php" class="action-card">
                        <div class="action-icon">📝</div>
                        <span>Manage Evaluations</span>
                    </a>
                    <a href="courses.php" class="action-card">
                        <div class="action-icon">📚</div>
                        <span>Manage Courses</span>
                    </a>
                    <a href="users.php" class="action-card">
                        <div class="action-icon">👥</div>
                        <span>Manage Users</span>
                    </a>
                    <a href="reports.php" class="action-card">
                        <div class="action-icon">📊</div>
                        <span>View Reports</span>
                    </a>
                    <a href="settings.php" class="action-card">
                        <div class="action-icon">⚙️</div>
                        <span>System Settings</span>
                    </a>
                </div>
            </div>
        </main>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>

</html>