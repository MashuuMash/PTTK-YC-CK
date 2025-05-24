<?php
require_once('db.php');

$error = '';
$message = '';

if (isset($_GET['email']) && isset($_GET['token'])) {
    $email = $_GET['email'];
    $token = $_GET['token'];

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $error = 'Invalid email address';
        error_log("activate.php: Invalid email format: $email");
    } else if (strlen($token) < 16 || strlen($token) > 64) {
        $error = 'Invalid token format!';
    } else {
        $result = activeAccount($conn, $email, $token);
        if ($result['code'] == 0) {
            $message = 'Your account has been activated!';
            error_log("activate.php: Account activated successfully for $email");
        } else {
            $error = $result['error'];
            error_log("activate.php: Activation failed for $email: {$result['error']}");
        }
    }
} else {
    $error = 'Invalid activation url!';
    error_log("activate.php: Missing email or token in URL");
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="/style.css">
    <title>Account Verification</title>
</head>

<body>
    <div class="container vh-100 d-flex justify-content-center align-items-center">
        <div class="w-100" style="max-width: 420px;">
            <?php if ($error): ?>
                <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
            <?php elseif ($message): ?>
                <div class="alert alert-success text-center">
                    <?= htmlspecialchars($message) ?><br>
                    Redirecting to homepage in <span id="countdownNEW">5</span> seconds...
                </div>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script src="/main.js"></script>
</body>

</html>