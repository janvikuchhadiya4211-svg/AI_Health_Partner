<?php
session_start();

// Strict Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once '../app/config/database.php';
require_once '../app/models/Metrics.php';
require_once '../app/models/Settings.php';
require_once '../app/models/Analytics.php';

$database = new Database();
$db = $database->getConnection();

// Load user metrics
$metrics = new Metrics($db);
$metrics->user_id = $_SESSION['user_id'];
$latest_metrics = $metrics->getLatestMetricsByUserId();

// Load user settings
$settings_model = new Settings($db);
$settings_model->user_id = $_SESSION['user_id'];
$user_settings = $settings_model->getByUserId();

// Load analytics
$analytics = new Analytics($db);
$analytics->user_id = $_SESSION['user_id'];
$today_progress = $analytics->getTodayProgress();
$streak = $analytics->getActiveStreak();
$weekly_avg = $analytics->getWeeklyAverages();

// Load user profile
$stmt = $db->prepare("SELECT name, email, created_at FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_profile = $stmt->fetch(PDO::FETCH_ASSOC);

// Process Real Metrics
$weight = $latest_metrics ? $latest_metrics['weight_kg'] : '0';
$bmi = '--';
if ($latest_metrics && isset($latest_metrics['height_cm']) && $latest_metrics['height_cm'] > 0) {
    $height_m = $latest_metrics['height_cm'] / 100;
    $bmi = round($latest_metrics['weight_kg'] / ($height_m * $height_m), 1);
}
$goal = $latest_metrics ? ucfirst($latest_metrics['goal']) : 'Not Set';
$target_cal = $user_settings ? $user_settings['daily_calorie_goal'] : 2000;

// Dashboard real stats
$calories_burned = $today_progress['calories_burned'] ?? 0;
$calories_consumed = $today_progress['calories_consumed'] ?? 0;
$steps_today = $today_progress['steps'] ?? 0;
$water_today = $today_progress['water_ml'] ?? 0;

// Theme setting
$theme_pref = $user_settings ? $user_settings['theme_preference'] : 'light';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Health Partner Pro - Dashboard</title>
    <meta name="description" content="AI-powered health dashboard with personalized diet plans, workout routines, and comprehensive health analytics.">
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css?v=3.0">
</head>
<body class="<?php echo $theme_pref === 'dark' ? 'dark-mode' : 'light-mode'; ?>">
    
    <div class="container-fluid">
        <!-- Sidebar Navigation -->
        <aside class="sidebar">
            <div class="brand">
                <div class="brand-icon">
                    <i class="fa-solid fa-heart-pulse"></i>
                </div>
                <h2>Health<span>Pro</span></h2>
            </div>

            <ul class="nav-menu" id="sidebar-nav">
                <li class="nav-item active tab-link" data-tab="tab-dashboard">
                    <a href="javascript:void(0)"><i class="fa-solid fa-house"></i> Dashboard</a>
                </li>
                <li class="nav-item tab-link" data-tab="tab-diet">
                    <a href="javascript:void(0)"><i class="fa-solid fa-carrot"></i> AI Diet Plan</a>
                </li>
                <li class="nav-item tab-link" data-tab="tab-workout">
                    <a href="javascript:void(0)"><i class="fa-solid fa-dumbbell"></i> AI Workout</a>
                </li>
                <li class="nav-item tab-link" data-tab="tab-chat">
                    <a href="javascript:void(0)"><i class="fa-solid fa-robot"></i> Health Assistant</a>
                </li>
                <li class="nav-item tab-link" data-tab="tab-analytics">
                    <a href="javascript:void(0)"><i class="fa-solid fa-chart-line"></i> Analytics</a>
                </li>
                <li class="nav-item tab-link" data-tab="tab-settings">
                    <a href="javascript:void(0)"><i class="fa-solid fa-gear"></i> Settings</a>
                </li>
            </ul>

            <div class="sidebar-logout">
                <a href="logout.php" class="logout-btn"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a>
            </div>
        </aside>

        <!-- Main Workspace -->
        <main class="main-content">
            <!-- Top Header -->
            <header class="top-header fade-in">
                <div class="page-title" id="page-title-area">
                    <p>Pages / Dashboard</p>
                    <h1>Main Dashboard</h1>
                </div>

                <div class="header-actions">
                    <div class="search-bar">
                        <i class="fa-solid fa-search"></i>
                        <input type="text" placeholder="Search insights...">
                    </div>
                    <button class="action-btn" id="toggle-theme-btn" title="Toggle Dark Mode">
                        <i class="fa-regular fa-<?php echo $theme_pref === 'dark' ? 'sun' : 'moon'; ?>"></i>
                    </button>
                    <button class="action-btn">
                        <i class="fa-regular fa-bell"></i>
                        <span class="notification-dot"></span>
                    </button>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4318ff&color=fff&rounded=true" alt="Profile" class="user-profile-avatar">
                </div>
            </header>

            <!-- ========================================== -->
            <!-- Dashboard Tab -->
            <!-- ========================================== -->
            <div id="tab-dashboard" class="tab-panel active">
                <div class="dashboard-grid fade-in" style="animation-delay: 0.1s;">
                <!-- Stats Cards - Real Data -->
                <div class="glass-panel stat-card">
                    <div class="stat-icon blue"><i class="fa-solid fa-fire"></i></div>
                    <div class="stat-info">
                        <p>Calories Burned</p>
                        <h3 id="dash-cal-burned"><?php echo number_format($calories_burned); ?></h3>
                    </div>
                </div>
                
                <div class="glass-panel stat-card">
                    <div class="stat-icon pink"><i class="fa-solid fa-utensils"></i></div>
                    <div class="stat-info">
                        <p>Calories Consumed</p>
                        <h3 id="dash-cal-consumed"><?php echo number_format($calories_consumed); ?></h3>
                    </div>
                </div>

                <div class="glass-panel stat-card">
                    <div class="stat-icon green"><i class="fa-solid fa-weight-scale"></i></div>
                    <div class="stat-info">
                        <p>Current Weight</p>
                        <h3><?php echo htmlspecialchars($weight); ?> kg</h3>
                    </div>
                </div>

                <div class="glass-panel stat-card">
                    <div class="stat-icon orange"><i class="fa-solid fa-bolt"></i></div>
                    <div class="stat-info">
                        <p>Active Streak</p>
                        <h3><?php echo $streak; ?> Day<?php echo $streak !== 1 ? 's' : ''; ?></h3>
                    </div>
                </div>

                <!-- Daily Log Form -->
                <div class="glass-panel daily-log-widget">
                    <div class="chart-header">
                        <h3><i class="fa-solid fa-clipboard-check" style="color:var(--brand-primary);margin-right:8px;"></i>Log Today's Progress</h3>
                    </div>
                    <form id="daily-log-form" class="daily-log-form">
                        <div class="log-grid">
                            <div class="log-field">
                                <label>Calories Consumed</label>
                                <input type="number" name="calories_consumed" id="log-cal-in" placeholder="e.g. 1800" value="<?php echo $calories_consumed ?: ''; ?>">
                            </div>
                            <div class="log-field">
                                <label>Calories Burned</label>
                                <input type="number" name="calories_burned" id="log-cal-out" placeholder="e.g. 400" value="<?php echo $calories_burned ?: ''; ?>">
                            </div>
                            <div class="log-field">
                                <label>Weight (kg)</label>
                                <input type="number" step="0.1" name="weight_kg" id="log-weight" placeholder="e.g. 72.5" value="<?php echo ($today_progress['weight_kg'] ?? '') ?: ''; ?>">
                            </div>
                            <div class="log-field">
                                <label>Steps</label>
                                <input type="number" name="steps" id="log-steps" placeholder="e.g. 8000" value="<?php echo $steps_today ?: ''; ?>">
                            </div>
                            <div class="log-field">
                                <label>Water (ml)</label>
                                <input type="number" name="water_ml" id="log-water" placeholder="e.g. 2500" value="<?php echo $water_today ?: ''; ?>">
                            </div>
                            <div class="log-field">
                                <label>Sleep (hrs)</label>
                                <input type="number" step="0.5" name="sleep_hours" id="log-sleep" placeholder="e.g. 7.5" value="<?php echo ($today_progress['sleep_hours'] ?? '') ?: ''; ?>">
                            </div>
                        </div>
                        <button type="submit" class="btn-primary" style="margin-top:16px;max-width:240px;">
                            <i class="fa-solid fa-save"></i> Save Progress
                        </button>
                        <div id="log-status" class="log-status-msg"></div>
                    </form>
                </div>

                <!-- Main Chart -->
                <div class="glass-panel chart-widget">
                    <div class="chart-header">
                        <h3>Weekly Calorie Trend</h3>
                    </div>
                    <div class="chart-container">
                        <canvas id="progressChart"></canvas>
                    </div>
                </div>

                <!-- Profile Overview -->
                <div class="glass-panel profile-widget">
                    <div class="profile-widget-bg"></div>
                    <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['user_name']); ?>&background=4318ff&color=fff&size=128" alt="Large Profile" class="profile-avatar-large">
                    <h3><?php echo htmlspecialchars($_SESSION['user_name']); ?></h3>
                    <p><?php echo $goal !== 'Not Set' ? $goal . ' Weight' : 'Set your goal in Settings'; ?></p>
                    
                    <div class="profile-stats">
                        <div>
                            <h4><?php echo htmlspecialchars($bmi); ?></h4>
                            <p>BMI</p>
                        </div>
                        <div>
                            <h4><?php echo htmlspecialchars($goal); ?></h4>
                            <p>Target Goal</p>
                        </div>
                        <div>
                            <h4><?php echo $target_cal; ?></h4>
                            <p>Daily Cal Limit</p>
                        </div>
                    </div>
                </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- AI Diet Plan Tab -->
            <!-- ========================================== -->
            <div id="tab-diet" class="tab-panel" style="display: none;">
                <div class="page-title fade-in" style="margin-bottom: 24px;">
                    <h1>Diet Engine</h1>
                </div>
                <div class="glass-panel ai-card fade-in">
                    <div class="ai-card-header">
                        <i class="fa-solid fa-bowl-food"></i>
                        <h3>Nutrition Engine</h3>
                    </div>
                    <p>Utilize algorithmic intelligence to calculate your perfect macro-nutrient split based on your TDEE and current metabolism goals.</p>
                    <button id="btn-gen-diet" class="btn-primary">
                        <i class="fa-solid fa-microchip"></i> Generate Smart Diet
                    </button>
                    <div id="diet-result" class="result-box hidden"></div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- AI Workout Tab -->
            <!-- ========================================== -->
            <div id="tab-workout" class="tab-panel" style="display: none;">
                <div class="page-title fade-in" style="margin-bottom: 24px;">
                    <h1>Hypertrophy Engine</h1>
                </div>
                <div class="glass-panel ai-card fade-in">
                    <div class="ai-card-header">
                        <i class="fa-solid fa-person-running"></i>
                        <h3>Hypertrophy Engine</h3>
                    </div>
                    <p>Generate periodized workout splits tailored to your availability and experience level, leveraging adaptive constraints.</p>
                    <button id="btn-gen-workout" class="btn-outline">
                        <i class="fa-solid fa-dumbbell"></i> Generate Routine
                    </button>
                    <div id="workout-result" class="result-box hidden"></div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- AI Chat Tab -->
            <!-- ========================================== -->
            <div id="tab-chat" class="tab-panel" style="display: none;">
                <div class="page-title fade-in" style="margin-bottom: 24px;">
                    <h1>Health Assistant</h1>
                </div>
                <div class="glass-panel chat-widget fade-in">
                    <div class="ai-card-header">
                        <i class="fa-solid fa-robot"></i>
                        <h3>Health & Medical Counselor (Beta)</h3>
                    </div>
                    
                    <div class="chat-messages" id="chat-window">
                        <div class="msg-bubble msg-ai">
                            <strong>AI:</strong> Welcome to your Health Matrix. I am connected to the Python Engine via secure proxy. How are your energy levels today? Have you hit your protein goals?
                        </div>
                    </div>

                    <div class="chat-input-wrapper">
                        <input type="text" id="chat-input" placeholder="Type your health context here...">
                        <button id="btn-chat-send" class="send-btn">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- Analytics Tab -->
            <!-- ========================================== -->
            <div id="tab-analytics" class="tab-panel" style="display: none;">
                <div class="page-title fade-in" style="margin-bottom: 24px;">
                    <p>Pages / Analytics</p>
                    <h1>Health Analytics</h1>
                </div>

                <!-- Analytics Stats Row -->
                <div class="analytics-stats-row fade-in">
                    <div class="glass-panel analytics-stat">
                        <div class="analytics-stat-icon" style="background:rgba(67,24,255,0.1);color:var(--brand-primary);"><i class="fa-solid fa-shoe-prints"></i></div>
                        <div>
                            <p>Avg. Daily Steps</p>
                            <h3 id="analytics-avg-steps"><?php echo number_format($weekly_avg['avg_steps'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="glass-panel analytics-stat">
                        <div class="analytics-stat-icon" style="background:rgba(5,205,153,0.1);color:var(--status-success);"><i class="fa-solid fa-droplet"></i></div>
                        <div>
                            <p>Avg. Water (ml)</p>
                            <h3 id="analytics-avg-water"><?php echo number_format($weekly_avg['avg_water'] ?? 0); ?></h3>
                        </div>
                    </div>
                    <div class="glass-panel analytics-stat">
                        <div class="analytics-stat-icon" style="background:rgba(255,86,246,0.1);color:var(--brand-accent);"><i class="fa-solid fa-bed"></i></div>
                        <div>
                            <p>Avg. Sleep (hrs)</p>
                            <h3 id="analytics-avg-sleep"><?php echo $weekly_avg['avg_sleep'] ?? '0'; ?></h3>
                        </div>
                    </div>
                    <div class="glass-panel analytics-stat">
                        <div class="analytics-stat-icon" style="background:rgba(255,206,32,0.1);color:var(--status-warning);"><i class="fa-solid fa-fire-flame-curved"></i></div>
                        <div>
                            <p>Avg. Calories Burned</p>
                            <h3 id="analytics-avg-cal-burn"><?php echo number_format($weekly_avg['avg_calories_burned'] ?? 0); ?></h3>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="analytics-charts-row fade-in" style="animation-delay:0.1s;">
                    <div class="glass-panel analytics-chart-panel">
                        <h3><i class="fa-solid fa-weight-scale" style="color:var(--brand-primary);margin-right:8px;"></i>Weight Trend (30 days)</h3>
                        <div class="chart-container" style="height:280px;">
                            <canvas id="weightTrendChart"></canvas>
                        </div>
                    </div>
                    <div class="glass-panel analytics-chart-panel">
                        <h3><i class="fa-solid fa-fire" style="color:var(--brand-accent);margin-right:8px;"></i>Calorie Balance (7 days)</h3>
                        <div class="chart-container" style="height:280px;">
                            <canvas id="calorieBalanceChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Workout Summary -->
                <div class="analytics-workout-row fade-in" style="animation-delay:0.2s;">
                    <div class="glass-panel workout-summary-card">
                        <h3><i class="fa-solid fa-dumbbell" style="color:var(--status-success);margin-right:8px;"></i>30-Day Workout Summary</h3>
                        <div class="workout-summary-grid" id="workout-summary-area">
                            <div class="workout-sum-item">
                                <span class="workout-sum-value" id="ws-total">0</span>
                                <span class="workout-sum-label">Total Sessions</span>
                            </div>
                            <div class="workout-sum-item">
                                <span class="workout-sum-value" id="ws-minutes">0</span>
                                <span class="workout-sum-label">Total Minutes</span>
                            </div>
                            <div class="workout-sum-item">
                                <span class="workout-sum-value" id="ws-calories">0</span>
                                <span class="workout-sum-label">Calories Burned</span>
                            </div>
                        </div>
                    </div>
                    <div class="glass-panel workout-types-card">
                        <h3><i class="fa-solid fa-chart-pie" style="color:var(--status-warning);margin-right:8px;"></i>Workout Types</h3>
                        <div class="chart-container" style="height:220px;">
                            <canvas id="workoutTypesChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- Settings Tab -->
            <!-- ========================================== -->
            <div id="tab-settings" class="tab-panel" style="display: none;">
                <div class="page-title fade-in" style="margin-bottom: 24px;">
                    <p>Pages / Settings</p>
                    <h1>Settings</h1>
                </div>

                <div class="settings-grid fade-in">

                    <!-- 1. Profile Information -->
                    <div class="glass-panel settings-card" id="settings-profile">
                        <div class="settings-card-header">
                            <div class="settings-card-icon" style="background:linear-gradient(135deg,#4318ff,#7551ff);"><i class="fa-solid fa-user"></i></div>
                            <div>
                                <h3>Profile Information</h3>
                                <p>Update your personal details</p>
                            </div>
                        </div>
                        <form id="profile-form" class="settings-form">
                            <div class="settings-field">
                                <label>Full Name</label>
                                <input type="text" id="setting-name" value="<?php echo htmlspecialchars($user_profile['name']); ?>" required>
                            </div>
                            <div class="settings-field">
                                <label>Email Address</label>
                                <input type="email" id="setting-email" value="<?php echo htmlspecialchars($user_profile['email']); ?>" required>
                            </div>
                            <div class="settings-field">
                                <label>Member Since</label>
                                <input type="text" value="<?php echo date('M d, Y', strtotime($user_profile['created_at'])); ?>" disabled>
                            </div>
                            <button type="submit" class="btn-primary settings-save-btn"><i class="fa-solid fa-save"></i> Save Profile</button>
                            <div id="profile-status" class="settings-status"></div>
                        </form>
                    </div>

                    <!-- 2. Health Goals -->
                    <div class="glass-panel settings-card" id="settings-goals">
                        <div class="settings-card-header">
                            <div class="settings-card-icon" style="background:linear-gradient(135deg,#05cd99,#00b87c);"><i class="fa-solid fa-bullseye"></i></div>
                            <div>
                                <h3>Health Goals</h3>
                                <p>Set your daily targets</p>
                            </div>
                        </div>
                        <form id="goals-form" class="settings-form">
                            <div class="settings-field">
                                <label>Daily Calorie Goal</label>
                                <input type="number" id="setting-cal-goal" value="<?php echo $user_settings['daily_calorie_goal'] ?? 2000; ?>" min="800" max="6000">
                            </div>
                            <div class="settings-field">
                                <label>Daily Water Goal (ml)</label>
                                <input type="number" id="setting-water-goal" value="<?php echo $user_settings['daily_water_goal_ml'] ?? 2500; ?>" min="500" max="8000">
                            </div>
                            <div class="settings-field">
                                <label>Daily Steps Goal</label>
                                <input type="number" id="setting-steps-goal" value="<?php echo $user_settings['daily_steps_goal'] ?? 10000; ?>" min="1000" max="50000">
                            </div>
                            <div class="settings-field">
                                <label>Daily Sleep Goal (hours)</label>
                                <input type="number" step="0.5" id="setting-sleep-goal" value="<?php echo $user_settings['daily_sleep_goal'] ?? 8; ?>" min="4" max="12">
                            </div>
                            <button type="submit" class="btn-primary settings-save-btn"><i class="fa-solid fa-save"></i> Save Goals</button>
                            <div id="goals-status" class="settings-status"></div>
                        </form>
                    </div>

                    <!-- 3. Health Metrics Update -->
                    <div class="glass-panel settings-card" id="settings-metrics">
                        <div class="settings-card-header">
                            <div class="settings-card-icon" style="background:linear-gradient(135deg,#ff56f6,#e040d0);"><i class="fa-solid fa-heartbeat"></i></div>
                            <div>
                                <h3>Health Metrics</h3>
                                <p>Update body measurements for accurate AI predictions</p>
                            </div>
                        </div>
                        <form id="metrics-form" class="settings-form">
                            <div class="settings-row">
                                <div class="settings-field">
                                    <label>Age</label>
                                    <input type="number" id="setting-age" value="<?php echo $latest_metrics['age'] ?? ''; ?>" placeholder="e.g. 25" min="10" max="120">
                                </div>
                                <div class="settings-field">
                                    <label>Gender</label>
                                    <select id="setting-gender">
                                        <option value="male" <?php echo ($latest_metrics['gender'] ?? '') === 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo ($latest_metrics['gender'] ?? '') === 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo ($latest_metrics['gender'] ?? '') === 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="settings-row">
                                <div class="settings-field">
                                    <label>Weight (kg)</label>
                                    <input type="number" step="0.1" id="setting-weight" value="<?php echo $latest_metrics['weight_kg'] ?? ''; ?>" placeholder="e.g. 72.5">
                                </div>
                                <div class="settings-field">
                                    <label>Height (cm)</label>
                                    <input type="number" step="0.1" id="setting-height" value="<?php echo $latest_metrics['height_cm'] ?? ''; ?>" placeholder="e.g. 175">
                                </div>
                            </div>
                            <div class="settings-row">
                                <div class="settings-field">
                                    <label>Activity Level</label>
                                    <select id="setting-activity">
                                        <option value="sedentary" <?php echo ($latest_metrics['activity_level'] ?? '') === 'sedentary' ? 'selected' : ''; ?>>Sedentary</option>
                                        <option value="light" <?php echo ($latest_metrics['activity_level'] ?? '') === 'light' ? 'selected' : ''; ?>>Light Activity</option>
                                        <option value="moderate" <?php echo ($latest_metrics['activity_level'] ?? '') === 'moderate' ? 'selected' : ''; ?>>Moderate</option>
                                        <option value="active" <?php echo ($latest_metrics['activity_level'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="very_active" <?php echo ($latest_metrics['activity_level'] ?? '') === 'very_active' ? 'selected' : ''; ?>>Very Active</option>
                                    </select>
                                </div>
                                <div class="settings-field">
                                    <label>Goal</label>
                                    <select id="setting-goal">
                                        <option value="lose" <?php echo ($latest_metrics['goal'] ?? '') === 'lose' ? 'selected' : ''; ?>>Lose Weight</option>
                                        <option value="maintain" <?php echo ($latest_metrics['goal'] ?? '') === 'maintain' ? 'selected' : ''; ?>>Maintain</option>
                                        <option value="gain" <?php echo ($latest_metrics['goal'] ?? '') === 'gain' ? 'selected' : ''; ?>>Gain Muscle</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn-primary settings-save-btn"><i class="fa-solid fa-save"></i> Save Metrics</button>
                            <div id="metrics-status" class="settings-status"></div>
                        </form>
                    </div>

                    <!-- 4. Notification Preferences -->
                    <div class="glass-panel settings-card" id="settings-notifications">
                        <div class="settings-card-header">
                            <div class="settings-card-icon" style="background:linear-gradient(135deg,#ffce20,#f5a623);"><i class="fa-solid fa-bell"></i></div>
                            <div>
                                <h3>Notifications</h3>
                                <p>Control your reminder preferences</p>
                            </div>
                        </div>
                        <form id="notifications-form" class="settings-form">
                            <div class="settings-toggle-group">
                                <div class="settings-toggle-item">
                                    <div>
                                        <strong>Diet Reminders</strong>
                                        <p>Get notified about meal times and calorie tracking</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="notif-diet" <?php echo ($user_settings['notification_diet'] ?? 1) ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="settings-toggle-item">
                                    <div>
                                        <strong>Workout Reminders</strong>
                                        <p>Stay on track with exercise notifications</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="notif-workout" <?php echo ($user_settings['notification_workout'] ?? 1) ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="settings-toggle-item">
                                    <div>
                                        <strong>Water Intake Alerts</strong>
                                        <p>Periodic hydration reminders throughout the day</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="notif-water" <?php echo ($user_settings['notification_water'] ?? 1) ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                                <div class="settings-toggle-item">
                                    <div>
                                        <strong>Weekly Progress Report</strong>
                                        <p>Receive a summary of your weekly health metrics</p>
                                    </div>
                                    <label class="toggle-switch">
                                        <input type="checkbox" id="notif-report" <?php echo ($user_settings['notification_weekly_report'] ?? 1) ? 'checked' : ''; ?>>
                                        <span class="toggle-slider"></span>
                                    </label>
                                </div>
                            </div>
                            <button type="submit" class="btn-primary settings-save-btn"><i class="fa-solid fa-save"></i> Save Notifications</button>
                            <div id="notifications-status" class="settings-status"></div>
                        </form>
                    </div>

                    <!-- 5. Appearance & Preferences -->
                    <div class="glass-panel settings-card" id="settings-appearance">
                        <div class="settings-card-header">
                            <div class="settings-card-icon" style="background:linear-gradient(135deg,#6ad2ff,#4318ff);"><i class="fa-solid fa-palette"></i></div>
                            <div>
                                <h3>Appearance & Preferences</h3>
                                <p>Customize your experience</p>
                            </div>
                        </div>
                        <form id="appearance-form" class="settings-form">
                            <div class="settings-field">
                                <label>Theme</label>
                                <select id="setting-theme">
                                    <option value="light" <?php echo ($user_settings['theme_preference'] ?? 'light') === 'light' ? 'selected' : ''; ?>>Light Mode</option>
                                    <option value="dark" <?php echo ($user_settings['theme_preference'] ?? 'light') === 'dark' ? 'selected' : ''; ?>>Dark Mode</option>
                                    <option value="system" <?php echo ($user_settings['theme_preference'] ?? 'light') === 'system' ? 'selected' : ''; ?>>System Default</option>
                                </select>
                            </div>
                            <div class="settings-field">
                                <label>Measurement Units</label>
                                <select id="setting-units">
                                    <option value="metric" <?php echo ($user_settings['units'] ?? 'metric') === 'metric' ? 'selected' : ''; ?>>Metric (kg, cm)</option>
                                    <option value="imperial" <?php echo ($user_settings['units'] ?? 'metric') === 'imperial' ? 'selected' : ''; ?>>Imperial (lbs, in)</option>
                                </select>
                            </div>
                            <div class="settings-field">
                                <label>Language</label>
                                <select id="setting-language">
                                    <option value="en" <?php echo ($user_settings['language'] ?? 'en') === 'en' ? 'selected' : ''; ?>>English</option>
                                    <option value="hi" <?php echo ($user_settings['language'] ?? 'en') === 'hi' ? 'selected' : ''; ?>>Hindi</option>
                                    <option value="es" <?php echo ($user_settings['language'] ?? 'en') === 'es' ? 'selected' : ''; ?>>Spanish</option>
                                    <option value="fr" <?php echo ($user_settings['language'] ?? 'en') === 'fr' ? 'selected' : ''; ?>>French</option>
                                </select>
                            </div>
                            <button type="submit" class="btn-primary settings-save-btn"><i class="fa-solid fa-save"></i> Save Appearance</button>
                            <div id="appearance-status" class="settings-status"></div>
                        </form>
                    </div>

                    <!-- 6. Account Security -->
                    <div class="glass-panel settings-card" id="settings-security">
                        <div class="settings-card-header">
                            <div class="settings-card-icon" style="background:linear-gradient(135deg,#ee5d50,#ff3b30);"><i class="fa-solid fa-shield-halved"></i></div>
                            <div>
                                <h3>Account Security</h3>
                                <p>Manage your password</p>
                            </div>
                        </div>
                        <form id="security-form" class="settings-form">
                            <div class="settings-field">
                                <label>Current Password</label>
                                <input type="password" id="setting-current-pw" placeholder="Enter current password" required>
                            </div>
                            <div class="settings-field">
                                <label>New Password</label>
                                <input type="password" id="setting-new-pw" placeholder="Enter new password (min 6 chars)" required>
                            </div>
                            <div class="settings-field">
                                <label>Confirm New Password</label>
                                <input type="password" id="setting-confirm-pw" placeholder="Confirm new password" required>
                            </div>
                            <button type="submit" class="btn-primary settings-save-btn"><i class="fa-solid fa-lock"></i> Change Password</button>
                            <div id="security-status" class="settings-status"></div>
                        </form>
                    </div>

                </div>
            </div>

        </main>
    </div>

    <!-- Logic Script -->
    <script src="js/main.js?v=3.0"></script>
</body>
</html>
