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
    $recipient = $_POST['recipient'];
    $department = $_POST['department'];
    
    try {
        $pdo->beginTransaction();
        
        // Check current stock
        $check_stmt = $pdo->prepare("SELECT current_stock, name FROM inventory_items WHERE id = ?");
        $check_stmt->execute([$item_id]);
        $item = $check_stmt->fetch();
        
        if ($item['current_stock'] < $quantity) {
            throw new Exception("Insufficient stock. Available: {$item['current_stock']}");
        }
        
        // Update inventory stock
        $update_stmt = $pdo->prepare("UPDATE inventory_items SET current_stock = current_stock - ? WHERE id = ?");
        $update_stmt->execute([$quantity, $item_id]);
        
        // Record transaction
        $trans_stmt = $pdo->prepare("INSERT INTO transactions (item_id, type, quantity, recipient, department, user_id) VALUES (?, 'out', ?, ?, ?, ?)");
        $trans_stmt->execute([$item_id, $quantity, $recipient, $department, $_SESSION['user_id']]);
        
        // Log the action
        $log_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, 'stock_adjusted', ?, ?)");
        $log_stmt->execute([$_SESSION['user_id'], "Issued {$quantity} units of {$item['name']} to {$recipient} ({$department})", $_SERVER['REMOTE_ADDR']]);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Item issued successfully!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error issuing item: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
?>