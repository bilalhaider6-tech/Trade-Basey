<?php
/**
 * One-time fix: recreates trading tables to match process_payment.php / process_transfer.php.
 * Open in browser: http://localhost/DBMS%20Project/fix_trading_schema.php
 * Keeps your registration users intact.
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli('localhost', 'root', '', 'test2');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$messages = [];

// Ensure registration table exists (from connect.php registration flow)
$reg = $conn->query("SHOW TABLES LIKE 'registration'");
if ($reg->num_rows === 0) {
    die('registration table missing. Register a user first or run database_setup.sql.');
}

// Drop dependent tables only (order matters)
foreach (['payment_details', 'bank_details', 'user_holdings', 'transactions'] as $table) {
    if ($conn->query("DROP TABLE IF EXISTS `$table`")) {
        $messages[] = "Dropped $table (if it existed).";
    } else {
        die('Error dropping ' . $table . ': ' . $conn->error);
    }
}

$sql_transactions = "CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    transaction_type ENUM('buy', 'sell') NOT NULL,
    item_type ENUM('stock', 'forex', 'index') NOT NULL,
    item_symbol VARCHAR(20) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    price_per_unit DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    INDEX idx_tx_user (user_email),
    CONSTRAINT fk_tx_user FOREIGN KEY (user_email) REFERENCES registration(email)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sql_holdings = "CREATE TABLE user_holdings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    item_type ENUM('stock', 'forex', 'index') NOT NULL,
    item_symbol VARCHAR(20) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    purchase_price DECIMAL(10,2) NOT NULL,
    UNIQUE KEY unique_holding (user_email, item_type, item_symbol),
    CONSTRAINT fk_hold_user FOREIGN KEY (user_email) REFERENCES registration(email)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sql_payment = "CREATE TABLE payment_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    payment_method ENUM('credit_card', 'debit_card', 'bank_transfer') NOT NULL,
    card_number VARCHAR(255),
    expiry_date VARCHAR(7),
    cvv VARCHAR(255),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    CONSTRAINT fk_pay_tx FOREIGN KEY (transaction_id) REFERENCES transactions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$sql_bank = "CREATE TABLE bank_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    bank_name VARCHAR(255),
    account_number VARCHAR(255),
    ifsc_code VARCHAR(20),
    account_holder_name VARCHAR(255),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    CONSTRAINT fk_bank_tx FOREIGN KEY (transaction_id) REFERENCES transactions(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

foreach (
    [
        'transactions' => $sql_transactions,
        'user_holdings' => $sql_holdings,
        'payment_details' => $sql_payment,
        'bank_details' => $sql_bank,
    ] as $name => $sql
) {
    if ($conn->query($sql)) {
        $messages[] = "Created table: $name.";
    } else {
        die("Error creating $name: " . $conn->error);
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trading tables fixed</title>
  <link rel="stylesheet" href="theme.css">
  <style>
    body { font-family: system-ui, sans-serif; max-width: 560px; margin: 3rem auto; padding: 2rem; background: #0a0f1a; color: #f1f5f9; }
    h1 { font-size: 1.35rem; margin-bottom: 1rem; color: #10b981; }
    li { margin: 0.35rem 0; color: #94a3b8; }
    a { color: #22d3ee; }
  </style>
</head>
<body>
  <h1>Trading database fixed</h1>
  <ul>
    <?php foreach ($messages as $m): ?>
      <li><?= htmlspecialchars($m) ?></li>
    <?php endforeach; ?>
  </ul>
  <p>You can buy and sell again. <a href="stocks.html">Go to stocks</a> · <a href="Login.html">Login</a></p>
</body>
</html>
