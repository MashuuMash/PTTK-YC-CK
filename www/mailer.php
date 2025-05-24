<?php
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

function sendVerificationEmail($email, $token) {
    $mail = new PHPMailer(true);
    try {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'duykhang2005htp@gmail.com';
        $mail->Password = 'amapwluanemgjctc';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('duykhang2005htp@gmail.com', 'Support Agency Team');
        $mail->addAddress($email, 'Receiver');

        $mail->isHTML(true);
        $mail->Subject = 'VEVIFY ACCOUNT (ACTIVATE YOUR ACCOUNT!)';

        // Construct the base URL, ensuring forward slashes
        $base_url = $_SERVER['REQUEST_SCHEME'] . "://" . $_SERVER['HTTP_HOST'];
        $script_dir = str_replace('\\', '/', dirname($_SERVER['PHP_SELF']));
        // Ensure no trailing slash and clean path
        $script_dir = rtrim($script_dir, '/');
        $base_url .= $script_dir;

        // Construct the activation link
        $relative_link = "/verify.php?email=" . urlencode($email) . "&token=" . urlencode($token);
        $full_url = $base_url . $relative_link;

        // Set email body
        $mail->Body = "
        <div>
        <h2>Welcome to Support Agency!</h2>
        <p>Dear user,</p>
        <p>Thank you for registering an account with us.</p>
        <p>
            To complete your registration and activate your account, please click the button below:
        </p>
        <p>
            <a href='$full_url'>
                Activate My Account
            </a>
        </p>
        <hr>
        <p>If you did not create this account, you can safely ignore this email.</p>
        <p>Best regards,<br>Support Agency Team</p>
        </div>
        ";
        $mail->AltBody = "Welcome to Support Agency!\n\nThank you for registering an account with us.\n\nTo activate your account, please visit the following link:\n$full_url\n\nIf you did not create this account, you can ignore this email.\n\nBest regards,\nSupport Agency Team";

        $mail->send();
        error_log("send_activation_email: Email sent to $email with token $token");
        return true;
    } catch (Exception $e) {
        error_log("send_activation_email: Failed to send email to $email: {$mail->ErrorInfo}");
        return false;
    }
}
function sendOtpEmail($email, $name, $otp) {
    $mail = new PHPMailer(true);
    try {
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'duykhang2005htp@gmail.com';
        $mail->Password = 'amapwluanemgjctc';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom('duykhang2005htp@gmail.com', 'Support Agency Team');
        $mail->addAddress($email, 'Receiver');

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Your OTP Verification Code';
        $mail->Body    = "<p>Hello <b>$name</b>,<br>Your OTP code is: <b>$otp</b></p>";

        $mail->send();
        return true;
    }catch (Exception $e) {
    error_log("sendOtpEmail: Failed to send email to $email: {$mail->ErrorInfo}");
    return false;
    }
}
?>
