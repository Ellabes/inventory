<?php
require_once 'config.php';
session_start();

// Set JSON header first
header('Content-Type: application/json');

// Function to send JSON response and exit
function sendResponse($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    sendResponse(false, 'Unauthorized - Admin access required');
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Invalid request method');
}

// Get and validate POST data
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? $_POST['password'] : '';
$role = isset($_POST['role']) ? $_POST['role'] : '';

// Validate inputs
if (empty($username) || empty($password) || empty($role)) {
    sendResponse(false, 'All fields are required');
}

// Validate password strength
if (strlen($password) < 6) {
    sendResponse(false, 'Password must be at least 6 characters long');
}

// Validate username format
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    sendResponse(false, 'Username can only contain letters, numbers, and underscores');
}

try {
    // Check if username already exists
    $check_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check_stmt->execute([$username]);
    if ($check_stmt->fetch()) {
        sendResponse(false, 'Username already exists');
    }
    
    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    if (!$hashed_password) {
        throw new Exception("Password hashing failed");
    }
    
    // Insert new user with hashed password
    $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
    $result = $stmt->execute([$username, $hashed_password, $role]);
    
    if (!$result) {
        throw new Exception("Failed to insert user into database");
    }
    
    $new_user_id = $pdo->lastInsertId();
    
    // Log the action
    $log_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, 'user_added', ?, ?)");
    $log_details = "Added new user: {$username} ({$role})";
    $log_stmt->execute([$_SESSION['user_id'], $log_details, $_SERVER['REMOTE_ADDR']]);
    
    sendResponse(true, 'User added successfully!');
    
} catch (Exception $e) {
    $error_message = $e->getMessage();
    
    // Provide specific error messages
    if (strpos($error_message, 'Duplicate entry') !== false || strpos($error_message, '1062') !== false) {
        sendResponse(false, 'Username already exists');
    } else {
        sendResponse(false, 'Database error: ' . $error_message);
    }
}
?>