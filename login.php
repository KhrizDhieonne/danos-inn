<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT user_id, full_name, password_hash, role, is_active
             FROM users WHERE username = :u LIMIT 1'
        );
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            header('Location: /danos-inn/dashboard.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign In — Dano's Inn</title>
  <link rel="stylesheet" href="/danos-inn/assets/css/style.css">
</head>
<body class="wrap">
  <form class="card" method="post" action="">
    <h1>Dano's Inn — Staff Sign In</h1>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if ($error !== ''): ?>
      <div class="alert" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
    <label for="username">Username</label><br>
    <input id="username" name="username" autocomplete="username" required><br><br>
    <label for="password">Password</label><br>
    <input id="password" name="password" type="password" autocomplete="current-password" required><br><br>
    <button type="submit">Sign In to Front Desk</button>
  </form>
</body>
</html>