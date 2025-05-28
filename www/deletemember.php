<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\deletemember.php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$groupId = isset($_POST['groupId']) ? (int)$_POST['groupId'] : 0;
$userId = isset($_POST['userId']) ? (int)$_POST['userId'] : 0;

// Only owner can remove
$stmt = $conn->prepare("SELECT createdById FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group || $group['createdById'] != $_SESSION['user_id']) die("Unauthorized");

// Remove member
$stmt = $conn->prepare("DELETE FROM GroupMember WHERE groupId = ? AND userId = ?");
$stmt->bind_param("ii", $groupId, $userId);
$stmt->execute();

header("Location: groupdetail.php?groupId=$groupId");
exit;
?>