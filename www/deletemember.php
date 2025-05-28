<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\deletemember.php
session_start();
require_once 'admin/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$groupId = (int)($data['groupId'] ?? 0);
$userId = (int)($data['userId'] ?? 0);

// Only owner can remove
$stmt = $conn->prepare("SELECT createdById FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group || $group['createdById'] != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Remove member
$stmt = $conn->prepare("DELETE FROM GroupMember WHERE groupId = ? AND userId = ?");
$stmt->bind_param("ii", $groupId, $userId);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true]);