<?php
require_once '../app/config/database.php';

$database = new Database();
$db = $database->getConnection();

if (!$db) {
    die("Database connection failed.\n");
}

$queries = [
    // user_settings table
    "CREATE TABLE IF NOT EXISTS user_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL UNIQUE,
        daily_calorie_goal INT DEFAULT 2000,
        daily_water_goal_ml INT DEFAULT 2500,
        daily_steps_goal INT DEFAULT 10000,
        daily_sleep_goal DECIMAL(3,1) DEFAULT 8.0,
        notification_diet TINYINT(1) DEFAULT 1,
        notification_workout TINYINT(1) DEFAULT 1,
        notification_water TINYINT(1) DEFAULT 1,
        notification_weekly_report TINYINT(1) DEFAULT 1,
        theme_preference ENUM('light', 'dark', 'system') DEFAULT 'light',
        language VARCHAR(10) DEFAULT 'en',
        units ENUM('metric', 'imperial') DEFAULT 'metric',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
];

// Check if progress_tracking needs new columns
try {
    $stmt = $db->query("SHOW COLUMNS FROM progress_tracking LIKE 'steps'");
    if ($stmt->rowCount() === 0) {
        $queries[] = "ALTER TABLE progress_tracking ADD COLUMN steps INT DEFAULT 0";
    }
} catch (Exception $e) {}

try {
    $stmt = $db->query("SHOW COLUMNS FROM progress_tracking LIKE 'water_ml'");
    if ($stmt->rowCount() === 0) {
        $queries[] = "ALTER TABLE progress_tracking ADD COLUMN water_ml INT DEFAULT 0";
    }
} catch (Exception $e) {}

try {
    $stmt = $db->query("SHOW COLUMNS FROM progress_tracking LIKE 'sleep_hours'");
    if ($stmt->rowCount() === 0) {
        $queries[] = "ALTER TABLE progress_tracking ADD COLUMN sleep_hours DECIMAL(3,1) DEFAULT 0";
    }
} catch (Exception $e) {}

$success = true;
foreach ($queries as $query) {
    try {
        $db->exec($query);
        echo "OK: " . substr($query, 0, 60) . "...\n";
    } catch (PDOException $e) {
        echo "ERROR: " . $e->getMessage() . "\n";
        $success = false;
    }
}

if ($success) {
    echo "\n=== Migration completed successfully! ===\n";
} else {
    echo "\n=== Migration completed with errors. ===\n";
}
?>
