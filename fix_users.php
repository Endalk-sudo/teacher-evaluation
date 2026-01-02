<?php
require_once 'backend/config.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    echo "❌ Database connection failed.";
    exit();
}

// Set all users to active status
$stmt = $db->prepare("UPDATE users SET status = 'active' WHERE status IS NULL OR status = ''");
$stmt->execute();
$affected = $stmt->rowCount();

echo "✅ Updated $affected user(s) to active status.<br><br>";
echo "<a href='auth/login.php'>Go to Login Page</a>";
