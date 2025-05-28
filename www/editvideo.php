<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $videoId = (int)($_POST['videoId'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Check ownership
    $stmt = $conn->prepare("SELECT ownerId FROM Video WHERE videoId = ?");
    $stmt->bind_param("i", $videoId);
    $stmt->execute();
    $stmt->bind_result($ownerId);
    $stmt->fetch();
    $stmt->close();

    if ($ownerId != $_SESSION['user_id']) die("Unauthorized");

    $stmt = $conn->prepare("UPDATE Video SET title = ?, description = ?, updated_at = NOW() WHERE videoId = ?");
    $stmt->bind_param("ssi", $title, $description, $videoId);
    $stmt->execute();
    $stmt->close();

    header("Location: managevideo.php");
    exit;
}
?>