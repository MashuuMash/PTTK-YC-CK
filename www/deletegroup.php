<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\deletegroup.php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$groupId = isset($_POST['groupId']) ? (int)$_POST['groupId'] : 0;

// Check ownership
$stmt = $conn->prepare("SELECT createdById FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group || $group['createdById'] != $_SESSION['user_id']) die("Unauthorized");

// Delete group
$stmt = $conn->prepare("DELETE FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();

header("Location: group.php");
exit;
?>