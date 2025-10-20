<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['itemName'];
    $category = $_POST['itemCategory'];
    $current_stock = $_POST['currentStock'];
    $min_stock = $_POST['minStock'];
    $unit_price = $_POST['unitPrice'];
    
    try {
        $pdo->beginTransaction();
        
        // Insert new item
        $stmt = $pdo->prepare("INSERT INTO inventory_items (name, category, current_stock, min_stock, unit_price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $category, $current_stock, $min_stock, $unit_price]);
        $item_id = $pdo->lastInsertId();
        
        // Add initial stock transaction
        $trans_stmt = $pdo->prepare("INSERT INTO transactions (item_id, type, quantity, supplier, user_id) VALUES (?, 'in', ?, 'Initial Stock', ?)");
        $trans_stmt->execute([$item_id, $current_stock, $_SESSION['user_id']]);
        
        // Log the action
        $log_stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, 'item_added', ?, ?)");
        $log_stmt->execute([$_SESSION['user_id'], "Added new item: $name", $_SERVER['REMOTE_ADDR']]);
        
        $pdo->commit();
        
        echo json_encode(['success' => true, 'message' => 'Item added successfully!']);
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error adding item: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to add item: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>