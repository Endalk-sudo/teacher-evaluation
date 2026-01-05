<?php
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is student
checkRole('student');

$database = new Database();
$db = $database->getConnection();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../style.css?v=20">
    <link rel="stylesheet" href="help-style.css?v=20">
    <title>Help & Instructions - Teacher Evaluation System</title>
</head>

<body>
    <?php include '../includes/header.php'; ?>

    <section class="main-content">
        <?php include '../includes/sidebar_student.php'; ?>

        <main class="help-main">
            <div class="help-header">
                <h1>Help Center</h1>
                <p>Learn how to use the Teacher Evaluation System and how we protect your information.</p>
            </div>

            <div class="help-grid">
                <section class="help-card instructions">
                    <h2><span class="icon">📝</span> Evaluation Guide</h2>
                    <div class="instruction-steps">
                        <div class="step">
                            <div class="step-blob">1</div>
                            <div class="step-info">
                                <h3>Check Your Dashboard</h3>
                                <p>View pending evaluations for the current period under your profile stats.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-blob">2</div>
                            <div class="step-info">
                                <h3>Select a Teacher</h3>
                                <p>Click "Evaluate" next to any assigned course to open the feedback form.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-blob">3</div>
                            <div class="step-info">
                                <h3>Provide Feedback</h3>
                                <p>Rate each criterion honestly and add comments for specific examples.</p>
                            </div>
                        </div>
                        <div class="step">
                            <div class="step-blob">4</div>
                            <div class="step-info">
                                <h3>Submit Anonymously</h3>
                                <p>Confirm your submission. Once sent, evaluations cannot be edited.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="help-sidebar-cards">
                    <section class="help-card privacy-card">
                        <h2><span class="icon">🔒</span> Privacy Protection</h2>
                        <div class="privacy-highlight">
                            <p><strong>Your Identity is Secure.</strong> Teachers only see aggregate scores and unnamed comments. They can never trace a specific rating back to you.</p>
                        </div>
                        <ul class="privacy-list">
                            <li>No names shown to instructors</li>
                            <li>No ID tracking for teachers</li>
                            <li>Encrypted data storage</li>
                        </ul>
                    </section>

                    <section class="help-card faq-card">
                        <h2><span class="icon">❓</span> Common Questions</h2>
                        <div class="faq-item">
                            <h4>Can I change my rating?</h4>
                            <p>No, evaluations are final once submitted to ensure system integrity.</p>
                        </div>
                        <div class="faq-item">
                            <h4>Missing a course?</h4>
                            <p>Contact your Department Head or Dean to update your class list.</p>
                        </div>
                        <div class="faq-item">
                            <h4>Is it mandatory?</h4>
                            <p>Evaluations are highly encouraged to help improve institutional teaching quality.</p>
                        </div>
                    </section>
                </div>
            </div>

            <div class="help-footer">
                <p>Still need help? Please contact the <strong>IT Support Office</strong> or your <strong>System Administrator</strong>.</p>
            </div>
        </main>
    </section>

    <footer>
        <p>Teacher Evaluation System &copy; <?php echo date('Y'); ?> - All Rights Reserved</p>
    </footer>

</body>

</html>