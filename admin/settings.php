<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

$database = new Database();
$db = $database->getConnection();

$message = '';
$error = '';

$user_id = $_SESSION['user_id'];
$user = $db->prepare("SELECT * FROM users WHERE id = :id");
$user->execute([':id' => $user_id]);
$user = $user->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);

        if (empty($full_name) || empty($email)) {
            $error = "All fields are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } else {
            // Check if email is already taken by another user
            $stmt = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
            $stmt->execute([':email' => $email, ':id' => $user_id]);
            if ($stmt->rowCount() > 0) {
                $error = "Email is already in use.";
            } else {
                $stmt = $db->prepare("UPDATE users SET full_name = :name, email = :email WHERE id = :id");
                $stmt->execute([':name' => $full_name, ':email' => $email, ':id' => $user_id]);
                $message = "Profile updated successfully.";
                // Update session
                $_SESSION['user_fullname'] = $full_name;
                $user['full_name'] = $full_name;
                $user['email'] = $email;
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error = "New passwords do not match.";
        } elseif (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif (!password_verify($current_password, $user['password_hash'])) {
            $error = "Current password is incorrect.";
        } else {
            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            $stmt->execute([':hash' => $new_hash, ':id' => $user_id]);
            $message = "Password changed successfully.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <link rel="stylesheet" href="../includes/form-validator.css">
    <title>Admin - Settings</title>
</head>

<body>

    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>

        <main class="admin-users-main">
            <div class="page-header">
                <h1>Admin Settings</h1>
                <p>Manage your account settings and preferences.</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <div class="settings-wrapper">

                <!-- Profile Information -->
                <div class="settings-card">
                    <h2>Profile Information</h2>
                    <form id="profile-form" method="POST" data-validate>
                        <div class="form-group">
                            <label>User ID</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['user_id']); ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <input type="text" value="Administrator" readonly>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="update_profile" class="primary-btn">Update Profile</button>
                        </div>
                    </form>
                </div>

                <!-- Change Password -->
                <div class="settings-card">
                    <h2>Change Password</h2>
                    <form id="password-form" method="POST" data-validate>
                        <div class="form-group">
                            <label>Current Password</label>
                            <input type="password" name="current_password" required>
                        </div>
                        <div class="form-group">
                            <label>New Password</label>
                            <input type="password" name="new_password" required minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Confirm New Password</label>
                            <input type="password" name="confirm_password" required minlength="6" data-match="new_password">
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="change_password" class="primary-btn">Change Password</button>
                        </div>
                    </form>
                </div>
            </div>

        </main>
    </section>

    <?php include '../includes/footer.php'; ?>
    <script src="../includes/form-validator.js"></script>
</body>

</html>