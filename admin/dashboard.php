<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$db = (new Database())->getConnection();

// Fetch comprehensive stats
// Total counts
$total_teachers = $db->query("SELECT COUNT(*) FROM users WHERE role = 'teacher' AND status = 'active'")->fetchColumn();
$total_students = $db->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")->fetchColumn();
$total_admins = $db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

// Organization stats
$total_departments = $db->query("SELECT COUNT(*) FROM departments WHERE status = 'active'")->fetchColumn();
$total_sections = $db->query("SELECT COUNT(*) FROM sections WHERE status = 'active'")->fetchColumn();
$total_academic_years = $db->query("SELECT COUNT(*) FROM academic_years")->fetchColumn();
$total_courses = $db->query("SELECT COUNT(*) FROM courses WHERE status = 'active'")->fetchColumn();
$total_classes = $db->query("SELECT COUNT(*) FROM classes WHERE status = 'active'")->fetchColumn();

// Active evaluation period
$stmt = $db->query("SELECT COUNT(*) FROM evaluation_periods WHERE status = 'open'");
$open_evaluations = $stmt->fetchColumn();
$eval_status = ($open_evaluations > 0) ? "Open ($open_evaluations)" : "Closed";

// Active academic year
$active_acad_year = $db->query("SELECT year_name FROM academic_years WHERE status = 'active' LIMIT 1")->fetchColumn();

