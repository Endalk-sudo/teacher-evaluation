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

        if ($action === 'save_user') {
            $user_id_pk = $_POST['id'] ?? ''; // Primary Key ID
            $user_id_str = $_POST['user_id_str'] ?? ''; // e.g. STU-1001
            $full_name = $_POST['full_name'];
            $email = $_POST['email'];
            $role = $_POST['role'];
            $password = $_POST['password'] ?? ''; // Custom password
            $dept_id = !empty($_POST['department']) ? $_POST['department'] : null;
            $section_id = !empty($_POST['section']) ? $_POST['section'] : null;
            $academic_year_id = !empty($_POST['academic_year']) ? $_POST['academic_year'] : null;
            $status = $_POST['status'] ?? 'active';

            if (!empty($user_id_pk)) {
                // Update
                $query = "UPDATE users SET full_name = :full_name, email = :email, department_id = :dept_id, section_id = :section_id, academic_year_id = :academic_year_id, status = :status WHERE id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':full_name', $full_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':dept_id', $dept_id);
                $stmt->bindParam(':section_id', $section_id);
                $stmt->bindParam(':academic_year_id', $academic_year_id);
                $stmt->bindParam(':status', $status);
                $stmt->bindParam(':id', $user_id_pk);

                if ($stmt->execute()) {
                    $message = "User updated successfully!";
                } else {
                    $error = "Error updating user.";
                }
            } else {
                // Create
                // Generate a user_id_str if not provided
                if (empty($user_id_str)) {
                    $prefix = ($role === 'student' ? 'STU' : ($role === 'teacher' ? 'TEA' : 'ADM'));
                    $user_id_str = $prefix . '-' . rand(1000, 9999);
                }

                // Use custom password if provided, otherwise default to 'password123'
                $password_to_use = !empty($password) ? $password : 'password123';
                $password_hash = password_hash($password_to_use, PASSWORD_DEFAULT);
                $username = $user_id_str; // Or maybe let them choose, but following requirement "student ID (username)"

                $query = "INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, section_id, academic_year_id, status)
                          VALUES (:user_id_str, :username, :full_name, :email, :password_hash, :role, :dept_id, :section_id, :academic_year_id, :status)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id_str', $user_id_str);
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':full_name', $full_name);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':password_hash', $password_hash);
                $stmt->bindParam(':role', $role);
                $stmt->bindParam(':dept_id', $dept_id);
                $stmt->bindParam(':section_id', $section_id);
                $stmt->bindParam(':academic_year_id', $academic_year_id);
                $stmt->bindParam(':status', $status);

                try {
                    if ($stmt->execute()) {
                        if (!empty($password)) {
                            $message = "User created successfully! Password: '" . htmlspecialchars($password_to_use) . "'";
                        } else {
                            $message = "User created successfully! Default password is 'password123'.";
                        }
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() == 23000) {
                        if (strpos($e->getMessage(), "key 'users.user_id'") !== false) {
                            $error = "Error: User ID '$user_id_str' already exists. Please choose a different one.";
                        } elseif (strpos($e->getMessage(), "key 'email'") !== false || strpos($e->getMessage(), "key 'users.email'") !== false) {
                            $error = "Error: Email '$email' is already registered.";
                        } else {
                            $error = "Error: Duplicate entry found. User ID '$user_id_str' or Email '$email' may already exist.";
                        }
                    } else {
                        $error = "Database Error: " . $e->getMessage();
                    }
                }
            }
        } elseif ($action === 'toggle_status') {
            $id = $_POST['id'];
            $new_status = $_POST['current_status'] === 'active' ? 'inactive' : 'active';
            $stmt = $db->prepare("UPDATE users SET status = :status WHERE id = :id");
            $stmt->bindParam(':status', $new_status);
            $stmt->bindParam(':id', $id);
            if ($stmt->execute()) {
                $message = "User status updated to $new_status.";
            }
        } elseif ($action === 'reset_password') {
            $id = $_POST['id'];
            $new_password = $_POST['password'];

            if (strlen($new_password) < 6) {
                $error = "Password must be at least 6 characters.";
            } else {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
                $stmt->bindParam(':hash', $password_hash);
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    $message = "Password has been reset successfully.";
                } else {
                    $error = "Error resetting password.";
                }
            }
        } elseif ($action === 'delete_user') {
            $id = $_POST['id'];

            // Check if user has dependencies (e.g. classes, evaluations) before deleting
            // For now, simpler check or cascades might be handled by DB, but let's try a safe delete
            try {
                $stmt = $db->prepare("DELETE FROM users WHERE id = :id");
                $stmt->bindParam(':id', $id);
                if ($stmt->execute()) {
                    $message = "User deleted successfully.";
                } else {
                    $error = "Error deleting user.";
                }
            } catch (PDOException $e) {
                // Determine if it's a constraint violation
                if ($e->getCode() == 23000) {
                    $error = "Cannot delete user. They might have assigned classes or submitted evaluations. Try deactivating them instead.";
                } else {
                    $error = "Database Error: " . $e->getMessage();
                }
            }
        }
    }
}

