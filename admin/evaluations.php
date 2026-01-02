<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'create_period') {
            $name = $_POST['name'];
            $start = $_POST['start_date'];
            $end = $_POST['end_date'];
            $acad_year_id = 1; // Default

            $stmt = $db->prepare("INSERT INTO evaluation_periods (name, academic_year_id, start_date, end_date, status) VALUES (:name, :acad, :start, :end, 'upcoming')");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':acad', $acad_year_id);
            $stmt->bindParam(':start', $start);
            $stmt->bindParam(':end', $end);

            if ($stmt->execute()) {
                $message = "Evaluation period created successfully!";
            }
        } elseif ($action === 'add_criteria') {
            $title = $_POST['title'];
            $category = $_POST['category'] ?? 'Teaching Quality';

            $stmt = $db->prepare("INSERT INTO evaluation_criteria (title, category) VALUES (:title, :cat)");
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':cat', $category);
            if ($stmt->execute()) {
                $message = "Criteria added successfully!";
            }
        } elseif ($action === 'auto_generate') {
            // Logic: Create 'evaluations' records for all students matching teacher assignments
            // Query to find all student-course-teacher-section matches for current active period
            $period_id = $_POST['period_id'];

            $query = "
                INSERT IGNORE INTO evaluations (student_id, teacher_id, course_id, section_id, academic_year_id, evaluation_period_id, semester)
                SELECT se.student_id, ta.teacher_id, se.course_id, se.section_id, se.academic_year_id, :period_id, se.semester
                FROM student_enrollments se
                JOIN teacher_assignments ta ON se.course_id = ta.course_id AND se.section_id = ta.section_id
                WHERE se.status = 'enrolled'
            ";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':period_id', $period_id);
            if ($stmt->execute()) {
                $count = $stmt->rowCount();
                $message = "Generated $count new evaluation assignments.";
            } else {
                $error = "Error generating assignments.";
            }
        }
    }
}

// Fetch Periods
$periods = $db->query("SELECT * FROM evaluation_periods ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Criteria
$criteria = $db->query("SELECT * FROM evaluation_criteria WHERE status = 'active' ORDER BY order_number")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Assignments (Recent 50 for overview)
$assignments = $db->query("
    SELECT e.*, u_s.full_name as student_name, u_t.full_name as teacher_name, c.name as course_name
    FROM evaluations e
    JOIN users u_s ON e.student_id = u_s.id
    JOIN users u_t ON e.teacher_id = u_t.id
    JOIN courses c ON e.course_id = c.id
    ORDER BY e.created_at DESC LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="evaluations.css">
    <title>Admin - Evaluations</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-evaluations-main">
            <div class="page-header">
                <h1>Manage Evaluations</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <!-- Tabs Navigation -->
            <div class="tabs-nav">
                <button class="tab-btn active" data-tab="periods">Evaluation Periods</button>
                <button class="tab-btn" data-tab="criteria">Criteria & Questions</button>
                <button class="tab-btn" data-tab="assignments">Assignments</button>
            </div>

            <!-- Tab Content: Evaluation Periods -->
            <div id="periods" class="tab-content active">
                <div class="section-header" style="display:flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>Evaluation Periods</h2>
                    <button id="create-period-btn" class="primary-btn">+ Create New Period</button>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periods as $p): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                                    <td><?php echo $p['start_date']; ?></td>
                                    <td><?php echo $p['end_date']; ?></td>
                                    <td><span class="status-badge <?php echo $p['status']; ?>"><?php echo ucfirst($p['status']); ?></span></td>
                                    <td>
                                        <?php if ($p['status'] === 'active'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="auto_generate">
                                                <input type="hidden" name="period_id" value="<?php echo $p['id']; ?>">
                                                <button type="submit" class="action-btn">Sync Assignments</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Criteria -->
            <div id="criteria" class="tab-content">
                <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2>Evaluation Criteria</h2>
                        <p>Manage the questions students will answer during evaluation.</p>
                    </div>
                    <a href="preview-evaluation.php" target="_blank" class="secondary-btn" style="text-decoration:none;">Preview Form</a>
                </div>

                <div class="evaluation-criteria-list" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
                    <?php foreach ($criteria as $c): ?>
                        <div class="evaluation-criteria-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd;">
                            <span style="font-size: 12px; color: #666; text-transform: uppercase;"><?php echo htmlspecialchars($c['category']); ?></span>
                            <h3 style="margin: 10px 0;"><?php echo htmlspecialchars($c['title']); ?></h3>
                            <p style="font-size: 14px; color: #444;"><?php echo htmlspecialchars($c['description'] ?? ''); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="add-criteria" style="margin-top: 40px; background: #eee; padding: 20px; border-radius: 8px;">
                    <h3>Add New Criteria Question</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_criteria">
                        <div class="form-group">
                            <label>Question/Criteria Title</label>
                            <input type="text" name="title" required placeholder="e.g. Rate the teacher's clarity...">
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select name="category">
                                <option value="Teaching Quality">Teaching Quality</option>
                                <option value="Communication">Communication</option>
                                <option value="Fairness">Fairness</option>
                                <option value="Punctuality">Punctuality</option>
                            </select>
                        </div>
                        <button type="submit" class="primary-btn">Add Criteria</button>
                    </form>
                </div>
            </div>

            <!-- Tab Content: Assignments -->
            <div id="assignments" class="tab-content">
                <div class="section-header">
                    <h2>Evaluation Assignments (Latest 50)</h2>
                    <p>Track student evaluation progress.</p>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Teacher</th>
                                <th>Course</th>
                                <th>Status</th>
                                <th>Submitted At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['course_name']); ?></td>
                                    <td><span class="status-badge <?php echo $a['status']; ?>"><?php echo ucfirst($a['status']); ?></span></td>
                                    <td><?php echo $a['submitted_at'] ?? 'N/A'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </section>

    <!-- Create Period Modal -->
    <div id="create-period-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2>Create New Evaluation Period</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_period">
                <div class="form-group">
                    <label>Name (e.g. 2025 Semester 1)</label>
                    <input type="text" name="name" required placeholder="e.g., Spring Semester 2025">
                </div>
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" required>
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" required>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Create Period</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tabs
            const tabBtns = document.querySelectorAll('.tab-btn');
            const tabContents = document.querySelectorAll('.tab-content');
            tabBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    btn.classList.add('active');
                    document.getElementById(btn.dataset.tab).classList.add('active');
                });
            });

            // Modal
            const modal = document.getElementById('create-period-modal');
            const addBtn = document.getElementById('create-period-btn');
            const closeBtn = document.querySelector('.close-modal');

            if (addBtn) {
                addBtn.addEventListener('click', () => modal.style.display = 'flex');
            }
            closeBtn.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });
        });
    </script>
</body>

</html>