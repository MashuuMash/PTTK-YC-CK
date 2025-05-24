<?php

session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = $_SESSION['account_id'] ?? 0;

if ($user_id === 0) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$stmt = executeQuery($conn, "
    SELECT note_id
    FROM shared_note
    WHERE owner_id = ?
", [$user_id]);

$note_ids = [];
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $note_ids[] = (int) $row['note_id'];
}

echo json_encode(['note_ids' => $note_ids]);