// Fetch Departments
$stmt = $db->query("SELECT * FROM departments ORDER BY name");
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Sections
$stmt = $db->query("SELECT * FROM sections ORDER BY name");
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Academic Years
$stmt = $db->query("SELECT * FROM academic_years ORDER BY year_name DESC");
$academic_years = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Users (categorized)
$students_stmt = $db->query("
    SELECT u.*, d.name as dept_name, s.name as section_name, ay.year_name as academic_year_name
    FROM users u
    LEFT JOIN departments d ON u.department_id = d.id
    LEFT JOIN sections s ON u.section_id = s.id
    LEFT JOIN academic_years ay ON u.academic_year_id = ay.id
    WHERE u.role = 'student'
");
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);

$teachers_stmt = $db->query("
    SELECT u.*, d.name as dept_name 
    FROM users u 
    LEFT JOIN departments d ON u.department_id = d.id 
    WHERE u.role = 'teacher'
");
$teachers = $teachers_stmt->fetchAll(PDO::FETCH_ASSOC);

$admins_stmt = $db->query("
    SELECT u.* FROM users u WHERE u.role = 'admin'
");
$admins = $admins_stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Admin - User Management</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>User Management</h1>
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

            <!-- Role Tabs -->
            <div class="tabs-nav">
                <button class="tab-btn active" data-tab="students">Students</button>
                <button class="tab-btn" data-tab="teachers">Teachers</button>
                <button class="tab-btn" data-tab="admins">Administrators</button>
            </div>

            <!-- Actions Bar -->
            <div class="actions-bar">
                <div class="search-box">
                    <input type="text" id="user-search" placeholder="Search by name or ID...">
                </div>
                <button id="add-user-btn" class="primary-btn">+ Add New User</button>
            </div>

            <!-- Tab Content: Students -->
            <div id="students" class="tab-content active">
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Section</th>
                                <th>Academic Year</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($students)): ?>
                                <tr>
                                    <td colspan="8" style="text-align:center;">No students found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($students as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars($user['dept_name'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($user['section_name'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($user['academic_year_name'] ?? '-'); ?></td>
                                        <td><span class="status-badge <?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                                        <td>
                                            <button class="action-btn edit-btn"
                                                data-id="<?php echo $user['id']; ?>"
                                                data-user-id="<?php echo $user['user_id']; ?>"
                                                data-name="<?php echo $user['full_name']; ?>"
                                                data-email="<?php echo $user['email']; ?>"
                                                data-role="<?php echo $user['role']; ?>"
                                                data-dept="<?php echo $user['department_id']; ?>"
                                                data-section="<?php echo $user['section_id']; ?>"
                                                data-academic-year="<?php echo $user['academic_year_id']; ?>"
                                                data-status="<?php echo $user['status']; ?>">Edit</button>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                                                <button type="submit" class="action-btn <?php echo $user['status'] == 'active' ? 'danger' : ''; ?>">
                                                    <?php echo $user['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                            <button class="action-btn reset-pwd-btn"
                                                data-id="<?php echo $user['id']; ?>"
                                                data-name="<?php echo $user['full_name']; ?>"
                                                style="background-color: #6f42c1; color: white;">Reset Pwd</button>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="action-btn" style="background-color: #dc3545; color: white;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Teachers -->
            <div id="teachers" class="tab-content">
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Teacher ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($teachers)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;">No teachers found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($teachers as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo htmlspecialchars($user['dept_name'] ?? '-'); ?></td>
                                        <td><span class="status-badge <?php echo $user['status']; ?>"><?php echo ucfirst($user['status']); ?></span></td>
                                        <td>
                                            <button class="action-btn edit-btn"
                                                data-id="<?php echo $user['id']; ?>"
                                                data-user-id="<?php echo $user['user_id']; ?>"
                                                data-name="<?php echo $user['full_name']; ?>"
                                                data-email="<?php echo $user['email']; ?>"
                                                data-role="<?php echo $user['role']; ?>"
                                                data-dept="<?php echo $user['department_id']; ?>"
                                                data-status="<?php echo $user['status']; ?>">Edit</button>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                                                <button type="submit" class="action-btn <?php echo $user['status'] == 'active' ? 'danger' : ''; ?>">
                                                    <?php echo $user['status'] == 'active' ? 'Deactivate' : 'Activate'; ?>
                                                </button>
                                            </form>
                                            <button class="action-btn reset-pwd-btn"
                                                data-id="<?php echo $user['id']; ?>"
                                                data-name="<?php echo $user['full_name']; ?>"
                                                style="background-color: #6f42c1; color: white;">Reset Pwd</button>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="action-btn" style="background-color: #dc3545; color: white;">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Tab Content: Admins -->
            <div id="admins" class="tab-content">
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Admin ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['user_id']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo ucfirst($user['role']); ?></td>
                                    <td>
                                        <button class="action-btn edit-btn"
                                            data-id="<?php echo $user['id']; ?>"
                                            data-user-id="<?php echo $user['user_id']; ?>"
                                            data-name="<?php echo $user['full_name']; ?>"
                                            data-email="<?php echo $user['email']; ?>"
                                            data-role="<?php echo $user['role']; ?>"
                                            data-status="<?php echo $user['status']; ?>">Edit</button>
                                        <button class="action-btn reset-pwd-btn"
                                            data-id="<?php echo $user['id']; ?>"
                                            data-name="<?php echo $user['full_name']; ?>"
                                            style="background-color: #6f42c1; color: white;">Reset Pwd</button>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this user? This action cannot be undone.');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="action-btn" style="background-color: #dc3545; color: white;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </section>

    <!-- Add/Edit User Modal -->
    <div id="user-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 500px; max-width: 90%;">
            <span class="close-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2 id="modal-title">Add New User</h2>
            <form id="user-form" method="POST">
                <input type="hidden" name="action" value="save_user">
                <input type="hidden" name="id" id="form-user-id-pk">
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" id="form-role" required>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>User ID (Optional - Auto-generated if empty)</label>
                    <input type="text" name="user_id_str" id="form-user-id-str" placeholder="e.g. STU-1001">
                </div>
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" id="form-full-name" required placeholder="e.g. John Doe">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" id="form-email" required placeholder="e.g. john@example.com">
                </div>
                <div class="form-group" id="password-group">
                    <label>Password <small>(Leave empty for default: password123)</small></label>
                    <input type="password" name="password" id="form-password" placeholder="Enter password or leave empty" minlength="6">
                </div>
                <!-- Added id="dept-group" for dynamic visibility -->
                <div class="form-group" id="dept-group">
                    <label>Department</label>
                    <select name="department" id="form-dept">
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" id="section-group">
                    <label>Class Section</label>
                    <select name="section" id="form-section">
                        <option value="">Select Section</option>
                        <?php foreach ($sections as $sec): ?>
                            <option value="<?php echo $sec['id']; ?>"><?php echo htmlspecialchars($sec['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" id="academic-year-group">
                    <label>Academic Year (For Students)</label>
                    <select name="academic_year" id="form-academic-year">
                        <option value="">Select Academic Year</option>
                        <?php foreach ($academic_years as $ay): ?>
                            <option value="<?php echo $ay['id']; ?>"><?php echo htmlspecialchars($ay['year_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="form-status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" id="save-user-btn" style="width: 100%;">Save User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="reset-modal" class="modal" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; justify-content: center; align-items: center;">
        <div class="modal-content" style="background: white; padding: 20px; border-radius: 8px; width: 400px; max-width: 90%;">
            <span class="close-reset-modal" style="float: right; cursor: pointer; font-size: 24px;">&times;</span>
            <h2>Reset Password</h2>
            <p id="reset-user-name" style="margin-bottom: 15px; color: #666; font-weight: bold;"></p>
            <form id="reset-form" method="POST">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="id" id="reset-user-id">
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" required minlength="6" placeholder="Enter new password">
                </div>
                <div class="form-actions" style="margin-top: 20px;">
                    <button type="submit" class="primary-btn" style="width: 100%; background-color: #6f42c1;">Confirm Reset</button>
                </div>
            </form>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Tab switching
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

            // Modal logic
            const modal = document.getElementById('user-modal');
            const addUserBtn = document.getElementById('add-user-btn');
            const closeModal = document.querySelector('.close-modal');
            const roleSelect = document.getElementById('form-role');
            const sectionGroup = document.getElementById('section-group');
            const academicYearGroup = document.getElementById('academic-year-group');
            const deptGroup = document.getElementById('dept-group');
            const idInput = document.getElementById('form-user-id-str');

            // Dynamic Form Logic
            function toggleFields(role) {
                if (role === 'student') {
                    // Student fields
                    sectionGroup.style.display = 'block';
                    academicYearGroup.style.display = 'block';
                    deptGroup.style.display = 'block';
                    idInput.placeholder = "e.g. STU-1001";
                } else if (role === 'teacher') {
                    // Teacher fields
                    sectionGroup.style.display = 'none';
                    academicYearGroup.style.display = 'none';
                    deptGroup.style.display = 'block';
                    idInput.placeholder = "e.g. TEA-2001";
                } else {
                    // Admin fields
                    sectionGroup.style.display = 'none';
                    academicYearGroup.style.display = 'none';
                    deptGroup.style.display = 'none';
                    idInput.placeholder = "e.g. ADM-9001";
                }
            }

            roleSelect.addEventListener('change', () => toggleFields(roleSelect.value));

            addUserBtn.addEventListener('click', () => {
                document.getElementById('modal-title').textContent = 'Add New User';
                document.getElementById('form-user-id-pk').value = '';
                document.getElementById('user-form').reset();
                // Reset role to default student placeholder logic
                toggleFields('student');
                modal.style.display = 'flex';
            });

            closeModal.addEventListener('click', () => modal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === modal) modal.style.display = 'none';
            });

            // Edit buttons
            document.querySelectorAll('.edit-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('modal-title').textContent = 'Edit User';
                    document.getElementById('form-user-id-pk').value = btn.dataset.id;
                    document.getElementById('form-user-id-str').value = btn.dataset.userId;
                    document.getElementById('form-user-id-str').readOnly = true;
                    document.getElementById('form-full-name').value = btn.dataset.name;
                    document.getElementById('form-email').value = btn.dataset.email;
                    document.getElementById('form-role').value = btn.dataset.role;
                    document.getElementById('form-dept').value = btn.dataset.dept || '';
                    document.getElementById('form-section').value = btn.dataset.section || '';
                    document.getElementById('form-academic-year').value = btn.dataset.academicYear || '';
                    document.getElementById('form-status').value = btn.dataset.status;

                    // Apply visibility logic based on current user role
                    toggleFields(btn.dataset.role);

                    modal.style.display = 'flex';
                });
            });

            // Search filtering
            const searchInput = document.getElementById('user-search');
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase();
                document.querySelectorAll('.data-table tbody tr').forEach(tr => {
                    const text = tr.textContent.toLowerCase();
                    tr.style.display = text.includes(query) ? '' : 'none';
                });
            });

            // Password Reset Modal logic
            const resetModal = document.getElementById('reset-modal');
            const closeResetModal = document.querySelector('.close-reset-modal');

            document.querySelectorAll('.reset-pwd-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.getElementById('reset-user-id').value = btn.dataset.id;
                    document.getElementById('reset-user-name').textContent = "User: " + btn.dataset.name;
                    resetModal.style.display = 'flex';
                });
            });

            closeResetModal.addEventListener('click', () => resetModal.style.display = 'none');
            window.addEventListener('click', (e) => {
                if (e.target === resetModal) resetModal.style.display = 'none';
            });
        });
    </script>
    <script src="../includes/form-validator.js"></script>
    <script>
        // Initialize form validation
        new FormValidator('#user-form', {
            full_name: [{
                type: 'required',
                message: 'Full name is required'
            }],
            email: [{
                    type: 'required',
                    message: 'Email is required'
                },
                {
                    type: 'email',
                    message: 'Please enter a valid email address'
                }
            ]
        });

        new FormValidator('#reset-form', {
            password: [{
                    type: 'required',
                    message: 'Password is required'
                },
                {
                    type: 'minLength',
                    value: 6,
                    message: 'Password must be at least 6 characters'
                }
            ]
        });
    </script>
</body>

</html>