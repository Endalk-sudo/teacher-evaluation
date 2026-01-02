<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

checkRole('admin');

$db = (new Database())->getConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if (empty($full_name) || empty($email)) {
        $error = "Name and Email are required.";
    } else {
        // Update basic info
        $query = "UPDATE users SET full_name = :name, email = :email WHERE id = :id";
        $params = [':name' => $full_name, ':email' => $email, ':id' => $user_id];

        // Update password if provided
        if (!empty($password)) {
            if ($password !== $confirm) {
                $error = "Passwords do not match.";
            } elseif (strlen($password) < 6) {
                $error = "Password must be at least 6 characters.";
            } else {
                $query = "UPDATE users SET full_name = :name, email = :email, password_hash = :hash WHERE id = :id";
                $params[':hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
        }

        if (empty($error)) {
            $stmt = $db->prepare($query);
            if ($stmt->execute($params)) {
                $message = "Profile updated successfully.";
                $_SESSION['user_fullname'] = $full_name; // Update session
            } else {
                $error = "Error updating profile.";
            }
        }
    }
}

// Fetch current info
$stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="../style.css?v=3">
    <link rel="stylesheet" href="users.css">
    <title>My Profile</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>
    <section class="main-content">
        <?php include '../includes/sidebar_admin.php'; ?>
        <main class="reports-main" style="padding: 20px;">
            <div class="page-header">
                <h1>My Profile</h1>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success" style="background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 4px;"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger" style="background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 4px;"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="profile-card" style="background:white; padding:30px; max-width:600px; margin-top:20px; border-radius:8px; border:1px solid #ddd;">
                <form method="POST">
                    <div class="form-group" style="margin-bottom:15px;">
                        <label>Admin ID</label>
                        <input type="text" value="<?php echo htmlspecialchars($user['user_id']); ?>" disabled style="background:#f8f9fa;">
                    </div>
                    <div class="form-group" style="margin-bottom:15px;">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    <div class="form-group" style="margin-bottom:15px;">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <hr style="margin: 20px 0; border:0; border-top:1px solid #eee;">
                    <h3>Change Password</h3>
                    <p style="font-size:0.9rem; color:#666; margin-bottom:15px;">Leave blank to keep current password.</p>

                    <div class="form-group" style="margin-bottom:15px;">
                        <label>New Password</label>
                        <input type="password" name="password" minlength="6">
                    </div>
                    <div class="form-group" style="margin-bottom:15px;">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" minlength="6">
                    </div>

                    <button type="submit" class="primary-btn">Update Profile</button>
                </form>
            </div>
        </main>
    </section>
</body>

</html>