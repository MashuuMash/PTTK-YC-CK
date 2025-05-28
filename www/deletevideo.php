<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $videoId = (int)($_POST['videoId'] ?? 0);

    // Check ownership
    $stmt = $conn->prepare("SELECT ownerId, video_link FROM Video WHERE videoId = ?");
    $stmt->bind_param("i", $videoId);
    $stmt->execute();
    $stmt->bind_result($ownerId, $video_link);
    $stmt->fetch();
    $stmt->close();

    if ($ownerId != $_SESSION['user_id']) die("Unauthorized");

    // Optionally delete the video file (not the default)
    if ($video_link && $video_link !== 'www/videos/default_video.mp4') {
        $file = __DIR__ . '/../' . $video_link;
        if (file_exists($file)) unlink($file);
    }

    $stmt = $conn->prepare("DELETE FROM Video WHERE videoId = ?");
    $stmt->bind_param("i", $videoId);
    $stmt->execute();
    $stmt->close();

    header("Location: managevideo.php");
    exit;
}
?>