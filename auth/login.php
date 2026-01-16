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
                } elseif ($user['status'] === 'pending') {
                    $error = "Your account is pending approval. Please wait for an administrator to approve your registration.";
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
    <style>
        /* Add shake animation keyframes */
        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }
    </style>
</head>

<body>
    <header class="header-container">
        <div class="logo">
            <a href="../index.php" class="app-logo">
                🎓 T-E System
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
                    <label for="username">Username:</label>
                    <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required autocomplete="username">
                    <div class="error"></div>
                </div>

                <div class="input-field">
                    <label for="password">Password:</label>
                    <div class="password-container">
                        <input type="password" id="password" name="password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-target="password" aria-label="Toggle password visibility">👁️</button>
                    </div>
                    <div class="error"></div>
                </div>

                <button type="submit" class="login-btn">Login</button>
            </form>

            <p class="register-hint">Don't have an account? <a href="register.php">Register here</a></p>

            <div class="demo-tools">
                <h3>🛠️ Demo Tools</h3>
                <p>Quick access for testing:</p>
                <div class="demo-buttons">
                    <button type="button" class="demo-btn" onclick="quickLogin('admin', '123')">
                        <span>Abebe Kebede</span>
                        <small>(Admin)</small>
                    </button>
                    <button type="button" class="demo-btn" onclick="quickLogin('teacher', '123')">
                        <span>Dawit Yohannes</span>
                        <small>(Teacher)</small>
                    </button>
                    <button type="button" class="demo-btn" onclick="quickLogin('student', '123')">
                        <span>Bereket Assefa</span>
                        <small>(Student)</small>
                    </button>
                </div>
                <button type="button" class="seed-btn" id="seed-demo-btn">Initialize Demo Data</button>
                <div id="seed-message"></div>
            </div>

            <p class="contact-admin">If you can't log in, please contact your school administrator.</p>
        </div>
    </main>

    <script src="../includes/form-validator.js"></script>
    <script src="login-script.js"></script>
</body>

</html>