<?php
header('Content-Type: application/json');
require_once '../backend/config.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

try {
    $db->beginTransaction();

    // 1. Disable foreign key checks to allow truncating
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");

    // 2. Truncate all tables
    $tables = [
        'evaluation_answers',
        'evaluations',
        'evaluation_periods',
        'student_enrollments',
        'teacher_assignments',
        'courses',
        'users',
        'sections',
        'academic_years',
        'departments'
    ];

    foreach ($tables as $table) {
        $db->exec("TRUNCATE TABLE $table");
    }

    // 3. Re-enable foreign key checks
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");

    // 4. Seed Departments
    $depts = [
        ['Software Engineering', 'Dept. of Software Eng.'],
        ['Computer Science', 'Dept. of Computer Science'],
        ['Information Technology', 'Dept. of IT'],
        ['Electrical and Computer Engineering', 'Dept. of ECE'],
        ['Information Systems', 'Dept. of IS']
    ];
    $stmt = $db->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
    foreach ($depts as $dept) $stmt->execute($dept);

    // 5. Seed Academic Year
    $db->exec("INSERT INTO academic_years (year_name, start_date, end_date, status, current_semester) 
               VALUES ('2024/25', '2024-09-01', '2025-06-30', 'active', 'Semester 1')");
    $academic_year_id = $db->lastInsertId();

    // 6. Seed Sections (Per Department)
    $sections_data = [
        [1, 'SWE-Y3-S1', 3],
        [1, 'SWE-Y3-S2', 3],
        [2, 'CS-Y2-S1', 2],
        [2, 'CS-Y2-S2', 2],
        [3, 'IT-Y4-S1', 4]
    ];
    $stmt = $db->prepare("INSERT INTO sections (department_id, name, year_level, academic_year_id) VALUES (?, ?, ?, $academic_year_id)");
    foreach ($sections_data as $sec) $stmt->execute($sec);

    // 7. Seed Courses
    $courses_data = [
        ['SWE-301', 'Object-Oriented Programming', 4, 1, 'Semester 1'],
        ['SWE-302', 'Software Requirement Eng.', 3, 1, 'Semester 1'],
        ['CS-201', 'Data Structures & Algorithms', 4, 2, 'Semester 1'],
        ['CS-202', 'Computer Architecture', 3, 2, 'Semester 1'],
        ['IT-401', 'Network Administration', 3, 3, 'Semester 1']
    ];
    $stmt = $db->prepare("INSERT INTO courses (course_code, name, credits, department_id, academic_year_id, semester) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($courses_data as $c) $stmt->execute([$c[0], $c[1], $c[2], $c[3], $academic_year_id, $c[4]]);

    // 8. Seed Users (Ethiopian Names)
    $pass = password_hash('123', PASSWORD_DEFAULT);

    // Admins
    $db->exec("INSERT INTO users (user_id, username, full_name, email, password_hash, role, status) 
               VALUES ('ADM-001', 'admin', 'Abebe Kebede', 'admin@tech.edu.et', '$pass', 'admin', 'active')");

    // Teachers
    $teachers = [
        ['TCH-001', 'teacher', 'Dawit Yohannes', 'dawit.y@tech.edu.et', 'teacher', 1],
        ['TCH-002', 'almaz', 'Almaz Tefera', 'almaz.t@tech.edu.et', 'teacher', 1],
        ['TCH-003', 'meron', 'Meron Hailu', 'meron.h@tech.edu.et', 'teacher', 2],
        ['TCH-004', 'samuel', 'Samuel Bekele', 'samuel.b@tech.edu.et', 'teacher', 2],
        ['TCH-005', 'firehiwot', 'Firehiwot Tesfaye', 'fire.t@tech.edu.et', 'teacher', 3]
    ];
    $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, status) VALUES (?, ?, ?, ?, '$pass', ?, ?, 'active')");
    foreach ($teachers as $t) $stmt->execute([$t[0], $t[1], $t[2], $t[3], $t[4], $t[5]]);

    // Students
    $students = [
        ['STD-001', 'student', 'Bereket Assefa', 'bereket.a@tech.edu.et', 'student', 1, 1], // SWE-Y3-S1
        ['STD-002', 'selam', 'Selamawit Tadesse', 'selam.t@tech.edu.et', 'student', 1, 1],
        ['STD-003', 'henok', 'Henok Girma', 'henok.g@tech.edu.et', 'student', 1, 2],
        ['STD-004', 'bethlehem', 'Bethlehem Worku', 'beth.w@tech.edu.et', 'student', 2, 3], // CS-Y2-S1
        ['STD-005', 'yohannes', 'Yohannes Ayalew', 'yohan.a@tech.edu.et', 'student', 2, 3],
        ['STD-006', 'tigist', 'Tigist Mulugeta', 'tigist.m@tech.edu.et', 'student', 3, 5]   // IT-Y4-S1
    ];
    $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, section_id, status) VALUES (?, ?, ?, ?, '$pass', ?, ?, ?, 'active')");
    foreach ($students as $s) $stmt->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6]]);

    // 9. Teacher Assignments
    // Dawit (ID 2) teaches OOP (Course 1) to Sec 1 & 2
    // Almaz (ID 3) teaches Req Eng (Course 2) to Sec 1 & 2
    $assignments = [
        [2, 1, 1],
        [2, 1, 2], // Dawit: OOP to Sec 1 & 2
        [3, 2, 1],
        [3, 2, 2], // Almaz: Req Eng to Sec 1 & 2
        [4, 3, 3],
        [4, 3, 4], // Meron: DSA to Sec 3 & 4
        [6, 5, 5]             // Firehiwot: Net Admin to Sec 5
    ];
    $stmt = $db->prepare("INSERT INTO teacher_assignments (teacher_id, course_id, section_id, academic_year_id, semester) VALUES (?, ?, ?, $academic_year_id, 'Semester 1')");
    foreach ($assignments as $a) $stmt->execute([$a[0], $a[1], $a[2]]);

    // 10. Student Enrollments
    // Sec 1: 1, 2 | Sec 2: 3 | Sec 3: 4, 5 | Sec 5: 6
    $enrollments = [
        [7, 1, 1],
        [7, 2, 1], // Bereket: OOP & Req Eng
        [8, 1, 1],
        [8, 2, 1], // Selamawit: OOP & Req Eng
        [9, 1, 2],
        [9, 2, 2], // Henok
        [10, 3, 3],           // Bethlehem: DSA
        [11, 3, 3],           // Yohannes: DSA
        [12, 5, 5]            // Tigist: Net Admin
    ];
    $stmt = $db->prepare("INSERT INTO student_enrollments (student_id, course_id, section_id, academic_year_id, semester) VALUES (?, ?, ?, $academic_year_id, 'Semester 1')");
    foreach ($enrollments as $e) $stmt->execute([$e[0], $e[1], $e[2]]);

    // 11. Evaluation Period
    $db->exec("INSERT INTO evaluation_periods (name, academic_year_id, semester, start_date, end_date, status) 
               VALUES ('First Semester Final Evaluation', $academic_year_id, 'Semester 1', '2025-01-01', '2025-02-15', 'active')");

    // 12. Assessment Criteria (Just in case they were lost)
    $criteria = [
        ['Teaching Quality', 'Clarity of explanations', 'How well does the teacher explain complex topics?'],
        ['Teaching Quality', 'In-class interaction', 'How well does the teacher engage with students?'],
        ['Course Content', 'Relevance of materials', 'Are the course materials and assignments relevant?'],
        ['Professionalism', 'Punctuality', 'Does the teacher arrive on time?'],
        ['Professionalism', 'Fairness in grading', 'Are the assessments and grading conducted fairly?']
    ];
    $stmt = $db->prepare("INSERT INTO evaluation_criteria (category, title, description) VALUES (?, ?, ?)");
    foreach ($criteria as $cr) $stmt->execute($cr);

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'University database reset and seeded with Ethiopian demo data! You can now test with: admin, teacher, student (password: 123)']);
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Critical Error: ' . $e->getMessage()]);
}
