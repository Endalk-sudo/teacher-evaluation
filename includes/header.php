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
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path; ?>auth/logout.php">Log Out</a></li>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path . $_SESSION['user_role']; ?>/profile.php">My Profile</a></li>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path . $_SESSION['user_role']; ?>/settings.php">System Settings</a></li>
                        <li class="profile-item"><a class="profile-link" href="#">Help</a></li>
                    <?php else: ?>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path; ?>auth/login.php">Log-In</a></li>
                        <li class="profile-item"><a class="profile-link" href="<?php echo $base_path; ?>auth/register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </span>
        </div>
    </div>
</header>