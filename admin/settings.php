<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$database = new Database();
$db = $database->getConnection();

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'add_dept') {
            $name = $_POST['name'];
            $stmt = $db->prepare("INSERT INTO departments (name) VALUES (:name)");
            $stmt->bindParam(':name', $name);
            $stmt->execute();
            $message = "Department added.";
        } elseif ($action === 'delete_dept') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM departments WHERE id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $message = "Department removed.";
        } elseif ($action === 'add_section') {
            $name = $_POST['name'];
            $dept_id = $_POST['dept_id'] ?? 1;
            $acad_id = 1;
            $stmt = $db->prepare("INSERT INTO sections (name, department_id, academic_year_id) VALUES (:name, :dept, :acad)");
            $stmt->bindParam(':name', $name);
            $stmt->bindParam(':dept', $dept_id);
            $stmt->bindParam(':acad', $acad_id);
            $stmt->execute();
            $message = "Section added.";
        } elseif ($action === 'delete_section') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM sections WHERE id = :id");
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $message = "Section removed.";
        }
    }
}

// Ensure current_semester column exists (Auto-migration)
try {
    $check_col = $db->query("SHOW COLUMNS FROM academic_years LIKE 'current_semester'");
    if ($check_col->rowCount() == 0) {
        $db->exec("ALTER TABLE academic_years ADD COLUMN current_semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1'");
    }
} catch (PDOException $e) {
    // Ignore
}

// Handle Add Academic Year
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_academic_year'])) {
    $year_name = trim($_POST['year_name']);
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];

    if (!empty($year_name) && !empty($start_date) && !empty($end_date)) {
        try {
            $stmt = $db->prepare("INSERT INTO academic_years (year_name, start_date, end_date, status, current_semester) VALUES (:name, :start, :end, 'upcoming', 'Semester 1')");
            $stmt->execute([':name' => $year_name, ':start' => $start_date, ':end' => $end_date]);
            $message = "Academic year added successfully.";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
        }
    } else {
        $message = "All fields are required.";
    }
}

// Handle Set Active Year
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_active_year'])) {
    $year_id = $_POST['year_id'];
    try {
        $db->beginTransaction();
        $db->query("UPDATE academic_years SET status = 'inactive' WHERE status = 'active'");
        $stmt = $db->prepare("UPDATE academic_years SET status = 'active' WHERE id = :id");
        $stmt->execute([':id' => $year_id]);
        $db->commit();
        $message = "Active academic year updated.";
    } catch (PDOException $e) {
        $db->rollBack();
        $message = "Error: " . $e->getMessage();
    }
}

