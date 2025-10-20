<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_id = $_POST['itemId'];
    $quantity = $_POST['quantity'];
    $supplier = $_POST['supplier'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    try {
        $pdo->beginTransaction();
        
        // Update inventory stock
        $update_stmt = $pdo->prepare("UPDATE inventory_items SET current_stock = current_stock + ? WHERE id = ?");
        $update_stmt->execute([$quantity, $item_id]);
        
        // Record transaction
        $trans_stmt = $pdo->prepare("INSERT INTO transactions (item_id, type, quantity, supplier, notes, user_id) VALUES (?, 'in', ?, ?, ?, ?)");
        $trans_stmt->execute([$item_id, $quantity, $supplier, $notes, $_SESSION['user_id']]);
        
        // Log the action
        $item_stmt = $pdo->prepare("SELECT name FROM inventory_items WHERE id = ?");
        $item_stmt->execute([$item_id]);
        $item = $item_stmt->fetch();
        
        $log_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, 'stock_adjusted', ?, ?)");
        $log_stmt->execute([$_SESSION['user_id'], "Restocked {$quantity} units of {$item['name']}", $_SERVER['REMOTE_ADDR']]);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Stock updated successfully!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error restocking item: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to update stock']);
    }
}
?>