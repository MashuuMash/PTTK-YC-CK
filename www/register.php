<?php
require_once 'db.php';
require_once 'mailer.php';

session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $display_name = trim($_POST['display_name']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if (empty($email) || empty($display_name) || empty($password)) {
        $error = "All fields are required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords don't match";
    } else {
        // Check if email exists
        $stmt = executeQuery($conn, "SELECT id FROM account WHERE email = ?", [$email]);
        if ($stmt->get_result()->num_rows > 0) {
            $error = "Email already registered";
        } else {
            // Create account
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $verification_token = bin2hex(random_bytes(16));
            
            $stmt = executeQuery($conn,
                "INSERT INTO account (email, display_name, password_hash, verification_token) VALUES (?, ?, ?, ?)",
                [$email, $display_name, $password_hash, $verification_token]
            );
            
            if ($stmt->affected_rows > 0) {
                $account_id = $stmt->insert_id;
                
                // Set default preferences
                executeQuery($conn,
                    "INSERT INTO preference (account_id) VALUES (?)",
                    [$account_id]
                );
                
                // Send verification email
                sendVerificationEmail($email, $verification_token);
                
                // Auto-login
                $_SESSION['account_id'] = $account_id;
                $_SESSION['email'] = $email;
                $_SESSION['display_name'] = $display_name;
                $_SESSION['is_verified'] = false;
                $_SESSION['preferences'] = [
                    'font_size' => 'medium',
                    'theme' => 'light',
                    'note_color' => 'default'
                ];
                
                header("Location: index.php");
                exit;
            }
        }
        $stmt->close();
    }
}
?>
<!-- Registration form HTML -->

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
	<link rel="stylesheet" href="/style.css">
    <style>
        .container { max-width: 500px; margin-top: 50px; }
    </style>
</head>
<body>
    <div id="regis_box" class="container">
        <h2 class="text-center mb-4">Register</h2>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Display Name</label>
                    <input type="text" name="display_name" class="form-control" required value="<?= htmlspecialchars($_POST['display_name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </form>
            <div class="text-center mt-3">
                Already have an account? <a href="/login.php">Login here</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
	<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
	<script src="/main.js"></script>
</body>
</html>