// Handle Update Semester
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_semester'])) {
    $year_id = $_POST['year_id'];
    $semester = $_POST['semester'];
    try {
        $stmt = $db->prepare("UPDATE academic_years SET current_semester = :semester WHERE id = :id");
        $stmt->execute([':semester' => $semester, ':id' => $year_id]);
        $message = "Semester updated successfully.";
    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

$departments = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sections = $db->query("SELECT s.*, d.name as dept_name FROM sections s JOIN departments d ON s.department_id = d.id ORDER BY s.name")->fetchAll(PDO::FETCH_ASSOC);
$academic_years = $db->query("SELECT * FROM academic_years ORDER BY year_name DESC")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=8">
    <link rel="stylesheet" href="settings.css?v=8">
    <title>Admin - Settings</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-settings-main">
            <div class="page-header">
                <h1>Settings & Hierarchy</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="settings-grid">
                <!-- Departments -->
                <div class="settings-card">
                    <div class="card-header">
                        <h2>Departments</h2>
                    </div>
                    <div class="card-body">
                        <div class="tags-container" style="display:flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px;">
                            <?php foreach ($departments as $d): ?>
                                <span class="tag" style="background: #e9ecef; padding: 5px 10px; border-radius: 20px; display: flex; align-items: center; gap: 5px;">
                                    <?php echo htmlspecialchars($d['name']); ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete_dept">
                                        <input type="hidden" name="id" value="<?php echo $d['id']; ?>">
                                        <button type="submit" style="border:none; background:none; cursor:pointer; color:red; font-weight:bold;">&times;</button>
                                    </form>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <form method="POST" class="add-tag-box" style="display:flex; gap: 10px;">
                            <input type="hidden" name="action" value="add_dept">
                            <input type="text" name="name" required placeholder="New department..." style="flex:1; padding: 8px;">
                            <button type="submit" class="secondary-btn">Add</button>
                        </form>
                    </div>
                </div>

                <!-- Sections -->
                <div class="settings-card">
                    <div class="card-header">
                        <h2>Sections</h2>
                    </div>
                    <div class="card-body">
                        <div class="tags-container" style="display:flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px;">
                            <?php foreach ($sections as $s): ?>
                                <span class="tag" style="background: #e9ecef; padding: 5px 10px; border-radius: 20px; display: flex; align-items: center; gap: 5px;" title="Department: <?php echo $s['dept_name']; ?>">
                                    <?php echo htmlspecialchars($s['name']); ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete_section">
                                        <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                                        <button type="submit" style="border:none; background:none; cursor:pointer; color:red; font-weight:bold;">&times;</button>
                                    </form>
                                </span>
                            <?php endforeach; ?>
                        </div>
                        <form method="POST" class="add-tag-box" style="display:flex; flex-direction: column; gap: 10px;">
                            <input type="hidden" name="action" value="add_section">
                            <input type="text" name="name" required placeholder="New section name (e.g. Year 1 Section A)..." style="padding: 8px;">
                            <select name="dept_id" required style="padding: 8px;">
                                <option value="">Assign to Department</option>
                                <?php foreach ($departments as $d): ?>
                                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="secondary-btn">Add Section</button>
                        </form>
                    </div>
                </div>

                <!-- Academic Years -->
                <div class="settings-card">
                    <div class="card-header">
                        <h2>Academic Years</h2>
                    </div>
                    <div class="card-body">
                        <div class="academic-years-container">
                            <div class="academic-years-list">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Year</th>
                                            <th>Semester</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($academic_years as $ay): ?>
                                            <tr>
                                                <td>
                                                    <div class="year-info">
                                                        <div class="year-name"><?php echo htmlspecialchars($ay['year_name']); ?></div>
                                                        <div class="year-dates"><?php echo $ay['start_date'] . ' - ' . $ay['end_date']; ?></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($ay['status'] == 'active'): ?>
                                                        <form method="POST" class="semester-form">
                                                            <input type="hidden" name="year_id" value="<?php echo $ay['id']; ?>">
                                                            <select name="semester" class="form-select semester-select" onchange="this.form.submit()">
                                                                <option value="Semester 1" <?php echo ($ay['current_semester'] ?? '') == 'Semester 1' ? 'selected' : ''; ?>>Semester 1</option>
                                                                <option value="Semester 2" <?php echo ($ay['current_semester'] ?? '') == 'Semester 2' ? 'selected' : ''; ?>>Semester 2</option>
                                                                <option value="Semester 3" <?php echo ($ay['current_semester'] ?? '') == 'Semester 3' ? 'selected' : ''; ?>>Semester 3</option>
                                                            </select>
                                                            <input type="hidden" name="update_semester" value="1">
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="semester-inactive"><?php echo htmlspecialchars($ay['current_semester'] ?? 'N/A'); ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo $ay['status']; ?>">
                                                        <?php echo ucfirst($ay['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($ay['status'] !== 'active'): ?>
                                                        <form method="POST" class="action-form">
                                                            <input type="hidden" name="year_id" value="<?php echo $ay['id']; ?>">
                                                            <button type="submit" name="set_active_year" class="btn btn-primary btn-sm">Set Active</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="active-label">Active</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="add-academic-year-section">
                                <h3>Add New Academic Year</h3>
                                <form method="POST" class="add-academic-year-form">
                                    <div class="form-group">
                                        <label for="year_name">Year Name</label>
                                        <input type="text" id="year_name" name="year_name" placeholder="e.g., 2024/25, 2025-2026" required>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="start_date">Start Date</label>
                                            <input type="date" id="start_date" name="start_date" required>
                                        </div>
                                        <div class="form-group">
                                            <label for="end_date">End Date</label>
                                            <input type="date" id="end_date" name="end_date" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="add_academic_year" class="btn btn-primary">Add Academic Year</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>

</html>