<?php
session_start();
$userId = $_SESSION['user_id'] ?? 0;
if ($userId) {
    unset($_SESSION['show_warning_for_user_' . $userId]);
}