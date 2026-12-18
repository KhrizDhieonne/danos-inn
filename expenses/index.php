<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'reception'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_expense') {
        $category    = trim($_POST['category'] ?? 'Supplies');
        $description = trim($_POST['description'] ?? '');
        $amount      = (float)($_POST['amount'] ?? 0);
        $expenseDate = trim($_POST['expense_date'] ?? date('Y-m-d'));

        $combinedDesc = $description !== ''
            ? "[{$category}] {$description}"
            : $category;

        if ($combinedDesc === '' || $amount <= 0) {
            $error = 'Description and a positive amount are required.';
        } else {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO expenses (logged_by, description, amount, expense_date)
                     VALUES (:uid, :descr, :amt, :exp_date)'
                );
                $stmt->execute([
                    'uid'      => (int)$_SESSION['user_id'],
                    'descr'    => $combinedDesc,
                    'amt'      => $amount,
                    'exp_date' => $expenseDate !== '' ? $expenseDate : date('Y-m-d'),
                ]);
                $expenseId = (int)$pdo->lastInsertId();

                $audit = $pdo->prepare(
                    'INSERT INTO audit_logs (user_id, action, target_table, target_id, details)
                     VALUES (:uid, :act, :tbl, :tid, :det)'
                );
                $audit->execute([
                    'uid' => (int)$_SESSION['user_id'],
                    'act' => 'EXPENSE_CREATE',
                    'tbl' => 'expenses',
                    'tid' => $expenseId,
                    'det' => "Logged expense ({$combinedDesc}) of " . number_format($amount, 2),
                ]);

                $pdo->commit();
                $message = 'Expense recorded.';
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $e->getMessage();
            }
        }
    }
}

$expenses = $pdo->query(
    'SELECT e.expense_id, e.description, e.amount, e.expense_date, u.username
     FROM expenses e
     LEFT JOIN users u ON u.user_id = e.logged_by
     ORDER BY e.expense_id DESC'
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Expenses</h1>

<?php if ($message !== ''): ?>
  <div class="alert" role="status"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="add_expense">

  <label for="category">Category</label>
  <select id="category" name="category">
    <option value="Supplies">Supplies</option>
    <option value="Utilities">Utilities</option>
    <option value="Maintenance">Maintenance</option>
    <option value="Laundry">Laundry</option>
    <option value="Other">Other</option>
  </select>

  <label for="description">Description</label>
  <input id="description" name="description" placeholder="e.g. Cleaning supplies" required>

  <label for="amount">Amount</label>
  <input id="amount" name="amount" type="number" step="0.01" min="0.01" required>

  <label for="expense_date">Date</label>
  <input id="expense_date" name="expense_date" type="date" value="<?= e(date('Y-m-d')) ?>" required>

  <button type="submit">Log Expense</button>
</form>

<br>

<table border="1" cellpadding="8" cellspacing="0">
  <thead>
    <tr>
      <th>ID</th>
      <th>Description</th>
      <th>Amount</th>
      <th>Date</th>
      <th>Logged By</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($expenses as $eRow): ?>
      <tr>
        <td><?= (int)$eRow['expense_id'] ?></td>
        <td><?= e($eRow['description']) ?></td>
        <td><?= number_format((float)$eRow['amount'], 2) ?></td>
        <td><?= e($eRow['expense_date']) ?></td>
        <td><?= e($eRow['username'] ?? '') ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>