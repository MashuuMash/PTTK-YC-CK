
<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

$feedbackId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

// Get feedback and check ownership
$stmt = $conn->prepare("SELECT authorId, videoId FROM Feedback WHERE feedbackId = ?");
$stmt->bind_param("i", $feedbackId);
$stmt->execute();
$result = $stmt->get_result();
$fb = $result->fetch_assoc();

if (!$fb || $fb['authorId'] != $_SESSION['user_id']) {
    die("Unauthorized");
}

// Delete feedback (and optionally its replies)
$stmt = $conn->prepare("DELETE FROM Feedback WHERE feedbackId = ?");
$stmt->bind_param("i", $feedbackId);
$stmt->execute();

header("Location: video.php?videoId=" . $fb['videoId']);
exit;
?>