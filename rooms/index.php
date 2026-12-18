<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$role = $_SESSION['role'] ?? '';
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_available') {
        if (!in_array($role, ['admin', 'housekeeping'], true)) {
            $error = 'You do not have permission to update room cleaning status.';
        } else {
            $roomId = (int)($_POST['room_id'] ?? 0);
            $stmt = $pdo->prepare(
                "UPDATE rooms SET status = 'Available'
                 WHERE room_id = :id AND status = 'For Cleaning'"
            );
            $stmt->execute(['id' => $roomId]);

            if ($stmt->rowCount() > 0) {
                $audit = $pdo->prepare(
                    'INSERT INTO audit_logs (user_id, action, target_table, target_id, details)
                     VALUES (:uid, :act, :tbl, :tid, :det)'
                );
                $audit->execute([
                    'uid' => (int)$_SESSION['user_id'],
                    'act' => 'ROOM_MARK_AVAILABLE',
                    'tbl' => 'rooms',
                    'tid' => $roomId,
                    'det' => 'Marked room as Available after cleaning',
                ]);
                $message = 'Room marked as Available.';
            } else {
                $error = 'Room was not in For Cleaning status or was not found.';
            }
        }
    } elseif ($action === 'add_room') {
        if ($role !== 'admin') {
            $error = 'Only admin can add new rooms.';
        } else {
            $roomNumber = trim($_POST['room_number'] ?? '');
            $roomType   = trim($_POST['room_type'] ?? '');
            $rate       = (float)($_POST['rate'] ?? 0);

            if ($roomNumber === '' || $roomType === '' || $rate <= 0) {
                $error = 'Room number, type, and a positive rate are required.';
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO rooms (room_number, room_type, rate, status)
                     VALUES (:num, :type, :rate, 'Available')"
                );
                $stmt->execute([
                    'num'  => $roomNumber,
                    'type' => $roomType,
                    'rate' => $rate,
                ]);
                $newId = (int)$pdo->lastInsertId();

                $audit = $pdo->prepare(
                    'INSERT INTO audit_logs (user_id, action, target_table, target_id, details)
                     VALUES (:uid, :act, :tbl, :tid, :det)'
                );
                $audit->execute([
                    'uid' => (int)$_SESSION['user_id'],
                    'act' => 'ROOM_CREATE',
                    'tbl' => 'rooms',
                    'tid' => $newId,
                    'det' => "Added room {$roomNumber} ({$roomType}) at {$rate}",
                ]);
                $message = 'New room added.';
            }
        }
    }
}

$status = $_GET['status'] ?? '';
$allowed = ['Available', 'Occupied', 'For Cleaning', 'Under Maintenance'];

if (in_array($status, $allowed, true)) {
    $stmt = $pdo->prepare('SELECT * FROM rooms WHERE status = :s ORDER BY room_number ASC');
    $stmt->execute(['s' => $status]);
} else {
    $stmt = $pdo->query('SELECT * FROM rooms ORDER BY room_number ASC');
}
$rooms = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Rooms</h1>

<?php if ($message !== ''): ?>
  <div class="alert" role="status"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<p>
  <a href="index.php">All</a> |
  <?php foreach ($allowed as $st): ?>
    <a href="index.php?status=<?= urlencode($st) ?>"><?= e($st) ?></a> |
  <?php endforeach; ?>
</p>

<?php if ($role === 'admin'): ?>
  <form method="post" action="">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="add_room">
    <label for="room_number">Room #</label>
    <input id="room_number" name="room_number" required>
    <label for="room_type">Type</label>
    <input id="room_type" name="room_type" required>
    <label for="rate">Rate</label>
    <input id="rate" name="rate" type="number" step="0.01" min="1" required>
    <button type="submit">Add Room</button>
  </form>
  <br>
<?php endif; ?>

<table border="1" cellpadding="8" cellspacing="0">
  <thead>
    <tr>
      <th>Room</th>
      <th>Type</th>
      <th>Rate</th>
      <th>Status</th>
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($rooms as $r): ?>
      <tr>
        <td><?= e($r['room_number']) ?></td>
        <td><?= e($r['room_type'] ?? '') ?></td>
        <td><?= e($r['rate'] ?? '') ?></td>
        <td><?= e($r['status']) ?></td>
        <td>
          <?php if ($r['status'] === 'For Cleaning' && in_array($role, ['admin', 'housekeeping'], true)): ?>
            <form method="post" action="" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="mark_available">
              <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
              <button type="submit">Mark Available</button>
            </form>
          <?php else: ?>
            —
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>