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
            $semester = $_POST['semester'] ?? 'Semester 1';
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $description = $_POST['description'] ?? '';

            $stmt = $db->prepare("
                INSERT INTO evaluation_periods (name, semester, start_date, end_date, description, status, academic_year_id) 
                VALUES (:name, :semester, :start, :end, :description, 'upcoming', NULL)
            ");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':semester', $semester);
            $stmt->bindParam(':start', $start_date);
            $stmt->bindParam(':end', $end_date);
            $stmt->bindParam(':description', $description);

            if ($stmt->execute()) {
                $message = "Evaluation period created successfully!";
            } else {
                $error = "Error creating evaluation period.";
            }
        } elseif ($action === 'update_period') {
            $period_id = $_POST['id'];
            $name = $_POST['name'];
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $description = $_POST['description'] ?? '';

            $stmt = $db->prepare("
                UPDATE evaluation_periods SET name = :name, start_date = :start, end_date = :end, description = :description 
                WHERE id = :id
            ");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':start', $start_date);
            $stmt->bindParam(':end', $end_date);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':id', $period_id);

            if ($stmt->execute()) {
                $message = "Evaluation period updated!";
            } else {
                $error = "Error updating period.";
            }
        } elseif ($action === 'set_status') {
            $period_id = $_POST['id'];
            $new_status = $_POST['status'];

            // If opening a period, close all others
            if ($new_status === 'open') {
                $db->prepare("UPDATE evaluation_periods SET status = 'closed' WHERE status = 'open'")->execute();
            }

            $stmt = $db->prepare("UPDATE evaluation_periods SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $period_id);

            if ($stmt->execute()) {
                $status_text = ($new_status === 'open') ? 'OPEN (Students can now submit evaluations)' : 'CLOSED (Results now available to teachers)';
                $message = "Period is now $status_text.";
            }
        } elseif ($action === 'delete_period') {
            $period_id = $_POST['id'];
            // Check for existing evaluations
            $stmt = $db->prepare("SELECT COUNT(*) FROM evaluations WHERE evaluation_period_id = :id");
            $stmt->bindParam(':id', $period_id);
            $stmt->execute();
            $eval_count = $stmt->fetchColumn();

            if ($eval_count > 0) {
                $error = "Cannot delete. This period has $eval_count evaluation(s).";
            } else {
                $stmt = $db->prepare("DELETE FROM evaluation_periods WHERE id = :id");
                $stmt->bindParam(':id', $period_id);
                if ($stmt->execute()) {
                    $message = "Evaluation period deleted.";
                }
            }
        } elseif ($action === 'generate_assignments') {
            $period_id = $_POST['id'];

            // Generate evaluation assignments for all active classes
            $query = "
                INSERT IGNORE INTO evaluations (student_id, teacher_id, course_id, section_id, academic_year_id, semester, evaluation_period_id)
                SELECT se.student_id, ta.teacher_id, ta.course_id, ta.section_id, ta.academic_year_id, ta.semester, :period_id
                FROM student_enrollments se
                JOIN teacher_assignments ta ON se.course_id = ta.course_id
                    AND se.section_id = ta.section_id
                    AND se.academic_year_id = ta.academic_year_id
                    AND se.semester = ta.semester
                WHERE se.status = 'enrolled' AND ta.status = 'active'
            ";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':period_id', $period_id);

            if ($stmt->execute()) {
                $count = $stmt->rowCount();
                $message = "Generated $count evaluation assignment(s).";
            } else {
                $error = "Error generating assignments.";
            }
        } elseif ($action === 'create_criteria') {
            $title = trim($_POST['title']);
            $description = trim($_POST['description']);
            $is_required = isset($_POST['is_required']) ? 1 : 0;

            if (empty($title) || empty($description)) {
                $error = "Title and description are required.";
            } else {
                // Get next order_number
                $stmt = $db->query("SELECT MAX(order_number) as max_order FROM evaluation_criteria");
                $max_order = $stmt->fetchColumn();
                $order_number = $max_order ? $max_order + 1 : 1;

                $stmt = $db->prepare("INSERT INTO evaluation_criteria (title, description, order_number, is_required) VALUES (:title, :desc, :order, :req)");
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':desc', $description);
                $stmt->bindParam(':order', $order_number);
                $stmt->bindParam(':req', $is_required);

                if ($stmt->execute()) {
                    $message = "Criteria added successfully.";
                } else {
                    $error = "Error adding criteria.";
                }
            }
        } elseif ($action === 'update_criteria') {
            $id = $_POST['id'];
            $title = trim($_POST['title']);
            $description = trim($_POST['description']);
            $order_number = (int)$_POST['order_number'];
            $is_required = isset($_POST['is_required']) ? 1 : 0;

            if (empty($title) || empty($description) || $order_number < 1) {
                $error = "Title, description, and valid order number are required.";
            } else {
                // Get current order
                $stmt = $db->prepare("SELECT order_number FROM evaluation_criteria WHERE id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                $current_order = $stmt->fetchColumn();

                if ($order_number != $current_order) {
                    if ($order_number < $current_order) {
                        // Shift up: increase order_numbers from new to current-1
                        $db->prepare("UPDATE evaluation_criteria SET order_number = order_number + 1 WHERE order_number >= :new AND order_number < :current AND id != :id")
                            ->execute([':new' => $order_number, ':current' => $current_order, ':id' => $id]);
                    } else {
                        // Shift down: decrease order_numbers from current+1 to new
                        $db->prepare("UPDATE evaluation_criteria SET order_number = order_number - 1 WHERE order_number > :current AND order_number <= :new AND id != :id")
                            ->execute([':current' => $current_order, ':new' => $order_number, ':id' => $id]);
                    }
                }

                $stmt = $db->prepare("UPDATE evaluation_criteria SET title = :title, description = :desc, order_number = :order, is_required = :req WHERE id = :id");
                $stmt->bindParam(':title', $title);
                $stmt->bindParam(':desc', $description);
                $stmt->bindParam(':order', $order_number);
                $stmt->bindParam(':req', $is_required);
                $stmt->bindParam(':id', $id);

                if ($stmt->execute()) {
                    $message = "Criteria updated successfully.";
                } else {
                    $error = "Error updating criteria.";
                }
            }
        } elseif ($action === 'delete_criteria') {
            $id = $_POST['id'];

            // Check if used in evaluations
            $stmt = $db->prepare("SELECT COUNT(*) FROM evaluation_answers WHERE criterion_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $usage_count = $stmt->fetchColumn();

            if ($usage_count > 0) {
                $error = "Cannot delete. This criteria has been used in $usage_count evaluation(s).";
            } else {
                // Get order_number
                $stmt = $db->prepare("SELECT order_number FROM evaluation_criteria WHERE id = :id");
                $stmt->bindParam(':id', $id);
                $stmt->execute();
                $order = $stmt->fetchColumn();

                // Delete
                $stmt = $db->prepare("DELETE FROM evaluation_criteria WHERE id = :id");
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    // Shift down higher order_numbers
                    $db->prepare("UPDATE evaluation_criteria SET order_number = order_number - 1 WHERE order_number > :order")->execute([':order' => $order]);
                    $message = "Criteria deleted successfully.";
                } else {
                    $error = "Error deleting criteria.";
                }
            }
        }
    }
}

