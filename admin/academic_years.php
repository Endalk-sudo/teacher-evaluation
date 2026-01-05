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

        if ($action === 'save_year') {
            $year_id = $_POST['id'] ?? '';
            $year_name = $_POST['year_name'];
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $semester = $_POST['semester'] ?? 'Semester 1';
            $status = $_POST['status'] ?? 'inactive';

            if (!empty($year_id)) {
                // Update
                $stmt = $db->prepare("UPDATE academic_years SET year_name = :year_name, start_date = :start_date, end_date = :end_date, semester = :semester, status = :status WHERE id = :id");
                $stmt->bindParam(':year_name', $year_name);
                $stmt->bindParam(':start_date', $start_date);
                $stmt->bindParam(':end_date', $end_date);
                $stmt->bindParam(':semester', $semester);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':id', $year_id);

                if ($stmt->execute()) {
                    $message = "Academic year updated successfully!";
                } else {
                    $error = "Error updating academic year.";
                }
            } else {
                // Create
                $stmt = $db->prepare("INSERT INTO academic_years (year_name, start_date, end_date, semester, status) VALUES (:year_name, :start_date, :end_date, :semester, :status)");
                $stmt->bindParam(':year_name', $year_name);
                $stmt->bindParam(':start_date', $start_date);
                $stmt->bindParam(':end_date', $end_date);
                $stmt->bindParam(':semester', $semester);
                $stmt->bindParam(':status', $status);

                if ($stmt->execute()) {
                    $message = "Academic year created successfully!";
                } else {
                    $error = "Error creating academic year.";
                }
            }
        } elseif ($action === 'set_active') {
            $id = $_POST['id'];
            // First deactivate all, then activate selected
            $db->prepare("UPDATE academic_years SET status = 'inactive'")->execute();
            $stmt = $db->prepare("UPDATE academic_years SET status = 'active' WHERE id = :id");
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $message = "Academic year set as active.";
            }
        } elseif ($action === 'delete_year') {
            $id = $_POST['id'];
            // Check for dependencies
            $stmt = $db->prepare("SELECT COUNT(*) FROM classes WHERE academic_year_id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $class_count = $stmt->fetchColumn();

            if ($class_count > 0) {
                $error = "Cannot delete. This academic year has $class_count class(es) assigned.";
            } else {
                $stmt = $db->prepare("DELETE FROM academic_years WHERE id = :id");
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    $message = "Academic year deleted successfully.";
                }
            }
        }
    }
}

// Fetch Academic Years with counts
$query = "
    SELECT ay.*,
           (SELECT COUNT(*) FROM classes WHERE academic_year_id = ay.id) as class_count,
           (SELECT COUNT(*) FROM users WHERE academic_year_id = ay.id AND role = 'student') as student_count
    FROM academic_years ay
    ORDER BY ay.start_date DESC
