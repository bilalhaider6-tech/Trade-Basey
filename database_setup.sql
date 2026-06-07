-- TradeBase — required tables only (matches process_payment.php / process_transfer.php)
CREATE DATABASE IF NOT EXISTS test2;
USE test2;

DROP TABLE IF EXISTS payment_details;
DROP TABLE IF EXISTS bank_details;
DROP TABLE IF EXISTS user_holdings;
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS accounts;
DROP TABLE IF EXISTS payment_methods;
DROP TABLE IF EXISTS stock_transactions;
DROP TABLE IF EXISTS stock_holdings;
DROP TABLE IF EXISTS registration;

CREATE TABLE registration (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstName VARCHAR(50) NOT NULL,
    lastName VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    number VARCHAR(15) NOT NULL,
    password VARCHAR(255) NOT NULL,
    gender CHAR(1),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE transactions (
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
    FOREIGN KEY (user_email) REFERENCES registration(email) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE user_holdings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_email VARCHAR(255) NOT NULL,
    item_type ENUM('stock', 'forex', 'index') NOT NULL,
    item_symbol VARCHAR(20) NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
    purchase_price DECIMAL(10,2) NOT NULL,
    UNIQUE KEY unique_holding (user_email, item_type, item_symbol),
    FOREIGN KEY (user_email) REFERENCES registration(email) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE payment_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    payment_method ENUM('credit_card', 'debit_card', 'bank_transfer') NOT NULL,
    card_number VARCHAR(255),
    expiry_date VARCHAR(7),
    cvv VARCHAR(255),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);

CREATE TABLE bank_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    bank_name VARCHAR(255),
    account_number VARCHAR(255),
    ifsc_code VARCHAR(20),
    account_holder_name VARCHAR(255),
    status ENUM('pending', 'completed', 'failed') DEFAULT 'pending',
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);

CREATE INDEX idx_registration_email ON registration(email);
CREATE INDEX idx_transactions_user ON transactions(user_email);
CREATE INDEX idx_holdings_user ON user_holdings(user_email, item_type, item_symbol);
