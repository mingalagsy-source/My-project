<?php
session_start();
require_once 'includes/db.php';

if (isLoggedIn()) {
    logAction($conn, $_SESSION['user_id'], 'LOGOUT', 'User logged out', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
}

session_destroy();
redirect('login.php');
?>
