<?php
require_once '../backend/config.php';

$database = new Database();
$db = $database->getConnection();

// Fetch departments for dropdown
$dept_stmt = $db->query("SELECT id, name FROM departments ORDER BY name");
$departments = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch sections for dropdown
$sect_stmt = $db->query("SELECT id, name FROM sections ORDER BY name");
$sections = $sect_stmt->fetchAll(PDO::FETCH_ASSOC);

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'student';
    $department_id = $_POST['department_id'] ?? null;
    $section_id = $_POST['section_id'] ?? null;
    $user_id_val = trim($_POST['user_id'] ?? '');

    if (empty($full_name) || empty($username) || empty($email) || empty($password) || empty($user_id_val)) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if username or email already exists
        $check_stmt = $db->prepare("SELECT id FROM users WHERE username = :username OR email = :email OR user_id = :user_id");
        $check_stmt->bindParam(':username', $username);
        $check_stmt->bindParam(':email', $email);
        $check_stmt->bindParam(':user_id', $user_id_val);
        $check_stmt->execute();

        if ($check_stmt->rowCount() > 0) {
            $error = "Username, Email, or ID already exists.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $status = 'pending'; // New accounts require approval (optional logic)

            $insert_query = "INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, section_id, status) 
                            VALUES (:user_id, :username, :full_name, :email, :password_hash, :role, :dept_id, :section_id, :status)";

            $insert_stmt = $db->prepare($insert_query);
            $insert_stmt->bindParam(':user_id', $user_id_val);
            $insert_stmt->bindParam(':username', $username);
            $insert_stmt->bindParam(':full_name', $full_name);
            $insert_stmt->bindParam(':email', $email);
            $insert_stmt->bindParam(':password_hash', $password_hash);
            $insert_stmt->bindParam(':role', $role);
            $insert_stmt->bindParam(':dept_id', $department_id);
            $insert_stmt->bindParam(':section_id', $section_id);
            $insert_stmt->bindParam(':status', $status);

            if ($insert_stmt->execute()) {
                $success = "Registration successful! Your account is pending administrator approval.";
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Teacher Evaluation System</title>
    <link rel="stylesheet" href="../style.css?v=20">
    <link rel="stylesheet" href="register-style.css?v=20">
</head>

<body>
    <header class="header-container">
        <div class="logo">
            <a href="../index.php" class="app-logo">
                🎓 T-E System
            </a>
        </div>
    </header>

    <main class="register-main">
        <div class="register-container">
            <h1>Create an Account</h1>
            <p class="subtitle">Join the modern evaluation system</p>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <br><br>
                    <a href="login.php">Go to Login</a>
                </div>
            <?php else: ?>

                <form id="register-form" method="POST" action="">
                    <div class="form-grid">
                        <div class="input-field">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" required autocomplete="name">
                        </div>
                        <div class="input-field">
                            <label for="user_id">Institutional ID (e.g., ATR/1234/15)</label>
                            <input type="text" id="user_id" name="user_id" required autocomplete="username">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="input-field">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" required autocomplete="username">
                        </div>
                        <div class="input-field">
                            <label for="email">Institutional Email</label>
                            <input type="email" id="email" name="email" required autocomplete="email">
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="input-field">
                            <label for="role">I am a...</label>
                            <select name="role" id="role" required>
                                <option value="student">Student</option>
                                <option value="teacher">Teacher</option>
                            </select>
                        </div>
                        <div class="input-field" id="dept-field">
                            <label for="department_id">Department</label>
                            <select name="department_id" id="department_id">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Section: Only visible for Students -->
                    <div class="form-grid" id="section-field-group">
                        <div class="input-field">
                            <label for="section_id">Section</label>
                            <select name="section_id" id="section_id">
                                <option value="">Select Section (Students only)</option>
                                <?php foreach ($sections as $sect): ?>
                                    <option value="<?php echo $sect['id']; ?>"><?php echo htmlspecialchars($sect['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="input-field">
                            <!-- Placeholder for grid balance or future fields -->
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="input-field">
                            <label for="password">Password</label>
                            <div class="password-container">
                                <input type="password" id="password" name="password" required autocomplete="new-password">
                                <button type="button" class="password-toggle" data-target="password" aria-label="Toggle password visibility">👁️</button>
                            </div>
                        </div>
                        <div class="input-field">
                            <label for="confirm_password">Confirm Password</label>
                            <div class="password-container">
                                <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
                                <button type="button" class="password-toggle" data-target="confirm_password" aria-label="Toggle password visibility">👁️</button>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="register-btn">Register Account</button>
                    <p class="login-link">Already have an account? <a href="login.php">Log in here</a></p>
                </form>
            <?php endif; ?>
        </div>
    </main>

    <script src="register-script.js?v=20"></script>
</body>

</html>