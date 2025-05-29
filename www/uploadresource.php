<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$name = trim($_POST['name'] ?? '');
$type = $_POST['type'] ?? '';
$groupId = (int)($_POST['groupId'] ?? 0);
$userId = $_SESSION['user_id'];

if (!$name || !$type || !$groupId || !isset($_FILES['resource_file'])) die("Invalid input");

$permission = $_POST['permission'] ?? 'edit';

if ($type === 'video') {
    $ext = pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION);
    $filename = uniqid('video_', true) . '.' . $ext;
    $target = __DIR__ . '/videos/' . $filename;
    move_uploaded_file($_FILES['resource_file']['tmp_name'], $target);
    $video_link = '/videos/' . $filename;
    $video_size = $_FILES['resource_file']['size'];

    // Insert into Video
    $stmt = $conn->prepare("INSERT INTO Video (title, description, ownerId, video_link, groupId, video_size) VALUES (?, '', ?, ?, ?, ?)");
    $stmt->bind_param("sisii", $name, $userId, $video_link, $groupId, $video_size);
    $stmt->execute();
    $videoId = $stmt->insert_id;
    $stmt->close();

    // Insert into GroupResource
    $stmt = $conn->prepare("INSERT INTO GroupResource (name, type, uploadedById, groupId, permission) VALUES (?, 'video', ?, ?, ?)");
    $stmt->bind_param("siis", $name, $userId, $groupId, $permission);
    $stmt->execute();
    $resourceId = $stmt->insert_id;
    $stmt->close();

    // Link Video to GroupResource
    $stmt = $conn->prepare("UPDATE Video SET groupResourceId = ? WHERE videoId = ?");
    $stmt->bind_param("ii", $resourceId, $videoId);
    $stmt->execute();
    $stmt->close();

} elseif ($type === 'sound') {
    $ext = pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION);
    $filename = uniqid('sound_', true) . '.' . $ext;
    $target = __DIR__ . '/sounds/' . $filename;
    move_uploaded_file($_FILES['resource_file']['tmp_name'], $target);
    $sound_link = '/sounds/' . $filename;
    $sound_size = $_FILES['resource_file']['size'];

    // Insert into Sound
    $stmt = $conn->prepare("INSERT INTO Sound (title, description, ownerId, sound_link, groupId, sound_size) VALUES (?, '', ?, ?, ?, ?)");
    $stmt->bind_param("sisii", $name, $userId, $sound_link, $groupId, $sound_size);
    $stmt->execute();
    $soundId = $stmt->insert_id;
    $stmt->close();

    // Insert into GroupResource
    $stmt = $conn->prepare("INSERT INTO GroupResource (name, type, uploadedById, groupId, permission) VALUES (?, 'sound', ?, ?, ?)");
    $stmt->bind_param("siis", $name, $userId, $groupId, $permission);
    $stmt->execute();
    $resourceId = $stmt->insert_id;
    $stmt->close();

    // Link Sound to GroupResource
    $stmt = $conn->prepare("UPDATE Sound SET groupResourceId = ? WHERE soundId = ?");
    $stmt->bind_param("ii", $resourceId, $soundId);
    $stmt->execute();
    $stmt->close();
}

header("Location: groupdetail.php?groupId=$groupId");
exit;
?>