<?php
?>
<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="refresh" content="5;url=login.php">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <title>Registration Successful</title>
</head>
<body>
    <div class="container" style="max-width:400px;margin:100px auto;">
        <div class="alert alert-success text-center">
            <h4>Registration Completed!</h4>
            <p>Your account has been created successfully.</p>
            <p>You will be redirected to the login page in <span id="countdown">5</span> seconds.</p>
            <a href="login.php" class="btn btn-primary mt-3">Go to Login Now</a>
        </div>
    </div>
    <script src="/main.js"></script>
</body>
</html>