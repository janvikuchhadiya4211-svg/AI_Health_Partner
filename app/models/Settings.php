<?php
class Settings {
    private $conn;
    private $table_name = "user_settings";

    public $user_id;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getByUserId() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE user_id = ? LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }

        // Create default settings if none exist
        $this->createDefaults();
        // Re-fetch after creating
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }

    private function createDefaults() {
        $query = "INSERT IGNORE INTO " . $this->table_name . " (user_id) VALUES (?)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
    }

    public function update($data) {
        $allowed_fields = [
            'daily_calorie_goal', 'daily_water_goal_ml', 'daily_steps_goal',
            'daily_sleep_goal', 'notification_diet', 'notification_workout',
            'notification_water', 'notification_weekly_report',
            'theme_preference', 'language', 'units'
        ];

        $set_parts = [];
        $params = [];

        foreach ($data as $key => $value) {
            if (in_array($key, $allowed_fields)) {
                $set_parts[] = "$key = ?";
                $params[] = $value;
            }
        }

        if (empty($set_parts)) {
            return false;
        }

        $params[] = $this->user_id;

        // Ensure row exists first
        $this->createDefaults();

        $query = "UPDATE " . $this->table_name . " SET " . implode(', ', $set_parts) . " WHERE user_id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute($params);
    }
}
?>
