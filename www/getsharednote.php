<?php
error_log("[DEBUG] Request method: " . $_SERVER['REQUEST_METHOD']);
session_start();
require_once 'db.php';
header('Content-Type: application/json');

$user_id = $_SESSION['account_id'] ?? 0;
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
    if (isset($_GET['note_id'])) {
        // Get recipients for a specific note shared BY the current user
        $note_id = intval($_GET['note_id']);

        $stmt = executeQuery($conn, "
            SELECT a.email,a.id, sn.can_edit
            FROM shared_note sn
            JOIN account a ON sn.shared_with_id = a.id
            WHERE sn.note_id = ? AND sn.owner_id = ?
        ", [$note_id, $user_id]);

        $recipients = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $recipients[] = $row;
        }

        echo json_encode(['recipients' => $recipients]);
    } else {
        // Get notes shared *with* the user
        $stmt = executeQuery($conn, "
            SELECT n.id, n.title, n.content, n.date_modified, 
                   sn.can_edit, sn.shared_at, a.email AS owner_email
            FROM shared_note sn
            JOIN note n ON sn.note_id = n.id
            JOIN account a ON sn.owner_id = a.id
            WHERE sn.shared_with_id = ?
            AND sn.owner_id != ?
        ", [$user_id, $user_id]);

        $notes = [];
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $notes[] = $row;
        }

        echo json_encode(['notes' => $notes]);
    }
    break;


    case 'POST':
    $input = json_decode(file_get_contents('php://input'), true);
    $note_id = $input['note_id'] ?? 0;
    $recipients = $input['recipients'] ?? [];

    if (!$note_id || !is_array($recipients)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    foreach ($recipients as $recipient) {
        $email = $recipient['email'] ?? null;
        $can_edit = isset($recipient['can_edit']) ? intval($recipient['can_edit']) : 1;

        if (!$email) continue;

        $stmt = executeQuery($conn, "SELECT id FROM account WHERE email = ?", [$email]);
        $row = $stmt->get_result()->fetch_assoc();

        if ($row) {
            $shared_with_id = $row['id'];
            executeQuery($conn, "
                INSERT INTO shared_note (note_id, owner_id, shared_with_id, can_edit)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE can_edit = VALUES(can_edit)
            ", [$note_id, $user_id, $shared_with_id, $can_edit]);
        }
    }

    echo json_encode(['success' => true]);
    break;


    case 'PUT':
    $input = json_decode(file_get_contents('php://input'), true);
    $note_id = $input['note_id'] ?? 0;
    $recipient_id = $input['recipient_id'] ?? 0;
    $can_edit = isset($input['can_edit']) ? intval($input['can_edit']) : 0;

    if (!$note_id || !$recipient_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    executeQuery($conn, "
        UPDATE shared_note SET can_edit = ?
        WHERE note_id = ? AND owner_id = ? AND shared_with_id = ?
    ", [$can_edit, $note_id, $user_id, $recipient_id]);

    echo json_encode(['success' => true]);
    break;


    case 'DELETE':
    $input = json_decode(file_get_contents('php://input'), true);
    $note_id = $input['note_id'] ?? 0;
    $recipient_id = $input['recipient_id'] ?? 0;


    if (!$note_id || !$recipient_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid input']);
        exit;
    }

    $stmt = executeQuery($conn, "
        DELETE FROM shared_note 
        WHERE note_id = ? AND owner_id = ? AND shared_with_id = ?
    ", [$note_id, $user_id, $recipient_id]);

    if ($stmt && $stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Nothing was deleted.']);
    }

    break;




    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method Not Allowed']);
}
