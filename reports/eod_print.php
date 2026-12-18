<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

$reportDate      = $_GET['date'] ?? date('Y-m-d');
$totalPayments   = $totalPayments ?? 0.00;
$totalExpenses   = $totalExpenses ?? 0.00;
$netCashFlow     = $netCashFlow ?? ($totalPayments - $totalExpenses);
$paymentsByMethod = $paymentsByMethod ?? [];
$paymentsRows    = $paymentsRows ?? [];
$expensesRows    = $expensesRows ?? [];
$staffName       = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Dano Admin';
$staffRole       = $_SESSION['role'] ?? 'admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>End-of-Day Report — Dano's Inn</title>
  <style>
    :root {
      --timber: #191614;
      --paper: #f3efe6;
      --sheet: #fcfbf8;
      --ink: #171513;
      --muted: #5c564f;
      --rule: #d5cec0;
      --rule-dark: #1f1b18;
      --brass: #8a6236;
      --brass-hover: #6d4b26;
      --brass-soft: #dfc097;
    }
    *, *::before, *::after { box-sizing: border-box; }
    body { margin: 0; background: var(--paper); color: var(--ink); font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 14px; line-height: 1.45; }
    .topbar { background: var(--timber); color: #f5f1e8; border-bottom: 3px solid var(--brass); padding: 0 28px; height: 58px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
    .brand { display: inline-flex; align-items: center; gap: 10px; color: #f5f1e8; text-decoration: none; font-family: Georgia, "Times New Roman", serif; font-size: 19px; font-weight: 600; }
    .brand-sq { width: 14px; height: 14px; background: var(--brass); border: 1px solid var(--brass-soft); display: inline-block; }
    .nav { display: flex; align-items: center; gap: 20px; margin-right: auto; margin-left: 14px; }
    .nav a { color: #d8d1c5; text-decoration: none; font-size: 13.5px; padding: 18px 2px; border-bottom: 2px solid transparent; }
    .nav a[aria-current="page"] { color: #ffffff; border-bottom-color: var(--brass-soft); font-weight: 600; }
    .session-box { display: flex; align-items: center; gap: 14px; font-size: 12.5px; color: #d8d1c5; }
    .session-box a { color: #ffffff; text-decoration: none; border-bottom: 1px solid rgba(255,255,255,0.4); }
    .wrap { max-width: 1200px; margin: 0 auto; padding: 28px 28px 44px; }
    .head-row { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px; padding-bottom: 14px; border-bottom: 2px solid var(--rule-dark); margin-bottom: 18px; }
    .head-row h1 { margin: 0; font-family: Georgia, "Times New Roman", serif; font-size: 32px; font-weight: 600; letter-spacing: -0.02em; }
    .head-sub { margin-top: 4px; font-size: 13px; color: var(--muted); }
    .toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; background: var(--sheet); border: 1px solid var(--rule); padding: 12px 16px; margin-bottom: 20px; }
    .toolbar label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
    input[type="date"] { height: 36px; padding: 4px 10px; border: 1px solid #bdb4a5; border-radius: 2px; background: #ffffff; font: inherit; }
    .btn { height: 36px; padding: 0 14px; border: 1px solid var(--rule); border-radius: 2px; background: #ffffff; color: var(--ink); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .btn.primary { background: var(--brass); border-color: var(--brass); color: #ffffff; }
    .btn.primary:hover { background: var(--brass-hover); }
    .strip { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); background: var(--sheet); border: 1px solid var(--rule); margin-bottom: 24px; }
    .metric { padding: 18px 22px; border-right: 1px solid var(--rule); }
    .metric:last-child { border-right: 0; border-left: 4px solid var(--brass); background: #f9f5ee; }
    .metric .k { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--muted); }
    .metric .v { margin-top: 6px; font-size: 24px; font-weight: 700; font-variant-numeric: tabular-nums; }
    .panel { background: var(--sheet); border: 1px solid var(--rule); margin-bottom: 20px; }
    .panel-head { padding: 12px 18px; border-bottom: 1px solid var(--rule); background: #f7f4ec; font-family: Georgia, serif; font-size: 16px; font-weight: 600; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 10px 14px; border-bottom: 1px solid var(--rule); text-align: left; }
    th { font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); background: #f7f4ec; }
    tr:last-child td { border-bottom: 0; }
    .num { text-align: right; font-variant-numeric: tabular-nums; }
    .foot { margin-top: 34px; padding-top: 14px; border-top: 1px solid var(--rule); display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); }
    @media (max-width: 820px) { .strip { grid-template-columns: 1fr; } .nav { display: none; } }
    @media print {
      .topbar, .toolbar, .foot { display: none !important; }
      body { background: #ffffff; }
      .wrap { padding: 0; max-width: none; }
      .panel, .strip { border-color: #000000; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="/danos-inn/dashboard.php"><span class="brand-sq" aria-hidden="true"></span><span>Dano's Inn</span></a>
    <nav class="nav" aria-label="Primary">
      <a href="/danos-inn/dashboard.php">Dashboard</a>
      <a href="/danos-inn/rooms/index.php">Rooms</a>
      <a href="/danos-inn/bookings/index.php">Bookings</a>
      <a href="/danos-inn/expenses/index.php">Expenses</a>
      <a href="/danos-inn/reports/eod_print.php" aria-current="page">Reports</a>
    </nav>
    <div class="session-box">
      <span><?= e($staffName) ?> (<?= e($staffRole) ?>)</span>
      <a href="/danos-inn/logout.php">Sign Out</a>
    </div>
  </header>

  <main class="wrap">
    <div class="head-row">
      <div>
        <h1>Dano's Inn — End-of-Day Report</h1>
        <div class="head-sub">Report Date: <strong><?= e($reportDate) ?></strong> · Generated by: <strong><?= e($staffName) ?></strong></div>
      </div>
    </div>

    <form method="GET" class="toolbar">
      <label for="report_date">Date</label>
      <input id="report_date" name="date" type="date" value="<?= e($reportDate) ?>">
      <button class="btn primary" type="submit">Load</button>
      <button class="btn" type="button" onclick="window.print()">Print Report</button>
    </form>

    <section class="strip" aria-label="EOD totals">
      <div class="metric">
        <div class="k">Total Payments Collected</div>
        <div class="v"><?= number_format((float)$totalPayments, 2) ?></div>
      </div>
      <div class="metric">
        <div class="k">Total Expenses Logged</div>
        <div class="v"><?= number_format((float)$totalExpenses, 2) ?></div>
      </div>
      <div class="metric">
        <div class="k">Net Cash Flow</div>
        <div class="v"><?= number_format((float)$netCashFlow, 2) ?></div>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head">Payments by Method</div>
      <table>
        <thead>
          <tr><th>Method</th><th class="num">Total</th></tr>
        </thead>
        <tbody>
          <?php if (!empty($paymentsByMethod)): ?>
            <?php foreach ($paymentsByMethod as $pm): ?>
              <tr>
                <td><?= e($pm['method'] ?? '') ?></td>
                <td class="num"><?= number_format((float)($pm['total'] ?? 0), 2) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="2">No payments recorded for this date.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <section class="panel">
      <div class="panel-head">Payments Breakdown</div>
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Receipt</th><th>Booking</th><th>Guest</th><th>Room</th><th>Stage</th><th>Method</th><th class="num">Amount</th><th>Time</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($paymentsRows)): ?>
            <?php foreach ($paymentsRows as $pr): ?>
              <tr>
                <td><?= (int)($pr['id'] ?? 0) ?></td>
                <td><?= e($pr['receipt_no'] ?? '') ?></td>
                <td><?= e($pr['booking_id'] ?? '') ?></td>
                <td><?= e($pr['guest_name'] ?? '') ?></td>
                <td><?= e($pr['room_no'] ?? '') ?></td>
                <td><?= e($pr['stage'] ?? '') ?></td>
                <td><?= e($pr['method'] ?? '') ?></td>
                <td class="num"><?= number_format((float)($pr['amount'] ?? 0), 2) ?></td>
                <td><?= e($pr['time_logged'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="9">No payments for this date.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <section class="panel">
      <div class="panel-head">Expenses Breakdown</div>
      <table>
        <thead>
          <tr>
            <th>ID</th><th>Description</th><th class="num">Amount</th><th>Logged By</th><th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($expensesRows)): ?>
            <?php foreach ($expensesRows as $er): ?>
              <tr>
                <td><?= (int)($er['id'] ?? 0) ?></td>
                <td><?= e($er['description'] ?? '') ?></td>
                <td class="num"><?= number_format((float)($er['amount'] ?? 0), 2) ?></td>
                <td><?= e($er['logged_by'] ?? '') ?></td>
                <td><?= e($er['expense_date'] ?? '') ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5">No expenses for this date.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </section>

    <footer class="foot">
      <span>Dano's Inn Walk-In Front Desk &amp; Cash Log</span>
      <span>Local XAMPP Build · PHP/PDO</span>
    </footer>
  </main>
</body>
</html>