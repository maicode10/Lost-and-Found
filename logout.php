<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

startSecureSession();

if (isLoggedIn()) {
    $conn = getConnection();
    logAudit($conn, $_SESSION['user_id'], 'LOGOUT', 'users', $_SESSION['user_id'], 'User logged out');
    $conn->close();
}

// Destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

header('Location: login.php?msg=You have been logged out successfully.');
exit();
?>