<?php
require_once 'db.php';
require_once 'mailer.php';

$error = '';
$success = '';

// Handle AJAX OTP request first!
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_otp') {
    $email = trim($_POST['email']);
    $stmt = executeQuery($conn, "SELECT id, display_name FROM account WHERE email = ?", [$email]);
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Store OTP and expiry in DB
        $stmt = executeQuery($conn,
            "UPDATE account SET reset_token = ?, reset_token_expires = ? WHERE id = ?",
            [$otp, $expires, $user['id']]
        );

        // Send OTP via email
        if (sendOtpEmail($email, $user['display_name'], $otp)) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to send email']);
        }
        exit;
    } else {
        echo json_encode(['success' => false, 'error' => 'Email not found']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'verify_otp') {
    $email = trim($_POST['email']);
    $otp = trim($_POST['otp']);
    $stmt = executeQuery($conn, "SELECT reset_token, reset_token_expires FROM account WHERE email = ?", [$email]);
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (
            $user['reset_token'] === $otp &&
            strtotime($user['reset_token_expires']) > time()
        ) {
            // OTP is valid, return token for redirect
            echo json_encode(['success' => true, 'token' => $otp]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Invalid or expired OTP']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Email not found']);
    }
    exit;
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
    <title>Email Verification</title>
</head>
<body style="background: #f0f4fa;">
    <div class="verify-wrapper">
        <form id="verifyForm" autocomplete="off">
            <h2 id="reset_here">Reset Password</h2>
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" required placeholder="Enter your email">

            <button type="button" class="verify-btn" id="sendCodeBtn">Send Verification Code</button>

            <div class="otp-section" id="otpSection">
                <label for="otp">Enter OTP code</label>
                <input type="text" id="otp" name="otp" maxlength="6" pattern="\d{6}" placeholder="6-digit code">
                <button type="submit" class="confirm-btn">Confirm</button>
            </div>
        </form>
    </div>
	<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
	<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
	<script src="/main.js"></script>
</body>
</html>