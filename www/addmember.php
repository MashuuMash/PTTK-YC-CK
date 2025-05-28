<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\addmember.php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$groupId = isset($_POST['groupId']) ? (int)$_POST['groupId'] : 0;
$userEmail = trim($_POST['email'] ?? '');
$permission = $_POST['permission'] ?? 'read';

// Only owner can add
$stmt = $conn->prepare("SELECT createdById FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group || $group['createdById'] != $_SESSION['user_id']) die("Unauthorized");

// Find user by email
$stmt = $conn->prepare("SELECT userId FROM User WHERE email = ?");
$stmt->bind_param("s", $userEmail);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) die("User not found");

// Add member
$stmt = $conn->prepare("INSERT IGNORE INTO GroupMember (groupId, userId, permission) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $groupId, $user['userId'], $permission);
$stmt->execute();

header("Location: groupdetail.php?groupId=$groupId");
exit;
?>