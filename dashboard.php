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

// Kung may sarili kang auth/db/PDO queries sa taas ng dashboard.php, panatilihin mo.
$availableRooms = $availableRooms ?? 2;
$todayPayments  = $todayPayments ?? 0.00;
$todayExpenses  = $todayExpenses ?? 0.00;
$netIncome      = $netIncome ?? ($todayPayments - $todayExpenses);
$recentBookings = $recentBookings ?? [];

$staffName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Dano Admin';
$staffRole = $_SESSION['role'] ?? 'admin';
$todayDate = date('M d, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daily Summary — Dano's Inn</title>
  <style>
    :root {
      --timber: #191614;
      --timber-2: #24201d;
      --paper: #f3efe6;
      --sheet: #fcfbf8;
      --ink: #171513;
      --muted: #5c564f;
      --rule: #d5cec0;
      --rule-dark: #1f1b18;
      --brass: #8a6236;
      --brass-hover: #6d4b26;
      --brass-soft: #dfc097;
      --ok-bg: #e7f0e8;
      --ok-ink: #1d4c28;
    }

    *, *::before, *::after { box-sizing: border-box; }

    body {
      margin: 0;
      background: var(--paper);
      color: var(--ink);
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      font-size: 14px;
      line-height: 1.45;
    }

    /* Top Desk Bar */
    .topbar {
      background: var(--timber);
      color: #f5f1e8;
      border-bottom: 3px solid var(--brass);
      padding: 0 28px;
      height: 58px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
    }

    .brand {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      color: #f5f1e8;
      text-decoration: none;
      font-family: Georgia, "Times New Roman", serif;
      font-size: 19px;
      font-weight: 600;
      letter-spacing: -0.01em;
    }

    .brand-sq {
      width: 14px;
      height: 14px;
      background: var(--brass);
      border: 1px solid var(--brass-soft);
      display: inline-block;
    }

    .nav {
      display: flex;
      align-items: center;
      gap: 20px;
      margin-right: auto;
      margin-left: 14px;
    }

    .nav a {
      color: #d8d1c5;
      text-decoration: none;
      font-size: 13.5px;
      padding: 18px 2px;
      border-bottom: 2px solid transparent;
    }

    .nav a[aria-current="page"] {
      color: #ffffff;
      border-bottom-color: var(--brass-soft);
      font-weight: 600;
    }

    .session-box {
      display: flex;
      align-items: center;
      gap: 14px;
      font-size: 12.5px;
      color: #d8d1c5;
    }

    .session-box a {
      color: #ffffff;
      text-decoration: none;
      border-bottom: 1px solid rgba(255,255,255,0.4);
    }

    /* Main Workspace */
    .wrap {
      max-width: 1200px;
      margin: 0 auto;
      padding: 28px 28px 44px;
    }

    .head-row {
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      flex-wrap: wrap;
      gap: 16px;
      padding-bottom: 14px;
      border-bottom: 2px solid var(--rule-dark);
    }

    .head-row h1 {
      margin: 0;
      font-family: Georgia, "Times New Roman", serif;
      font-size: 32px;
      font-weight: 600;
      letter-spacing: -0.02em;
    }

    .head-sub {
      margin-top: 4px;
      font-size: 13px;
      color: var(--muted);
    }

    .actions {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      padding: 9px 14px;
      border: 1px solid var(--rule);
      background: var(--sheet);
      color: var(--ink);
      text-decoration: none;
      font-size: 13px;
      font-weight: 600;
      border-radius: 2px;
    }

    .btn.primary {
      background: var(--brass);
      border-color: var(--brass);
      color: #ffffff;
    }

    .btn.primary:hover { background: var(--brass-hover); }

    /* Ruled Ledger Strip */
    .strip {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      background: var(--sheet);
      border-left: 1px solid var(--rule);
      border-right: 1px solid var(--rule);
      border-bottom: 1px solid var(--rule);
      margin-bottom: 28px;
    }

    .metric {
      padding: 18px 22px;
      border-right: 1px solid var(--rule);
    }

    .metric:last-child {
      border-right: 0;
      border-left: 4px solid var(--brass);
      background: #f9f5ee;
    }

    .metric .k {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--muted);
    }

    .metric .v {
      margin-top: 6px;
      font-size: 25px;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
      color: var(--ink);
    }

    /* Two-column editorial desk */
    .desk-grid {
      display: grid;
      grid-template-columns: minmax(0, 2fr) minmax(280px, 1fr);
      gap: 22px;
      align-items: start;
    }

    .panel {
      background: var(--sheet);
      border: 1px solid var(--rule);
    }

    .panel-head {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 13px 18px;
      border-bottom: 1px solid var(--rule);
      background: #f7f4ec;
    }

    .panel-head h2 {
      margin: 0;
      font-family: Georgia, "Times New Roman", serif;
      font-size: 17px;
      font-weight: 600;
    }

    .panel-head a {
      font-size: 12.5px;
      color: var(--brass-hover);
      text-decoration: none;
      font-weight: 600;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th, td {
      padding: 11px 16px;
      border-bottom: 1px solid var(--rule);
      text-align: left;
    }

    th {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--muted);
      background: var(--sheet);
    }

    tr:last-child td { border-bottom: 0; }
    .num { text-align: right; font-variant-numeric: tabular-nums; }

    .badge {
      display: inline-block;
      padding: 2px 8px;
      font-size: 11.5px;
      font-weight: 600;
      background: var(--ok-bg);
      color: var(--ok-ink);
      border: 1px solid #c1d6c4;
    }

    .side-list {
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .side-list li {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      padding: 12px 18px;
      border-bottom: 1px solid var(--rule);
      font-size: 13px;
    }

    .side-list li:last-child { border-bottom: 0; }
    .side-list span { color: var(--muted); }

    :is(a, button, input, select):focus-visible {
      outline: 2px solid var(--brass);
      outline-offset: 2px;
    }

    .foot {
      margin-top: 34px;
      padding-top: 14px;
      border-top: 1px solid var(--rule);
      display: flex;
      justify-content: space-between;
      font-size: 12px;
      color: var(--muted);
    }

    @media (max-width: 900px) {
      .strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .desk-grid { grid-template-columns: 1fr; }
      .nav { display: none; }
    }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="/danos-inn/dashboard.php">
      <span class="brand-sq" aria-hidden="true"></span>
      <span>Dano's Inn</span>
    </a>
    <nav class="nav" aria-label="Primary">
      <a href="/danos-inn/dashboard.php" aria-current="page">Dashboard</a>
      <a href="/danos-inn/rooms/index.php">Rooms</a>
      <a href="/danos-inn/bookings/index.php">Bookings</a>
      <a href="/danos-inn/expenses/index.php">Expenses</a>
      <a href="/danos-inn/reports/eod_print.php">Reports</a>
    </nav>
    <div class="session-box">
      <span><?= e($staffName) ?> (<?= e($staffRole) ?>)</span>
      <a href="/danos-inn/logout.php">Sign Out</a>
    </div>
  </header>

  <main class="wrap">
    <div class="head-row">
      <div>
        <h1>Daily Summary</h1>
        <div class="head-sub">Shift date: <?= e($todayDate) ?> · Signed in as <strong><?= e($staffName) ?></strong></div>
      </div>
      <div class="actions">
        <a class="btn primary" href="/danos-inn/bookings/index.php">Check In Guest</a>
        <a class="btn" href="/danos-inn/expenses/index.php">Log Expense</a>
        <a class="btn" href="/danos-inn/reports/eod_print.php">Print EOD Report</a>
      </div>
    </div>

    <section class="strip" aria-label="Daily totals">
      <div class="metric">
        <div class="k">Available Rooms</div>
        <div class="v"><?= (int)$availableRooms ?></div>
      </div>
      <div class="metric">
        <div class="k">Today's Payments</div>
        <div class="v">PHP <?= number_format((float)$todayPayments, 2) ?></div>
      </div>
      <div class="metric">
        <div class="k">Today's Expenses</div>
        <div class="v">PHP <?= number_format((float)$todayExpenses, 2) ?></div>
      </div>
      <div class="metric">
        <div class="k">Net Income</div>
        <div class="v">PHP <?= number_format((float)$netIncome, 2) ?></div>
      </div>
    </section>

    <div class="desk-grid">
      <section class="panel" aria-label="Active stays">
        <div class="panel-head">
          <h2>Front-Desk Ledger</h2>
          <a href="/danos-inn/bookings/index.php">Open Bookings</a>
        </div>
        <table>
          <thead>
            <tr>
              <th>Guest</th>
              <th>Room</th>
              <th class="num">Balance</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($recentBookings)): ?>
              <?php foreach ($recentBookings as $b): ?>
                <tr>
                  <td><?= e($b['guest_name'] ?? '') ?></td>
                  <td><?= e($b['room_no'] ?? '') ?></td>
                  <td class="num">PHP <?= number_format((float)($b['balance'] ?? 0), 2) ?></td>
                  <td><span class="badge"><?= e($b['status'] ?? 'Active') ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="4">No active stays right now. Use <strong>Check In Guest</strong> to log a walk-in.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </section>

      <aside class="panel" aria-label="Shift checklist">
        <div class="panel-head">
          <h2>Shift Desk Notes</h2>
          <a href="/danos-inn/rooms/index.php">Rooms</a>
        </div>
        <ul class="side-list">
          <li><span>Property</span><strong>Dano's Inn</strong></li>
          <li><span>Location</span><strong>Batangas, PH</strong></li>
          <li><span>Cash Cutoff</span><strong>End-of-Day</strong></li>
          <li><span>Portal Mode</span><strong>Internal Staff</strong></li>
        </ul>
      </aside>
    </div>

    <footer class="foot">
      <span>Dano's Inn Walk-In Front Desk &amp; Cash Log</span>
      <span>Local XAMPP Build · PHP/PDO</span>
    </footer>
  </main>
</body>
</html>