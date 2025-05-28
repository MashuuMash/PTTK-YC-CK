<?php
// filepath: d:\Code\PTTKYC\PTTK-YC-CK\www\addmember.php

session_start();
error_log("SESSION user_id: " . ($_SESSION['user_id'] ?? 'not set'));
require_once 'admin/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$groupId = (int)($data['groupId'] ?? 0);
$email = trim($data['email'] ?? '');
$permission = $data['permission'] ?? 'read';

// Only owner can add
$stmt = $conn->prepare("SELECT createdById FROM `Group` WHERE groupId = ?");
$stmt->bind_param("i", $groupId);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group || $group['createdById'] != $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Find user by email
$stmt = $conn->prepare("SELECT userId FROM User WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Add member
$stmt = $conn->prepare("INSERT IGNORE INTO GroupMember (groupId, userId, permission) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $groupId, $user['userId'], $permission);
$stmt->execute();
$stmt->close();

echo json_encode(['success' => true]);