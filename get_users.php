<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $sql = "SELECT id, username, role, status, last_login, created_at FROM users ORDER BY created_at DESC";
    $stmt = $pdo->query($sql);
    $users = $stmt->fetchAll();
    
    echo json_encode($users);
} catch (Exception $e) {
    error_log("Error fetching users: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch users']);
}
?>