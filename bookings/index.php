<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_login();

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['admin', 'reception'], true)) {
    http_response_code(403);
    exit('Access denied.');
}

$allowedMethods = ['Cash', 'GCash', 'Card'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'checkin') {
            $fullName   = trim($_POST['full_name'] ?? '');
            $contactNo  = trim($_POST['contact_no'] ?? '');
            $roomId     = (int)($_POST['room_id'] ?? 0);
            $nights     = max(1, (int)($_POST['nights'] ?? 1));
            $companions = max(1, (int)($_POST['companions_count'] ?? 1));
            $deposit    = max(0, (float)($_POST['deposit'] ?? 0));
            $method     = trim($_POST['payment_method'] ?? 'Cash');

            if (!in_array($method, $allowedMethods, true)) {
                $method = 'Cash';
            }

            if ($fullName === '' || $roomId <= 0) {
                throw new RuntimeException('Guest full name and an available room are required.');
            }

            $pdo->beginTransaction();

            $roomStmt = $pdo->prepare(
                "SELECT room_id, room_number, rate, status
                 FROM rooms WHERE room_id = :id FOR UPDATE"
            );
            $roomStmt->execute(['id' => $roomId]);
            $room = $roomStmt->fetch();

            if (!$room || $room['status'] !== 'Available') {
                throw new RuntimeException('Selected room is no longer Available.');
            }

            $guestStmt = $pdo->prepare(
                'INSERT INTO guests (full_name, contact_no) VALUES (:name, :contact)'
            );
            $guestStmt->execute([
                'name'    => $fullName,
                'contact' => $contactNo !== '' ? $contactNo : null,
            ]);
            $guestId = (int)$pdo->lastInsertId();

            $rate = (float)$room['rate'];

            $bookStmt = $pdo->prepare(
                "INSERT INTO bookings (
                    guest_id, room_id, created_by, companions_count,
                    room_rate_snapshot, check_in_at, expected_check_out_at, status
                 ) VALUES (
                    :gid, :rid, :uid, :comp,
                    :rate, NOW(), DATE_ADD(NOW(), INTERVAL :nights DAY), 'Active'
                 )"
            );
            $bookStmt->execute([
                'gid'    => $guestId,
                'rid'    => $roomId,
                'uid'    => (int)$_SESSION['user_id'],
                'comp'   => $companions,
                'rate'   => $rate,
                'nights' => $nights,
            ]);
            $bookingId = (int)$pdo->lastInsertId();

            if ($deposit > 0) {
                $receiptNo = 'RCP-' . date('YmdHis') . '-' . random_int(1000, 9999);

                $payStmt = $pdo->prepare(
                    "INSERT INTO payments (booking_id, payment_stage, method, amount, receipt_no, paid_at)
                     VALUES (:bid, 'Initial', :method, :amt, :rcp, NOW())"
                );
                $payStmt->execute([
                    'bid'    => $bookingId,
                    'method' => $method,
                    'amt'    => $deposit,
                    'rcp'    => $receiptNo,
                ]);
            }

            $pdo->prepare("UPDATE rooms SET status = 'Occupied' WHERE room_id = :id")
                ->execute(['id' => $roomId]);

            $pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, target_table, target_id, details)
                 VALUES (:uid, :act, :tbl, :tid, :det)'
            )->execute([
                'uid' => (int)$_SESSION['user_id'],
                'act' => 'BOOKING_CHECKIN',
                'tbl' => 'bookings',
                'tid' => $bookingId,
                'det' => "Checked in {$fullName} to room {$room['room_number']} ({$nights} night(s))",
            ]);

            $pdo->commit();
            $message = "Checked in {$fullName} to Room {$room['room_number']}.";
        } elseif ($action === 'add_charge') {
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $desc      = trim($_POST['description'] ?? '');
            $amount    = (float)($_POST['amount'] ?? 0);

            if ($bookingId <= 0 || $desc === '' || $amount <= 0) {
                throw new RuntimeException('Valid booking, description, and positive amount are required.');
            }

            $pdo->prepare(
                'INSERT INTO booking_charges (booking_id, description, amount, created_at)
                 VALUES (:bid, :descr, :amt, NOW())'
            )->execute([
                'bid'   => $bookingId,
                'descr' => $desc,
                'amt'   => $amount,
            ]);

            $message = 'Add-on charge recorded.';
        } elseif ($action === 'checkout') {
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $method    = trim($_POST['payment_method'] ?? 'Cash');

            if (!in_array($method, $allowedMethods, true)) {
                $method = 'Cash';
            }

            if ($bookingId <= 0) {
                throw new RuntimeException('Invalid booking selected.');
            }

            $pdo->beginTransaction();

            $bStmt = $pdo->prepare(
                "SELECT booking_id, room_id, room_rate_snapshot, check_in_at, status
                 FROM bookings WHERE booking_id = :id FOR UPDATE"
            );
            $bStmt->execute(['id' => $bookingId]);
            $booking = $bStmt->fetch();

            if (!$booking || $booking['status'] !== 'Active') {
                throw new RuntimeException('Booking is not currently Active.');
            }

            $nightsCharged = max(1, (int)ceil(
                (time() - strtotime((string)$booking['check_in_at'])) / 86400
            ));
            $roomSubtotal = (float)$booking['room_rate_snapshot'] * $nightsCharged;

            $cStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM booking_charges WHERE booking_id = :id');
            $cStmt->execute(['id' => $bookingId]);
            $chargesTotal = (float)$cStmt->fetchColumn();

            $pStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE booking_id = :id');
            $pStmt->execute(['id' => $bookingId]);
            $paidTotal = (float)$pStmt->fetchColumn();

            $balanceDue = round(($roomSubtotal + $chargesTotal) - $paidTotal, 2);

            if ($balanceDue > 0) {
                $receiptNo = 'RCP-' . date('YmdHis') . '-' . random_int(1000, 9999);

                $pdo->prepare(
                    "INSERT INTO payments (booking_id, payment_stage, method, amount, receipt_no, paid_at)
                     VALUES (:bid, 'Settlement', :method, :amt, :rcp, NOW())"
                )->execute([
                    'bid'    => $bookingId,
                    'method' => $method,
                    'amt'    => $balanceDue,
                    'rcp'    => $receiptNo,
                ]);
            }

            $pdo->prepare(
                "UPDATE bookings SET status = 'Checked-Out', actual_check_out_at = NOW()
                 WHERE booking_id = :id"
            )->execute(['id' => $bookingId]);

            $pdo->prepare("UPDATE rooms SET status = 'For Cleaning' WHERE room_id = :rid")
                ->execute(['rid' => (int)$booking['room_id']]);

            $pdo->prepare(
                'INSERT INTO audit_logs (user_id, action, target_table, target_id, details)
                 VALUES (:uid, :act, :tbl, :tid, :det)'
            )->execute([
                'uid' => (int)$_SESSION['user_id'],
                'act' => 'BOOKING_CHECKOUT',
                'tbl' => 'bookings',
                'tid' => $bookingId,
                'det' => "Settled balance {$balanceDue} and set room to For Cleaning",
            ]);

            $pdo->commit();
            $message = 'Check-out complete (settled balance: ' . number_format($balanceDue, 2) . '). Room moved to For Cleaning.';
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

$availableRooms = $pdo->query(
    "SELECT room_id, room_number, room_type, rate FROM rooms WHERE status = 'Available' ORDER BY room_number ASC"
)->fetchAll();

$bookings = $pdo->query(
    "SELECT b.booking_id, b.companions_count, b.room_rate_snapshot, b.check_in_at,
            b.expected_check_out_at, b.actual_check_out_at, b.status,
            GREATEST(1, CEIL(TIMESTAMPDIFF(SECOND, b.check_in_at, COALESCE(b.actual_check_out_at, NOW())) / 86400)) AS nights_calc,
            g.full_name, r.room_id, r.room_number,
            COALESCE(c.charges_sum, 0) AS charges_sum,
            COALESCE(p.paid_sum, 0) AS paid_sum
     FROM bookings b
     JOIN guests g ON g.guest_id = b.guest_id
     JOIN rooms r ON r.room_id = b.room_id
     LEFT JOIN (SELECT booking_id, SUM(amount) AS charges_sum FROM booking_charges GROUP BY booking_id) c ON c.booking_id = b.booking_id
     LEFT JOIN (SELECT booking_id, SUM(amount) AS paid_sum FROM payments GROUP BY booking_id) p ON p.booking_id = b.booking_id
     ORDER BY b.booking_id DESC"
)->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>

<h1>Bookings &amp; Front Desk</h1>

<?php if ($message !== ''): ?>
  <div class="alert" role="status"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<h2>Walk-In Check-In</h2>
<form method="post" action="">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <input type="hidden" name="action" value="checkin">

  <label for="full_name">Guest Name</label>
  <input id="full_name" name="full_name" required>

  <label for="contact_no">Contact</label>
  <input id="contact_no" name="contact_no">

  <label for="room_id">Room</label>
  <select id="room_id" name="room_id" required>
    <option value="">-- Select Available Room --</option>
    <?php foreach ($availableRooms as $ar): ?>
      <option value="<?= (int)$ar['room_id'] ?>">
        <?= e($ar['room_number']) ?> (<?= e($ar['room_type']) ?> — <?= number_format((float)$ar['rate'], 2) ?>)
      </option>
    <?php endforeach; ?>
  </select>

  <label for="nights">Est. Nights</label>
  <input id="nights" name="nights" type="number" min="1" value="1" required>

  <label for="companions_count">Guests</label>
  <input id="companions_count" name="companions_count" type="number" min="1" value="1" required>

  <label for="deposit">Initial Payment</label>
  <input id="deposit" name="deposit" type="number" step="0.01" min="0" value="0">

  <label for="payment_method">Method</label>
  <select id="payment_method" name="payment_method">
    <option value="Cash">Cash</option>
    <option value="GCash">GCash</option>
    <option value="Card">Card</option>
  </select>

  <button type="submit">Check In</button>
</form>

<h2>Bookings</h2>
<table border="1" cellpadding="8" cellspacing="0">
  <thead>
    <tr>
      <th>ID</th>
      <th>Guest</th>
      <th>Room</th>
      <th>Guests</th>
      <th>Room Subtotal</th>
      <th>Add-Ons</th>
      <th>Paid</th>
      <th>Balance</th>
      <th>Status</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($bookings as $b): ?>
      <?php
        $roomSub = (float)$b['room_rate_snapshot'] * (int)$b['nights_calc'];
        $grand   = $roomSub + (float)$b['charges_sum'];
        $bal     = max(0, $grand - (float)$b['paid_sum']);
      ?>
      <tr>
        <td><?= (int)$b['booking_id'] ?></td>
        <td><?= e($b['full_name']) ?></td>
        <td><?= e($b['room_number']) ?></td>
        <td><?= (int)$b['companions_count'] ?></td>
        <td><?= number_format($roomSub, 2) ?></td>
        <td><?= number_format((float)$b['charges_sum'], 2) ?></td>
        <td><?= number_format((float)$b['paid_sum'], 2) ?></td>
        <td><?= number_format($bal, 2) ?></td>
        <td><?= e($b['status']) ?></td>
        <td>
          <?php if ($b['status'] === 'Active'): ?>
            <form method="post" action="" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="add_charge">
              <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
              <input name="description" placeholder="Add-on" required>
              <input name="amount" type="number" step="0.01" min="0.01" placeholder="Amt" style="width:75px;" required>
              <button type="submit">+ Charge</button>
            </form>
            <form method="post" action="" style="display:inline;">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="checkout">
              <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
              <select name="payment_method">
                <option value="Cash">Cash</option>
                <option value="GCash">GCash</option>
                <option value="Card">Card</option>
              </select>
              <button type="submit">Check Out</button>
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