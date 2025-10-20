<?php
require_once 'config.php';

try {
    // Users table
    $sql_user = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'issuer') NOT NULL,
        status ENUM('active', 'inactive') DEFAULT 'active',
        last_login TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_user);
    echo "Users table created/verified successfully.<br>";

    // Inventory items table
    $sql_inventory = "CREATE TABLE IF NOT EXISTS inventory_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        category VARCHAR(50) NOT NULL,
        current_stock INT NOT NULL DEFAULT 0,
        min_stock INT NOT NULL DEFAULT 0,
        unit_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $pdo->exec($sql_inventory);
    echo "Inventory items table created/verified successfully.<br>";

    // Transactions table
    $sql_transactions = "CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        item_id INT NOT NULL,
        type ENUM('in', 'out') NOT NULL,
        quantity INT NOT NULL,
        recipient VARCHAR(100),
        supplier VARCHAR(100),
        department VARCHAR(50),
        notes TEXT,
        user_id INT NOT NULL,
        transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (item_id) REFERENCES inventory_items(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    $pdo->exec($sql_transactions);
    echo "Transactions table created/verified successfully.<br>";

    // Audit log table
    $sql_audit = "CREATE TABLE IF NOT EXISTS audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(50) NOT NULL,
        details TEXT,
        ip_address VARCHAR(45),
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql_audit);
    echo "Audit log table created/verified successfully.<br>";

    // Check if admin user exists
    $check_user = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = 'admin'");
    $check_user->execute();
    $user_count = $check_user->fetchColumn();

    if ($user_count == 0) {
        // Create new admin user with hashed password
        $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
        $insert_admin = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $insert_admin->execute(['admin', $hashed_password, 'admin']);
        echo "Default admin user created (username: admin, password: admin123).<br>";
    } else {
        // Update existing admin user password to hashed version
        $get_admin = $pdo->prepare("SELECT password FROM users WHERE username = 'admin'");
        $get_admin->execute();
        $admin = $get_admin->fetch();
        
        // Check if password is already hashed
        if (!password_verify('admin123', $admin['password'])) {
            $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
            $update_admin = $pdo->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
            $update_admin->execute([$hashed_password]);
            echo "Admin password updated to hashed version.<br>";
        } else {
            echo "Admin user already exists with hashed password.<br>";
        }
    }

    echo "Database setup completed successfully!";

} catch (Exception $e) {
    error_log("Database setup failed: " . $e->getMessage());
    die("Database setup failed: " . $e->getMessage());
}
?>