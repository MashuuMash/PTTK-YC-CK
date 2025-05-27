<?php
require_once 'admin/db.php';
session_start();

$error = '';
$success = '';

if (!isset($_SESSION['reset_email']) || !isset($_SESSION['reset_name'])) {
    $error = "Unauthorized access. Please verify your account first.";
} else {
    $email = $_SESSION['reset_email'];
    $name = $_SESSION['reset_name'];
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
        $stmt = $conn->prepare(
            "UPDATE User SET password_hash = ? WHERE email = ? AND name = ?"
        );
        $stmt->bind_param("sss", $password_hash, $email, $name);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $success = "Password updated successfully.";
            // Clear session so user can't reuse the reset
            unset($_SESSION['reset_email'], $_SESSION['reset_name']);
            header("Refresh: 3; url=/login.php");
        } else {
            $error = "Failed to update password. Please try again.";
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
        <?php elseif (isset($email)): ?>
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