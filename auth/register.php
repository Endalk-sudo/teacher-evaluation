<?php
// Include database configuration
require_once '../backend/config.php';

// Start session
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    $user_role = $_SESSION['user_role'];
    switch($user_role) {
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

// Process registration if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $full_name = trim($_POST['full-name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $user_id = trim($_POST['user-id'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm-password'] ?? '';
    $role = $_POST['role'] ?? 'student'; // Default to student
    
    // Validation
    $errors = [];
    
    // Validate username
    if (empty($username)) {
        $errors['username'] = 'Username is required';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors['username'] = 'Username can only contain letters, numbers, and underscores';
    }
    
    // Validate full name
    if (empty($full_name)) {
        $errors['fullName'] = 'Full Name is required';
    }
    
    // Validate email
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }
    
    // Validate user ID
    if (empty($user_id)) {
        $errors['user-id'] = 'User ID is required';
    }
    
    // Validate password
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters long';
    }
    
    // Validate confirm password
    if (empty($confirm_password)) {
        $errors['confirm-password'] = 'Confirm password is required';
    } elseif ($password !== $confirm_password) {
        $errors['confirm-password'] = 'Passwords do not match';
    }
    
    // Check if username or email already exists
    if (empty($errors)) {
        $database = new Database();
        $db = $database->getConnection();
        
        // Check for existing username
        $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $errors['username'] = 'Username already exists';
        }
        
        // Check for existing email
        $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $errors['email'] = 'Email already exists';
        }
        
        // Check for existing user ID
        $stmt = $db->prepare("SELECT id FROM users WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            $errors['user-id'] = 'User ID already exists';
        }
    }
    
    // If no errors, register the user
    if (empty($errors)) {
        try {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role) VALUES (:user_id, :username, :full_name, :email, :password_hash, :role)");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':username', $username);
            $stmt->bindParam(':full_name', $full_name);
            $stmt->bindParam(':email', $email);
            $stmt->bindParam(':password_hash', $password_hash);
            $stmt->bindParam(':role', $role);
            
            if ($stmt->execute()) {
                $success_message = "Registration successful! You can now log in.";
            } else {
                $errors['general'] = "Registration failed. Please try again.";
            }
        } catch (PDOException $e) {
            $errors['general'] = "Registration failed: " . $e->getMessage();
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

    <main class="login-main">
        <div class="login-container">
            <h1>Create Your Account</h1>
            
            <?php if (isset($success_message)): ?>
                <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
                <p><a href="login.php">Click here to login</a></p>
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
                    <select id="role" name="role" required>
                        <option value="student" <?php echo (isset($_POST['role']) && $_POST['role'] === 'student') ? 'selected' : ''; ?>>Student</option>
                        <option value="teacher" <?php echo (isset($_POST['role']) && $_POST['role'] === 'teacher') ? 'selected' : ''; ?>>Teacher</option>
                        <option value="admin" <?php echo (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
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
                
                <button type="submit" class="login-btn">Register</button>
            </form>
            
            <p class="register-link">Already have an account? <a href="login.php">Login here</a></p>
        </div>
    </main>

    <script src="register-script.js"></script>
</body>
</html>