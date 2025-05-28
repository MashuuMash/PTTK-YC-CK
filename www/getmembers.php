<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\getmembers.php
session_start();
require_once 'admin/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$groupId = isset($_GET['groupId']) ? (int)$_GET['groupId'] : 0;

$stmt = $conn->prepare("SELECT u.userId, u.name, u.email, gm.permission FROM GroupMember gm JOIN User u ON gm.userId = u.userId WHERE gm.groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$result = $stmt->get_result();
$members = [];
while ($row = $result->fetch_assoc()) {
    $members[] = $row;
}
$stmt->close();

echo json_encode(['success' => true, 'members' => $members]);