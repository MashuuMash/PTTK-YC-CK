<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $videoId = (int)($_POST['videoId'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $permission = $_POST['permission'] ?? 'read';

    // Get video info and group/resource info
    $stmt = $conn->prepare("
        SELECT v.ownerId, v.video_link, v.groupId, v.groupResourceId, g.createdById
        FROM Video v
        JOIN `Group` g ON v.groupId = g.groupId
        WHERE v.videoId = ?
    ");
    $stmt->bind_param("i", $videoId);
    $stmt->execute();
    $stmt->bind_result($ownerId, $video_link, $groupId, $groupResourceId, $createdById);
    $stmt->fetch();
    $stmt->close();

    // Permission check: group owner, video owner, or (group member with edit and resource is edit)
    $allow = false;
    if ($_SESSION['user_id'] == $createdById || $_SESSION['user_id'] == $ownerId) {
        $allow = true;
    } else {
        $stmt = $conn->prepare("SELECT permission FROM GroupMember WHERE groupId = ? AND userId = ?");
        $stmt->bind_param("ii", $groupId, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->bind_result($memberPerm);
        $stmt->fetch();
        $stmt->close();

        // Get resource permission
        $stmt = $conn->prepare("SELECT permission FROM GroupResource WHERE resourceId = ?");
        $stmt->bind_param("i", $groupResourceId);
        $stmt->execute();
        $stmt->bind_result($resourcePerm);
        $stmt->fetch();
        $stmt->close();

        if ($memberPerm === 'edit' && $resourcePerm === 'edit') $allow = true;
    }

    if (!$allow) {
        http_response_code(403);
        echo "Unauthorized";
        exit;
    }

    // Update Video
    $stmt = $conn->prepare("UPDATE Video SET title = ?, description = ?, updated_at = NOW() WHERE videoId = ?");
    $stmt->bind_param("ssi", $title, $description, $videoId);
    $stmt->execute();
    $stmt->close();

    // Update GroupResource permission if allowed
    if (isset($_POST['permission'])) {
        $stmt = $conn->prepare("UPDATE GroupResource SET permission = ? WHERE resourceId = ?");
        $stmt->bind_param("si", $permission, $groupResourceId);
        $stmt->execute();
        $stmt->close();
    }

    // Handle file replace
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('video_', true) . '.' . $ext;
        $target = __DIR__ . '/videos/' . $filename;
        if (!is_dir(__DIR__ . '/videos/')) mkdir(__DIR__ . '/videos/', 0755, true);
        move_uploaded_file($_FILES['video_file']['tmp_name'], $target);
        $video_link_new = '/videos/' . $filename;
        $video_size = $_FILES['video_file']['size'];

        // Optionally delete old file
        $oldFile = $_SERVER['DOCUMENT_ROOT'] . $video_link;
        if ($video_link && file_exists($oldFile)) {
            @unlink($oldFile);
        }

        $stmt = $conn->prepare("UPDATE Video SET video_link = ?, video_size = ? WHERE videoId = ?");
        $stmt->bind_param("sii", $video_link_new, $video_size, $videoId);
        $stmt->execute();
        $stmt->close();
    }

    echo "OK";
    exit;
}
?>