<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$today = date('Y-m-d');

$payStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE(paid_at) = :d');
$payStmt->execute(['d' => $today]);
$payments = (float)$payStmt->fetchColumn();

$expStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date = :d');
$expStmt->execute(['d' => $today]);
$expenses = (float)$expStmt->fetchColumn();

$net = $payments - $expenses;
$available = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'Available'")->fetchColumn();
?>
<h1>Daily Summary</h1>
<p>Signed in as <strong><?= e($_SESSION['full_name'] ?? '') ?></strong> (<?= e($_SESSION['role'] ?? '') ?>)</p>
<div class="grid">
  <div class="card"><strong>Available Rooms</strong><p><?= $available ?></p></div>
  <div class="card"><strong>Today's Payments</strong><p>PHP <?= number_format($payments, 2) ?></p></div>
  <div class="card"><strong>Today's Expenses</strong><p>PHP <?= number_format($expenses, 2) ?></p></div>
  <div class="card"><strong>Net Income</strong><p>PHP <?= number_format($net, 2) ?></p></div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>