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

$departments = $db->query("SELECT * FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sections = $db->query("SELECT s.*, d.name as dept_name FROM sections s JOIN departments d ON s.department_id = d.id ORDER BY s.name")->fetchAll(PDO::FETCH_ASSOC);
$academic_years = $db->query("SELECT * FROM academic_years ORDER BY year_name DESC")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="settings.css">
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
                        <table class="data-table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th>Year</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($academic_years as $ay): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($ay['year_name']); ?></td>
                                        <td><span class="status-badge <?php echo $ay['status']; ?>"><?php echo ucfirst($ay['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </section>

    <?php include '../includes/footer.php'; ?>
</body>

</html>