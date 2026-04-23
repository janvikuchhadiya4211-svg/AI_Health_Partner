<?php
class Metrics {
    private $conn;
    private $table_name = "health_metrics";

    public $id;
    public $user_id;
    public $age;
    public $gender;
    public $weight_kg;
    public $height_cm;
    public $activity_level;
    public $goal;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET user_id=:user_id, age=:age, gender=:gender, weight_kg=:weight_kg, 
                      height_cm=:height_cm, activity_level=:activity_level, goal=:goal";
        
        $stmt = $this->conn->prepare($query);

        // sanitize
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->age = htmlspecialchars(strip_tags($this->age));
        $this->gender = htmlspecialchars(strip_tags($this->gender));
        $this->weight_kg = htmlspecialchars(strip_tags($this->weight_kg));
        $this->height_cm = htmlspecialchars(strip_tags($this->height_cm));
        $this->activity_level = htmlspecialchars(strip_tags($this->activity_level));
        $this->goal = htmlspecialchars(strip_tags($this->goal));

        // bind
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':age', $this->age);
        $stmt->bindParam(':gender', $this->gender);
        $stmt->bindParam(':weight_kg', $this->weight_kg);
        $stmt->bindParam(':height_cm', $this->height_cm);
        $stmt->bindParam(':activity_level', $this->activity_level);
        $stmt->bindParam(':goal', $this->goal);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    public function getLatestMetricsByUserId() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE user_id = ? ORDER BY recorded_at DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->user_id);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        return null;
    }
}
?>
