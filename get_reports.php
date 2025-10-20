<?php
require_once 'config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

try {
    // Low stock items
    $low_stock_sql = "SELECT * FROM inventory_items WHERE current_stock < min_stock ORDER BY (min_stock - current_stock) DESC";
    $low_stmt = $pdo->query($low_stock_sql);
    $lowStockItems = $low_stmt->fetchAll();
    
    // Category valuation
    $category_sql = "SELECT category, COUNT(*) as item_count, SUM(current_stock * unit_price) as total_value 
                    FROM inventory_items 
                    GROUP BY category";
    $category_stmt = $pdo->query($category_sql);
    $categoryValuation = $category_stmt->fetchAll();
    
    // Total inventory value
    $total_sql = "SELECT SUM(current_stock * unit_price) as total_value FROM inventory_items";
    $total_stmt = $pdo->query($total_sql);
    $totalInventoryValue = $total_stmt->fetchColumn() ?: 0;
    
    // Total transactions count
    $total_trans_sql = "SELECT COUNT(*) as total FROM transactions";
    $total_trans_stmt = $pdo->query($total_trans_sql);
    $totalTransactions = $total_trans_stmt->fetchColumn();
    
    // Most active department
    $dept_sql = "SELECT department, COUNT(*) as count 
                FROM transactions 
                WHERE department IS NOT NULL AND department != '' 
                GROUP BY department 
                ORDER BY count DESC 
                LIMIT 1";
    $dept_stmt = $pdo->query($dept_sql);
    $mostActiveDept = $dept_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Items issued this month
    $month_sql = "SELECT SUM(quantity) as total 
                 FROM transactions 
                 WHERE type = 'out' 
                 AND MONTH(transaction_date) = MONTH(CURRENT_DATE()) 
                 AND YEAR(transaction_date) = YEAR(CURRENT_DATE())";
    $month_stmt = $pdo->query($month_sql);
    $itemsIssuedThisMonth = $month_stmt->fetchColumn() ?: 0;
    
    echo json_encode([
        'lowStockItems' => $lowStockItems,
        'categoryValuation' => $categoryValuation,
        'totalInventoryValue' => $totalInventoryValue,
        'totalTransactions' => $totalTransactions,
        'mostActiveDept' => $mostActiveDept ? $mostActiveDept['department'] : '-',
        'itemsIssuedThisMonth' => $itemsIssuedThisMonth
    ]);
} catch (Exception $e) {
    error_log("Error fetching reports: " . $e->getMessage());
    echo json_encode(['error' => 'Failed to fetch reports']);
}
?>