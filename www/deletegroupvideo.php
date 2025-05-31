<?php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resourceId = (int)($_POST['resourceId'] ?? 0);

    // Get misc info and group info
    $stmt = $conn->prepare("
        SELECT m.ownerId, m.miscellaneous_link, gr.groupId, g.createdById, gr.permission
        FROM miscellaneous m
        JOIN GroupResource gr ON m.groupResourceId = gr.resourceId
        JOIN `Group` g ON gr.groupId = g.groupId
        WHERE gr.resourceId = ?
    ");
    $stmt->bind_param("i", $resourceId);
    $stmt->execute();
    $stmt->bind_result($ownerId, $misc_link, $groupId, $createdById, $resourcePerm);
    $stmt->fetch();
    $stmt->close();

    // Permission check: group owner, misc owner, or (group member with edit and resource is edit)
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
        if ($memberPerm === 'edit' && $resourcePerm === 'edit') $allow = true;
    }

    if (!$allow) {
        http_response_code(403);
        echo "Unauthorized";
        exit;
    }

    // Delete the file (fix path)
    if ($misc_link) {
        $filePath = $_SERVER['DOCUMENT_ROOT'] . $misc_link;
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
    }

    // Delete from miscellaneous
    $stmt = $conn->prepare("DELETE FROM miscellaneous WHERE groupResourceId = ?");
    $stmt->bind_param("i", $resourceId);
    $stmt->execute();
    $stmt->close();

    // Delete from GroupResource
    $stmt = $conn->prepare("DELETE FROM GroupResource WHERE resourceId = ?");
    $stmt->bind_param("i", $resourceId);
    $stmt->execute();
    $stmt->close();

    header("Location: groupdetail.php?groupId=" . $groupId);
    exit;
}
?>