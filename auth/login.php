<?php
// Include database configuration
require_once '../backend/config.php';

// Process login if form is submitted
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

// Process login if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validate input
    if (empty($username) || empty($password)) {
        $error = "Please enter both username and password.";
    } else {
        // Get database connection
        $database = new Database();
        $db = $database->getConnection();

        if (!$db) {
            $error = "Database connection failed. Please check your configuration.";
        } else {
            // Check if user exists
            $stmt = $db->prepare("SELECT id, user_id, username, full_name, password_hash, role, status, profile_pic FROM users WHERE username = :username OR email = :username");
            $stmt->bindParam(':username', $username);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                // Check if account is active (allow null/empty status as active for backwards compatibility)
                if ($user['status'] === 'inactive') {
                    $error = "Account is inactive. Please contact administrator.";
                } else {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_fullname'] = $user['full_name'];
                    $_SESSION['profile_pic'] = $user['profile_pic'] ?? '../img/profile.png';

                    // Redirect based on role
                    switch ($user['role']) {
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
            } else {
                $error = "Invalid username or password.";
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
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="login-style.css">
    <title>Login - Teacher Evaluation System</title>
</head>

<body>
    <header class="header-container">
        <div class="app-name">
            <a href="../index.php">
                <span>🧑‍🏫 T-E System</span>
            </a>
        </div>
    </header>

    <main class="login-main">
        <div class="login-container">
            <h1>Login to Your Account</h1>
            <?php if (isset($error)): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form id="login-form" method="POST" action="">
                <div class="input-field">
                    <label for="username">Username or Email:</label>
                    <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                    <div class="error"></div>
                </div>
                <div class="input-field">
                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" required>
                    <div class="error"></div>
                </div>
                <button type="submit" class="login-btn">Login</button>
            </form>
            <p class="register-link">Don't have an account? <a href="register.php">Register here</a></p>

            <!-- Demo Tools Section -->
            <div class="demo-tools" style="margin-top: 30px; padding: 20px; background: #f8f9fa; border-radius: 12px; border: 1px dashed #dee2e6; width: 100%;">
                <h3 style="color: #6c757d; margin-bottom: 15px; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">🧪 Demo Tools</h3>
                <button id="seed-demo-btn" type="button" style="width: 100%; padding: 12px; margin-bottom: 15px; background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%); color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; transition: all 0.3s ease;">
                    🔧 Initialize Demo Data
                </button>
                <div id="seed-message" style="display: none; padding: 10px; border-radius: 8px; margin-bottom: 15px; font-size: 13px;"></div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" class="quick-login-btn" data-role="admin" style="flex: 1; min-width: 80px; padding: 10px; background: #10b981; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600;">Admin</button>
                    <button type="button" class="quick-login-btn" data-role="teacher" style="flex: 1; min-width: 80px; padding: 10px; background: #3b82f6; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600;">Teacher</button>
                    <button type="button" class="quick-login-btn" data-role="student" style="flex: 1; min-width: 80px; padding: 10px; background: #f59e0b; color: white; border: none; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600;">Student</button>
                </div>
                <p style="font-size: 11px; color: #6c757d; margin-top: 12px; text-align: center;">Click a role button to auto-fill credentials after seeding.</p>
            </div>
        </div>
    </main>

    <script src="login-script.js?v=2"></script>
</body>

</html>