";
$stmt = $db->query($query);
$academic_years = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <title>Admin - Academic Years Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Academic Years & Semesters</h1>
                <p>Manage academic calendar years and semesters.</p>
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

            <!-- Actions Bar -->
            <div class="actions-bar">
                <div class="search-box">
                    <input type="text" id="year-search" placeholder="Search academic years...">
                </div>
                <button id="add-year-btn" class="primary-btn">+ Add Academic Year</button>
            </div>

            <!-- Academic Years Table -->
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Year Name</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Current Semester</th>
                            <th>Classes</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($academic_years)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;">No academic years found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($academic_years as $year): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($year['year_name']); ?></strong></td>
                                    <td><?php echo date('M d, Y', strtotime($year['start_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($year['end_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($year['semester']); ?></td>
                                    <td><?php echo $year['class_count']; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $year['status']; ?>">
                                            <?php echo ucfirst($year['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($year['status'] !== 'active'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="set_active">
                                                <input type="hidden" name="id" value="<?php echo $year['id']; ?>">
                                                <button type="submit" class="action-btn success" style="background: #28a745; color: white;">Set Active</button>
                                            </form>
                                        <?php endif; ?>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $year['id']; ?>"
                                            data-year-name="<?php echo htmlspecialchars($year['year_name']); ?>"
                                            data-start="<?php echo $year['start_date']; ?>"
                                            data-end="<?php echo $year['end_date']; ?>"
                                            data-semester="<?php echo $year['semester']; ?>"
                                            data-status="<?php echo $year['status']; ?>">Edit</button>
                                        <button class="action-btn danger delete-btn"
                                            data-id="<?php echo $year['id']; ?>"
                                            data-name="<?php echo htmlspecialchars($year['year_name']); ?>"
                                            data-count="<?php echo $year['class_count']; ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <!-- Add/Edit Academic Year Modal -->
    <div id="year-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add Academic Year</h2>
            <form id="year-form" method="POST">
                <input type="hidden" name="action" value="save_year">
                <input type="hidden" name="id" id="form-year-id">

                <div class="form-group">
                    <label>Year Name</label>
                    <input type="text" name="year_name" id="form-year-name" required placeholder="e.g., 2023-2024">
                </div>

                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" id="form-start-date" required>
                </div>

                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" id="form-end-date" required>
                </div>

                <div class="form-group">
                    <label>Current Semester</label>
                    <select name="semester" id="form-semester">
                        <option value="Semester 1">Semester 1</option>
                        <option value="Semester 2">Semester 2</option>
                        <option value="Semester 3">Semester 3</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="form-status">
                        <option value="inactive">Inactive</option>
                        <option value="active">Active</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>

                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Academic Year</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 400px; max-width: 90%;">
            <h2 style="color: #dc3545;">Confirm Delete</h2>
            <p id="delete-message"></p>
            <form id="delete-form" method="POST">
                <input type="hidden" name="action" value="delete_year">
                <input type="hidden" name="id" id="delete-year-id">
                <div class="form-actions" style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="button" class="action-btn" onclick="document.getElementById('delete-modal').style.display='none'">Cancel</button>
                    <button type="submit" class="action-btn danger" style="background: #dc3545; color: white;">Delete</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('year-modal');
            const deleteModal = document.getElementById('delete-modal');
            const addBtn = document.getElementById('add-year-btn');
            const closeBtn = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add Academic Year';
                document.getElementById('form-year-id').value = '';
                document.getElementById('year-form').reset();
                modal.style.display = 'flex';
            });

            closeBtn.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
                if (e.target === deleteModal) deleteModal.style.display = 'none';
            });

            // Edit buttons
            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Academic Year';
                    document.getElementById('form-year-id').value = btn.dataset.id;
                    document.getElementById('form-year-name').value = btn.dataset.yearName;
                    document.getElementById('form-start-date').value = btn.dataset.start;
                    document.getElementById('form-end-date').value = btn.dataset.end;
                    document.getElementById('form-semester').value = btn.dataset.semester;
                    document.getElementById('form-status').value = btn.dataset.status;
                    modal.style.display = 'flex';
                });
            });

            // Delete buttons
            document.querySelectorAll('.delete-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('delete-year-id').value = btn.dataset.id;
                    const count = parseInt(btn.dataset.count);
                    if (count > 0) {
                        document.getElementById('delete-message').innerHTML = 
                            `<strong>${btn.dataset.name}</strong> has ${count} class(es). Delete anyway?`;
                    } else {
                        document.getElementById('delete-message').innerHTML = 
                            `Are you sure you want to delete <strong>${btn.dataset.name}</strong>?`;
                    }
                    deleteModal.style.display = 'flex';
                });
            });

            // Search filtering
            const searchInput = document.getElementById('year-search');
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                document.querySelectorAll('.data-table tbody tr').forEach(tr => {
                    const text = tr.textContent.toLowerCase();
                    tr.style.display = text.includes(query) ? '' : 'none';
                });
            });
        });
    </script>
</body>

</html>
