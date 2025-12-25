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
    <link rel="stylesheet" href="style.css">
    <title>Teacher Evaluation System</title>
</head>

<body>

    <?php include 'includes/header.php'; ?>

    <section class="main-content">

        <?php
        if ($user_role === 'student') {
            include 'includes/sidebar_student.php';
        } elseif ($user_role === 'teacher') {
            include 'includes/sidebar_teacher.php';
        } elseif ($user_role === 'admin') {
            include 'includes/sidebar_admin.php';
        } else {
            // Generic sidebar or no sidebar? 
            // The original index.php had all roles in one sidebar if not logged in? 
            // No, it just showed everything. Let's provide a generic version or just the student one as default.
            include 'includes/sidebar_student.php';
        }
        ?>

        <main class="home-main">
            <section class="content-section">
                <h1>Teacher Evaluation System - Features and Functionality</h1>
                <p>The system has 3 main types of users: Students, Teachers, and Administrators. Each user has a
                    different level of access and role in the system.</p>
            </section>

            <section id="students" class="content-section">
                <h2>For Students</h2>
                <p>Students are the ones who give feedback and evaluate their teachers. Their job is to share their
                    opinions honestly.</p>
                <h3>What Students Can Do:</h3>
                <ul>
                    <li><strong>Log In:</strong> Sign in safely with their student ID (username) and password</li>
                    <li><strong>View Their Teachers:</strong> See a list of all their teachers and classes that need to
                        be evaluated</li>
                    <li><strong>Check which teachers they still need to evaluate</strong></li>
                    <li><strong>Fill Out Evaluations:</strong> Complete evaluation forms for their teachers</li>
                    <li><strong>Rate teachers on different areas (teaching quality, communication, fairness,
                            etc.)</strong></li>
                    <li><strong>Write comments or feedback</strong></li>
                    <li><strong>Submit evaluations during specific evaluation periods</strong></li>
                    <li><strong>Check Deadlines:</strong> See when they must finish the evaluation before it closes</li>
                    <li><strong>View confirmation of submitted evaluations</strong></li>
                    <li><strong>Privacy:</strong> Submit evaluations anonymously (their name is not shown to teachers)
                    </li>
                </ul>
            </section>

            <section id="teachers" class="content-section">
                <h2>For Teachers</h2>
                <p>Teachers are the ones who receive feedback and get evaluated.</p>
                <h3>What Teachers Can Do:</h3>
                <ul>
                    <li><strong>Log In:</strong> Sign in safely with their teacher account</li>
                    <li><strong>View Their Results (after the evaluation period is over):</strong> See their evaluation
                        scores and ratings</li>
                    <li><strong>Read student feedback and comments</strong></li>
                    <li><strong>View results by subject or class</strong></li>
                    <li><strong>Understand Their Performance:</strong> View average scores across different categories
                    </li>
                </ul>
                <p><strong>Important Note:</strong> Teachers cannot see which student said what. They also cannot see
                    the results for other teachers.</p>
            </section>

            <section id="administrators" class="content-section">
                <h2>For Administrators (Department Head or Dean)</h2>
                <p>Administrators manage the whole system.</p>
                <h3>What Administrators Can Do:</h3>
                <ul>
                    <li><strong>Log In:</strong> Sign in safely with their special admin account</li>
                    <li><strong>Manage Evaluations:</strong>
                        <ul>
                            <li>Create evaluation forms and questions</li>
                            <li>Set evaluation periods (start and end dates)</li>
                            <li>Assign which students evaluate which teachers</li>
                        </ul>
                    </li>
                    <li><strong>View All Reports:</strong>
                        <ul>
                            <li>See evaluation results for all teachers in their department or school</li>
                            <li>View results by department, subject, or semester</li>
                            <li>Identify top-performing and struggling teachers</li>
                        </ul>
                    </li>
                    <li><strong>Manage Users:</strong>
                        <ul>
                            <li>Add new teachers and students to the system</li>
                            <li>Remove users who have left</li>
                            <li>Reset passwords</li>
                            <li>Assign teachers to departments</li>
                            <li>Assign students to classes</li>
                        </ul>
                    </li>
                    <li><strong>System Settings:</strong>
                        <ul>
                            <li>Customize evaluation questions</li>
                            <li>Set rating scales (e.g., 1-5 stars)</li>
                            <li>Configure departments and sections</li>
                        </ul>
                    </li>
                </ul>
            </section>

            <section id="general" class="content-section">
                <h2>General Features (For All Users)</h2>
                <ul>
                    <li><strong>Login System:</strong> Secure login with username (ID) and password</li>
                    <li><strong>Dashboard:</strong> Personalized homepage based on user role</li>
                    <li><strong>Help Section:</strong> Instructions on how to use the system</li>
                    <li><strong>Privacy Protection:</strong> Student evaluations are anonymous to teachers</li>
                </ul>
                <p><strong>Important Note:</strong> The Administrator is the main user who controls the system. The
                    admin must first add students and teachers to the system with their accounts. Only after the admin
                    adds them can students and teachers log in and use the system. Without the admin setting up
                    accounts, no one else can access the system.</p>
            </section>
        </main>
    </section>

    <?php include 'includes/footer.php'; ?>
</body>

</html>