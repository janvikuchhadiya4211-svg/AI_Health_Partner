<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../app/config/database.php';
require_once '../app/api/PythonAPI.php';
require_once '../app/models/Settings.php';
require_once '../app/models/Analytics.php';
require_once '../app/models/Metrics.php';

$database = new Database();
$db = $database->getConnection();
$ai_api = new PythonAPI();

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = explode('/', $uri);
$endpoint = isset($uri[count($uri)-1]) ? $uri[count($uri)-1] : '';

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $_SESSION['user_id'] ?? null;

switch($endpoint) {
    case 'analyze-health':
        if ($data) {
            $response = $ai_api->callEndpoint('/analyze-health', $data);
            echo json_encode($response);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Invalid data.']);
        }
        break;

    case 'generate-diet-plan':
        if ($data) {
            $response = $ai_api->callEndpoint('/generate-diet-plan', $data);
            echo json_encode($response);
        }
        break;

    case 'generate-workout':
        if ($data) {
            $response = $ai_api->callEndpoint('/generate-workout', $data);
            echo json_encode($response);
        }
        break;

    case 'ai-chat':
        if ($data) {
            $response = $ai_api->callEndpoint('/ai-chat', $data);
            echo json_encode($response);
        }
        break;

    // ============================================
    // Settings Endpoints
    // ============================================
    case 'get-settings':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        $settings = new Settings($db);
        $settings->user_id = $user_id;
        $result = $settings->getByUserId();
        echo json_encode(['status' => 'success', 'settings' => $result]);
        break;

    case 'save-settings':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        if ($data) {
            $settings = new Settings($db);
            $settings->user_id = $user_id;
            if ($settings->update($data)) {
                echo json_encode(['status' => 'success', 'message' => 'Settings saved successfully.']);
            } else {
                http_response_code(500);
                echo json_encode(['status' => 'error', 'message' => 'Failed to save settings.']);
            }
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'No data provided.']);
        }
        break;

    // ============================================
    // Profile Update
    // ============================================
    case 'update-profile':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        if ($data) {
            $name = htmlspecialchars(strip_tags($data['name'] ?? ''));
            $email = htmlspecialchars(strip_tags($data['email'] ?? ''));
            
            if (empty($name) || empty($email)) {
                http_response_code(400);
                echo json_encode(['message' => 'Name and email are required.']);
                break;
            }
            
            // Check if email belongs to another user
            $check = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check->execute([$email, $user_id]);
            if ($check->rowCount() > 0) {
                http_response_code(400);
                echo json_encode(['message' => 'Email already in use by another account.']);
                break;
            }
            
            $stmt = $db->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            if ($stmt->execute([$name, $email, $user_id])) {
                $_SESSION['user_name'] = $name;
                echo json_encode(['status' => 'success', 'message' => 'Profile updated.']);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Failed to update profile.']);
            }
        }
        break;

    case 'change-password':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        if ($data) {
            $current = $data['current_password'] ?? '';
            $new_pass = $data['new_password'] ?? '';
            
            if (strlen($new_pass) < 6) {
                http_response_code(400);
                echo json_encode(['message' => 'New password must be at least 6 characters.']);
                break;
            }
            
            // Verify current password
            $stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user || !password_verify($current, $user['password_hash'])) {
                http_response_code(400);
                echo json_encode(['message' => 'Current password is incorrect.']);
                break;
            }
            
            $hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            if ($stmt->execute([$hash, $user_id])) {
                echo json_encode(['status' => 'success', 'message' => 'Password changed successfully.']);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Failed to change password.']);
            }
        }
        break;

    // ============================================
    // Analytics / Progress Endpoints
    // ============================================
    case 'get-analytics':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        $analytics = new Analytics($db);
        $analytics->user_id = $user_id;
        
        echo json_encode([
            'status' => 'success',
            'weight_history' => $analytics->getWeightHistory(),
            'calorie_history' => $analytics->getCalorieHistory(),
            'workout_summary' => $analytics->getWorkoutSummary(),
            'workout_types' => $analytics->getWorkoutTypes(),
            'today' => $analytics->getTodayProgress(),
            'streak' => $analytics->getActiveStreak(),
            'weekly_avg' => $analytics->getWeeklyAverages()
        ]);
        break;

    case 'save-daily-progress':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        if ($data) {
            $analytics = new Analytics($db);
            $analytics->user_id = $user_id;
            if ($analytics->saveDailyProgress($data)) {
                echo json_encode(['status' => 'success', 'message' => 'Progress saved.']);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Failed to save progress.']);
            }
        }
        break;

    case 'save-metrics':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        if ($data) {
            $metrics = new Metrics($db);
            $metrics->user_id = $user_id;
            $metrics->age = $data['age'] ?? null;
            $metrics->gender = $data['gender'] ?? null;
            $metrics->weight_kg = $data['weight_kg'] ?? null;
            $metrics->height_cm = $data['height_cm'] ?? null;
            $metrics->activity_level = $data['activity_level'] ?? null;
            $metrics->goal = $data['goal'] ?? null;
            
            if ($metrics->create()) {
                echo json_encode(['status' => 'success', 'message' => 'Health metrics saved.']);
            } else {
                http_response_code(500);
                echo json_encode(['message' => 'Failed to save metrics.']);
            }
        }
        break;

    case 'get-profile':
        if (!$user_id) {
            http_response_code(401);
            echo json_encode(['message' => 'Not authenticated.']);
            break;
        }
        $stmt = $db->prepare("SELECT id, name, email, created_at FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $metrics = new Metrics($db);
        $metrics->user_id = $user_id;
        $latest_metrics = $metrics->getLatestMetricsByUserId();
        
        echo json_encode([
            'status' => 'success',
            'user' => $user,
            'metrics' => $latest_metrics
        ]);
        break;

    default:
        http_response_code(404);
        echo json_encode(['message' => 'Endpoint not found.']);
        break;
}
?>
