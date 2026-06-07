<?php
/**
 * Full reset: 5 required tables only. Wipes all data in test2.
 * Prefer cleanup_database.php to remove extras without deleting users.
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli('localhost', 'root', '');

if ($conn->connect_error) {
    die("Connection Failed : " . $conn->connect_error);
}

if ($conn->query("CREATE DATABASE IF NOT EXISTS test2") === false) {
    die("Error creating database: " . $conn->error);
}

$conn->select_db('test2');

$sqlFile = __DIR__ . '/database_setup.sql';
if (!is_readable($sqlFile)) {
    die('database_setup.sql not found.');
}

$sql = file_get_contents($sqlFile);
$sql = preg_replace('/^--.*$/m', '', $sql);
$statements = array_filter(array_map('trim', explode(';', $sql)));

foreach ($statements as $statement) {
    if ($statement === '') {
        continue;
    }
    if ($conn->query($statement) === false) {
        die("Error: " . $conn->error . "\n\nStatement: " . substr($statement, 0, 200));
    }
}

echo "Database test2 ready with 5 tables: registration, transactions, user_holdings, payment_details, bank_details.\n";
$conn->close();