// Recent activity
$recent_evals = $db->query("
    SELECT e.id, u_s.full_name as student_name, u_t.full_name as teacher_name, c.name as class_name, e.submitted_at
    FROM evaluations e
    JOIN users u_s ON e.student_id = u_s.id
    JOIN users u_t ON e.teacher_id = u_t.id
    JOIN classes c ON e.class_id = c.id
    WHERE e.is_submitted = 1
    ORDER BY e.submitted_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<!-- Admin Dashboard Page -->

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="dashboard.css?v=4">
    <title>Admin - Dashboard</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">

        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-dashboard-main">
            <div class="dashboard-welcome">
                <div class="welcome-content">
                    <h1>👋 Welcome back, Admin!</h1>
                    <p>Here's a comprehensive overview of your Teacher Evaluation System</p>
                    <?php if ($active_acad_year): ?>
                        <p style="font-size: 14px; color: #666; margin-top: 5px;">📅 Current Academic Year: <strong><?php echo htmlspecialchars($active_acad_year); ?></strong></p>
                    <?php endif; ?>
                </div>
                <div class="welcome-stats">
                    <div class="quick-stat">
                        <span class="stat-value"><?php echo $total_teachers + $total_students; ?></span>
                        <span class="stat-label">Total Users</span>
                    </div>
                    <div class="quick-stat">
                        <span class="stat-value"><?php echo $open_evaluations > 0 ? 'Active' : 'Closed'; ?></span>
                        <span class="stat-label">Eval Period</span>
                    </div>
                </div>
            </div>

            <!-- Organization Overview -->
            <div class="system-overview">
                <h2>🏢 Organization Structure</h2>
                <div class="stats-container">
                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e3f2fd; color: #1976d2;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                                <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Departments</h3>
                            <p class="stat-number"><?php echo $total_departments; ?></p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: #f3e5f5; color: #7b1fa2;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                                <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Sections/Classes</h3>
                            <p class="stat-number"><?php echo $total_sections; ?></p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: #fff3e0; color: #f57c00;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                                <path d="M19 19H5V8h14m-3-7v2H8V1H6v2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-1V1m-1 11h-5v5h5v-5z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Academic Years</h3>
                            <p class="stat-number"><?php echo $total_academic_years; ?></p>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon" style="background: #e8f5e9; color: #388e3c;">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24">
                                <path d="M12 3L1 9l4 2.18v6L12 21l7-3.82v-6l2-1.09V17h2V9L12 3zm6.82 6L12 12.72 5.18 9 12 5.28 18.82 9zM17 15.99l-5 2.73-5-2.73v-3.72L12 15l5-2.73v3.72z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Courses</h3>
                            <p class="stat-number"><?php echo $total_courses; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Users Overview -->
            <div class="system-overview">
                <h2>👥 Users Overview</h2>
                <div class="stats-container">
                    <div class="stat-card featured">
                        <div class="stat-icon teacher-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512">
                                <path d="M320 16a104 104 0 1 1 0 208 104 104 0 1 1 0-208zM96 88a72 72 0 1 1 0 144 72 72 0 1 1 0-144zM0 416c0-70.7 57.3-128 128-128 12.8 0 25.2 1.9 36.9 5.4-32.9 36.8-52.9 85.4-52.9 138.6l0 16c0 11.4 2.4 22.2 6.7 32L32 480c-17.7 0-32-14.3-32-32l0-32zm521.3 64c4.3-9.8 6.7-20.6 6.7-32l0-16c0-53.2-20-101.8-52.9-138.6 11.7-3.5 24.1-5.4 36.9-5.4 70.7 0 128 57.3 128 128l0 32c0 17.7-14.3 32-32 32l-86.7 0zM472 160a72 72 0 1 1 144 0 72 72 0 1 1 -144 0zM160 432c0-88.4 71.6-160 160-160s160 71.6 160 160l0 16c0 17.7-14.3 32-32 32l-256 0c-17.7 0-32-14.3-32-32l0-16z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Total Teachers</h3>
                            <p class="stat-number"><?php echo $total_teachers; ?></p>
                            <div class="stat-trend positive">↗️ Active</div>
                        </div>
                    </div>

                    <div class="stat-card featured">
                        <div class="stat-icon student-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512">
                                <path d="M224 256A128 128 0 1 0 224 0a128 128 0 1 0 0 256zm-45.7 48C79.8 304 0 383.8 0 482.3C0 498.7 13.3 512 29.7 512H418.3c16.4 0 29.7-13.3 29.7-29.7C448 383.8 368.2 304 269.7 304H178.3z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Total Students</h3>
                            <p class="stat-number"><?php echo $total_students; ?></p>
                            <div class="stat-trend positive">↗️ Growing</div>
                        </div>
                    </div>

                    <div class="stat-card featured">
                        <div class="stat-icon admin-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                <path d="M40 48C26.7 48 16 58.7 16 72l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24L40 48zM192 64c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L192 64zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zM16 232l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24l-48 0c-13.3 0-24 10.7-24 24zM40 368c-13.3 0-24 10.7-24 24l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24l-48 0z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Administrators</h3>
                            <p class="stat-number"><?php echo $total_admins; ?></p>
                        </div>
                    </div>

                    <div class="stat-card featured">
                        <div class="stat-icon eval-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                <path d="M40 48C26.7 48 16 58.7 16 72l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24L40 48zM192 64c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32L192 64zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zm0 160c-17.7 0-32 14.3-32 32s14.3 32 32 32l288 0c17.7 0 32-14.3 32-32s-14.3-32-32-32l-288 0zM16 232l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24l-48 0c-13.3 0-24 10.7-24 24zM40 368c-13.3 0-24 10.7-24 24l0 48c0 13.3 10.7 24 24 24l48 0c13.3 0 24-10.7 24-24l0-48c0-13.3-10.7-24-24-24l-48 0z"/>
                            </svg>
                        </div>
                        <div class="stat-info">
                            <h3>Active Classes</h3>
                            <p class="stat-number"><?php echo $total_classes; ?></p>
                            <div class="stat-trend <?php echo $open_evaluations > 0 ? 'active' : 'neutral'; ?>">
                                <?php echo $open_evaluations > 0 ? '🟢 Open' : '⚪ Closed'; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="quick-actions">
                <h2>🚀 Quick Actions</h2>
                <p>Access the most commonly used administrative functions</p>
                <div class="actions-grid">
                    <a href="departments.php" class="action-card primary">
                        <div class="action-icon">🏢</div>
                        <div class="action-content">
                            <span class="action-title">Departments</span>
                            <span class="action-desc">Manage departments</span>
                        </div>
                    </a>
                    <a href="academic_years.php" class="action-card secondary">
                        <div class="action-icon">📅</div>
                        <div class="action-content">
                            <span class="action-title">Academic Years</span>
                            <span class="action-desc">Manage academic calendar</span>
                        </div>
                    </a>
                    <a href="sections.php" class="action-card tertiary">
                        <div class="action-icon">👥</div>
                        <div class="action-content">
                            <span class="action-title">Sections</span>
                            <span class="action-desc">Manage student sections</span>
                        </div>
                    </a>
                    <a href="classes.php" class="action-card quaternary">
                        <div class="action-icon">📚</div>
                        <div class="action-content">
                            <span class="action-title">Classes</span>
                            <span class="action-desc">Create & manage classes</span>
                        </div>
                    </a>
                    <a href="users.php" class="action-card">
                        <div class="action-icon">👤</div>
                        <div class="action-content">
                            <span class="action-title">Manage Users</span>
                            <span class="action-desc">Handle all users</span>
                        </div>
                    </a>
                    <a href="courses.php" class="action-card">
                        <div class="action-icon">📖</div>
                        <div class="action-content">
                            <span class="action-title">Courses</span>
                            <span class="action-desc">Manage courses</span>
                        </div>
                    </a>
                    <a href="evaluations.php" class="action-card">
                        <div class="action-icon">📝</div>
                        <div class="action-content">
                            <span class="action-title">Evaluations</span>
                            <span class="action-desc">Manage evaluation periods</span>
                        </div>
                    </a>
                    <a href="reports.php" class="action-card">
                        <div class="action-icon">📊</div>
                        <div class="action-content">
                            <span class="action-title">Reports</span>
                            <span class="action-desc">View analytics</span>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Recent Evaluations -->
            <?php if (!empty($recent_evals)): ?>
            <div class="recent-activity">
                <h2>📋 Recent Evaluations</h2>
                <p>Latest evaluation submissions from students</p>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Teacher</th>
                                <th>Class</th>
                                <th>Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_evals as $eval): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($eval['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($eval['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($eval['class_name']); ?></td>
                                    <td><?php echo $eval['submitted_at'] ? date('M d, Y H:i', strtotime($eval['submitted_at'])) : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>

</html>
