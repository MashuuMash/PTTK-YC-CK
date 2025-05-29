<?php
require_once 'admin/db.php';

$q = $_GET['q'] ?? '';
$date = $_GET['date'] ?? '';

$sql = "SELECT videoId, title, description, video_link, created_at FROM Video WHERE groupId IS NULL";
$params = [];
$types = "";

if ($q) {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $types .= "ss";
}
if ($date) {
    $sql .= " AND DATE(created_at) = ?";
    $params[] = $date;
    $types .= "s";
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$videos = [];
while ($row = $result->fetch_assoc()) {
    $videos[] = $row;
}

header('Content-Type: application/json');
echo json_encode($videos);
?>
