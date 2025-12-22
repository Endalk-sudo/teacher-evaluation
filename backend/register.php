<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, 'Method not allowed');
}

$data = json_decode(file_get_contents("php://input"), true);

$username = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$password = $data['password'] ?? '';
$confirmPassword = $data['confirm-password'] ?? '';

$fieldErrors = [];

// Validate username
if (empty($username)) {
    $fieldErrors['username'] = 'Username is required';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $fieldErrors['username'] = 'Username can only contain letters, numbers, and underscores';
}

// Validate email
if (empty($email)) {
    $fieldErrors['email'] = 'Email is required';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $fieldErrors['email'] = 'Invalid email format';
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
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

try {
    $db->exec($query);
} catch (PDOException $e) {
    sendResponse(500, 'Failed to create table: ' . $e->getMessage());
}

// Check if username or email already exists
$query = "SELECT id FROM users WHERE username = ? OR email = ?";
$stmt = $db->prepare($query);
$stmt->execute([$username, $email]);
if ($stmt->rowCount() > 0) {
    sendResponse(409, 'Username or email already exists');
}

// Hash password
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$query = "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)";
$stmt = $db->prepare($query);
if ($stmt->execute([$username, $email, $passwordHash])) {
    sendResponse(201, 'User registered successfully');
} else {
    sendResponse(500, 'Failed to register user');
}
?>