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

$sql = "INSERT INTO Feedback (videoId, authorId, timestampInVideo, content) 
        VALUES ($videoId, $authorId, $timestamp, '$content')";

if (mysqli_query($conn, $sql)) {
    header("Location: video.php?id=$videoId");
    exit;
} else {
    echo "Error: " . mysqli_error($conn);
}
?>
