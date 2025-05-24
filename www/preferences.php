<?php
require_once 'setup.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $font_size = $_POST['font_size'];
    $theme = $_POST['theme'];
    $note_color = $_POST['note_color'];
    
    $stmt = executeQuery($conn,
        "INSERT INTO preference (account_id, font_size, theme, note_color) 
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE 
            font_size = VALUES(font_size),
            theme = VALUES(theme),
            note_color = VALUES(note_color)",
        [$_SESSION['account_id'], $font_size, $theme, $note_color]
    );
    
    // Update session
    $_SESSION['preferences'] = [
        'font_size' => $font_size,
        'theme' => $theme,
        'note_color' => $note_color
    ];
    
    header("Location: preferences.php?success=1");
    exit;
}

// Get current preferences
$stmt = executeQuery($conn,
    "SELECT font_size, theme, note_color FROM preference WHERE account_id = ?",
    [$_SESSION['account_id']]
);
$preferences = $stmt->get_result()->fetch_assoc();
$stmt->close();
?>
<!-- Preferences form HTML -->