<?php
$host = 'mysql-server';
$user = 'root';
$pass = 'root';
$db = 'note_management';

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

function executeQuery($conn, $sql, $params = [], $types = "")
{
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        if (empty($types)) {
            $types = str_repeat("s", count($params));
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}


function activeAccount($conn, $email, $token)
{
    $sql = 'SELECT verification_token, is_verified FROM account WHERE email = ?';
    $stm = $conn->prepare($sql);
    $stm->bind_param('s', $email);

    if (!$stm->execute()) {
        error_log("active_account: Failed to execute SELECT query for email $email: " . $stm->error);
        return array('code' => 1, 'error' => 'Cannot execute command!');
    }

    $result = $stm->get_result();
    if ($result->num_rows == 0) {
        error_log("active_account: No account found for email $email");
        return array('code' => 2, 'error' => 'Email address not found!');
    }

    $row = $result->fetch_assoc();
    if ($row['verification_token'] !== $token) {
        error_log("active_account: Token mismatch for email $email. URL token: $token, DB token: {$row['verification_token']}");
        return array('code' => 2, 'error' => 'Invalid token!');
    }
    if ($row['is_verified'] == 1) {
        error_log("active_account: Account already activated for email $email");
        return array('code' => 3, 'error' => 'Account already activated!');
    }

    $sql = "UPDATE account SET is_verified = 1, verification_token = '' WHERE email = ?";
    $stm = $conn->prepare($sql);
    $stm->bind_param('s', $email);
    if (!$stm->execute()) {
        error_log("active_account: Failed to execute UPDATE query for email $email: " . $stm->error);
        return array('code' => 1, 'error' => 'Cannot execute command!');
    }
    error_log("active_account: Account activated successfully for email $email");
    return array('code' => 0, 'error' => 'Account activated successfully!');
}
?>