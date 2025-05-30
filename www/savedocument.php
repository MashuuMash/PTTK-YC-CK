<?php
require_once 'admin/db.php';

$videoId = (int)($_POST['videoId'] ?? 0);
$content = $_POST['content'] ?? '';


$stmt = $conn->prepare("INSERT INTO Document (documentId, content) VALUES (?, ?) ON DUPLICATE KEY UPDATE content = VALUES(content)");
$stmt->bind_param("is", $videoId, $content);
$stmt->execute();
$stmt->close();

echo "OK";