<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, 'Method not allowed');
}

$data = json_decode(file_get_contents("php://input"), true);

$username = trim($data['username'] ?? '');
$fullname = trim($data['full-name'] ?? '');
$password = $data['password'] ?? '';
$confirmPassword = $data['confirm-password'] ?? '';

$fieldErrors = [];

// Validate username
if (empty($username)) {
    $fieldErrors['username'] = 'Username is required';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $fieldErrors['username'] = 'Username can only contain letters, numbers, and underscores';
}

// Validate fullName
if (empty($fullname)) {
    $fieldErrors['fullName'] = 'Full Name is Required';
}

// Validate password
if (empty($password)) {
    $fieldErrors['password'] = 'Password is required';
} elseif (strlen($password) < 6) {
    $fieldErrors['password'] = 'Password must be at least 6 characters long';
}

// Validate confirm password
if (empty($confirmPassword)) {
    $fieldErrors['confirm-password'] = 'Confirm password is required';
} elseif ($password !== $confirmPassword) {
    $fieldErrors['confirm-password'] = 'Passwords do not match';
}

if (!empty($fieldErrors)) {
    sendResponse(400, 'Validation errors', $fieldErrors);
}

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    sendResponse(500, 'Database connection failed');
}

// Create users table if not exists
$query = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    user_role VARCHAR(50) NOT NULL DEFAULT 'Student',
    full_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    profile_pic VARCHAR(1500) DEFAULT 'https://plus.unsplash.com/premium_photo-1677252438411-9a930d7a5168?q=80&w=880&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

try {
    $db->exec($query);
} catch (PDOException $e) {
    sendResponse(500, 'Failed to create table: ' . $e->getMessage());
}

// Check if username or email already exists
$query = "SELECT id FROM users WHERE username = ?";
$stmt = $db->prepare($query);
$stmt->execute([$username]);
if ($stmt->rowCount() > 0) {
    sendResponse(409, 'Username already exists');
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$query = "INSERT INTO users (username, full_name, password_hash) VALUES (?, ?, ?)";
$stmt = $db->prepare($query);
if ($stmt->execute([$username, $fullname, $passwordHash])) {
    sendResponse(201, 'User registered successfully');
} else {
    sendResponse(500, 'Failed to register user');
}
?>