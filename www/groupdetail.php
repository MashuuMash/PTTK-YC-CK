<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\groupdetail.php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$groupId = isset($_GET['groupId']) ? (int)$_GET['groupId'] : 0;

// Get group info
$stmt = $conn->prepare("SELECT * FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group) die("Group not found");

// Get members
$stmt = $conn->prepare("SELECT u.userId, u.name, gm.permission FROM GroupMember gm JOIN User u ON gm.userId = u.userId WHERE gm.groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Group Detail</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2><?= htmlspecialchars($group['name']) ?> (ID: <?= $group['groupId'] ?>)</h2>
    <p>Created by: <?= htmlspecialchars($group['createdById']) ?></p>
    <h4>Members</h4>
    <ul class="list-group">
        <?php foreach ($members as $member): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <?= htmlspecialchars($member['name']) ?> (<?= $member['permission'] ?>)
            </li>
        <?php endforeach; ?>
    </ul>
    <a href="group.php" class="btn btn-secondary mt-3">Back to Groups</a>
</div>
</body>
</html>