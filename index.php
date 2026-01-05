<?php
require_once 'includes/session_control.php';
// session_start is already in session_control.php
$user_role = $_SESSION['user_role'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=20">
    <link rel="stylesheet" href="home.css?v=20">
    <title>Teacher Evaluation System</title>
</head>

<body>
    <header class="main-header">
        <div class="nav-container">
            <a href="index.php" class="app-logo">
                🎓 T-E System
            </a>

            <div class="nav-links">
                <a href="#problem">Why Use This?</a>
                <a href="#how-it-works">How It Works</a>
                <a href="#features">Features</a>
            </div>

            <div class="auth-buttons">
                <?php if ($user_role): ?>
                    <?php
                    $dashboard_link = '#';
                    if ($user_role === 'student') $dashboard_link = 'student/student.php';
                    elseif ($user_role === 'teacher') $dashboard_link = 'teacher/dashboard.php';
                    elseif ($user_role === 'admin') $dashboard_link = 'admin/dashboard.php';
                    ?>
                    <a href="<?php echo $dashboard_link; ?>" class="btn btn-primary">Dashboard</a>
                <?php else: ?>
                    <a href="auth/login.php" class="btn btn-outline" style="padding: 10px 25px;">Log In</a>
                    <a href="auth/register.php" class="btn btn-primary" style="padding: 10px 25px; margin-left: 10px;">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main>
        <!-- Hero Section -->
        <section class="hero-wrapper">
            <!-- Floating Avatars -->
            <div class="floating-avatar avatar-1">
                <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=Felix" alt="User" style="width:100%; height:100%;">
                <div class="cursor-pointer" style="position:absolute; bottom:-10px; right:-10px;">➜</div>
            </div>
            <div class="floating-avatar avatar-2">
                <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=Annie" alt="User" style="width:100%; height:100%;">
            </div>
            <div class="floating-avatar avatar-3">
                <img src="https://api.dicebear.com/7.x/avataaars/svg?seed=Jack" alt="User" style="width:100%; height:100%;">
                <div class="cursor-pointer" style="position:absolute; top:-10px; left:-10px; transform:rotate(180deg);">➜</div>
            </div>

            <h1 class="hero-headline">
                The modern way to <span class="highlight-text">evaluate</span>
                academic performance.
            </h1>

            <p class="hero-subheadline">
                Replace outdated paper forms with a secure, anonymous, and data-driven evaluation system. Empower your institution to make better decisions.
            </p>

            <div class="cta-group">
                <?php if ($user_role): ?>
                    <a href="<?php echo $dashboard_link; ?>" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem;">Go to Dashboard</a>
                <?php else: ?>
                    <a href="auth/login.php" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem;">Log In to Evaluate</a>
                    <a href="auth/register.php" class="btn btn-outline" style="padding: 15px 40px; font-size: 1.1rem; margin-left: 15px;">Create Account</a>
                <?php endif; ?>
            </div>
        </section>

        <!-- The Problem & Solution -->
        <section id="problem" class="section-wrapper" style="background: #f9fafb; border-radius: 20px;">
            <div class="grid-2">
                <div>
                    <h2 class="section-title" style="text-align: left;">The Old Way vs. T-E System</h2>
                    <p style="color: #666; margin-bottom: 30px;">
                        Traditional evaluations are slow, prone to bias, and analyzing paper forms takes weeks. We solved all of that.
                    </p>
                    <ul class="feature-list">
                        <li><span class="check-icon">✓</span> <strong>100% Anonymous:</strong> Honest feedback without fear.</li>
                        <li><span class="check-icon">✓</span> <strong>Instant Analytics:</strong> See results immediately.</li>
                        <li><span class="check-icon">✓</span> <strong>Paperless:</strong> Save trees and administrative time.</li>
                        <li><span class="check-icon">✓</span> <strong>Secure:</strong> Encrypted data and role-based access.</li>
                    </ul>
                </div>
                <!-- Placeholder for an illustration or graphic -->
                <div style="background: white; padding: 40px; border-radius: 16px; border: 1px solid #eee; box-shadow: 0 10px 40px rgba(0,0,0,0.05);">
                    <div style="font-weight:700; font-size:1.2rem; margin-bottom:20px;">Efficiency Gains</div>
                    <!-- CSS Bar Chart Representation -->
                    <div style="display:flex; align-items:flex-end; height: 200px; gap: 20px;">
                        <div style="flex:1; background:#eee; height: 40%; border-radius: 8px 8px 0 0; position:relative;">
                            <div style="position:absolute; bottom:-30px; width:100%; text-align:center; font-size:0.8rem;">Paper</div>
                        </div>
                        <div style="flex:1; background:#000; height: 90%; border-radius: 8px 8px 0 0; position:relative;">
                            <div style="position:absolute; bottom:-30px; width:100%; text-align:center; font-size:0.8rem; font-weight:bold;">T-E System</div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- How It Works -->
        <section id="how-it-works" class="section-wrapper">
            <h2 class="section-title">How It Works</h2>
            <p class="section-desc">Streamlined processes for every role in your institution.</p>

            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-number">01</div>
                    <div class="step-content">
                        <h3 class="step-title">Admin Set Up</h3>
                        <p style="color:#666; font-size:0.95rem;">
                            Administrators create the academic structure, add users, and schedule evaluation periods.
                        </p>
                    </div>
                </div>
                <div class="step-card">
                    <div class="step-number">02</div>
                    <div class="step-content">
                        <h3 class="step-title">Students Evaluate</h3>
                        <p style="color:#666; font-size:0.95rem;">
                            Students log in and complete secure, anonymous evaluation forms for their assigned teachers.
                        </p>
                    </div>
                </div>
                <div class="step-card">
                    <div class="step-number">03</div>
                    <div class="step-content">
                        <h3 class="step-title">Teachers Grow</h3>
                        <p style="color:#666; font-size:0.95rem;">
                            Teachers receive detailed reports and feedback to improve their teaching methods.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Grid -->
        <section id="features" class="section-wrapper" style="border-top: 1px solid #eee;">
            <h2 class="section-title">Powerful Features</h2>
            <p class="section-desc">Everything you need to run a successful evaluation cycle.</p>

            <div class="grid-2" style="gap: 40px; align-items:start;">
                <!-- Feature 1 -->
                <div style="padding: 20px;">
                    <h3 style="font-weight:700; margin-bottom:10px;">📊 Dynamic Reports</h3>
                    <p style="color:#666;">Generate comprehensive visual reports by department, subject, or individual teacher.</p>
                </div>
                <!-- Feature 2 -->
                <div style="padding: 20px;">
                    <h3 style="font-weight:700; margin-bottom:10px;">🔒 Role-Based Access</h3>
                    <p style="color:#666;">Strict separation of data ensure students, teachers, and admins only see what they are supposed to.</p>
                </div>
                <!-- Feature 3 -->
                <div style="padding: 20px;">
                    <h3 style="font-weight:700; margin-bottom:10px;">📅 Period Management</h3>
                    <p style="color:#666;">Automatically open and close evaluation windows to control exactly when feedback is accepted.</p>
                </div>
                <!-- Feature 4 -->
                <div style="padding: 20px;">
                    <h3 style="font-weight:700; margin-bottom:10px;">📱 Mobile Ready</h3>
                    <p style="color:#666;">Fully responsive design allows students to complete evaluations on their phones or tablets.</p>
                </div>
            </div>
        </section>

        <!-- Simple Footer CTA -->
        <section style="text-align:center; padding: 100px 20px; background: #f9fafb;">
            <h2 style="font-size: 2rem; margin-bottom: 20px; font-weight:800;">Ready to get started?</h2>
            <p style="color: #666; margin-bottom: 30px;">Join your colleagues and students in improving our educational standards.</p>
            <div style="display: flex; justify-content: center; gap: 20px;">
                <a href="auth/login.php" class="btn btn-outline" style="padding: 15px 40px;">Log In Now</a>
                <a href="auth/register.php" class="btn btn-primary" style="padding: 15px 40px;">Register Account</a>
            </div>
        </section>

    </main>
</body>

</html>