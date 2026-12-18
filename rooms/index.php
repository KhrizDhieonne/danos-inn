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

$rooms      = $rooms ?? [];
$filter     = $_GET['status'] ?? 'All';
$staffName  = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Dano Admin';
$staffRole  = $_SESSION['role'] ?? 'admin';
$todayDate  = date('M d, Y');

$filters = ['All', 'Available', 'Occupied', 'For Cleaning', 'Under Maintenance'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Rooms — Dano's Inn</title>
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
    .wrap { max-width: 1200px; margin: 0 auto; padding: 28px 28px 44px; }
    .head-row { display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 16px; padding-bottom: 14px; border-bottom: 2px solid var(--rule-dark); margin-bottom: 18px; }
    .head-row h1 { margin: 0; font-family: Georgia, "Times New Roman", serif; font-size: 32px; font-weight: 600; letter-spacing: -0.02em; }
    .head-sub { margin-top: 4px; font-size: 13px; color: var(--muted); }
    .filter-bar { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
    .filter-bar a { padding: 6px 12px; border: 1px solid var(--rule); background: var(--sheet); color: var(--ink); text-decoration: none; font-size: 12.5px; font-weight: 600; border-radius: 2px; }
    .filter-bar a[aria-current="page"] { background: var(--timber); color: #ffffff; border-color: var(--timber); }
    .panel { background: var(--sheet); border: 1px solid var(--rule); margin-bottom: 22px; }
    .panel-head { padding: 12px 18px; border-bottom: 1px solid var(--rule); background: #f7f4ec; font-family: Georgia, serif; font-size: 16px; font-weight: 600; }
    .form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; padding: 16px 18px; align-items: end; }
    .field { display: flex; flex-direction: column; gap: 5px; }
    .field label { font-size: 11.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); }
    input, select { height: 38px; padding: 6px 10px; border: 1px solid #bdb4a5; border-radius: 2px; background: #ffffff; color: var(--ink); font: inherit; }
    .btn { height: 38px; padding: 0 16px; border: 1px solid var(--rule); border-radius: 2px; background: #ffffff; color: var(--ink); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; }
    .btn.primary { background: var(--brass); border-color: var(--brass); color: #ffffff; }
    .btn.primary:hover { background: var(--brass-hover); }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 12px 16px; border-bottom: 1px solid var(--rule); text-align: left; vertical-align: middle; }
    th { font-size: 11px; text-transform: uppercase; letter-spacing: 0.06em; color: var(--muted); background: #f7f4ec; }
    tr:last-child td { border-bottom: 0; }
    .num { text-align: right; font-variant-numeric: tabular-nums; }
    .badge { display: inline-block; padding: 2px 9px; font-size: 11.5px; font-weight: 600; border: 1px solid var(--rule); background: var(--paper); color: var(--ink); }
    .badge.available { background: var(--ok-bg); color: var(--ok-ink); border-color: #c1d6c4; }
    .inline-form { display: inline; margin: 0; padding: 0; border: 0; background: transparent; }
    :is(a, button, input, select):focus-visible { outline: 2px solid var(--brass); outline-offset: 2px; }
    .foot { margin-top: 34px; padding-top: 14px; border-top: 1px solid var(--rule); display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); }
    @media (max-width: 860px) { .form-grid { grid-template-columns: 1fr 1fr; } .nav { display: none; } }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="/danos-inn/dashboard.php"><span class="brand-sq" aria-hidden="true"></span><span>Dano's Inn</span></a>
    <nav class="nav" aria-label="Primary">
      <a href="/danos-inn/dashboard.php">Dashboard</a>
      <a href="/danos-inn/rooms/index.php" aria-current="page">Rooms</a>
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
        <h1>Rooms</h1>
        <div class="head-sub">Inventory &amp; housekeeping status · <?= e($todayDate) ?></div>
      </div>
    </div>

    <div class="filter-bar" aria-label="Room status filters">
      <?php foreach ($filters as $f): ?>
        <a href="?status=<?= urlencode($f) ?>"<?= $filter === $f ? ' aria-current="page"' : '' ?>><?= e($f) ?></a>
      <?php endforeach; ?>
    </div>

    <section class="panel">
      <div class="panel-head">Add Room</div>
      <form method="POST" class="form-grid">
        <div class="field">
          <label for="room_no">Room #</label>
          <input id="room_no" name="room_no" type="text" required placeholder="e.g. 103">
        </div>
        <div class="field">
          <label for="room_type">Type</label>
          <input id="room_type" name="room_type" type="text" required placeholder="Standard / Deluxe">
        </div>
        <div class="field">
          <label for="rate">Rate (PHP)</label>
          <input id="rate" name="rate" type="number" step="0.01" required placeholder="850.00">
        </div>
        <div class="field">
          <button class="btn primary" type="submit" name="add_room" value="1">Add Room</button>
        </div>
      </form>
    </section>

    <section class="panel">
      <div class="panel-head">Room Ledger</div>
      <table>
        <thead>
          <tr>
            <th>Room</th>
            <th>Type</th>
            <th class="num">Rate</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($rooms)): ?>
            <?php foreach ($rooms as $r): ?>
              <?php $st = (string)($r['status'] ?? ''); ?>
              <tr>
                <td><strong><?= e($r['room_no'] ?? '') ?></strong></td>
                <td><?= e($r['room_type'] ?? '') ?></td>
                <td class="num"><?= number_format((float)($r['rate'] ?? 0), 2) ?></td>
                <td><span class="badge <?= strtolower($st) === 'available' ? 'available' : '' ?>"><?= e($st) ?></span></td>
                <td>
                  <?php if ($st === 'For Cleaning' || $st === 'Under Maintenance'): ?>
                    <form method="POST" class="inline-form">
                      <input type="hidden" name="room_id" value="<?= (int)($r['id'] ?? 0) ?>">
                      <button class="btn" type="submit" name="mark_available" value="1">Mark Available</button>
                    </form>
                  <?php else: ?>
                    —
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5">No rooms match this filter.</td></tr>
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