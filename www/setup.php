<?php
session_start();
require_once 'db.php';

$response = [
    'auth' => [
        'isLoggedIn' => false,
        'isVerified' => false,
        'account' => null
    ],
    'preferences' => [
        'font_size' => 'medium',
        'theme' => 'light-mode',
        'note_color' => 'default'
    ]
];

if (isset($_SESSION['account_id'])) {
    $stmt = $conn->prepare("SELECT * FROM account WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['account_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($user = $result->fetch_assoc()) {
        $response['auth']['isLoggedIn'] = true;
        $response['auth']['isVerified'] = (bool)$user['is_verified'];
        $response['auth']['account'] = $user;

        // Fetch preferences from the preference table
        $prefStmt = $conn->prepare("SELECT font_size, theme, note_color FROM preference WHERE account_id = ?");
        $prefStmt->bind_param('i', $_SESSION['account_id']);
        $prefStmt->execute();
        $prefResult = $prefStmt->get_result();
        if ($pref = $prefResult->fetch_assoc()) {
            // Map theme to your frontend class if needed
            $response['preferences'] = [
                'font_size' => $pref['font_size'] ?? 'medium',
                'theme' => ($pref['theme'] === 'dark' ? 'dark' : 'light'),
                'note_color' => $pref['note_color'] ?? 'default'
            ];
        }
    } else {
        // Account deleted, destroy session
        session_unset();
        session_destroy();
    }
}

header('Content-Type: application/json');
echo json_encode($response);
?>