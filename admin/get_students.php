<?php

/**
 * AJAX endpoint to fetch students for enrollment management
 * Returns JSON list of students from a section with their enrollment status for a class
 */
require_once '../includes/session_control.php';
require_once '../backend/config.php';

// Check if user is admin
checkRole('admin');

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

$class_id = $_GET['class_id'] ?? null;
$section_id = $_GET['section_id'] ?? null;

if (!$class_id || !$section_id) {
    echo json_encode(['error' => 'Missing parameters', 'students' => []]);
    exit;
}

// Get all students from the section
$query = "
    SELECT 
        u.id, 
        u.user_id, 
        u.full_name, 
        u.email,
        CASE WHEN se.id IS NOT NULL THEN 1 ELSE 0 END as enrolled
    FROM users u
    LEFT JOIN student_enrollments se ON u.id = se.student_id AND se.class_id = :class_id
    WHERE u.role = 'student' 
    AND u.section_id = :section_id 
    AND u.status = 'active'
    ORDER BY u.full_name
";

$stmt = $db->prepare($query);
$stmt->bindParam(':class_id', $class_id);
$stmt->bindParam(':section_id', $section_id);
$stmt->execute();

$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Convert enrolled to boolean for JavaScript
foreach ($students as &$student) {
    $student['enrolled'] = (bool)$student['enrolled'];
}

echo json_encode(['students' => $students]);
