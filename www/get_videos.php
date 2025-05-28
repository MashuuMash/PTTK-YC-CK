<?php
require_once 'admin/db.php';

// Only get videos NOT belonging to any group (groupId IS NULL)
$sql = "SELECT videoId, title, description, video_link, created_at FROM Video WHERE groupId IS NULL ORDER BY created_at DESC";
$result = mysqli_query($conn, $sql);

$videos = [];
while ($row = mysqli_fetch_assoc($result)) {
    $videos[] = $row;
}

header('Content-Type: application/json');
echo json_encode($videos);
?>
