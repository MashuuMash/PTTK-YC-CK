<?php
session_start();
require_once 'admin/db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['report_type'])) {
    $type = $_POST['report_type'];
    $targetId = (int)$_POST['target_id'];
    $reason = trim($_POST['report_reason']);
    $userId = $_SESSION['user_id'];

    if ($type === 'video') {
        $stmt = $conn->prepare("INSERT INTO ReportedVideo (videoId, reporterId, reason) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $targetId, $userId, $reason);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    } elseif ($type === 'feedback') {
        $stmt = $conn->prepare("INSERT INTO ReportedFeedback (feedbackId, reporterId, reason) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $targetId, $userId, $reason);
        $success = $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => $success]);
        exit;
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid report type']);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
exit;