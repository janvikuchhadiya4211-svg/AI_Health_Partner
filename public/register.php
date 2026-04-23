<?php
session_start();
require_once '../app/config/database.php';
require_once '../app/models/User.php';

$error = "";
$success = "";

// Handle Registration
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $database = new Database();
    $db = $database->getConnection();
    
    $user = new User($db);
    $user->name = $_POST['name'] ?? '';
    $user->email = $_POST['email'] ?? '';
    // Store requested password before hashing to check length or complexity if needed
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        // Check if email exists
        $checkUser = new User($db);
        $checkUser->email = $user->email;
        if ($checkUser->emailExists()) {
            $error = "Email address is already registered.";
        } else {
            // Hash password
            $user->password_hash = password_hash($password, PASSWORD_BCRYPT);
            $user->api_token = bin2hex(random_bytes(16)); // Generate basic token
            
            if ($user->create()) {
                $success = "Account created successfully! You can now sign in.";
            } else {
                $error = "Unable to create account. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Health Partner - Create Account</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        body {
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f7fe;
            color: #2b3674;
        }

        .auth-container {
            width: 100%;
            max-width: 420px;
            padding: 40px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0px 10px 30px rgba(0, 0, 0, 0.05);
            z-index: 1;
        }

        .auth-header { text-align: center; margin-bottom: 30px; }
        .auth-header i { font-size: 32px; color: #4318ff; margin-bottom: 16px; }
        .auth-header h1 { font-size: 28px; font-weight: 700; margin-bottom: 8px; color: #2b3674; }
        .auth-header p { color: #a3aed1; font-size: 14px; }

        .error-msg {
            color: #ee5d50;
            background: #ffebe9;
            padding: 10px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            text-align: center;
            display: <?php echo $error ? 'block' : 'none'; ?>;
        }
        
        .success-msg {
            color: #05cd99;
            background: #e6fcf5;
            padding: 10px;
            border-radius: 8px;
            font-size: 14px;
            margin-bottom: 20px;
            text-align: center;
            display: <?php echo $success ? 'block' : 'none'; ?>;
        }

        .input-group { margin-bottom: 20px; position: relative; }
        .input-group label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 8px; color: #2b3674; }
        .input-group input {
            width: 100%;
            padding: 14px 16px;
            padding-left: 42px;
            background: #f4f7fe;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            color: #2b3674;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
        }
        .input-group input:focus { border-color: #4318ff; background: #ffffff; }
        .input-group .icon { position: absolute; left: 14px; top: 38px; color: #a3aed1; }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #4318ff;
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 10px;
        }
        .btn-submit:hover { background: #3311db; }

        .auth-footer { text-align: center; margin-top: 24px; font-size: 14px; color: #a3aed1; }
        .auth-footer a { color: #4318ff; text-decoration: none; font-weight: 600; }
        .auth-footer a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-header">
            <i class="fa-solid fa-user-plus"></i>
            <h1>Create Account</h1>
            <p>Join the AI Health Matrix.</p>
        </div>
        
        <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>

        <form action="register.php" method="POST" <?php echo $success ? 'style="display:none;"' : ''; ?>>
            <div class="input-group">
                <label>Full Name</label>
                <i class="fa-solid fa-user icon"></i>
                <input type="text" name="name" placeholder="John Doe" required>
            </div>

            <div class="input-group">
                <label>Email Address</label>
                <i class="fa-solid fa-envelope icon"></i>
                <input type="email" name="email" placeholder="mail@example.com" required>
            </div>
            
            <div class="input-group">
                <label>Password</label>
                <i class="fa-solid fa-lock icon"></i>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            
            <div class="input-group">
                <label>Confirm Password</label>
                <i class="fa-solid fa-check-circle icon"></i>
                <input type="password" name="confirm_password" placeholder="••••••••" required>
            </div>
            
            <button type="submit" class="btn-submit">Sign Up</button>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="login.php">Sign in</a></p>
        </div>
    </div>
</body>
</html>
