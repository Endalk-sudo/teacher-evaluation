<?php
require_once 'backend/config.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    // Check if column exists first
    $check = $db->query("SHOW COLUMNS FROM academic_years LIKE 'current_semester'");
    if ($check->rowCount() == 0) {
        $sql = "ALTER TABLE academic_years ADD COLUMN current_semester ENUM('Semester 1', 'Semester 2', 'Semester 3') DEFAULT 'Semester 1'";
        $db->exec($sql);
        echo "Column 'current_semester' added successfully.";
    } else {
        echo "Column 'current_semester' already exists.";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
