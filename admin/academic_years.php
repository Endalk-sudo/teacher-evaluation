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
            $id = $_POST['id'] ?? '';
            $year_name = $_POST['year_name'];
            $start_date = $_POST['start_date'];
            $end_date = $_POST['end_date'];
            $status = $_POST['status'] ?? 'upcoming';
            $current_semester = $_POST['current_semester'] ?? 'Semester 1';

            if (!empty($id)) {
                // Update
                $query = "UPDATE academic_years SET year_name = :year_name, start_date = :start_date, end_date = :end_date, status = :status, current_semester = :current_semester WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':year_name', $year_name);
                $stmt->bindParam(':start_date', $start_date);
                $stmt->bindParam(':end_date', $end_date);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':current_semester', $current_semester);
                $stmt->bindParam(':id', $id);

                if ($stmt->execute()) {
                    $message = "Academic year updated successfully!";
                } else {
                    $error = "Error updating academic year.";
                }
            } else {
                // Create
                $query = "INSERT INTO academic_years (year_name, start_date, end_date, status, current_semester) VALUES (:year_name, :start_date, :end_date, :status, :current_semester)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':year_name', $year_name);
                $stmt->bindParam(':start_date', $start_date);
                $stmt->bindParam(':end_date', $end_date);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':current_semester', $current_semester);

                if ($stmt->execute()) {
                    $message = "Academic year created successfully!";
                } else {
                    $error = "Error creating academic year.";
                }
            }
        } elseif ($action === 'delete_year') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM academic_years WHERE id = :id");
            $stmt->bindParam(':id', $id);
            try {
                if ($stmt->execute()) {
                    $message = "Academic year deleted successfully!";
                } else {
                    $error = "Error deleting academic year.";
                }
            } catch (PDOException $e) {
                $error = "Cannot delete academic year. It may be linked to users, classes, or evaluations.";
            }
        }
    }
}

// Fetch Academic Years
$query = "SELECT * FROM academic_years ORDER BY year_name DESC";
$years_stmt = $db->query($query);
$years = $years_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <title>Admin - Academic Year Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Academic Year Management</h1>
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

            <div class="actions-bar">
                <div class="search-box">
                    <input type="text" id="year-search" placeholder="Search years...">
                </div>
                <button id="add-year-btn" class="primary-btn">+ Add New Academic Year</button>
            </div>

            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Year Name</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Semester</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($years)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center;">No academic years found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($years as $year): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($year['year_name']); ?></strong></td>
                                    <td><?php echo $year['start_date']; ?></td>
                                    <td><?php echo $year['end_date']; ?></td>
                                    <td><?php echo $year['current_semester']; ?></td>
                                    <td><span class="status-badge <?php echo $year['status']; ?>"><?php echo ucfirst($year['status']); ?></span></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $year['id']; ?>"
                                            data-year-name="<?php echo htmlspecialchars($year['year_name']); ?>"
                                            data-start-date="<?php echo $year['start_date']; ?>"
                                            data-end-date="<?php echo $year['end_date']; ?>"
                                            data-status="<?php echo $year['status']; ?>"
                                            data-semester="<?php echo $year['current_semester']; ?>">Edit</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this year?');">
                                            <input type="hidden" name="action" value="delete_year">
                                            <input type="hidden" name="id" value="<?php echo $year['id']; ?>">
                                            <button type="submit" class="action-btn danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </section>

    <!-- Add/Edit Modal -->
    <div id="year-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New Academic Year</h2>
            <form id="year-form" method="POST">
                <input type="hidden" name="action" value="save_year">
                <input type="hidden" name="id" id="form-year-id">
                <div class="form-group">
                    <label>Year Name (e.g., 2023-2024)</label>
                    <input type="text" name="year_name" id="form-year-name" required placeholder="e.g. 2023-2024">
                </div>
                <div class="form-group" style="display: flex; gap: 10px;">
                    <div style="flex: 1;">
                        <label>Start Date</label>
                        <input type="date" name="start_date" id="form-start-date" required>
                    </div>
                    <div style="flex: 1;">
                        <label>End Date</label>
                        <input type="date" name="end_date" id="form-end-date" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Current Semester</label>
                    <select name="current_semester" id="form-semester">
                        <option value="Semester 1">Semester 1</option>
                        <option value="Semester 2">Semester 2</option>
                        <option value="Semester 3">Semester 3</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="form-status">
                        <option value="upcoming">Upcoming</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%;">Save Academic Year</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('year-modal');
            const addBtn = document.getElementById('add-year-btn');
            const closeModal = document.querySelector('.close-modal');

            addBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New Academic Year';
                document.getElementById('form-year-id').value = '';
                document.getElementById('year-form').reset();
                modal.style.display = 'flex';
            });

            closeModal.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });

            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit Academic Year';
                    document.getElementById('form-year-id').value = btn.dataset.id;
                    document.getElementById('form-year-name').value = btn.dataset.yearName;
                    document.getElementById('form-start-date').value = btn.dataset.startDate;
                    document.getElementById('form-end-date').value = btn.dataset.endDate;
                    document.getElementById('form-status').value = btn.dataset.status;
                    document.getElementById('form-semester').value = btn.dataset.semester;
                    modal.style.display = 'flex';
                });
            });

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