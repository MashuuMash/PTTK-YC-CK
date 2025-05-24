<?php
require_once 'db.php';

$error = '';
$success = '';
$token = $_GET['token'] ?? '';

// Verify token
if (!empty($token)) {
    $stmt = executeQuery($conn,
        "SELECT id FROM account WHERE reset_token = ? AND reset_token_expires > NOW()",
        [$token]
    );
    $valid_token = $stmt->get_result()->num_rows > 0;
    $stmt->close();

    if (!$valid_token) {
        $error = "Invalid or expired token.";
    }
} else {
    $error = "No token provided.";
}

// Process password reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($new_password !== $confirm_password) {
        $error = "Passwords don't match.";
    } else {
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = executeQuery($conn,
            "UPDATE account SET password_hash = ?, reset_token = NULL, reset_token_expires = NULL 
             WHERE reset_token = ?",
            [$password_hash, $token]
        );

        if ($stmt->affected_rows > 0) {
            $success = "Password updated successfully.";
            header("Refresh: 3; url=/login.php");
        } else {
            $error = "Failed to update password. The token may be invalid or expired.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
	<link rel="stylesheet" href="/style.css">
    <title>Reset Password</title>
</head>
<body style="background: #f0f4fa;">
    <div class="verify-wrapper">
        <h2>Reset Password</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?><br>
                Redirecting to login in <span id="countdown">3</span> seconds...
            </div>
        <?php elseif (!empty($token)): ?>
            <form method="POST" autocomplete="off">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" name="new_password" id="new_password" class="form-control" required minlength="6" placeholder="Enter new password">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="6" placeholder="Re-enter new password">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Change Password</button>
            </form>
        <?php endif; ?>
    </div>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
	<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
	<script src="/main.js"></script>
</body>
</html>