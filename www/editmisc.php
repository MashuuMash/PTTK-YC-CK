<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resourceId = (int)($_POST['resourceId'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $permission = $_POST['permission'] ?? 'read';

    // Get misc info and check permission
    $stmt = $conn->prepare("
        SELECT m.ownerId, m.miscellaneous_link
        FROM miscellaneous m
        JOIN GroupResource gr ON m.groupResourceId = gr.resourceId
        WHERE gr.resourceId = ?
    ");
    $stmt->bind_param("i", $resourceId);
    $stmt->execute();
    $stmt->bind_result($ownerId, $misc_link);
    $stmt->fetch();
    $stmt->close();

    // Only allow owner or group owner or (edit permission in group and resource)
    $allow = false;
    // Get groupId and createdById
    $stmt = $conn->prepare("
        SELECT gr.groupId, g.createdById, gr.permission
        FROM GroupResource gr
        JOIN `Group` g ON gr.groupId = g.groupId
        WHERE gr.resourceId = ?
    ");
    $stmt->bind_param("i", $resourceId);
    $stmt->execute();
    $stmt->bind_result($groupId, $createdById, $resourcePerm);
    $stmt->fetch();
    $stmt->close();

    if ($_SESSION['user_id'] == $ownerId || $_SESSION['user_id'] == $createdById) {
        $allow = true;
    } else {
        // Check if user is group member with edit and resource is edit
        $stmt = $conn->prepare("SELECT permission FROM GroupMember WHERE groupId = ? AND userId = ?");
        $stmt->bind_param("ii", $groupId, $_SESSION['user_id']);
        $stmt->execute();
        $stmt->bind_result($memberPerm);
        $stmt->fetch();
        $stmt->close();
        if ($memberPerm == 'edit' && $resourcePerm == 'edit') $allow = true;
    }

    if (!$allow) die("Unauthorized");

    // Update GroupResource
    $stmt = $conn->prepare("UPDATE GroupResource SET name = ?, permission = ? WHERE resourceId = ?");
    $stmt->bind_param("ssi", $name, $permission, $resourceId);
    $stmt->execute();
    $stmt->close();

    // Update miscellaneous
    $stmt = $conn->prepare("UPDATE miscellaneous SET title = ?, description = ? WHERE groupResourceId = ?");
    $stmt->bind_param("ssi", $name, $description, $resourceId);
    $stmt->execute();
    $stmt->close();

    // Handle file replace
    if (isset($_FILES['resource_file']) && $_FILES['resource_file']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['resource_file']['name'], PATHINFO_EXTENSION);
        $filename = uniqid('miscellaneous_', true) . '.' . $ext;
        $target = __DIR__ . '/miscellaneous/' . $filename;
        if (!is_dir(__DIR__ . '/miscellaneous/')) mkdir(__DIR__ . '/miscellaneous/', 0755, true);
        move_uploaded_file($_FILES['resource_file']['tmp_name'], $target);
        $miscellaneous_link = '/miscellaneous/' . $filename;
        $miscellaneous_size = $_FILES['resource_file']['size'];

        // Optionally delete old file
        if ($misc_link && file_exists(__DIR__ . $misc_link)) {
            @unlink(__DIR__ . $misc_link);
        }

        $stmt = $conn->prepare("UPDATE miscellaneous SET miscellaneous_link = ?, miscellaneous_size = ? WHERE groupResourceId = ?");
        $stmt->bind_param("sii", $miscellaneous_link, $miscellaneous_size, $resourceId);
        $stmt->execute();
        $stmt->close();
    }

}
?>