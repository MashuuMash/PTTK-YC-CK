<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $ownerId = $_SESSION['user_id'];

    // Handle file upload
    $video_link = 'www/videos/default_video.mp4';
    $video_size = 0;
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
        $video_size = $_FILES['video_file']['size'];
        $ext = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('video_', true) . '.' . $ext;
        $target = __DIR__ . '/videos/' . $filename;
        if (move_uploaded_file($_FILES['video_file']['tmp_name'], $target)) {
            $video_link = 'www/videos/' . $filename;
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