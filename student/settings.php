<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is student
checkRole('student');

// Get user information from session
$user_id = $_SESSION['user_id'];
$user_fullname = $_SESSION['user_fullname'];

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get student information
$stmt = $db->prepare("SELECT * FROM users WHERE id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$student = $stmt->fetch(PDO::FETCH_ASSOC);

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
            $student['full_name'] = $full_name;
            $student['email'] = $email;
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
    <link rel="stylesheet" href="../style.css?v=7">
    <link rel="stylesheet" href="settings.css?v=7">
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Settings - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <aside class="sidebar">
            <ul class="nav-list">
                <li class="nav-item">
                    <label class="aside-menu-label"><strong>Student</strong></label>
                    <ul class="aside-menu">
                        <li class="menu-item"><a href="student.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M277.8 8.6c-12.3-11.4-31.3-11.4-43.5 0l-224 208c-9.6 9-12.8 22.9-8 35.1S18.8 272 32 272l16 0 0 176c0 35.3 28.7 64 64 64l288 0c35.3 0 64-28.7 64-64l0-176 16 0c13.2 0 25-8.1 29.8-20.3s1.6-26.2-8-35.1l-224-208zM240 320l32 0c26.5 0 48 21.5 48 48l0 96-128 0 0-96c0-26.5 21.5-48 48-48z" />
                                </svg>
                                Dashboard (Home)</a></li>
                        <li class="menu-item"><a href="my-teachers.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 512">
                                    <path d="M320 16a104 104 0 1 1 0 208 104 104 0 1 1 0-208zM96 88a72 72 0 1 1 0 144 72 72 0 1 1 0-144zM0 416c0-70.7 57.3-128 128-128 12.8 0 25.2 1.9 36.9 5.4-32.9 36.8-52.9 85.4-52.9 138.6l0 16c0 11.4 2.4 22.2 6.7 32L32 480c-17.7 0-32-14.3-32-32l0-32zm521.3 64c4.3-9.8 6.7-20.6 6.7-32l0-16c0-53.2-20-101.8-52.9-138.6 11.7-3.5 24.1-5.4 36.9-5.4 70.7 0 128 57.3 128 128l0 32c0 17.7-14.3 32-32 32l-86.7 0zM472 160a72 72 0 1 1 144 0 72 72 0 1 1 -144 0zM160 432c0-88.4 71.6-160 160-160s160 71.6 160 160l0 16c0 17.7-14.3 32-32 32l-256 0c-17.7 0-32-14.3-32-32l0-16z" />
                                </svg> My Teachers</a></li>
                        <li class="menu-item"><a href="completed-evaluations.php" class="menu-link">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M133.8 36.3c10.9 7.6 13.5 22.6 5.9 33.4l-56 80c-4.1 5.8-10.5 9.5-17.6 10.1S52 158 47 153L7 113C-2.3 103.6-2.3 88.4 7 79S31.6 69.7 41 79l19.8 19.8 39.6-56.6c7.6-10.9 22.6-13.5 33.4-5.9zm0 160c10.9 7.6 13.5 22.6 5.9 33.4l-56 80c-4.1 5.8-10.5 9.5-17.6 10.1S52 318 47 313L7 273c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l19.8 19.8 39.6-56.6c7.6-10.9 22.6-13.5 33.4-5.9zM224 96c0-17.7 14.3-32 32-32l224 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-224 0c-17.7 0-32-14.3-32-32zm0 160c0-17.7 14.3-32 32-32l224 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-224 0c-17.7 0-32-14.3-32-32zM160 416c0-17.7 14.3-32 32-32l288 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-288 0c-17.7 0-32-14.3-32-32zM64 376a40 40 0 1 1 0 80 40 40 0 1 1 0-80z" />
                                </svg>Completed Evaluations</a></li>
                        <li class="menu-item"><a href="settings.php" class="menu-link active">
                                <svg class="item-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                                    <path d="M195.1 9.5C198.1-5.3 211.2-16 226.4-16l59.8 0c15.2 0 28.3 10.7 31.3 25.5L332 79.5c14.1 6 27.3 13.7 39.3 22.8l67.8-22.5c14.4-4.8 30.2 1.2 37.8 14.4l29.9 51.8c7.6 13.2 4.9 29.8-6.5 39.9L447 233.3c.9 7.4 1.3 15 1.3 22.7s-.5 15.3-1.3 22.7l53.4 47.5c11.4 10.1 14 26.8 6.5 39.9l-29.9 51.8c-7.6 13.1-23.4 19.2-37.8 14.4l-67.8-22.5c-12.1 9.1-25.3 16.7-39.3 22.8l-14.4 69.9c-3.1 14.9-16.2 25.5-31.3 25.5l-59.8 0c-15.2 0-28.3-10.7-31.3-25.5l-14.4-69.9c-14.1-6-27.2-13.7-39.3-22.8L73.5 432.3c-14.4 4.8-30.2-1.2-37.8-14.4L5.8 366.1c-7.6-13.2-4.9-29.8 6.5-39.9l53.4-47.5c-.9-7.4-1.3-15-1.3-22.7s.5-15.3 1.3-22.7L12.3 185.8c-11.4-10.1-14-26.8-6.5-39.9L35.7 94.1c7.6-13.2 23.4-19.2 37.8-14.4l67.8 22.5c12.1-9.1 25.3-16.7 39.3-22.8L195.1 9.5zM256.3 336a80 80 0 1 0 -.6-160 80 80 0 1 0 .6 160z" />
                                </svg>Settings</a></li>
                    </ul>
                </li>
            </ul>
        </aside>

        <main class="settings-main">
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
                    <form id="profile-form" method="POST" action="">
                        <div class="form-group">
                            <label for="user_id">User ID:</label>
                            <input type="text" id="user_id" value="<?php echo htmlspecialchars($student['user_id']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="full_name">Full Name:</label>
                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
                            <?php if (isset($errors['full_name'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['full_name']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="email">Email:</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($student['email']); ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['email']); ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label for="role">Role:</label>
                            <input type="text" id="role" value="<?php echo ucfirst($student['role']); ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="department">Department:</label>
                            <input type="text" id="department" value="<?php echo htmlspecialchars(getDepartmentName($db, $student['department_id'])); ?>" readonly>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="btn-primary">Update Profile</button>
                        </div>
                    </form>
                </div>

                <div class="password-section">
                    <h2>Change Password</h2>
                    <form id="password-form" method="POST" action="">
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
        new FormValidator('#profile-form', {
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

        new FormValidator('#password-form', {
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