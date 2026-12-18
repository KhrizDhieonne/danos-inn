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

$availableRooms = $availableRooms ?? [];
$bookings       = $bookings ?? [];
$staffName      = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Dano Admin';
$staffRole      = $_SESSION['role'] ?? 'admin';
$todayDate      = date('M d, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Bookings &amp; Front Desk — Dano's Inn</title>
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
      --ok-bg: #e7f0e8;
      --ok-ink: #1d4c28;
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
    .wrap { max-width: 1240px; margin: 0 auto; padding: 28px 28px 44px; }
    .head-row { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px; padding-bottom: 14px; border-bottom: 2px solid var(--rule-dark); margin-bottom: 20px; }
    .head-row h1 { margin: 0; font-family: Georgia, "Times New Roman", serif; font-size: 32px; font-weight: 600; letter-spacing: -0.02em; }
    .head-sub { margin-top: 4px; font-size: 13px; color: var(--muted); }
    .panel { background: var(--sheet); border: 1px solid var(--rule); margin-bottom: 24px; }
    .panel-head { padding: 12px 18px; border-bottom: 1px solid var(--rule); background: #f7f4ec; font-family: Georgia, serif; font-size: 16px; font-weight: 600; }
    .form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px 16px; padding: 18px; align-items: end; }
    .field { display: flex; flex-direction: column; gap: 5px; }
    .field label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
    input, select { height: 38px; padding: 6px 10px; border: 1px solid #bdb4a5; border-radius: 2px; background: #ffffff; color: var(--ink); font: inherit; }
    .btn { height: 38px; padding: 0 16px; border: 1px solid var(--rule); border-radius: 2px; background: #ffffff; color: var(--ink); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .btn.primary { background: var(--brass); border-color: var(--brass); color: #ffffff; }
    .btn.primary:hover { background: var(--brass-hover); }
    .table-wrap { width: 100%; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 11px 14px; border-bottom: 1px solid var(--rule); text-align: left; white-space: nowrap; }
    th { font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); background: #f7f4ec; }
    tr:last-child td { border-bottom: 0; }
    .num { text-align: right; font-variant-numeric: tabular-nums; }
    .badge { display: inline-block; padding: 2px 8px; font-size: 11.5px; font-weight: 600; background: var(--ok-bg); color: var(--ok-ink); border: 1px solid #c1d6c4; }
    :is(a, button, input, select):focus-visible { outline: 2px solid var(--brass); outline-offset: 2px; }
    .foot { margin-top: 34px; padding-top: 14px; border-top: 1px solid var(--rule); display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); }
    @media (max-width: 900px) { .form-grid { grid-template-columns: 1fr 1fr; } .nav { display: none; } }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="/danos-inn/dashboard.php"><span class="brand-sq" aria-hidden="true"></span><span>Dano's Inn</span></a>
    <nav class="nav" aria-label="Primary">
      <a href="/danos-inn/dashboard.php">Dashboard</a>
      <a href="/danos-inn/rooms/index.php">Rooms</a>
      <a href="/danos-inn/bookings/index.php" aria-current="page">Bookings</a>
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
        <h1>Bookings &amp; Front Desk</h1>
        <div class="head-sub">Walk-in check-ins, balances, and active folio log · <?= e($todayDate) ?></div>
      </div>
    </div>

    <section class="panel">
      <div class="panel-head">Walk-In Check-In</div>
      <form method="POST" class="form-grid">
        <div class="field">
          <label for="guest_name">Guest Name</label>
          <input id="guest_name" name="guest_name" type="text" required>
        </div>
        <div class="field">
          <label for="contact">Contact</label>
          <input id="contact" name="contact" type="text">
        </div>
        <div class="field">
          <label for="room_id">Room</label>
          <select id="room_id" name="room_id" required>
            <option value="">-- Select Available Room --</option>
            <?php foreach ($availableRooms as $rm): ?>
              <option value="<?= (int)($rm['id'] ?? 0) ?>"><?= e($rm['room_no'] ?? '') ?> (<?= e($rm['room_type'] ?? '') ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="nights">Est. Nights</label>
          <input id="nights" name="nights" type="number" min="1" value="1">
        </div>
        <div class="field">
          <label for="guests">Guests</label>
          <input id="guests" name="guests" type="number" min="1" value="1">
        </div>
        <div class="field">
          <label for="initial_payment">Initial Payment</label>
          <input id="initial_payment" name="initial_payment" type="number" step="0.01" value="0">
        </div>
        <div class="field">
          <label for="method">Method</label>
          <select id="method" name="method">
            <option value="Cash">Cash</option>
            <option value="GCash">GCash</option>
            <option value="Bank Transfer">Bank Transfer</option>
          </select>
        </div>
        <div class="field">
          <button class="btn primary" type="submit" name="checkin" value="1">Check In</button>
        </div>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head">Bookings</div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Guest</th>
              <th>Room</th>
              <th class="num">Guests</th>
              <th class="num">Room Subtotal</th>
              <th class="num">Add-Ons</th>
              <th class="num">Paid</th>
              <th class="num">Balance</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($bookings)): ?>
              <?php foreach ($bookings as $bk): ?>
                <tr>
                  <td><?= (int)($bk['id'] ?? 0) ?></td>
                  <td><?= e($bk['guest_name'] ?? '') ?></td>
                  <td><?= e($bk['room_no'] ?? '') ?></td>
                  <td class="num"><?= (int)($bk['guests'] ?? 1) ?></td>
                  <td class="num"><?= number_format((float)($bk['room_subtotal'] ?? 0), 2) ?></td>
                  <td class="num"><?= number_format((float)($bk['addons'] ?? 0), 2) ?></td>
                  <td class="num"><?= number_format((float)($bk['paid'] ?? 0), 2) ?></td>
                  <td class="num"><strong><?= number_format((float)($bk['balance'] ?? 0), 2) ?></strong></td>
                  <td><span class="badge"><?= e($bk['status'] ?? 'Active') ?></span></td>
                  <td><a class="btn" href="?view=<?= (int)($bk['id'] ?? 0) ?>">Folio</a></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="10">No bookings recorded yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </section>

    <footer class="foot">
      <span>Dano's Inn Walk-In Front Desk &amp; Cash Log</span>
      <span>Local XAMPP Build · PHP/PDO</span>
    </footer>
  </main>
</body>
</html>