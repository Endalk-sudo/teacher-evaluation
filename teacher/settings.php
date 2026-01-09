<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is teacher
checkRole('teacher');

$database = new Database();
$db = $database->getConnection();

// Get teacher information
$user_id = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

// Process profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Validation
    $errors = [];

    if (empty($full_name)) {
        $errors['full_name'] = 'Full name is required';
    }

    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format';
    }

    // Check if email already exists for another user
    if (empty($errors)) {
        $check_email = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :user_id");
        $check_email->bindParam(':email', $email);
        $check_email->bindParam(':user_id', $user_id);
        $check_email->execute();

        if ($check_email->rowCount() > 0) {
            $errors['email'] = 'Email already exists';
        }
    }

    // Update profile if no errors
    if (empty($errors)) {
        $update_query = "UPDATE users SET full_name = :full_name, email = :email WHERE id = :user_id";
        $stmt = $db->prepare($update_query);
        $stmt->bindParam(':full_name', $full_name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            // Update session with new information
            $_SESSION['user_fullname'] = $full_name;
            $teacher['full_name'] = $full_name;
            $teacher['email'] = $email;
            $success_message = "Profile updated successfully!";
        } else {
            $errors['general'] = "Failed to update profile";
        }
    }
}

// Process password change
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    $errors = [];

    if (empty($current_password)) {
        $errors['current_password'] = 'Current password is required';
    }

    if (empty($new_password)) {
        $errors['new_password'] = 'New password is required';
    } elseif (strlen($new_password) < 6) {
        $errors['new_password'] = 'New password must be at least 6 characters long';
    }

    if (empty($confirm_password)) {
        $errors['confirm_password'] = 'Confirm password is required';
    } elseif ($new_password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }

    // Verify current password
    if (empty($errors)) {
        $get_user_query = "SELECT password_hash FROM users WHERE id = :user_id";
        $stmt = $db->prepare($get_user_query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($current_password, $user['password_hash'])) {
            $errors['current_password'] = 'Current password is incorrect';
        }
    }

    // Update password if no errors
    if (empty($errors)) {
        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update_password_query = "UPDATE users SET password_hash = :password_hash WHERE id = :user_id";
        $stmt = $db->prepare($update_password_query);
        $stmt->bindParam(':password_hash', $password_hash);
        $stmt->bindParam(':user_id', $user_id);

        if ($stmt->execute()) {
            $success_message = "Password updated successfully!";
        } else {
            $errors['general'] = "Failed to update password";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=6">
    <link rel="stylesheet" href="settings.css?v=6">
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Settings - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_teacher.php'; ?>

        <main class="teacher-settings-main">
            <h1>Account Settings</h1>

            <?php if (isset($success_message)): ?>
                <div class="success-message"><?php echo htmlspecialchars($success_message); ?></div>
            <?php endif; ?>

            <?php if (isset($errors['general'])): ?>
                <div class="error-message"><?php echo htmlspecialchars($errors['general']); ?></div>
            <?php endif; ?>

            <div class="settings-container">
                <div class="profile-section">
                    <h2>Profile Information</h2>
                    <form id="teacher-profile-form" method="POST" action="">
                        <div class="form-group">
                            <label for="user_id">User ID:</label>
                            <input type="text" id="user_id" value="<?php echo htmlspecialchars($teacher['user_id']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="full_name">Full Name:</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($teacher['full_name']); ?>" required>
                            <?php if (isset($errors['full_name'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['full_name']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($teacher['email']); ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['email']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="role">Role:</label>
                            <input type="text" id="role" value="<?php echo ucfirst($teacher['role']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="department">Department:</label>
                            <input type="text" id="department" value="<?php echo htmlspecialchars(getDepartmentName($db, $teacher['department_id'])); ?>" readonly>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
                        </div>
                    </form>
                </div>

                <div class="password-section">
                    <h2>Change Password</h2>
                    <form id="teacher-password-form" method="POST" action="">
                        <div class="form-group">
                            <label for="current_password">Current Password:</label>
                            <input type="password" id="current_password" name="current_password" required>
                            <?php if (isset($errors['current_password'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['current_password']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="new_password">New Password:</label>
                            <input type="password" id="new_password" name="new_password" required>
                            <?php if (isset($errors['new_password'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['new_password']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password:</label>
                            <input type="password" id="confirm_password" name="confirm_password" required>
                            <?php if (isset($errors['confirm_password'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['confirm_password']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="change_password" class="btn-primary">Change Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

    <script src="../includes/form-validator.js"></script>
    <script>
        new FormValidator('#teacher-profile-form', {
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
                    message: 'Please enter a valid email'
                }
            ]
        });

        new FormValidator('#teacher-password-form', {
            current_password: [{
                type: 'required',
                message: 'Current password is required'
            }],
            new_password: [{
                    type: 'required',
                    message: 'New password is required'
                },
                {
                    type: 'minLength',
                    value: 6,
                    message: 'Password must be at least 6 characters'
                }
            ],
            confirm_password: [{
                    type: 'required',
                    message: 'Please confirm your password'
                },
                {
                    type: 'match',
                    value: 'new_password',
                    message: 'Passwords do not match'
                }
            ]
        });
    </script>
</body>

</html>

<?php
// Helper function to get department name
function getDepartmentName($db, $dept_id)
{
    if (!$dept_id) return 'N/A';
    $stmt = $db->prepare("SELECT name FROM departments WHERE id = :dept_id");
    $stmt->bindParam(':dept_id', $dept_id);
    $stmt->execute();
    $dept = $stmt->fetch(PDO::FETCH_ASSOC);
    return $dept ? $dept['name'] : 'N/A';
}
?>