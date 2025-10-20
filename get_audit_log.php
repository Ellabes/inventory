<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    $sql = "SELECT al.*, u.username 
            FROM audit_log al 
            LEFT JOIN users u ON al.user_id = u.id 
            ORDER BY al.timestamp DESC 
            LIMIT 100";
    $stmt = $pdo->query($sql);
    $audit_log = $stmt->fetchAll();
    
    echo json_encode($audit_log);
} catch (Exception $e) {
    error_log("Error fetching audit log: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch audit log']);
}
?>