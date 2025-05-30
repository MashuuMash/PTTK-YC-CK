<?php
require_once 'admin/db.php';
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $name = trim($_POST['name']);

    $stmt = $conn->prepare("SELECT userId FROM User WHERE email = ? AND name = ?");
    $stmt->bind_param("ss", $email, $name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        // You can generate a simple token or just pass email+name via GET (less secure)
        // Here, we'll use session for simplicity
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_name'] = $name;
        header("Location: reset_password.php");
        exit;
    } else {
        $error = "No matching account found with that email and name.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="web_versions/style.css">
</head>
<body class="forgot-body">
    <div class="container">
        <div class="forgot-wrapper">
        <h2 class="text-center mb-4">Forgot Password</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" placeholder="example@gmail.com" autofocus required>
            </div>
            <div class="form-group">
                <label>Account Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Verify</button>
        </form>
        </div>
    </div>
</body>
</html>