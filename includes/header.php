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

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$appBase = preg_replace('#/(rooms|bookings|expenses|reports|config|includes|assets)/.*$#', '', $scriptName);
$appBase = preg_replace('#/[^/]+$#', '', $appBase);
$appBase = rtrim($appBase, '/');
if ($appBase === '') {
    $appBase = '/danos-inn';
}

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '';
$pageTitle = $pageTitle ?? "Dano's Inn";
$staffName = $_SESSION['user_name'] ?? $_SESSION['username'] ?? 'Staff';
$staffRole = $_SESSION['role'] ?? '';

$navItems = [
    ['label' => 'Dashboard', 'href' => $appBase . '/dashboard.php'],
    ['label' => 'Rooms',     'href' => $appBase . '/rooms/index.php'],
    ['label' => 'Bookings',  'href' => $appBase . '/bookings/index.php'],
    ['label' => 'Expenses',  'href' => $appBase . '/expenses/index.php'],
    ['label' => 'Reports',   'href' => $appBase . '/reports/eod_print.php'],
];

$cssFile = __DIR__ . '/../assets/editorial.css';
$cssVer = file_exists($cssFile) ? (string)filemtime($cssFile) : '1';
$cssHref = $appBase . '/assets/editorial.css?v=' . $cssVer;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — Dano's Inn</title>
  <link rel="stylesheet" href="<?= e($cssHref) ?>">
  <style>
    html, body { margin: 0; padding: 0; background: #f6f4ef; color: #171614; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 14px; }
    .topbar { display: flex; align-items: center; flex-wrap: wrap; gap: 8px 22px; min-height: 56px; padding: 0 28px; background: #1c1917; color: #f5f2eb; border-bottom: 3px solid #7c5832; }
    .brand-mark { display: inline-flex; align-items: center; gap: 10px; color: #f5f2eb; text-decoration: none; font-family: Georgia, serif; font-size: 18px; font-weight: 600; margin-right: 12px; }
    .mark-box { width: 14px; height: 14px; background: #7c5832; border: 1.5px solid #e2c59f; display: inline-block; }
    .nav-links { display: flex; align-items: center; flex-wrap: wrap; gap: 4px 18px; margin-right: auto; }
    .nav-links a { color: #d6d0c4; text-decoration: none; padding: 17px 2px; border-bottom: 2px solid transparent; }
    .nav-links a[aria-current="page"] { color: #ffffff; border-bottom-color: #e2c59f; }
    .nav-meta { display: flex; align-items: center; gap: 14px; font-size: 12.5px; color: #d6d0c4; }
    .nav-meta a { color: #ffffff; text-decoration: none; border-bottom: 1px solid rgba(255,255,255,0.35); }
    .page-shell { max-width: 1180px; margin: 0 auto; padding: 28px 28px 48px; }
    .sheet-head { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; padding-bottom: 14px; border-bottom: 2px solid #171614; margin-bottom: 20px; }
    .sheet-head h1, h1 { margin: 0; font-family: Georgia, serif; font-size: 28px; font-weight: 600; }
    .ledger-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); background: #ffffff; border: 1px solid #cfc8bc; margin-bottom: 26px; }
    .ledger-strip > div { padding: 16px 20px; border-right: 1px solid #cfc8bc; }
    .ledger-strip > div:last-child { border-right: 0; border-left: 4px solid #7c5832; }
    .metric-label { display: block; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; color: #57534e; }
    .metric-value { display: block; margin-top: 6px; font-size: 23px; font-weight: 600; font-variant-numeric: tabular-nums; }
    .site-footer { max-width: 1180px; margin: 0 auto; padding: 16px 28px 32px; border-top: 1px solid #cfc8bc; display: flex; justify-content: space-between; font-size: 12.5px; color: #57534e; }
  </style>
</head>
<body>
  <header class="topbar" role="banner">
    <a class="brand-mark" href="<?= e($appBase) ?>/dashboard.php">
      <span class="mark-box" aria-hidden="true"></span>
      <span>Dano's Inn</span>
    </a>

    <nav class="nav-links" aria-label="Primary navigation">
      <?php foreach ($navItems as $item): ?>
        <?php
          $isCurrent = str_starts_with($currentPath, $item['href'])
            || ($item['label'] === 'Dashboard' && preg_match('#/[^/]+/?$#', $currentPath) && !str_contains($currentPath, '/rooms/') && !str_contains($currentPath, '/bookings/') && !str_contains($currentPath, '/expenses/') && !str_contains($currentPath, '/reports/'));
        ?>
        <a href="<?= e($item['href']) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>>
          <?= e($item['label']) ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="nav-meta">
      <span>
        <?= e($staffName) ?><?= $staffRole !== '' ? ' (' . e($staffRole) . ')' : '' ?>
      </span>
      <a href="<?= e($appBase) ?>/logout.php">Sign Out</a>
    </div>
  </header>
  <main class="page-shell">