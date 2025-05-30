<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $ownerId = $_SESSION['user_id'];

    // 1. Check file upload
    if (!isset($_FILES['video_file']) || $_FILES['video_file']['error'] !== UPLOAD_ERR_OK) {
        $_SESSION['upload_error'] = "Upload failed: No file received or file too large for server settings.";
        header("Location: managevideo.php");
        exit;
    }
    $video_size = $_FILES['video_file']['size'];

    // 2. Check total usage BEFORE uploading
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
    $dataLimitBytes = 10 * 1048576;

    if ($totalBytes > $dataLimitBytes) {
        $_SESSION['upload_error'] = "Upload failed: Total data usage exceeds limit. The file was not saved.";
        header("Location: managevideo.php");
        exit;
    }

    // 3. Move file
    $ext = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
    $filename = uniqid('video_', true) . '.' . $ext;
    $target = __DIR__ . '/videos/' . $filename;
    $video_link = 'videos/' . $filename;

    if (!move_uploaded_file($_FILES['video_file']['tmp_name'], $target)) {
        $_SESSION['upload_error'] = "Upload failed: Could not save file.";
        header("Location: managevideo.php");
        exit;
    }

    // 4. Insert record
    $stmt = $conn->prepare("INSERT INTO Video (title, description, ownerId, video_link, video_size) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisi", $title, $description, $ownerId, $video_link, $video_size);
    $stmt->execute();
    $stmt->close();

    header("Location: managevideo.php");
    exit;
}
?>