<?php
require_once '../backend/config.php';
$database = new Database();
$db = $database->getConnection();

if ($db) {
    $stmt = $db->query("SELECT username, role, full_name FROM users ORDER BY role, username");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Verification Successful! Found " . count($users) . " users in the database:\n";
    echo "---------------------------------------------------\n";
    foreach ($users as $u) {
        printf("%-10s | %-15s | %s\n", strtoupper($u['role']), $u['username'], $u['full_name']);
    }
    echo "---------------------------------------------------\n";
} else {
    echo "Error: Could not connect to database.\n";
}

