<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$database = new Database();
$db = $database->getConnection();

// Get filter values
$filter_dept = $_GET['department'] ?? '';
$filter_period = $_GET['period'] ?? '';

// Build query with filters
$where_clauses = ["u.role = 'teacher'"];
$params = [];

if (!empty($filter_dept)) {
    $where_clauses[] = "u.department_id = :dept_id";
    $params[':dept_id'] = $filter_dept;
}

if (!empty($filter_period)) {
    $where_clauses[] = "e.evaluation_period_id = :period_id";
    $params[':period_id'] = $filter_period;
}

$where_sql = implode(' AND ', $where_clauses);

// Fetch summary metrics
$total_submitted = $db->query("SELECT COUNT(*) FROM evaluations WHERE is_submitted = 1")->fetchColumn();
$total_pending = $db->query("SELECT COUNT(*) FROM evaluations WHERE is_submitted = 0")->fetchColumn();

// Average rating calculation (only for submitted evaluations)
$avg_query = "
    SELECT AVG(ea.rating_value)
    FROM evaluation_answers ea
    JOIN evaluations e ON ea.evaluation_id = e.id
    WHERE e.is_submitted = 1 AND ea.rating_value IS NOT NULL
";
$avg_rating = $db->query($avg_query)->fetchColumn();

$participation = ($total_submitted + $total_pending > 0) ? round(($total_submitted / ($total_submitted + $total_pending)) * 100) : 0;

// Fetch detailed teacher results
$query = "
    SELECT u.id as teacher_id, u.full_name, d.name as dept_name,
           COUNT(DISTINCT e.id) as response_count,
           AVG(ea.rating_value) as avg_score
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN evaluations e ON u.id = e.teacher_id AND e.is_submitted = 1
    LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
    WHERE u.role = 'teacher' AND u.status = 'active'
    GROUP BY u.id, u.full_name, d.name
    ORDER BY avg_score DESC
