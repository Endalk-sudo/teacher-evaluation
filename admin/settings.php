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
                        <table class="data-table" style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
                            <thead>
                                <tr style="border-bottom: 2px solid #eee;">
                                    <th style="text-align:left; padding:10px; width:40%;">Year</th>
                                    <th style="padding:10px; width:30%;">Semester</th>
                                    <th style="padding:10px; width:15%;">Status</th>
                                    <th style="text-align:right; padding:10px; width:15%;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($academic_years as $ay): ?>
                                    <tr style="border-bottom: 1px solid #eee;">
                                        <td style="padding:10px;">
                                            <strong><?php echo htmlspecialchars($ay['year_name']); ?></strong><br>
                                            <span style="font-size:0.8rem; color:#666;"><?php echo $ay['start_date'] . ' - ' . $ay['end_date']; ?></span>
                                        </td>
                                        <td style="padding:10px;">
                                            <?php if ($ay['status'] == 'active'): ?>
                                                <form method="POST" style="display:flex; gap:5px; align-items:center;">
                                                    <input type="hidden" name="year_id" value="<?php echo $ay['id']; ?>">
                                                    <select name="semester" class="form-select" onchange="this.form.submit()" style="padding:5px; font-size:0.9rem;">
                                                        <option value="Semester 1" <?php echo ($ay['current_semester'] ?? '') == 'Semester 1' ? 'selected' : ''; ?>>Semester 1</option>
                                                        <option value="Semester 2" <?php echo ($ay['current_semester'] ?? '') == 'Semester 2' ? 'selected' : ''; ?>>Semester 2</option>
                                                        <option value="Semester 3" <?php echo ($ay['current_semester'] ?? '') == 'Semester 3' ? 'selected' : ''; ?>>Semester 3</option>
                                                    </select>
                                                    <input type="hidden" name="update_semester" value="1">
                                                </form>
                                            <?php else: ?>
                                                <span style="color:#999;"><?php echo htmlspecialchars($ay['current_semester'] ?? 'N/A'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding:10px; text-align:center;">
                                            <span class="status-badge <?php echo $ay['status']; ?>"
                                                style="padding: 4px 10px; border-radius: 12px; font-size: 0.8rem;
                                                  background: <?php echo $ay['status'] == 'active' ? '#d4edda' : '#f8d7da'; ?>;
                                                  color: <?php echo $ay['status'] == 'active' ? '#155724' : '#721c24'; ?>;">
                                                <?php echo ucfirst($ay['status']); ?>
                                            </span>
                                        </td>
                                        <td style="padding:10px; text-align:right;">
                                            <?php if ($ay['status'] !== 'active'): ?>
                                                <form method="POST" style="display:inline;">
                                                    <input type="hidden" name="year_id" value="<?php echo $ay['id']; ?>">
                                                    <button type="submit" name="set_active_year" class="secondary-btn" style="padding: 5px 10px; font-size: 0.8rem;">Set Active</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <h3 style="font-size: 1rem; margin-bottom: 10px; border-top: 1px solid #eee; padding-top: 15px;">Add New Year</h3>
                        <form method="POST" class="add-academic-year-form" style="display: flex; flex-direction: column; gap: 10px;">
                            <input type="text" name="year_name" placeholder="Year Name (e.g. 2024/25)" required style="padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                            <div style="display: flex; gap: 10px;">
                                <input type="date" name="start_date" required style="flex:1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <input type="date" name="end_date" required style="flex:1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                            </div>
                            <button type="submit" name="add_academic_year" class="secondary-btn" style="width:100%">Add Academic Year</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>

</html>