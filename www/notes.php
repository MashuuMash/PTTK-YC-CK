<?php
session_start();
require_once 'db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'verify_password') {
    $note_id = $_GET['id'] ?? 0;
    $data = json_decode(file_get_contents('php://input'), true);
    $password = $data['password'] ?? '';
    $stmt = executeQuery($conn, "SELECT lock_password_hash FROM note WHERE id = ? AND account_id = ?", [$note_id, $_SESSION['account_id']]);
    $row = $stmt->get_result()->fetch_assoc();

    if ($row && password_verify($password, $row['lock_password_hash'])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Incorrect password']);
    }
    exit;
}
try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            if (isset($_GET['id'])) {
                //Fetch a single note by ID
                $note_id = $_GET['id'];
                $stmt = executeQuery($conn, "SELECT * FROM note WHERE id = ?", [$note_id]);
                $note = $stmt->get_result()->fetch_assoc();
                if ($note) {
                    //Attach label IDs to the note
                    $labelStmt = executeQuery(
                        $conn,
                        "SELECT label_id FROM note_label WHERE note_id = ? AND user_id = ?",
                        [$note_id, $_SESSION['account_id']]
                    );
                    $labels = [];
                    $result = $labelStmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        $labels[] = (int) $row['label_id'];
                    }
                    $note['labels'] = $labels;
                    $labelStmt->close();

                    unset($note['lock_password_hash']);
                    echo json_encode($note);
                } else {
                    echo json_encode(['error' => 'Note not found']);
                }
                exit;
            } else {
                //Fetch all notes for current user
                $stmt = executeQuery(
                    $conn,
                    "SELECT n.*
                     FROM note n
                     WHERE n.account_id = ?
                     ORDER BY n.is_pinned DESC, n.date_modified DESC",
                    [$_SESSION['account_id']]
                );
                $notes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

                //Attach label IDs to each note
                foreach ($notes as &$note) {
                    $noteId = $note['id'];
                    $labelStmt = executeQuery(
                        $conn,
                        "SELECT label_id FROM note_label WHERE note_id = ? AND user_id = ?",
                        [$noteId, $_SESSION['account_id']]
                    );
                    $labels = [];
                    $result = $labelStmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        $labels[] = (int) $row['label_id'];
                    }
                    $note['labels'] = $labels;
                    $labelStmt->close();
                }
                unset($note);

                echo json_encode($notes);
            }
            break;

        case 'POST': //Create or update a note
        case 'PUT':
            $data = json_decode(file_get_contents('php://input'), true);

            $note_id = $data['id'] ?? null;
            $title = $data['title'] ?? '';
            $content = $data['content'] ?? '';
            $labels = $data['labels'] ?? [];
            $is_pinned = isset($data['is_pinned']) ? (int) $data['is_pinned'] : 0;

            //Lock/Password logic
            $is_locked = isset($data['is_locked']) ? (int) $data['is_locked'] : null;
            $lock_password = $data['lock_password'] ?? null;
            $action = $data['action'] ?? null;

            //Change password action
            if ($action === 'change_password') {
                $old_password = $data['old_password'] ?? '';
                $new_password = $data['new_password'] ?? '';
                $stmt = executeQuery($conn, "SELECT lock_password_hash FROM note WHERE id = ? AND account_id = ?", [$note_id, $_SESSION['account_id']]);
                $row = $stmt->get_result()->fetch_assoc();
                if (!$row || !password_verify($old_password, $row['lock_password_hash'])) {
                    echo json_encode(['success' => false, 'message' => 'Current password incorrect']);
                    exit;
                }
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                executeQuery($conn, "UPDATE note SET lock_password_hash = ? WHERE id = ? AND account_id = ?", [$new_hash, $note_id, $_SESSION['account_id']]);
                echo json_encode(['success' => true]);
                exit;
            }

            //Enable or disable lock
            if (is_numeric($note_id) && $note_id > 0) {
                //Update existing note
                $updateFields = "title = ?, content = ?, is_pinned = ?, date_modified = NOW()";
                $params = [$title, $content, $is_pinned];

                if ($is_locked !== null) {
                    $updateFields .= ", is_locked = ?";
                    $params[] = $is_locked;
                    if ($is_locked && $lock_password) {
                        $updateFields .= ", lock_password_hash = ?";
                        $params[] = password_hash($lock_password, PASSWORD_DEFAULT);
                    } elseif (!$is_locked && $lock_password) {
                        //Verify password before disabling
                        $stmt = executeQuery($conn, "SELECT lock_password_hash FROM note WHERE id = ? AND account_id = ?", [$note_id, $_SESSION['account_id']]);
                        $row = $stmt->get_result()->fetch_assoc();
                        if (!$row || !password_verify($lock_password, $row['lock_password_hash'])) {
                            echo json_encode(['success' => false, 'message' => 'Password incorrect']);
                            exit;
                        }
                        $updateFields .= ", lock_password_hash = NULL";
                    }
                }

                $params[] = $note_id;

                $stmt = executeQuery(
                    $conn,
                    "UPDATE note SET $updateFields WHERE id = ?",
                    $params
                );
            } else {
                //Create new note
                $stmt = executeQuery(
                    $conn,
                    "INSERT INTO note (account_id, title, content, is_pinned, date_modified)
                     VALUES (?, ?, ?, ?, NOW())",
                    [$_SESSION['account_id'], $title, $content, $is_pinned]
                );
                $note_id = $stmt->insert_id;
            }

            if ($note_id !== null) {
                //Clear existing labels for this note and user
                executeQuery(
                    $conn,
                    "DELETE FROM note_label WHERE note_id = ? AND user_id = ?",
                    [$note_id, $_SESSION['account_id']]
                );

                //Insert new label relations
                foreach ($labels as $label_id) {
                    //Make sure label_id is int and > 0
                    $label_id = (int) $label_id;
                    if ($label_id <= 0)
                        continue;

                    //Validate label belongs to user
                    $labelCheck = executeQuery(
                        $conn,
                        "SELECT id FROM label WHERE id = ? AND account_id = ?",
                        [$label_id, $_SESSION['account_id']]
                    );
                    if ($labelCheck->get_result()->num_rows === 0) {
                        continue;
                    }

                    executeQuery(
                        $conn,
                        "INSERT INTO note_label (note_id, label_id, user_id) VALUES (?, ?, ?)",
                        [$note_id, $label_id, $_SESSION['account_id']]
                    );
                }

                echo json_encode(['success' => true, 'id' => $note_id]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to save note']);
            }
            break;

        case 'DELETE':
            $note_id = $_GET['id'] ?? 0;
            $note_id = (int) $note_id;
            if ($note_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid note ID']);
                exit;
            }

            executeQuery(
                $conn,
                "DELETE FROM note WHERE id = ? AND account_id = ?",
                [$note_id, $_SESSION['account_id']]
            );
            echo json_encode(['success' => true]);
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
