<?php
class Analytics {
    private $conn;
    public $user_id;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Get weight history for chart (last 30 days)
    public function getWeightHistory($days = 30) {
        $query = "SELECT date, weight_kg FROM progress_tracking 
                  WHERE user_id = ? AND weight_kg IS NOT NULL AND weight_kg > 0
                  ORDER BY date DESC LIMIT ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->bindParam(2, $days, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_reverse($results);
    }

    // Get calorie history (last 7 days)
    public function getCalorieHistory($days = 7) {
        $query = "SELECT date, calories_consumed, calories_burned FROM progress_tracking 
                  WHERE user_id = ? ORDER BY date DESC LIMIT ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->bindParam(2, $days, PDO::PARAM_INT);
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_reverse($results);
    }

    // Get workout summary (last 30 days)
    public function getWorkoutSummary() {
        $query = "SELECT COUNT(*) as total_workouts, 
                         COALESCE(SUM(duration_minutes), 0) as total_minutes,
                         COALESCE(SUM(calories_burned), 0) as total_calories_burned
                  FROM workout_logs 
                  WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get workout types breakdown
    public function getWorkoutTypes() {
        $query = "SELECT workout_type, COUNT(*) as count, SUM(duration_minutes) as total_mins
                  FROM workout_logs 
                  WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                  GROUP BY workout_type ORDER BY count DESC LIMIT 5";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get today's progress
    public function getTodayProgress() {
        $query = "SELECT * FROM progress_tracking WHERE user_id = ? AND date = CURDATE() LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
        if ($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return [
            'calories_consumed' => 0,
            'calories_burned' => 0,
            'weight_kg' => 0,
            'steps' => 0,
            'water_ml' => 0,
            'sleep_hours' => 0
        ];
    }

    // Get active streak (consecutive days with data)
    public function getActiveStreak() {
        $query = "SELECT date FROM progress_tracking 
                  WHERE user_id = ? ORDER BY date DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
        $dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (empty($dates)) return 0;

        $streak = 0;
        $expected = new DateTime();
        
        foreach ($dates as $date) {
            $d = new DateTime($date);
            $diff = $expected->diff($d)->days;
            
            if ($diff <= 1) {
                $streak++;
                $expected = $d;
                $expected->modify('-1 day');
            } else {
                break;
            }
        }
        return $streak;
    }

    // Save daily progress
    public function saveDailyProgress($data) {
        $today = date('Y-m-d');
        
        // Check if today's record exists
        $query = "SELECT id FROM progress_tracking WHERE user_id = ? AND date = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$this->user_id, $today]);

        if ($stmt->rowCount() > 0) {
            // Update
            $query = "UPDATE progress_tracking SET 
                      calories_consumed = COALESCE(?, calories_consumed),
                      calories_burned = COALESCE(?, calories_burned),
                      weight_kg = COALESCE(?, weight_kg),
                      steps = COALESCE(?, steps),
                      water_ml = COALESCE(?, water_ml),
                      sleep_hours = COALESCE(?, sleep_hours)
                      WHERE user_id = ? AND date = ?";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                $data['calories_consumed'] ?? null,
                $data['calories_burned'] ?? null,
                $data['weight_kg'] ?? null,
                $data['steps'] ?? null,
                $data['water_ml'] ?? null,
                $data['sleep_hours'] ?? null,
                $this->user_id,
                $today
            ]);
        } else {
            // Insert
            $query = "INSERT INTO progress_tracking (user_id, date, calories_consumed, calories_burned, weight_kg, steps, water_ml, sleep_hours)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $this->conn->prepare($query);
            return $stmt->execute([
                $this->user_id,
                $today,
                $data['calories_consumed'] ?? 0,
                $data['calories_burned'] ?? 0,
                $data['weight_kg'] ?? 0,
                $data['steps'] ?? 0,
                $data['water_ml'] ?? 0,
                $data['sleep_hours'] ?? 0
            ]);
        }
    }

    // Get meal breakdown for today
    public function getTodayMeals() {
        $query = "SELECT meal_type, food_items, total_calories 
                  FROM diet_logs WHERE user_id = ? AND date = CURDATE()
                  ORDER BY FIELD(meal_type, 'breakfast', 'lunch', 'dinner', 'snack')";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get weekly averages
    public function getWeeklyAverages() {
        $query = "SELECT 
                    ROUND(AVG(calories_consumed)) as avg_calories_in,
                    ROUND(AVG(calories_burned)) as avg_calories_burned,
                    ROUND(AVG(steps)) as avg_steps,
                    ROUND(AVG(water_ml)) as avg_water,
                    ROUND(AVG(sleep_hours), 1) as avg_sleep
                  FROM progress_tracking 
                  WHERE user_id = ? AND date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: [
            'avg_calories_in' => 0,
            'avg_calories_burned' => 0,
            'avg_steps' => 0,
            'avg_water' => 0,
            'avg_sleep' => 0
        ];
    }
}
?>
