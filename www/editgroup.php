<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\editgroup.php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

// Get groupId from POST (form submit) or GET (page load)
$groupId = isset($_POST['groupId']) ? (int)$_POST['groupId'] : (isset($_GET['groupId']) ? (int)$_GET['groupId'] : 0);

// Fetch group
$stmt = $conn->prepare("SELECT * FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group || $group['createdById'] != $_SESSION['user_id']) {
    die("Unauthorized");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    if ($name) {
        $stmt = $conn->prepare("UPDATE `Group` SET name = ? WHERE groupId = ?");
        $stmt->bind_param("si", $name, $groupId);
        $stmt->execute();
        header("Location: groupdetail.php?groupId=$groupId");
        exit;
    }
}
?>