// Fetch Periods
$query = "
    SELECT ep.*,
           (SELECT COUNT(*) FROM evaluations WHERE evaluation_period_id = ep.id) as eval_count,
           (SELECT COUNT(*) FROM evaluations WHERE evaluation_period_id = ep.id AND is_submitted = 1) as submitted_count
    FROM evaluation_periods ep
    ORDER BY ep.created_at DESC
";
$stmt = $db->query($query);
$periods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Criteria
$criteria = $db->query("SELECT * FROM evaluation_criteria WHERE status = 'active' ORDER BY order_number")->fetchAll(PDO::FETCH_ASSOC);

// Fetch Recent Assignments
$recent_evals = $db->query("
    SELECT e.id, u_s.full_name as student_name, u_t.full_name as teacher_name, c.name as course_name,
           s.name as section_name, e.is_submitted as eval_status, e.submitted_at, ep.name as period_name
    FROM evaluations e
    JOIN users u_s ON e.student_id = u_s.id
    JOIN users u_t ON e.teacher_id = u_t.id
    JOIN classes cl ON e.class_id = cl.id
    JOIN courses c ON cl.course_id = c.id
    JOIN sections s ON cl.section_id = s.id
    JOIN evaluation_periods ep ON e.evaluation_period_id = ep.id
    ORDER BY e.created_at DESC
    LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);



