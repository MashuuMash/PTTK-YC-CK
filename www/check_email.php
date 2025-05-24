<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Only POST allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$email = trim($data['email'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email format']);
    exit;
}

$stmt = executeQuery($conn, "SELECT id FROM account WHERE email = ?", [$email]);
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    echo json_encode(['exists' => true, 'user_id' => $user['id']]);
} else {
    echo json_encode(['exists' => false]);
}
