<?php
require_once 'db.php';
header('Content-Type: application/json');

session_start();

if (!isset($_SESSION['account_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$account_id = $_SESSION['account_id'];

try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            $stmt = $conn->prepare("SELECT * FROM label WHERE account_id = ?");
            $stmt->bind_param("i", $account_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $labels = $result->fetch_all(MYSQLI_ASSOC);
            echo json_encode(['labels' => $labels]);
            break;
            
        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            $name = trim($data['name']);
            
            if (empty($name)) {
                throw new Exception("Label name cannot be empty");
            }
            
            $stmt = $conn->prepare("INSERT INTO label (account_id, name) VALUES (?, ?)");
            $stmt->bind_param("is", $account_id, $name);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'label_id' => $stmt->insert_id]);
            break;
            
        case 'PUT':
            $data = json_decode(file_get_contents('php://input'), true);
            $label_id = $data['id'];
            $name = trim($data['name']);
            
            $stmt = $conn->prepare("UPDATE label SET name = ? WHERE id = ? AND account_id = ?");
            $stmt->bind_param("sii", $name, $label_id, $account_id);
            $stmt->execute();
            
            echo json_encode(['success' => $stmt->affected_rows > 0]);
            break;
            
        case 'DELETE':
            $label_id = $_GET['id'];
            $stmt = $conn->prepare("DELETE FROM label WHERE id = ? AND account_id = ?");
            $stmt->bind_param("ii", $label_id, $account_id);
            $stmt->execute();
            
            echo json_encode(['success' => $stmt->affected_rows > 0]);
            break;
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
?>