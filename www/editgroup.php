<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\editgroup.php
session_start();
require_once 'admin/db.php';

if (!isset($_SESSION['user_id'])) die("Not logged in");

$groupId = isset($_GET['groupId']) ? (int)$_GET['groupId'] : 0;

// Fetch group
$stmt = $conn->prepare("SELECT * FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group || $group['createdById'] != $_SESSION['user_id']) die("Unauthorized");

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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Group</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Edit Group</h2>
    <form method="POST">
        <div class="mb-3">
            <label for="name" class="form-label">Group Name</label>
            <input type="text" class="form-control" name="name" id="name" value="<?= htmlspecialchars($group['name']) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Save</button>
        <a href="groupdetail.php?groupId=<?= $groupId ?>" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>