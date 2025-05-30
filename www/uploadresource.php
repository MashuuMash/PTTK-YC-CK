<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$name = trim($_POST['name'] ?? '');
$description = trim($_POST['description'] ?? ''); // Add this line
$type = $_POST['type'] ?? '';
$groupId = (int)($_POST['groupId'] ?? 0);
$userId = $_SESSION['user_id'];

if (!$name || !$type || !$groupId || !isset($_FILES['resource_file'])) die("Invalid input");

$permission = $_POST['permission'] ?? 'edit';

// Calculate total group usage (videos + miscellaneous)
$stmt = $conn->prepare("SELECT COALESCE(SUM(video_size),0) FROM Video WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$stmt->bind_result($groupVideoBytes);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COALESCE(SUM(miscellaneous_size),0) FROM Miscellaneous WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$stmt->bind_result($groupMiscBytes);
$stmt->fetch();
$stmt->close();

$upload_size = $_FILES['resource_file']['size'];
$groupTotalBytes = $groupVideoBytes + $groupMiscBytes + $upload_size;
$groupLimitBytes = 10 * 1048576; // 10 MB

if ($groupTotalBytes > $groupLimitBytes) {
    $_SESSION['upload_error'] = "Upload failed: This group's total resource usage exceeds 10MB. The file was not saved.";
    header("Location: groupdetail.php?groupId=$groupId");
    exit;
}

// Check personal usage (videos + miscellaneous)
$stmt = $conn->prepare("SELECT COALESCE(SUM(video_size),0) FROM Video WHERE ownerId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$stmt->bind_result($userVideoBytes);
$stmt->fetch();
$stmt->close();

$stmt = $conn->prepare("SELECT COALESCE(SUM(miscellaneous_size),0) FROM Miscellaneous WHERE ownerId = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$stmt->bind_result($userMiscBytes);
$stmt->fetch();
$stmt->close();

$personalTotalBytes = $userVideoBytes + $userMiscBytes + $upload_size;
$personalLimitBytes = 10 * 1048576; // 10 MB

if ($personalTotalBytes > $personalLimitBytes) {
    $_SESSION['upload_error'] = "Upload failed: Your total data usage exceeds limit. The file was not saved.";
    header("Location: groupdetail.php?groupId=$groupId");
    exit;
}

if ($type === 'video') {
    $ext = pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION);
    $filename = uniqid('video_', true) . '.' . $ext;
    $target = __DIR__ . '/videos/' . $filename;
    move_uploaded_file($_FILES['resource_file']['tmp_name'], $target);
    $video_link = '/videos/' . $filename;
    $video_size = $_FILES['resource_file']['size'];

    // Insert into Video
    $stmt = $conn->prepare("INSERT INTO Video (title, description, ownerId, video_link, groupId, video_size) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisii", $name, $description, $userId, $video_link, $groupId, $video_size);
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

} elseif ($type === 'miscellaneous') {
    $ext = pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION);
    $filename = uniqid('miscellaneous_', true) . '.' . $ext;
    $target = __DIR__ . '/miscellaneous/' . $filename;
    move_uploaded_file($_FILES['resource_file']['tmp_name'], $target);
    $miscellaneous_link = '/miscellaneous/' . $filename;
    $miscellaneous_size = $_FILES['resource_file']['size'];

    // Insert into miscellaneous
    $stmt = $conn->prepare("INSERT INTO miscellaneous (title, description, ownerId, miscellaneous_link, groupId, miscellaneous_size) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssisii", $name, $description, $userId, $miscellaneous_link, $groupId, $miscellaneous_size);
    $stmt->execute();
    $miscellaneousId = $stmt->insert_id;
    $stmt->close();

    // Insert into GroupResource
    $stmt = $conn->prepare("INSERT INTO GroupResource (name, type, uploadedById, groupId, permission) VALUES (?, 'miscellaneous', ?, ?, ?)");
    $stmt->bind_param("siis", $name, $userId, $groupId, $permission);
    $stmt->execute();
    $resourceId = $stmt->insert_id;
    $stmt->close();

    // Link miscellaneous to GroupResource
    $stmt = $conn->prepare("UPDATE miscellaneous SET groupResourceId = ? WHERE miscellaneousId = ?");
    $stmt->bind_param("ii", $resourceId, $miscellaneousId);
    $stmt->execute();
    $stmt->close();
}

header("Location: groupdetail.php?groupId=$groupId");
exit;
?>