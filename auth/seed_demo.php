<?php
header('Content-Type: application/json');
require_once '../backend/config.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    // Disable foreign key checks for bulk operations
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");

    // Clear existing data (optional, but good for clean slate demo)
    $tables = [
        'evaluation_answers',
        'evaluations',
        'student_enrollments',
        'teacher_assignments',
        'courses',
        'evaluation_criteria',
        'evaluation_periods',
        'sections',
        'users',
        'departments',
        'academic_years'
    ];

    foreach ($tables as $table) {
        $db->exec("TRUNCATE TABLE $table");
    }

    // 1. Departments
    $db->exec("
        INSERT INTO departments (id, name, description) VALUES
        (1, 'Computer Science', 'CS Department'),
        (2, 'Software Engineering', 'SE Department'),
        (3, 'Electrical Engineering', 'EE Department'),
        (4, 'Civil Engineering', 'CE Department')
    ");

    // 2. Academic Years
    $db->exec("
        INSERT INTO academic_years (id, year_name, start_date, end_date, status, current_semester) VALUES
        (1, '2024/25', '2024-09-01', '2025-06-30', 'active', 'Semester 1')
    ");

    // 3. Sections
    $db->exec("
        INSERT INTO sections (id, name, year_level, department_id, academic_year_id) VALUES
        (1, 'CS Year 1 - A', 1, 1, 1),
        (2, 'CS Year 2 - A', 2, 1, 1),
        (3, 'CS Year 3 - A', 3, 1, 1),
        (4, 'SE Year 3 - A', 3, 2, 1)
    ");

    // 4. Users
    $password_hash = password_hash('password123', PASSWORD_DEFAULT);
    $admin_pw = password_hash('admin123', PASSWORD_DEFAULT);
    $teacher_pw = password_hash('teacher123', PASSWORD_DEFAULT);
    $student_pw = password_hash('student123', PASSWORD_DEFAULT);

    // Admin
    $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute(['ADM-001', 'admin', 'System Administrator', 'admin@test.com', $admin_pw, 'admin', 'active']);

    // Teachers
    $teachers = [
        ['TEA-001', 'teacher', 'John Doe', 'john@test.com'],
        ['TEA-002', 'asmith', 'Alice Smith', 'alice@test.com'],
        ['TEA-003', 'bwilson', 'Bob Wilson', 'bob@test.com']
    ];
    foreach ($teachers as $t) {
        $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, status, department_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$t[0], $t[1], $t[2], $t[3], $teacher_pw, 'teacher', 'active', 1]);
    }

    // Students
    $students = [];
    for ($i = 1; $i <= 10; $i++) {
        $sid = 'STU-' . str_pad($i, 3, '0', STR_PAD_LEFT);
        $username = ($i == 1) ? 'student' : 'student' . $i; // Ensure 'student' exists for demo
        $pw = ($i == 1) ? $student_pw : $password_hash;
        $name = "Student User $i";
        $email = "student$i@test.com";
        $section = ($i <= 5) ? 1 : 2; // Half in Yr1, Half in Yr2

        $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, status, department_id, section_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$sid, $username, $name, $email, $pw, 'student', 'active', 1, $section]);
        $students[] = $db->lastInsertId();
    }

    // 5. Courses
    $db->exec("
        INSERT INTO courses (id, course_code, name, credits, department_id, academic_year_id, semester) VALUES
        (1, 'CS101', 'Introduction to Programming', 4, 1, 1, 'Semester 1'),
        (2, 'CS102', 'Database Systems', 3, 1, 1, 'Semester 1'),
        (3, 'MATH101', 'Calculus I', 3, 1, 1, 'Semester 1'),
        (4, 'ENG101', 'English Composition', 2, 1, 1, 'Semester 1')
    ");

    // 6. Teacher Assignments
    // Assign Teacher 1 to CS101 (Sec 1), Teacher 2 to Database (Sec 1), Teacher 3 to Calculus (Sec 2)
    $db->exec("
        INSERT INTO teacher_assignments (teacher_id, course_id, section_id, academic_year_id, semester) VALUES
        ((SELECT id FROM users WHERE username='teacher'), 1, 1, 1, 'Semester 1'),
        ((SELECT id FROM users WHERE username='asmith'), 2, 1, 1, 'Semester 1'),
        ((SELECT id FROM users WHERE username='bwilson'), 3, 2, 1, 'Semester 1')
    ");

    // 7. Enrollments
    // Enroll Section 1 students (Students 1-5) into CS101 and Database
    // Enroll Section 2 students (Students 6-10) into Calculus
    $db->exec("
        INSERT INTO student_enrollments (student_id, course_id, section_id, academic_year_id, semester, status)
        SELECT u.id, 1, 1, 1, 'Semester 1', 'enrolled' FROM users u WHERE section_id=1 AND role='student';
    ");
    $db->exec("
        INSERT INTO student_enrollments (student_id, course_id, section_id, academic_year_id, semester, status)
        SELECT u.id, 2, 1, 1, 'Semester 1', 'enrolled' FROM users u WHERE section_id=1 AND role='student';
    ");
    $db->exec("
        INSERT INTO student_enrollments (student_id, course_id, section_id, academic_year_id, semester, status)
        SELECT u.id, 3, 2, 1, 'Semester 1', 'enrolled' FROM users u WHERE section_id=2 AND role='student';
    ");

    // 8. Evaluation Criteria
    $db->exec("
        INSERT INTO evaluation_criteria (category, title, description, order_number) VALUES
        ('Teaching Quality', 'Clarity of explanation', 'Does the teacher explain clearly?', 1),
        ('Teaching Quality', 'Subject Knowledge', 'Does the teacher know the subject well?', 2),
        ('Communication', 'Accessibility', 'Is the teacher available for questions?', 3),
        ('Fairness', 'Grading Fairness', 'Does the teacher grade fairly?', 4)
    ");

    // 9. Evaluation Period
    $db->exec("
        INSERT INTO evaluation_periods (name, academic_year_id, semester, start_date, end_date, status) VALUES
        ('Fall 2024 Evaluation', 1, 'Semester 1', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active')
    ");
    $period_id = $db->lastInsertId();

    // 10. Sample Evaluations (For Teacher 1 from a few students)
    // Teacher 1 is 'teacher' (id obtained via subquery logic or fetch)
    $stmt = $db->prepare("SELECT id FROM users WHERE username = 'teacher'");
    $stmt->execute();
    $t1_id = $stmt->fetchColumn();

    // Students in Section 1 (ids obtained similarly)
    $stmt = $db->prepare("SELECT id FROM users WHERE section_id = 1 AND role = 'student' LIMIT 3");
    $stmt->execute();
    $some_students = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Criteria IDs
    $stmt = $db->query("SELECT id FROM evaluation_criteria");
    $crit_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

    foreach ($some_students as $sid) {
        // Insert Evaluation
        $stmt = $db->prepare("
            INSERT INTO evaluations (student_id, teacher_id, course_id, section_id, academic_year_id, evaluation_period_id, semester, status, submitted_at, anonymous) 
            VALUES (:sid, :tid, 1, 1, 1, :pid, 'Semester 1', 'submitted', NOW(), 1)
        ");
        $stmt->execute([':sid' => $sid, ':tid' => $t1_id, ':pid' => $period_id]);
        $eval_id = $db->lastInsertId();

        // Insert Answers (Random ratings 3-5)
        foreach ($crit_ids as $cid) {
            $rating = rand(3, 5);
            $stmt = $db->prepare("INSERT INTO evaluation_answers (evaluation_id, criterion_id, rating_value) VALUES (?, ?, ?)");
            $stmt->execute([$eval_id, $cid, $rating]);
        }
    }

    $db->exec("SET FOREIGN_KEY_CHECKS = 1");

    echo json_encode(['success' => true, 'message' => 'Database successfully seeded with demo data!']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