";
$teacher_results = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Fetch department filters
$departments = $db->query("SELECT id, name FROM departments WHERE status = 'active' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$periods = $db->query("SELECT id, name FROM evaluation_periods ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Top performers
$top_performers = array_filter($teacher_results, function($t) {
    return $t['avg_score'] >= 4.0 && $t['response_count'] > 0;
});
usort($top_performers, function($a, $b) {
    return $b['avg_score'] <=> $a['avg_score'];
});
$top_performers = array_slice($top_performers, 0, 5);

// Needs improvement
$needs_improvement = array_filter($teacher_results, function($t) {
    return $t['avg_score'] > 0 && $t['avg_score'] < 3.0 && $t['response_count'] > 0;
});
usort($needs_improvement, function($a, $b) {
    return $a['avg_score'] <=> $b['avg_score'];
});
$needs_improvement = array_slice($needs_improvement, 0, 5);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="reports.css">
    <title>Admin - Reports & Analytics</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-reports-main">
            <div class="page-header">
                <h1>Evaluation Reports & Analytics</h1>
                <p>Comprehensive insights into teacher performance across departments.</p>
            </div>

            <!-- Filters -->
            <div class="filter-bar" style="background: white; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap;">
                <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12px;">Department</label>
                        <select name="department" onchange="this.form.submit()" style="padding: 8px; border-radius: 4px; border: 1px solid #ddd;">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo $filter_dept == $dept['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin: 0;">
                        <label style="font-size: 12px;">Evaluation Period</label>
                        <select name="period" onchange="this.form.submit()" style="padding: 8px; border-radius: 4px; border: 1px solid #ddd;">
                            <option value="">All Periods</option>
                            <?php foreach ($periods as $period): ?>
                                <option value="<?php echo $period['id']; ?>" <?php echo $filter_period == $period['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($period['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if (!empty($filter_dept) || !empty($filter_period)): ?>
                        <div class="form-group" style="margin: 0;">
                            <label style="font-size: 12px;">&nbsp;</label>
                            <a href="reports.php" class="action-btn" style="display: inline-block; padding: 8px 12px; background: #6c757d; color: white; text-decoration: none; border-radius: 4px;">Clear Filters</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Summary Cards -->
            <div class="summary-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="summary-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;">
                    <h3 style="color: #666; font-size: 14px; margin-bottom: 10px;">Overall Avg. Rating</h3>
                    <div style="font-size: 36px; font-weight: bold; color: var(--primary-color);">
                        <?php echo number_format($avg_rating ?? 0, 1); ?>
                    </div>
                    <div style="color: #ffc107; font-size: 20px; margin-top: 5px;">
                        <?php for ($i = 0; $i < 5; $i++): ?>
                            <?php if ($i < round($avg_rating ?? 0)): ?>★<?php else: ?>☆<?php endif; ?>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="summary-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;">
                    <h3 style="color: #666; font-size: 14px; margin-bottom: 10px;">Participation Rate</h3>
                    <div style="font-size: 36px; font-weight: bold; color: #28a745;"><?php echo $participation; ?>%</div>
                    <div style="font-size: 12px; color: #666; margin-top: 5px;"><?php echo $total_submitted; ?> submitted</div>
                </div>
                <div class="summary-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;">
                    <h3 style="color: #666; font-size: 14px; margin-bottom: 10px;">Completed</h3>
                    <div style="font-size: 36px; font-weight: bold; color: #333;"><?php echo $total_submitted; ?></div>
                    <div style="font-size: 12px; color: #666; margin-top: 5px;">evaluations</div>
                </div>
                <div class="summary-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;">
                    <h3 style="color: #666; font-size: 14px; margin-bottom: 10px;">Pending</h3>
                    <div style="font-size: 36px; font-weight: bold; color: #dc3545;"><?php echo $total_pending; ?></div>
                    <div style="font-size: 12px; color: #666; margin-top: 5px;">awaiting submission</div>
                </div>
            </div>

            <!-- Top Performers -->
            <?php if (!empty($top_performers)): ?>
            <div class="top-performers" style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                <h2 style="color: #155724; margin-bottom: 15px;">🏆 Top Performing Teachers</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <?php foreach ($top_performers as $tp): ?>
                        <div style="background: white; padding: 15px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($tp['full_name']); ?></strong>
                                <div style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($tp['dept_name'] ?? 'N/A'); ?></div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 24px; font-weight: bold; color: #28a745;"><?php echo number_format($tp['avg_score'], 1); ?></div>
                                <div style="color: #ffc107;"><?php for ($i = 0; $i < 5; $i++): ?><?php if ($i < round($tp['avg_score'])) echo '★'; endfor; ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Needs Improvement -->
            <?php if (!empty($needs_improvement)): ?>
            <div class="needs-improvement" style="background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%); padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                <h2 style="color: #721c24; margin-bottom: 15px;">⚠️ Needs Improvement</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
                    <?php foreach ($needs_improvement as $ni): ?>
                        <div style="background: white; padding: 15px; border-radius: 6px; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong><?php echo htmlspecialchars($ni['full_name']); ?></strong>
                                <div style="font-size: 12px; color: #666;"><?php echo htmlspecialchars($ni['dept_name'] ?? 'N/A'); ?></div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 24px; font-weight: bold; color: #dc3545;"><?php echo number_format($ni['avg_score'], 1); ?></div>
                                <div style="font-size: 12px; color: #666;"><?php echo $ni['response_count']; ?> responses</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Detailed Results -->
            <div class="table-container">
                <div class="section-header" style="display:flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h2>Teacher Performance Details</h2>
                    <div class="action-buttons" style="display:flex; gap:10px;">
                        <button class="action-btn" onclick="exportToCSV()" style="background:#28a745; color:white;">Export CSV</button>
                        <button class="action-btn" onclick="window.print()">Print Report</button>
                    </div>
                </div>
                <table class="reports-table" id="reports-table" style="width:100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden;">
                    <thead>
                        <tr style="background: var(--primary-color); color: white;">
                            <th style="padding: 15px; text-align: left;">Teacher Name</th>
                            <th style="padding: 15px; text-align: left;">Department</th>
                            <th style="padding: 15px; text-align: center;">Responses</th>
                            <th style="padding: 15px; text-align: center;">Avg. Score</th>
                            <th style="padding: 15px; text-align: center;">Rating</th>
                            <th style="padding: 15px; text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teacher_results as $tr): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 15px;">
                                    <strong><a href="teacher-report-details.php?teacher_id=<?php echo $tr['teacher_id']; ?>" style="text-decoration: none; color: inherit;"><?php echo htmlspecialchars($tr['full_name']); ?></a></strong>
                                </td>
                                <td style="padding: 15px;"><?php echo htmlspecialchars($tr['dept_name'] ?? 'N/A'); ?></td>
                                <td style="padding: 15px; text-align: center;"><?php echo $tr['response_count']; ?></td>
                                <td style="padding: 15px; text-align: center; font-weight: bold; font-size: 18px;">
                                    <?php if ($tr['avg_score']): ?>
                                        <?php echo number_format($tr['avg_score'], 2); ?>
                                    <?php else: ?>
                                        <span style="color: #999;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 15px; text-align: center;">
                                    <?php
                                    $score = $tr['avg_score'];
                                    if (!$score) {
                                        echo '<span class="status-badge" style="background:#eee; color:#666;">No Data</span>';
                                    } elseif ($score >= 4.5) {
                                        echo '<span class="status-badge active" style="background:#d4edda; color:#155724;">Excellent</span>';
                                    } elseif ($score >= 3.5) {
                                        echo '<span class="status-badge active" style="background:#fff3cd; color:#856404;">Good</span>';
                                    } elseif ($score >= 2.5) {
                                        echo '<span class="status-badge" style="background:#ffeeba; color:#856404;">Average</span>';
                                    } else {
                                        echo '<span class="status-badge inactive" style="background:#f8d7da; color:#721c24;">Needs Improvement</span>';
                                    }
                                    ?>
                                </td>
                                <td style="padding: 15px; text-align: center;">
                                    <a href="teacher-report-details.php?teacher_id=<?php echo $tr['teacher_id']; ?>" class="action-btn" style="background: var(--primary-color); color: white; text-decoration: none; padding: 6px 12px; font-size: 12px; border-radius: 4px;">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($teacher_results)): ?>
                            <tr>
                                <td colspan="6" style="padding: 30px; text-align: center; color: #666;">
                                    No teacher data available. Make sure teachers are assigned to classes and evaluations are submitted.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script>
        function exportToCSV() {
            let csv = [];
            let rows = document.querySelectorAll("#reports-table tr");
            
            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll("td, th");
                for (let j = 0; j < cols.length - 1; j++) { // Skip last column (rating badge)
                    let text = cols[j].innerText.replace(/"/g, '""');
                    row.push('"' + text + '"');
                }
                csv.push(row.join(","));
            }
            
            let csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
            let downloadLink = document.createElement("a");
            downloadLink.download = "teacher_evaluation_report.csv";
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = "none";
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }
    </script>

    <style>
        @media print {
            .sidebar, .main-header, .filter-bar, .action-buttons {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
            }
            .summary-card, .top-performers, .needs-improvement {
                break-inside: avoid;
            }
        }
    </style>
</body>

</html>
