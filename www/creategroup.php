<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\creategroup.php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $createdById = $_SESSION['user_id'];
    if ($name) {
        $stmt = $conn->prepare("INSERT INTO `Group` (name, createdById) VALUES (?, ?)");
        $stmt->bind_param("si", $name, $createdById);
        $stmt->execute();
        $groupId = $conn->insert_id;
        // Add creator as member with 'owner' permission
        $stmt = $conn->prepare("INSERT INTO GroupMember (groupId, userId, permission) VALUES (?, ?, 'owner')");
        $stmt->bind_param("ii", $groupId, $createdById);
        $stmt->execute();
        header("Location: groupdetail.php?groupId=$groupId");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Group</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Create Group</h2>
    <form method="POST">
        <div class="mb-3">
            <label for="name" class="form-label">Group Name</label>
            <input type="text" class="form-control" name="name" id="name" required>
        </div>
        <button type="submit" class="btn btn-primary">Create</button>
        <a href="group.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>