<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

try {
    $sql = "SELECT t.*, i.name as item_name, u.username 
            FROM transactions t 
            JOIN inventory_items i ON t.item_id = i.id 
            LEFT JOIN users u ON t.user_id = u.id 
            ORDER BY t.transaction_date DESC";
    $stmt = $pdo->query($sql);
    $transactions = $stmt->fetchAll();
    
    echo json_encode($transactions);
} catch (Exception $e) {
    error_log("Error fetching transactions: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch transactions']);
}
?>