<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

$videoId = (int)$_POST['videoId'];
$timestamp = (int)$_POST['timestamp'];
$content = mysqli_real_escape_string($conn, $_POST['content']);
$authorId = $_SESSION['user_id'];

$parentId = isset($_POST['parentFeedbackId']) ? (int)$_POST['parentFeedbackId'] : 'NULL';

$sql = "INSERT INTO Feedback (videoId, authorId, timestampInVideo, content, parentFeedbackId) 
        VALUES ($videoId, $authorId, $timestamp, '$content', " . ($parentId ?: 'NULL') . ")";
$parentFeedbackId = isset($_POST['parentFeedbackId']) ? (int)$_POST['parentFeedbackId'] : null;

if ($parentFeedbackId) {
    // Get parent feedback timestamp
    $stmt = $conn->prepare("SELECT timestampInVideo FROM Feedback WHERE feedbackId = ?");
    $stmt->bind_param("i", $parentFeedbackId);
    $stmt->execute();
    $result = $stmt->get_result();
    $parent = $result->fetch_assoc();
    $timestamp = $parent ? (int)$parent['timestampInVideo'] : 0;
} else {
    $timestamp = isset($_POST['timestamp']) ? (int)$_POST['timestamp'] : 0;
}


if (mysqli_query($conn, $sql)) {
    header("Location: video.php?videoId=$videoId");
    exit;
} else {
    echo "Error: " . mysqli_error($conn);
}
?>
