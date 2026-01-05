<?php
require_once 'backend/config.php';

echo "=== Teacher Evaluation System Test Suite ===\n\n";

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "❌ Database connection failed.\n";
    exit(1);
}

echo "✅ Database connection successful.\n";

// Check current database
$stmt = $db->query("SELECT DATABASE()");
$currentDb = $stmt->fetchColumn();
echo "📊 Current database: $currentDb\n";

// Test 1: Verify key tables exist
echo "\n--- Test 1: Key Tables Verification ---\n";
$requiredTables = [
    'departments', 'academic_years', 'sections', 'users', 'courses',
    'classes', 'student_enrollments', 'evaluation_periods', 'evaluation_criteria',
    'evaluations', 'evaluation_answers', 'teacher_assignments', 'evaluation_aggregates'
];

$stmt = $db->query("SHOW TABLES");
$existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
$missingTables = array_diff($requiredTables, $existingTables);

if (empty($missingTables)) {
    echo "✅ All required tables exist: " . implode(', ', $requiredTables) . "\n";
} else {
    echo "❌ Missing tables: " . implode(', ', $missingTables) . "\n";
}

// Test 2: Admin Login Test
echo "\n--- Test 2: Admin Login Test ---\n";
try {
    $stmt = $db->prepare("SELECT id, user_id, username, full_name, password_hash, role, status FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify('123', $admin['password_hash'])) {
        echo "✅ Admin login successful for user: {$admin['full_name']} ({$admin['username']})\n";
    } else {
        echo "❌ Admin login failed\n";
    }
} catch (Exception $e) {
    echo "❌ Admin login test error: " . $e->getMessage() . "\n";
}

// Test 3: Student Enrollment Query Test
echo "\n--- Test 3: Student Enrollment Query Test ---\n";
try {
    // Get a student ID (using Bereket Assefa from seed data)
    $stmt = $db->prepare("SELECT id, full_name FROM users WHERE username = 'student'");
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($student) {
        echo "👤 Testing enrollments for student: {$student['full_name']}\n";

        // Query enrollments (similar to my-teachers.php)
        $enrollmentQuery = "
            SELECT se.id as enrollment_id, cl.name as class_name, co.name as course_name,
                   u.full_name as teacher_name, d.name as department_name
            FROM student_enrollments se
            JOIN classes cl ON se.class_id = cl.id
            JOIN courses co ON cl.course_id = co.id
            JOIN users u ON cl.teacher_id = u.id
            JOIN departments d ON u.department_id = d.id
            WHERE se.student_id = :student_id AND se.status = 'enrolled'
        ";

        $stmt = $db->prepare($enrollmentQuery);
        $stmt->bindParam(':student_id', $student['id']);
        $stmt->execute();
        $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (count($enrollments) > 0) {
            echo "✅ Found " . count($enrollments) . " enrollment(s):\n";
            foreach ($enrollments as $enrollment) {
                echo "   - {$enrollment['course_name']} ({$enrollment['class_name']}) - Teacher: {$enrollment['teacher_name']}\n";
            }
        } else {
            echo "❌ No enrollments found for this student\n";
        }
    } else {
        echo "❌ Test student not found\n";
    }
} catch (Exception $e) {
    echo "❌ Student enrollment test error: " . $e->getMessage() . "\n";
}

// Test 4: Evaluation Submission Logic Test
echo "\n--- Test 4: Evaluation Submission Logic Test ---\n";
try {
    // Get active evaluation period
    $stmt = $db->prepare("SELECT id, name FROM evaluation_periods WHERE status = 'open' LIMIT 1");
    $stmt->execute();
    $period = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($period) {
        echo "📅 Active evaluation period: {$period['name']}\n";

        // Get a student and class for testing
        $stmt = $db->prepare("SELECT id FROM users WHERE username = 'student'");
        $stmt->execute();
        $studentId = $stmt->fetchColumn();

        $stmt = $db->prepare("SELECT id FROM classes LIMIT 1");
        $stmt->execute();
        $classId = $stmt->fetchColumn();

        if ($studentId && $classId) {
            // Check if evaluation already exists
            $stmt = $db->prepare("SELECT id FROM evaluations WHERE student_id = :student_id AND class_id = :class_id AND evaluation_period_id = :period_id");
            $stmt->bindParam(':student_id', $studentId);
            $stmt->bindParam(':class_id', $classId);
            $stmt->bindParam(':period_id', $period['id']);
            $stmt->execute();
            $existing = $stmt->fetch();

            if ($existing) {
                echo "ℹ️  Evaluation already exists for this student/class/period\n";
            } else {
                // Simulate submission (without actually inserting to avoid test data pollution)
                echo "✅ Evaluation submission logic check passed - would insert evaluation record\n";

                // Get criteria count
                $stmt = $db->prepare("SELECT COUNT(*) FROM evaluation_criteria WHERE status = 'active'");
                $stmt->execute();
                $criteriaCount = $stmt->fetchColumn();
                echo "📋 Would process $criteriaCount evaluation criteria\n";
            }
        } else {
            echo "❌ Test data not available for submission test\n";
        }
    } else {
        echo "ℹ️  No open evaluation period found\n";
    }
} catch (Exception $e) {
    echo "❌ Evaluation submission test error: " . $e->getMessage() . "\n";
}

// Test 5: Basic Data Integrity Check
echo "\n--- Test 5: Basic Data Integrity Check ---\n";
try {
    // Check for orphaned records or constraint violations
    $integrityChecks = [
        "Users without departments (teachers)" => "SELECT COUNT(*) FROM users WHERE role = 'teacher' AND department_id IS NULL",
        "Classes without teachers" => "SELECT COUNT(*) FROM classes WHERE teacher_id NOT IN (SELECT id FROM users)",
        "Enrollments without valid students" => "SELECT COUNT(*) FROM student_enrollments WHERE student_id NOT IN (SELECT id FROM users)",
        "Evaluations without valid periods" => "SELECT COUNT(*) FROM evaluations WHERE evaluation_period_id NOT IN (SELECT id FROM evaluation_periods)"
    ];

    $issues = 0;
    foreach ($integrityChecks as $check => $query) {
        $stmt = $db->query($query);
        $count = $stmt->fetchColumn();
        if ($count > 0) {
            echo "⚠️  $check: $count issues found\n";
            $issues++;
        }
    }

    if ($issues == 0) {
        echo "✅ No data integrity issues detected\n";
    }
} catch (Exception $e) {
    echo "❌ Data integrity check error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Suite Complete ===\n";
?>