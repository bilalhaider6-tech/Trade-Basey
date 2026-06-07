<?php
session_start();

if (!isset($_SESSION['email'])) {
    header('Location: Login.html');
    exit();
}

$user_email = $_SESSION['email'];
$conn = new mysqli('localhost', 'root', '', 'test2');

if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}

function logo_for_holding(string $type, string $symbol): string
{
    $symbol = strtoupper($symbol);
    $map = [
        'AAPL' => 'aapl.svg', 'MSFT' => 'msft.svg', 'TSLA' => 'tsla.svg',
        'AMZN' => 'amzn.svg', 'GOOGL' => 'googl.svg', 'META' => 'meta.svg',
        'SPX' => 'spx.svg', 'DJI' => 'dji.svg', 'IXIC' => 'ixic.svg',
        'FTSE' => 'ftse.svg', 'NKY' => 'nky.svg', 'DAX' => 'dax.svg',
        'EURUSD' => 'eu.svg', 'GBPUSD' => 'gb.svg', 'USDJPY' => 'jp.svg',
        'USDCHF' => 'ch.svg', 'AUDUSD' => 'au.svg', 'USDCAD' => 'ca.svg',
    ];

    if (isset($map[$symbol])) {
        $folder = ($type === 'forex') ? 'flags' : 'logos';
        return "assets/$folder/" . $map[$symbol];
    }

    return 'assets/logo.svg';
}

$holdings = [];
$stmt = $conn->prepare(
    'SELECT item_type, item_symbol, quantity, purchase_price
     FROM user_holdings
     WHERE user_email = ? AND quantity > 0
     ORDER BY item_type, item_symbol'
);
$stmt->bind_param('s', $user_email);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $row['logo'] = logo_for_holding($row['item_type'], $row['item_symbol']);
    $row['value'] = (float) $row['quantity'] * (float) $row['purchase_price'];
    $holdings[] = $row;
}
$stmt->close();

$transactions = [];
$stmt = $conn->prepare(
    'SELECT transaction_type, item_type, item_symbol, quantity, price_per_unit,
            total_amount, status, transaction_date
     FROM transactions
     WHERE user_email = ?
     ORDER BY transaction_date DESC'
);
$stmt->bind_param('s', $user_email);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $row['logo'] = logo_for_holding($row['item_type'], $row['item_symbol']);
    $transactions[] = $row;
}
$stmt->close();

$total_holdings_value = array_sum(array_column($holdings, 'value'));
$buy_count = count(array_filter($transactions, fn($t) => $t['transaction_type'] === 'buy'));
$sell_count = count(array_filter($transactions, fn($t) => $t['transaction_type'] === 'sell'));

$conn->close();

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function format_type(string $type): string
{
    return ucfirst($type);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Portfolio — TradeBase</title>
  <link rel="stylesheet" href="theme.css">
  <link rel="stylesheet" href="styles.css">
  <link rel="stylesheet" href="portfolio.css">
</head>
<body>
  <nav class="navbar">
    <a href="index.html" class="logo logo-link">
      <img src="assets/logo.svg" alt="" class="nav-logo" width="40" height="40">
      <span class="logo-text">TRADEBASE</span>
    </a>
    <ul class="nav-links">
      <li><a href="index.html">Home</a></li>
      <li><a href="stocks.html">Stocks</a></li>
      <li><a href="indexes.html">Indexes</a></li>
      <li><a href="forex.html">Forex</a></li>
      <li><a href="portfolio.php" class="active">Portfolio</a></li>
      <li><a href="about.html">About Us</a></li>
    </ul>
    <div class="profile-icon">
      <a href="Login.html">Logout</a>
    </div>
  </nav>

  <header class="page-header portfolio-header">
    <h1>My Portfolio</h1>
    <p>Signed in as <?= e($user_email) ?></p>
  </header>

  <div class="portfolio-summary">
    <div class="summary-card">
      <span class="summary-label">Holdings</span>
      <strong><?= count($holdings) ?></strong>
    </div>
    <div class="summary-card">
      <span class="summary-label">Est. portfolio value</span>
      <strong>$<?= number_format($total_holdings_value, 2) ?></strong>
    </div>
    <div class="summary-card">
      <span class="summary-label">Buy orders</span>
      <strong class="text-buy"><?= $buy_count ?></strong>
    </div>
    <div class="summary-card">
      <span class="summary-label">Sell orders</span>
      <strong class="text-sell"><?= $sell_count ?></strong>
    </div>
  </div>

  <section class="portfolio-section">
    <div class="section-head">
      <h2>Current holdings</h2>
      <p>Stocks, forex, and indexes you own right now</p>
    </div>

    <?php if (count($holdings) === 0): ?>
      <div class="empty-state">
        <p>You do not own any assets yet.</p>
        <a href="stocks.html" class="btn-primary">Start investing</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="portfolio-table">
          <thead>
            <tr>
              <th>Asset</th>
              <th>Type</th>
              <th>Symbol</th>
              <th>Quantity</th>
              <th>Avg. buy price</th>
              <th>Est. value</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($holdings as $h): ?>
              <tr>
                <td class="cell-asset">
                  <img src="<?= e($h['logo']) ?>" alt="" width="40" height="40">
                </td>
                <td><span class="badge badge-<?= e($h['item_type']) ?>"><?= e(format_type($h['item_type'])) ?></span></td>
                <td class="cell-symbol"><?= e(strtoupper($h['item_symbol'])) ?></td>
                <td><?= e(rtrim(rtrim(number_format((float) $h['quantity'], 2), '0'), '.')) ?></td>
                <td>$<?= number_format((float) $h['purchase_price'], 2) ?></td>
                <td class="cell-value">$<?= number_format($h['value'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="portfolio-section">
    <div class="section-head">
      <h2>Transaction history</h2>
      <p>Everything you have bought and sold</p>
    </div>

    <?php if (count($transactions) === 0): ?>
      <div class="empty-state">
        <p>No transactions yet. Your buys and sells will appear here.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="portfolio-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Action</th>
              <th>Type</th>
              <th>Symbol</th>
              <th>Qty</th>
              <th>Price / unit</th>
              <th>Total</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($transactions as $tx): ?>
              <tr>
                <td class="cell-date"><?= e(date('M j, Y g:i A', strtotime($tx['transaction_date']))) ?></td>
                <td>
                  <span class="action-pill action-<?= e($tx['transaction_type']) ?>">
                    <?= e(strtoupper($tx['transaction_type'])) ?>
                  </span>
                </td>
                <td><?= e(format_type($tx['item_type'])) ?></td>
                <td class="cell-symbol"><?= e(strtoupper($tx['item_symbol'])) ?></td>
                <td><?= e(rtrim(rtrim(number_format((float) $tx['quantity'], 2), '0'), '.')) ?></td>
                <td>$<?= number_format((float) $tx['price_per_unit'], 2) ?></td>
                <td>$<?= number_format((float) $tx['total_amount'], 2) ?></td>
                <td><span class="status-pill status-<?= e($tx['status']) ?>"><?= e(ucfirst($tx['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <footer class="site-footer">
    <div class="footer-bottom">© 2026 TradeBase. All rights reserved.</div>
  </footer>
</body>
</html>