?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="evaluations.css">
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Admin - Evaluations Management</title>
    <style>
        #evaluation-modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            width: 100%;
            /* max-width: 500px; */
            position: relative;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.3s ease;
        }

        #evaluation-period-textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid var(--light-gray);
            border-radius: 4px;
            font-family: inherit;
            font-size: 0.9rem;
            resize: vertical;
            margin-bottom: 1rem;
        }
    </style>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-evaluations-main">
            <div class="page-header">
                <h1>Manage Evaluations</h1>
                <p>Create evaluation periods and track student submissions.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Tabs Navigation -->
            <div class="tabs-nav">
                <button class="tab-btn active" data-tab="periods">Evaluation Periods</button>
                <button class="tab-btn" data-tab="criteria">Criteria</button>
                <button class="tab-btn" data-tab="assignments">Submissions</button>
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
                                <th>Period Name</th>
                                <th>Semester</th>
                                <th>Start Date</th>
                                <th>End Date</th>
                                <th>Progress</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periods as $p): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($p['semester']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($p['start_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($p['end_date'])); ?></td>
                                    <td>
                                        <?php echo $p['submitted_count']; ?>/<?php echo $p['eval_count']; ?> submitted
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $p['status']; ?>">
                                            <?php echo ucfirst($p['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($p['status'] === 'upcoming'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="set_status">
                                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                                <input type="hidden" name="status" value="open">
                                                <button type="submit" class="action-btn success" style="background: #28a745; color: white;">Open</button>
                                            </form>
                                        <?php elseif ($p['status'] === 'open'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="set_status">
                                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                                <input type="hidden" name="status" value="closed">
                                                <button type="submit" class="action-btn warning">Close</button>
                                            </form>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Generate assignments for all active classes?')">
                                                <input type="hidden" name="action" value="generate_assignments">
                                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                                <button type="submit" class="action-btn" style="background: #17a2b8; color: white;">Sync</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="set_status">
                                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                                                <input type="hidden" name="status" value="open">
                                                <button type="submit" class="action-btn success">Reopen</button>
                                            </form>
                                        <?php endif; ?>
                                        <button class="action-btn edit-period-btn"
                                            data-id="<?php echo $p['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($p['name']); ?>"
                                            data-start="<?php echo $p['start_date']; ?>"
                                            data-end="<?php echo $p['end_date']; ?>"
                                            data-description="<?php echo htmlspecialchars($p['description'] ?? ''); ?>">Edit</button>
                                        <button class="action-btn danger delete-period-btn"
                                            data-id="<?php echo $p['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($p['name']); ?>"
                                            data-count="<?php echo $p['eval_count']; ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($periods)): ?>
                                <tr>
                                    <td colspan="7" style="text-align:center;">No evaluation periods created yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Criteria -->
            <div id="criteria" class="tab-content">
                <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h2>Evaluation Criteria</h2>
                        <p>These criteria form the standard evaluation form used by students.</p>
                    </div>
                    <div>
                        <button id="add-criteria-btn" class="primary-btn">+ Add New Criteria</button>
                        <a href="preview-evaluation.php" target="_blank" class="secondary-btn" style="text-decoration:none; margin-left: 10px;">Preview Form</a>
                    </div>
                </div>

                <div class="evaluation-criteria-list" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 20px; margin-top: 20px;">
                    <?php foreach ($criteria as $c): ?>
                        <div class="evaluation-criteria-card" style="background: white; padding: 20px; border-radius: 8px; border: 1px solid #ddd; position: relative;">
                            <div style="display: flex; justify-content: space-between; align-items: start;">
                                <div>
                                    <span style="font-size: 12px; color: #666; text-transform: uppercase;">Criteria #<?php echo $c['order_number']; ?></span>
                                    <h3 style="margin: 8px 0; color: #333;"><?php echo htmlspecialchars($c['title']); ?></h3>
                                </div>
                                <div style="color: #ffc107;">
                                    <?php for ($i = 0; $i < 5; $i++): ?>★<?php endfor; ?>
                                </div>
                            </div>
                            <p style="font-size: 14px; color: #555; margin-top: 10px; line-height: 1.5;"><?php echo htmlspecialchars($c['description']); ?></p>
                            <div style="margin-top: 15px; display: flex; gap: 10px;">
                                <button class="action-btn edit-criteria-btn"
                                    data-id="<?php echo $c['id']; ?>"
                                    data-title="<?php echo htmlspecialchars($c['title']); ?>"
                                    data-description="<?php echo htmlspecialchars($c['description']); ?>"
                                    data-order="<?php echo $c['order_number']; ?>"
                                    data-required="<?php echo $c['is_required']; ?>">Edit</button>
                                <button class="action-btn danger delete-criteria-btn"
                                    data-id="<?php echo $c['id']; ?>"
                                    data-title="<?php echo htmlspecialchars($c['title']); ?>">Delete</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tab Content: Assignments -->
            <div id="assignments" class="tab-content">
                <div class="section-header">
                    <h2>Recent Submissions</h2>
                    <p>Track student evaluation progress in real-time.</p>
                </div>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Teacher</th>
                                <th>Class</th>
                                <th>Period</th>
                                <th>Status</th>
                                <th>Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_evals as $a): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($a['student_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['teacher_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['course_name']); ?></td>
                                    <td><?php echo htmlspecialchars($a['period_name']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $a['eval_status'] == 1 ? 'completed' : 'pending'; ?>">
                                            <?php echo $a['eval_status'] == 1 ? 'Submitted' : 'Pending'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo $a['submitted_at'] ? date('M d, Y H:i', strtotime($a['submitted_at'])) : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($recent_evals)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;">No evaluation records yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </section>

    <!-- Create Period Modal -->
    <div id="create-period-modal" class="modal">
        <div class="modal-content" id="evaluation-modal-content">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2>Create Evaluation Period</h2>

            <form id="create-period-form" method="POST">
                <input type="hidden" name="action" value="create_period">

                <div class="form-group">
                    <label>Period Name</label>
                    <input type="text" name="name" id="period-name" required placeholder="e.g., Fall 2026 Mid-Semester">
                </div>

                <div class="form-group">
                    <label>Semester</label>
                    <select name="semester">
                        <option value="Semester 1">Semester 1</option>
                        <option value="Semester 2">Semester 2</option>
                        <option value="Semester 3">Semester 3</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Start Date & Time</label>
                        <input type="datetime-local" name="start_date" id="period-start" required>
                    </div>
                    <div class="form-group">
                        <label>End Date & Time</label>
                        <input type="datetime-local" name="end_date" id="period-end" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description (Optional)</label>
                    <textarea id="evaluation-period-textarea" name="description" rows="2" placeholder="Additional notes about this evaluation period"></textarea>
                </div>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Create Period</button>
                </div>
            </form>
        </div>
    </div>



    <!-- Edit Period Modal -->
    <div id="edit-period-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-edit-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2>Edit Evaluation Period</h2>
            <form id="edit-period-form" method="POST">
                <input type="hidden" name="action" value="update_period">
                <input type="hidden" name="id" id="edit-period-id">
                <div class="form-group">
                    <label>Period Name</label>
                    <input type="text" name="name" id="edit-period-name" required>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div class="form-group">
                        <label>Start Date & Time</label>
                        <input type="datetime-local" name="start_date" id="edit-period-start" required>
                    </div>
                    <div class="form-group">
                        <label>End Date & Time</label>
                        <input type="datetime-local" name="end_date" id="edit-period-end" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description (Optional)</label>
                    <textarea name="description" id="edit-period-desc" rows="2"></textarea>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Period Modal -->
    <div id="delete-period-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 400px; max-width: 90%;">
            <h2 style="color: #dc3545;">Confirm Delete</h2>
            <p id="delete-period-message"></p>
            <form id="delete-period-form" method="POST">
                <input type="hidden" name="action" value="delete_period">
                <input type="hidden" name="id" id="delete-period-id">
                <div class="form-actions" style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="button" class="action-btn" onclick="document.getElementById('delete-period-modal').style.display='none'">Cancel</button>
                    <button type="submit" class="action-btn danger" style="background: #dc3545; color: white;">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Criteria Modal -->
    <div id="add-criteria-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-add-criteria-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2>Add New Criteria</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_criteria">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required placeholder="e.g., Subject Knowledge">
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" required placeholder="Detailed description of the criteria"></textarea>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_required" checked> Required</label>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Add Criteria</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Criteria Modal -->
    <div id="edit-criteria-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-edit-criteria-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2>Edit Criteria</h2>
            <form id="edit-criteria-form" method="POST">
                <input type="hidden" name="action" value="update_criteria">
                <input type="hidden" name="id" id="edit-criteria-id">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" id="edit-criteria-title" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" id="edit-criteria-description" rows="3" required></textarea>
                </div>
                <div class="form-group">
                    <label>Order Number</label>
                    <input type="number" name="order_number" id="edit-criteria-order" min="1" required>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="is_required" id="edit-criteria-required"> Required</label>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Criteria Modal -->
    <div id="delete-criteria-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 400px; max-width: 90%;">
            <h2 style="color: #dc3545;">Confirm Delete</h2>
            <p id="delete-criteria-message"></p>
            <form id="delete-criteria-form" method="POST">
                <input type="hidden" name="action" value="delete_criteria">
                <input type="hidden" name="id" id="delete-criteria-id">
                <div class="form-actions" style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="button" class="action-btn" onclick="document.getElementById('delete-criteria-modal').style.display='none'">Cancel</button>
                    <button type="submit" class="action-btn danger" style="background: #dc3545; color: white;">Delete</button>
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

            // Create Period Modal
            const createModal = document.getElementById('create-period-modal');
            const createBtn = document.getElementById('create-period-btn');
            const closeCreateBtn = document.querySelector('.close-modal');

            if (createBtn) {
                createBtn.addEventListener('click', () => createModal.style.display = 'flex');
            }
            if (closeCreateBtn) {
                closeCreateBtn.addEventListener('click', () => createModal.style.display = 'none');
            }

            // Edit Period Modal
            const editModal = document.getElementById('edit-period-modal');
            const closeEditBtn = document.querySelector('.close-edit-modal');

            document.querySelectorAll('.edit-period-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('edit-period-id').value = btn.dataset.id;
                    document.getElementById('edit-period-name').value = btn.dataset.name;
                    document.getElementById('edit-period-start').value = btn.dataset.start;
                    document.getElementById('edit-period-end').value = btn.dataset.end;
                    document.getElementById('edit-period-desc').value = btn.dataset.description;
                    editModal.style.display = 'flex';
                });
            });

            closeEditBtn.addEventListener('click', () => editModal.style.display = 'none');

            // Delete Period Modal
            const deleteModal = document.getElementById('delete-period-modal');

            document.querySelectorAll('.delete-period-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('delete-period-id').value = btn.dataset.id;
                    const count = parseInt(btn.dataset.count);
                    if (count > 0) {
                        document.getElementById('delete-period-message').innerHTML =
                            `<strong>${btn.dataset.name}</strong> has ${count} evaluation(s). Delete anyway?`;
                    } else {
                        document.getElementById('delete-period-message').innerHTML =
                            `Are you sure you want to delete <strong>${btn.dataset.name}</strong>?`;
                    }
                    deleteModal.style.display = 'flex';
                });
            });

            // Criteria Modals
            const addCriteriaModal = document.getElementById('add-criteria-modal');
            const editCriteriaModal = document.getElementById('edit-criteria-modal');
            const deleteCriteriaModal = document.getElementById('delete-criteria-modal');

            const addCriteriaBtn = document.getElementById('add-criteria-btn');
            const closeAddCriteriaBtn = document.querySelector('.close-add-criteria-modal');
            const closeEditCriteriaBtn = document.querySelector('.close-edit-criteria-modal');

            if (addCriteriaBtn) {
                addCriteriaBtn.addEventListener('click', () => addCriteriaModal.style.display = 'flex');
            }
            if (closeAddCriteriaBtn) {
                closeAddCriteriaBtn.addEventListener('click', () => addCriteriaModal.style.display = 'none');
            }
            if (closeEditCriteriaBtn) {
                closeEditCriteriaBtn.addEventListener('click', () => editCriteriaModal.style.display = 'none');
            }

            document.querySelectorAll('.edit-criteria-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('edit-criteria-id').value = btn.dataset.id;
                    document.getElementById('edit-criteria-title').value = btn.dataset.title;
                    document.getElementById('edit-criteria-description').value = btn.dataset.description;
                    document.getElementById('edit-criteria-order').value = btn.dataset.order;
                    document.getElementById('edit-criteria-required').checked = btn.dataset.required == '1';
                    editCriteriaModal.style.display = 'flex';
                });
            });

            document.querySelectorAll('.delete-criteria-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('delete-criteria-id').value = btn.dataset.id;
                    document.getElementById('delete-criteria-message').innerHTML =
                        `Are you sure you want to delete <strong>${btn.dataset.title}</strong>?`;
                    deleteCriteriaModal.style.display = 'flex';
                });
            });

            window.addEventListener('click', (e) => {
                if (e.target === createModal) createModal.style.display = 'none';
                if (e.target === editModal) editModal.style.display = 'none';
                if (e.target === deleteModal) deleteModal.style.display = 'none';
                if (e.target === addCriteriaModal) addCriteriaModal.style.display = 'none';
                if (e.target === editCriteriaModal) editCriteriaModal.style.display = 'none';
                if (e.target === deleteCriteriaModal) deleteCriteriaModal.style.display = 'none';
            });
        });
    </script>
    <script src="../includes/form-validator.js"></script>
    <script>
        // Validation for period creation form (in modal)
        const createPeriodForm = document.getElementById('create-period-form');
        if (createPeriodForm) {
            new FormValidator('#create-period-form', {
                name: [{
                        type: 'required',
                        message: 'Period name is required'
                    },
                    {
                        type: 'minLength',
                        value: 5,
                        message: 'Name must be at least 5 characters'
                    }
                ],
                start_date: [{
                    type: 'required',
                    message: 'Start date is required'
                }],
                end_date: [{
                        type: 'required',
                        message: 'End date is required'
                    },
                    {
                        type: 'custom',
                        validate: (value) => {
                            const startDate = document.getElementById('period-start').value;
                            if (!startDate || !value) return true;
                            return new Date(value) > new Date(startDate);
                        },
                        message: 'End date must be after start date'
                    }
                ]
            });

            // Real-time validation for end date
            const startInput = document.getElementById('period-start');
            const endInput = document.getElementById('period-end');
            if (startInput && endInput) {
                startInput.addEventListener('change', function() {
                    if (endInput.value && new Date(endInput.value) <= new Date(this.value)) {
                        endInput.setCustomValidity('End date must be after start date');
                        endInput.style.borderColor = '#ef4444';
                    } else {
                        endInput.setCustomValidity('');
                        endInput.style.borderColor = '#e5e7eb';
                    }
                });
                endInput.addEventListener('change', function() {
                    if (startInput.value && new Date(this.value) <= new Date(startInput.value)) {
                        this.setCustomValidity('End date must be after start date');
                        this.style.borderColor = '#ef4444';
                    } else {
                        this.setCustomValidity('');
                        this.style.borderColor = '#e5e7eb';
                    }
                });
            }
        }

        // Validation for add criteria form (in modal)
        const addCriteriaForm = document.querySelector('#add-criteria-modal form');
        if (addCriteriaForm) {
            addCriteriaForm.id = 'add-criteria-form';
            new FormValidator('#add-criteria-form', {
                title: [{
                    type: 'required',
                    message: 'Criteria title is required'
                }],
                description: [{
                    type: 'required',
                    message: 'Description is required'
                }]
            });
        }
    </script>
</body>

</html>