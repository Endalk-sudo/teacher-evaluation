<?php
$base_path = getBaseUrl();
// Assume $user_fullname and $profile_pic are available in session or passed
$display_name = $_SESSION['user_fullname'] ?? 'Guest';
$profile_pic = $_SESSION['profile_pic'] ?? $base_path . 'img/profile.png';
?>
<header class="header-container">
    <div class="app-logo-container">
        <a href="<?php echo $base_path; ?>index.php" class="app-logo">
            🎓 T-E System
        </a>
    </div>

    <div class="profile-container">
        <div class="profile">
            <div class="img-layer">
                <img class="img" src="<?php echo getAvatarUrl($_SESSION['user_pic'] ?? null, $_SESSION['user_fullname'] ?? 'User'); ?>" alt="Profile">
            </div>
            <span><?php echo htmlspecialchars($display_name); ?>
                <ul class="profile-items">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <?php
                        $role = $_SESSION['user_role'] ?? 'student';
                        $dashboard = ($role === 'admin') ? 'admin/dashboard.php' : (($role === 'teacher') ? 'teacher/dashboard.php' : 'student/student.php');
                        $help_url = ($role === 'student') ? $base_path . 'student/help.php' : '#';
                        ?>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path . $dashboard; ?>">Dashboard</a></li>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path . $role; ?>/settings.php">Account Settings</a></li>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $help_url; ?>">Help Center</a></li>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path; ?>auth/logout.php" style="color: #ef4444;">Log Out</a></li>
                    <?php else: ?>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path; ?>auth/login.php">Log-In</a></li>
                    <?php endif; ?>
                </ul>
            </span>
        </div>
    </div>
</header>