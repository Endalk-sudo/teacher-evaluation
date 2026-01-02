<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$database = new Database();
$db = $database->getConnection();

// Fetch summary metrics
$total_evals = $db->query("SELECT COUNT(*) FROM evaluations WHERE status = 'completed'")->fetchColumn();
$total_pending = $db->query("SELECT COUNT(*) FROM evaluations WHERE status = 'pending'")->fetchColumn();
$avg_rating = $db->query("SELECT AVG(rating_value) FROM evaluation_answers")->fetchColumn();
$participation = ($total_evals + $total_pending > 0) ? ($total_evals / ($total_evals + $total_pending)) * 100 : 0;

// Fetch detailed teacher results
$query = "
    SELECT u.full_name, u.id as teacher_id, d.name as dept_name, c.name as course_name, c.id as course_id,
           AVG(ea.rating_value) as avg_score,
           COUNT(DISTINCT e.id) as response_count
    FROM users u
    JOIN teacher_assignments ta ON u.id = ta.teacher_id
    JOIN courses c ON ta.course_id = c.id
    JOIN departments d ON u.department_id = d.id
    LEFT JOIN evaluations e ON u.id = e.teacher_id AND e.status = 'completed'
    LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
    WHERE u.role = 'teacher'
    GROUP BY u.id, c.id
    ORDER BY avg_score DESC
";
$teacher_results = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="reports.css">
    <title>Admin - Reports</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-reports-main">
            <div class="page-header">
                <h1>Evaluation Reports & Analytics</h1>
            </div>

            <!-- Summary Cards -->
            <div class="summary-cards" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="summary-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;">
                    <h3 style="color: #666; font-size: 14px; margin-bottom: 10px;">Avg. Rating</h3>
                    <div style="font-size: 32px; font-weight: bold; color: var(--primary-color);"><?php echo number_format($avg_rating ?? 0, 1); ?></div>
                </div>
                <div class="summary-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;">
                    <h3 style="color: #666; font-size: 14px; margin-bottom: 10px;">Participation</h3>
                    <div style="font-size: 32px; font-weight: bold; color: #28a745;"><?php echo number_format($participation, 0); ?>%</div>
                </div>
                <div class="summary-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; text-align: center;">
                    <h3 style="color: #666; font-size: 14px; margin-bottom: 10px;">Completed Evals</h3>
                    <div style="font-size: 32px; font-weight: bold; color: #333;"><?php echo $total_evals; ?></div>
                </div>
            </div>

            <!-- Detailed Results -->
            <div class="table-container">
                <div class="section-header" style="display:flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h2>Detailed Teacher Performance</h2>
                    <div class="action-buttons" style="display:flex; gap:10px;">
                        <button class="action-btn" onclick="exportToCSV()" style="background:#28a745; color:white;">Export CSV</button>
                        <button class="action-btn" onclick="window.print()">Print Report</button>
                    </div>
                </div>
                <table class="reports-table" style="width:100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f8f9fa;">
                            <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Teacher Name</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Department</th>
                            <th style="padding: 12px; text-align: left; border-bottom: 2px solid #dee2e6;">Course</th>
                            <th style="padding: 12px; text-align: center; border-bottom: 2px solid #dee2e6;">Responses</th>
                            <th style="padding: 12px; text-align: center; border-bottom: 2px solid #dee2e6;">Avg. Score</th>
                            <th style="padding: 12px; text-align: center; border-bottom: 2px solid #dee2e6;">Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teacher_results as $tr): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 12px;">
                                    <a href="teacher-report-details.php?teacher_id=<?php echo $tr['teacher_id']; ?>&course_id=<?php echo $tr['course_id']; ?>" style="color: var(--primary-color); text-decoration: none; font-weight: bold;">
                                        <?php echo htmlspecialchars($tr['full_name']); ?>
                                    </a>
                                </td>
                                <td style="padding: 12px;"><?php echo htmlspecialchars($tr['dept_name']); ?></td>
                                <td style="padding: 12px;"><?php echo htmlspecialchars($tr['course_name']); ?></td>
                                <td style="padding: 12px; text-align: center;"><?php echo $tr['response_count']; ?></td>
                                <td style="padding: 12px; text-align: center; font-weight: bold;"><?php echo number_format($tr['avg_score'] ?? 0, 2); ?></td>
                                <td style="padding: 12px; text-align: center;">
                                    <?php
                                    $score = $tr['avg_score'];
                                    if ($score >= 4.5) echo '<span class="status-badge active" style="background:#d4edda; color:#155724;">Excellent</span>';
                                    elseif ($score >= 3.5) echo '<span class="status-badge active" style="background:#fff3cd; color:#856404;">Good</span>';
                                    elseif ($score > 0) echo '<span class="status-badge inactive" style="background:#f8d7da; color:#721c24;">Needs Impr.</span>';
                                    else echo '<span class="status-badge" style="background:#eee; color:#666;">No Data</span>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script>
        function exportToCSV() {
            let csv = [];
            let rows = document.querySelectorAll("table tr");

            for (let i = 0; i < rows.length; i++) {
                let row = [],
                    cols = rows[i].querySelectorAll("td, th");
                for (let j = 0; j < cols.length; j++)
                    row.push('"' + cols[j].innerText + '"');
                csv.push(row.join(","));
            }

            downloadCSV(csv.join("\n"), "evaluation_report.csv");
        }

        function downloadCSV(csv, filename) {
            let csvFile;
            let downloadLink;

            csvFile = new Blob([csv], {
                type: "text/csv"
            });
            downloadLink = document.createElement("a");
            downloadLink.download = filename;
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = "none";
            document.body.appendChild(downloadLink);
            downloadLink.click();
        }
    </script>

</html>