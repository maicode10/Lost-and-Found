<?php
require_once __DIR__ . '/db.php';

function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn() {
    startSecureSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php?msg=Please login to continue.');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['user_role'] !== 'admin') {
        header('Location: dashboard.php?error=Access denied. Admin only.');
        exit();
    }
}

function loginUser($username, $password) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id, username, email, full_name, password, role FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            startSecureSession();
            session_regenerate_id(true);
            $_SESSION['user_id']    = $user['id'];
            $_SESSION['username']   = $user['username'];
            $_SESSION['full_name']  = $user['full_name'];
            $_SESSION['user_role']  = $user['role'];
            $_SESSION['email']      = $user['email'];

            // Audit log
            logAudit($conn, $user['id'], 'LOGIN', 'users', $user['id'], 'User logged in');
            $conn->close();
            return ['success' => true, 'role' => $user['role']];
        }
    }
    $conn->close();
    return ['success' => false, 'message' => 'Invalid username/email or password.'];
}

function registerUser($data) {
    $conn = getConnection();

    // Check duplicate
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $data['username'], $data['email']);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $conn->close();
        return ['success' => false, 'message' => 'Username or email already exists.'];
    }

    $hashed = password_hash($data['password'], PASSWORD_BCRYPT);
    $stmt = $conn->prepare("INSERT INTO users (username, email, password, full_name, role) VALUES (?, ?, ?, ?, 'user')");
    $stmt->bind_param("ssss", $data['username'], $data['email'], $hashed, $data['full_name']);

    if ($stmt->execute()) {
        $newId = $conn->insert_id;
        logAudit($conn, $newId, 'REGISTER', 'users', $newId, 'New user registered');
        $conn->close();
        return ['success' => true];
    }

    $conn->close();
    return ['success' => false, 'message' => 'Registration failed. Please try again.'];
}

function logAudit($conn, $userId, $action, $table, $recordId, $details) {
    $stmt = $conn->prepare("INSERT INTO audit_log (user_id, action, table_name, record_id, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issis", $userId, $action, $table, $recordId, $details);
    $stmt->execute();
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function getCurrentUser() {
    startSecureSession();
    return [
        'id'        => $_SESSION['user_id']   ?? null,
        'username'  => $_SESSION['username']  ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['user_role'] ?? 'user',
        'email'     => $_SESSION['email']     ?? '',
    ];
}
?>