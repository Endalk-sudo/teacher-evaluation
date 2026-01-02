<?php
require_once '../backend/config.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

// Demo users data
$demo_users = [
    [
        'user_id' => 'ADM001',
        'username' => 'admin',
        'full_name' => 'Admin User',
        'email' => 'admin@tesystem.edu',
        'password' => 'admin123',
        'role' => 'admin',
        'department_id' => 1,
        'section_id' => null
    ],
    [
        'user_id' => 'TCH001',
        'username' => 'teacher',
        'full_name' => 'Abebe Kebede',
        'email' => 'teacher@tesystem.edu',
        'password' => 'teacher123',
        'role' => 'teacher',
        'department_id' => 1,
        'section_id' => null
    ],
    [
        'user_id' => 'STU001',
        'username' => 'student',
        'full_name' => 'Marta Gebremariam',
        'email' => 'student@tesystem.edu',
        'password' => 'student123',
        'role' => 'student',
        'department_id' => 1,
        'section_id' => 1
    ]
];

$inserted = 0;
$updated = 0;

foreach ($demo_users as $user) {
    $password_hash = password_hash($user['password'], PASSWORD_DEFAULT);

    // Check if user already exists by username
    $stmt = $db->prepare("SELECT id FROM users WHERE username = :username");
    $stmt->execute([':username' => $user['username']]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    try {
        if ($existing) {
            // Update password for existing user
            $stmt = $db->prepare("UPDATE users SET password_hash = :password_hash, status = 'active' WHERE id = :id");
            $stmt->execute([':password_hash' => $password_hash, ':id' => $existing['id']]);
            $updated++;
        } else {
            // Insert new user
            $stmt = $db->prepare("INSERT INTO users (user_id, username, full_name, email, password_hash, role, department_id, section_id, status) VALUES (:user_id, :username, :full_name, :email, :password_hash, :role, :department_id, :section_id, 'active')");
            $stmt->execute([
                ':user_id' => $user['user_id'],
                ':username' => $user['username'],
                ':full_name' => $user['full_name'],
                ':email' => $user['email'],
                ':password_hash' => $password_hash,
                ':role' => $user['role'],
                ':department_id' => $user['department_id'],
                ':section_id' => $user['section_id']
            ]);
            $inserted++;
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        exit();
    }
}

echo json_encode([
    'success' => true,
    'message' => "Demo data ready! Inserted: $inserted, Passwords reset: $updated",
    'credentials' => [
        ['role' => 'Admin', 'username' => 'admin', 'password' => 'admin123'],
        ['role' => 'Teacher', 'username' => 'teacher', 'password' => 'teacher123'],
        ['role' => 'Student', 'username' => 'student', 'password' => 'student123']
    ]
]);
