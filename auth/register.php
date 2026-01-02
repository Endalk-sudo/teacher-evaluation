<?php
// Include database configuration
require_once '../backend/config.php';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    $user_role = $_SESSION['user_role'];
    switch ($user_role) {
        case 'admin':
            header("Location: ../admin/dashboard.php");
            break;
        case 'teacher':
            header("Location: ../teacher/dashboard.php");
            break;
        case 'student':
            header("Location: ../student/student.php");
            break;
        default:
            header("Location: ../index.php");
    }
    exit();
}

$errors = [];
$success_message = '';
$database = new Database();
$db = $database->getConnection();

// Process registration if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full-name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $user_id = trim($_POST['user-id'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm-password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    $dept_id = !empty($_POST['department']) ? $_POST['department'] : null;
    $section_id = !empty($_POST['section']) ? $_POST['section'] : null;

    // Validation
    if (empty($username)) $errors['username'] = 'Username is required';
    if (empty($full_name)) $errors['fullName'] = 'Full Name is required';
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }
    if (empty($user_id)) $errors['user-id'] = 'User ID is required';
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters long';
    }
    if ($password !== $confirm_password) $errors['confirm-password'] = 'Passwords do not match';

    if (empty($errors) && $db) {
        try {
            // Check for existing username
            $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
            $stmt->execute([':username' => $username]);
            if ($stmt->rowCount() > 0) $errors['username'] = 'Username already exists';

            // Check for existing email
            $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            if ($stmt->rowCount() > 0) $errors['email'] = 'Email already exists';

            // Check for existing user ID
            $stmt = $db->prepare("SELECT id FROM users WHERE user_id = :user_id");
            $stmt->execute([':user_id' => $user_id]);
            if ($stmt->rowCount() > 0) $errors['user-id'] = 'User ID already exists';

            if (empty($errors)) {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, section_id, status) VALUES (:user_id, :username, :full_name, :email, :password_hash, :role, :dept_id, :section_id, 'active')");
                $params = [
                    ':user_id' => $user_id,
                    ':username' => $username,
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':password_hash' => $password_hash,
                    ':role' => $role,
                    ':dept_id' => $dept_id,
                    ':section_id' => $section_id
                ];

                if ($stmt->execute($params)) {
                    $success_message = "Registration successful! You can now log in.";
                } else {
                    $errors['general'] = "Registration failed. Please try again.";
                }
            }
        } catch (PDOException $e) {
            $errors['general'] = "Registration failed: " . $e->getMessage();
        }
    }
}

// Fetch Departments and Sections for the form
$departments = [];
$sections = [];
if ($db) {
    $departments = $db->query("SELECT id, name FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
    $sections = $db->query("SELECT id, name FROM sections ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="register-style.css">
    <title>Register - Teacher Evaluation System</title>
</head>

<body>
    <header class="header-container">
        <div class="app-name">
            <a href="../index.php">
                <span>🧑‍🏫 T-E System</span>
            </a>
        </div>
    </header>

    <main class="register-main">
        <div class="register-container">
            <h1>Create Your Account</h1>

            <?php if (!empty($success_message)): ?>
                <div class="success-message" style="background-color: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($errors['general'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($errors['general']); ?></div>
            <?php endif; ?>

            <form id="register-form" method="POST" action="">
                <div class="input-field">
                    <label for="user-id">User ID (Student ID, Teacher ID, etc.):</label>
                    <input type="text" id="user-id" name="user-id" value="<?php echo isset($_POST['user-id']) ? htmlspecialchars($_POST['user-id']) : ''; ?>" required>
                    <?php if (isset($errors['user-id'])): ?>
                        <div class="error"><?php echo htmlspecialchars($errors['user-id']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="input-field">
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                    <?php if (isset($errors['username'])): ?>
                        <div class="error"><?php echo htmlspecialchars($errors['username']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="input-field">
                    <label for="full-name">Full Name:</label>
                    <input type="text" id="full-name" name="full-name" value="<?php echo isset($_POST['full-name']) ? htmlspecialchars($_POST['full-name']) : ''; ?>" required>
                    <?php if (isset($errors['fullName'])): ?>
                        <div class="error"><?php echo htmlspecialchars($errors['fullName']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="input-field">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                    <?php if (isset($errors['email'])): ?>
                        <div class="error"><?php echo htmlspecialchars($errors['email']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="input-field">
                    <label for="role">Role:</label>
                    <select id="role" name="role" required onchange="toggleFields()">
                        <option value="student" <?php echo (isset($_POST['role']) && $_POST['role'] === 'student') ? 'selected' : ''; ?>>Student</option>
                        <option value="teacher" <?php echo (isset($_POST['role']) && $_POST['role'] === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                        <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </div>

                <div class="input-field" id="dept-field">
                    <label for="department">Department:</label>
                    <select id="department" name="department">
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo (isset($_POST['department']) && $_POST['department'] == $dept['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dept['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-field" id="section-field">
                    <label for="section">Section:</label>
                    <select id="section" name="section">
                        <option value="">Select Section</option>
                        <?php foreach ($sections as $sec): ?>
                            <option value="<?php echo $sec['id']; ?>" <?php echo (isset($_POST['section']) && $_POST['section'] == $sec['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($sec['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-field">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                    <?php if (isset($errors['password'])): ?>
                        <div class="error"><?php echo htmlspecialchars($errors['password']); ?></div>
                    <?php endif; ?>
                </div>

                <div class="input-field">
                    <label for="confirm-password">Confirm Password:</label>
                    <input type="password" id="confirm-password" name="confirm-password" required>
                    <?php if (isset($errors['confirm-password'])): ?>
                        <div class="error"><?php echo htmlspecialchars($errors['confirm-password']); ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="register-btn">Register</button>
            </form>

            <p class="login-link">Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </main>

</body>

</html>