<?php
include 'config.php';

header('Content-Type: application/json');

try {
    $sql = "SELECT * FROM inventory_items ORDER BY name";
    $stmt = $pdo->query($sql);
    $items = $stmt->fetchAll();
    
    echo json_encode($items);
} catch (Exception $e) {
    error_log("Error fetching inventory: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch inventory']);
}
?>