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

    // 1. Disable foreign key checks
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");

    // 2. Reset Database Schema (Drop and Recreate Tables)
    $schemaFile = '../backend/database_schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("Schema file not found at: $schemaFile");
    }

    $sql = file_get_contents($schemaFile);
    
    // Remove comments to avoid issues (simple regex)
    $sql = preg_replace('/--.*$/m', '', $sql);
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);

    // Split into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        if (!empty($stmt)) {
            $db->exec($stmt);
        }
    }

    // 2.5 Clear any seed data that might have been in the schema file
    // We need to disable FK checks again because the schema file might have enabled them
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    $tables_to_truncate = [
        'evaluation_answers',
        'evaluations',
        'evaluation_periods',
        'student_enrollments',
        'teacher_assignments',
        'classes',
        'courses',
        'users',
        'sections',
        'academic_years',
        'departments',
        'evaluation_criteria'
    ];

    foreach ($tables_to_truncate as $table) {
        $db->exec("TRUNCATE TABLE $table");
    }

    // 3. Re-enable foreign key checks
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");

    // 4. Seed Departments (Technology Related)
    $depts = [
        ['Software Engineering', 'Focuses on software development, design, and maintenance.'],
        ['Computer Science', 'The study of computation, automation, and information.'],
        ['Information Technology', 'Use of computers to create, process, store, and exchange data.'],
        ['Electrical Engineering', 'Deals with electricity, electronics, and electromagnetism.'],
        ['Information Systems', 'Bridging business and computer science.']
    ];
    $stmt = $db->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
    foreach ($depts as $dept) $stmt->execute($dept);

    // 5. Seed Academic Year
    $db->exec("INSERT INTO academic_years (year_name, start_date, end_date, semester, status) 
               VALUES ('2025/26', '2025-09-01', '2026-06-30', 'Semester 1', 'active')");
    $academic_year_id = $db->lastInsertId();

    // 6. Seed Sections
    $sections_data = [
        ['SE-SecA', 'Software Eng. Year 3 Section A', 1],
        ['SE-SecB', 'Software Eng. Year 3 Section B', 1],
        ['CS-SecA', 'Computer Sci. Year 2 Section A', 2],
        ['IT-SecA', 'Info Tech. Year 4 Section A', 3]
    ];
    $stmt = $db->prepare("INSERT INTO sections (name, description, department_id, academic_year_id, status) VALUES (?, ?, ?, $academic_year_id, 'active')");
    foreach ($sections_data as $sec) $stmt->execute($sec);

    // 7. Seed Courses
    $courses_data = [
        ['SWE301', 'Object-Oriented Programming', 'Advanced OOP concepts with Java', 4, 1],
        ['SWE302', 'Software Requirement Eng.', 'Techniques for eliciting requirements', 3, 1],
        ['CS201', 'Data Structures', 'Fundamental data structures', 4, 2],
        ['CS202', 'Database Systems', 'Relational database design and SQL', 3, 2],
        ['IT401', 'Network Administration', 'Managing and configuring networks', 3, 3]
    ];
    $stmt = $db->prepare("INSERT INTO courses (course_code, name, description, credits, department_id, status) VALUES (?, ?, ?, ?, ?, 'active')");
    foreach ($courses_data as $c) $stmt->execute($c);

    // 8. Seed Users (Ethiopian Names)
    $pass = password_hash('123', PASSWORD_DEFAULT);

    // -- Admin --
    $db->exec("INSERT INTO users (user_id, username, full_name, email, password_hash, role, status) 
               VALUES ('ADM-001', 'admin', 'Abebe Kebede', 'abebe.k@univ.edu.et', '$pass', 'admin', 'active')");

    // -- Teachers --
    $teachers = [
        ['TCH-001', 'teacher', 'Dawit Yohannes', 'dawit.y@univ.edu.et', 'teacher', 1],
        ['TCH-002', 'almaz', 'Almaz Tefera', 'almaz.t@univ.edu.et', 'teacher', 1],
        ['TCH-003', 'meron', 'Meron Hailu', 'meron.h@univ.edu.et', 'teacher', 2],
        ['TCH-004', 'samuel', 'Samuel Bekele', 'samuel.b@univ.edu.et', 'teacher', 2],
        ['TCH-005', 'firehiwot', 'Firehiwot Tesfaye', 'fire.t@univ.edu.et', 'teacher', 3]
    ];
    $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, status) VALUES (?, ?, ?, ?, '$pass', ?, ?, 'active')");
    foreach ($teachers as $t) $stmt->execute([$t[0], $t[1], $t[2], $t[3], $t[4], $t[5]]);

    // -- Students --
    $students = [
        ['STD-001', 'student', 'Bereket Assefa', 'bereket.a@univ.edu.et', 'student', 1, 1], // SE-SecA
        ['STD-002', 'selam', 'Selamawit Tadesse', 'selam.t@univ.edu.et', 'student', 1, 1], // SE-SecA
        ['STD-003', 'henok', 'Henok Girma', 'henok.g@univ.edu.et', 'student', 1, 2], // SE-SecB
        ['STD-004', 'bethlehem', 'Bethlehem Worku', 'beth.w@univ.edu.et', 'student', 2, 3], // CS-SecA
        ['STD-005', 'yohannes', 'Yohannes Ayalew', 'yohan.a@univ.edu.et', 'student', 2, 3], // CS-SecA
        ['STD-006', 'tigist', 'Tigist Mulugeta', 'tigist.m@univ.edu.et', 'student', 3, 4]   // IT-SecA
    ];
    $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, section_id, academic_year_id, status) VALUES (?, ?, ?, ?, '$pass', ?, ?, ?, $academic_year_id, 'active')");
    foreach ($students as $s) $stmt->execute([$s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6]]);

    // 9. Create Classes (Teacher Assignments)
    // Dawit (2) teaches OOP (1) to SE-SecA (1)
    // Almaz (3) teaches ReqEng (2) to SE-SecA (1)
    // Meron (4) teaches DataStruct (3) to CS-SecA (3)
    // Samuel (5) teaches DB (4) to CS-SecA (3)
    // Firehiwot (6) teaches NetAdmin (5) to IT-SecA (4)
    $classes_data = [
        ['OOP - SE-SecA', 2, 1, 1],
        ['ReqEng - SE-SecA', 3, 2, 1],
        ['DataStruct - CS-SecA', 4, 3, 3],
        ['DB Systems - CS-SecA', 5, 4, 3],
        ['NetAdmin - IT-SecA', 6, 5, 4]
    ];
    $stmt = $db->prepare("INSERT INTO classes (name, teacher_id, course_id, section_id, academic_year_id, semester, status) VALUES (?, ?, ?, ?, $academic_year_id, 'Semester 1', 'active')");
    foreach ($classes_data as $c) $stmt->execute($c);
    
    // Also fill teacher_assignments table for backward compatibility/redundancy if used
    $stmt = $db->prepare("INSERT INTO teacher_assignments (teacher_id, class_id) SELECT teacher_id, id FROM classes");
    $stmt->execute();

    // 10. Enroll Students in Classes
    // Bereket (7) & Selam (8) -> SE-SecA classes (1, 2)
    // Bethlehem (10) & Yohannes (11) -> CS-SecA classes (3, 4)
    // Tigist (12) -> IT-SecA class (5)
    $enrollments = [
        [7, 1], [7, 2],
        [8, 1], [8, 2],
        [10, 3], [10, 4],
        [11, 3], [11, 4],
        [12, 5]
    ];
    $stmt = $db->prepare("INSERT INTO student_enrollments (student_id, class_id, status) VALUES (?, ?, 'enrolled')");
    foreach ($enrollments as $e) $stmt->execute($e);

    // 11. Create Evaluation Periods
    // Period 1: Past (Closed) - "Mid-Semester Evaluation"
    $db->exec("INSERT INTO evaluation_periods (name, academic_year_id, semester, start_date, end_date, status) 
               VALUES ('Mid-Semester Evaluation (Closed)', $academic_year_id, 'Semester 1', '2025-10-01', '2025-10-15', 'closed')");
    $closed_period_id = $db->lastInsertId();

    // Period 2: Current (Open) - "Final Semester Evaluation"
    $db->exec("INSERT INTO evaluation_periods (name, academic_year_id, semester, start_date, end_date, status) 
               VALUES ('Final Semester Evaluation (Open)', $academic_year_id, 'Semester 1', '2026-01-01', '2026-01-30', 'open')");
    $open_period_id = $db->lastInsertId();

    // 12. Seed Criteria
    $criteria = [
        ['Subject Knowledge', 'Demonstrates thorough command of the subject matter and answers questions accurately.', 1],
        ['Clarity of Explanation', 'Explains complex concepts clearly and understandably.', 2],
        ['Organization of Course Material', 'Presents lectures and materials in a logical, structured sequence.', 3],
        ['Teaching Methodology', 'Uses effective teaching aids and examples to illustrate points.', 4],
        ['Encouragement of Participation', 'Invites questions and encourages class discussion and student involvement.', 5],
        ['Availability & Approachability', 'Is available to help students outside class and is approachable.', 6],
        ['Fairness & Impartiality', 'Treats all students equally and grades fairly without bias.', 7],
        ['Punctuality & Time Management', 'Starts and ends classes on time and covers the scheduled material.', 8],
        ['Respect for Students', 'Shows respect for student opinions and maintains a positive classroom environment.', 9],
        ['Relevance of Content', 'Ensures the course content is relevant, up-to-date, and practical.', 10]
    ];
    $stmt = $db->prepare("INSERT INTO evaluation_criteria (title, description, order_number) VALUES (?, ?, ?)");
    foreach ($criteria as $cr) $stmt->execute($cr);
    
    // 13. Seed Dummy Evaluations (For the CLOSED period)
    // Simulating Bereket evaluating Dawit (Class 1)
    $db->exec("INSERT INTO evaluations (student_id, class_id, teacher_id, course_id, section_id, academic_year_id, semester, evaluation_period_id, additional_comments, is_submitted, submitted_at)
               VALUES (7, 1, 2, 1, 1, $academic_year_id, 'Semester 1', $closed_period_id, 'Excellent explanations!', 1, NOW())");
    $eval_id = $db->lastInsertId();
    
    // Add answers for this evaluation
    $stmt = $db->prepare("INSERT INTO evaluation_answers (evaluation_id, criterion_id, rating_value) VALUES (?, ?, ?)");
    for ($i = 1; $i <= 10; $i++) {
        $rating = rand(4, 5); // Give good ratings
        $stmt->execute([$eval_id, $i, $rating]);
    }

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Demo data initialized successfully! Login with: admin/123, teacher/123, student/123']);
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}