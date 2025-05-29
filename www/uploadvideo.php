<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $ownerId = $_SESSION['user_id'];

    // Handle file upload
    $video_size = 0;
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
        $video_size = $_FILES['video_file']['size'];
    }

    // Check total usage BEFORE uploading
    $stmt = $conn->prepare("SELECT COALESCE(SUM(video_size),0) FROM Video WHERE ownerId = ?");
    $stmt->bind_param("i", $ownerId);
    $stmt->execute();
    $stmt->bind_result($videoBytes);
    $stmt->fetch();
    $stmt->close();

    $stmt = $conn->prepare("SELECT COALESCE(SUM(miscellaneous_size),0) FROM Miscellaneous WHERE ownerId = ?");
    $stmt->bind_param("i", $ownerId);
    $stmt->execute();
    $stmt->bind_result($miscBytes);
    $stmt->fetch();
    $stmt->close();

    $totalBytes = $videoBytes + $miscBytes + $video_size;
    $dataLimitBytes = 20 * 1048576; // 20MB

    if ($totalBytes > $dataLimitBytes) {
        $_SESSION['upload_error'] = "Upload failed: Total data usage exceeds 20MB. The video was not saved.";
        header("Location: managevideo.php");
        exit;
    }

    // Proceed with upload if under limit
    $video_link = 'videos/default_video.mp4';
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('video_', true) . '.' . $ext;
        $target = __DIR__ . '/videos/' . $filename;
        if (move_uploaded_file($_FILES['video_file']['tmp_name'], $target)) {
            $video_link = 'videos/' . $filename;
        }
    }

    $stmt = $conn->prepare("INSERT INTO Video (title, description, ownerId, video_link, video_size) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisi", $title, $description, $ownerId, $video_link, $video_size);
    $stmt->execute();
    $stmt->close();

    header("Location: managevideo.php");
    exit;
}
?>