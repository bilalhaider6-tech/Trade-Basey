<?php
/**
 * Removes unused tables. Keeps only what buy/sell/login use.
 * Open once: http://localhost/DBMS%20Project/cleanup_database.php
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli('localhost', 'root', '', 'test2');
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

$keep = ['registration', 'transactions', 'user_holdings', 'payment_details', 'bank_details'];

$extra = ['accounts', 'payment_methods', 'stock_holdings', 'stock_transactions'];

$messages = [];

foreach ($extra as $table) {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    if ($check && $check->num_rows > 0) {
        if ($conn->query("DROP TABLE `$table`")) {
            $messages[] = "Removed extra table: $table";
        } else {
            $messages[] = "Failed to drop $table: " . $conn->error;
        }
    } else {
        $messages[] = "Skipped (not found): $table";
    }
}

$remaining = [];
$r = $conn->query('SHOW TABLES');
while ($row = $r->fetch_row()) {
    $remaining[] = $row[0];
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Database cleaned</title>
  <link rel="stylesheet" href="theme.css">
  <style>
    body { font-family: system-ui, sans-serif; max-width: 560px; margin: 3rem auto; padding: 2rem; background: #0a0f1a; color: #f1f5f9; }
    h1 { font-size: 1.35rem; color: #10b981; margin-bottom: 1rem; }
    h2 { font-size: 1rem; color: #94a3b8; margin: 1.25rem 0 0.5rem; }
    li { margin: 0.35rem 0; color: #cbd5e1; }
    .keep li { color: #22d3ee; }
    a { color: #22d3ee; }
  </style>
</head>
<body>
  <h1>Database cleaned</h1>
  <ul>
    <?php foreach ($messages as $m): ?>
      <li><?= htmlspecialchars($m) ?></li>
    <?php endforeach; ?>
  </ul>
  <h2>Tables kept (required)</h2>
  <ul class="keep">
    <?php foreach ($keep as $t): ?>
      <li><?= htmlspecialchars($t) ?></li>
    <?php endforeach; ?>
  </ul>
  <h2>Currently in test2</h2>
  <ul>
    <?php foreach ($remaining as $t): ?>
      <li><?= htmlspecialchars($t) ?></li>
    <?php endforeach; ?>
  </ul>
  <p><a href="index.html">Back to home</a></p>
</body>
</html>
