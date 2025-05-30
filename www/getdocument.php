<?php
require_once 'admin/db.php';

$videoId = (int)($_GET['videoId'] ?? 0);


$stmt = $conn->prepare("SELECT content FROM Document WHERE documentId = ?");
$stmt->bind_param("s", $videoId);
$stmt->execute();
$stmt->bind_result($content);
$stmt->fetch();
$stmt->close();

echo $content ?: '';