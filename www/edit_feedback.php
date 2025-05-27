<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editFeedbackId'])) {
    $feedbackId = (int)$_POST['editFeedbackId'];
    $content = mysqli_real_escape_string($conn, $_POST['content']);

    // Fetch feedback to check ownership and get videoId
    $stmt = $conn->prepare("SELECT authorId, videoId FROM Feedback WHERE feedbackId = ?");
    $stmt->bind_param("i", $feedbackId);
    $stmt->execute();
    $result = $stmt->get_result();
    $fb = $result->fetch_assoc();

    if (!$fb || $fb['authorId'] != $_SESSION['user_id']) {
        die("Unauthorized");
    }

    // Update feedback
    $stmt = $conn->prepare("UPDATE Feedback SET content = ? WHERE feedbackId = ?");
    $stmt->bind_param("si", $content, $feedbackId);
    $stmt->execute();

    header("Location: video.php?videoId=" . $fb['videoId']);
    exit;
} else {
    die("Invalid request");
}
?>