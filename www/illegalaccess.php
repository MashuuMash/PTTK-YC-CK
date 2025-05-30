<?php
function report_illegal_access($conn, $userId, $userName, $pageName, $extra = '') {
    $content = "Illegal access tracked: user $userName (ID: $userId) tried to access $pageName";
    if ($extra) $content .= " ($extra)";
    $stmt = $conn->prepare("INSERT INTO ReportedUser (userId, content) VALUES (?, ?)");
    $stmt->bind_param("is", $userId, $content);
    $stmt->execute();
    $stmt->close();
}