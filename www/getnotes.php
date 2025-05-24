<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$userId = $_SESSION['account_id'] ?? 0;

if (!$userId) {
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

// Fetch only basic info needed for the share modal
$stmt = executeQuery($conn,
    "SELECT id, title FROM note WHERE account_id = ? ORDER BY date_modified DESC",
    [$userId]
);
$notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode(['notes' => $notes]);
