<?php
require_once __DIR__ . '/../config/config.php';

// Already logged in → redirect to their dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . $_SESSION['role'] . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, password, role, is_active FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = 'Invalid username or password.';
        } elseif (!$user['is_active']) {
            $error = 'Your account has been deactivated. Contact the administrator.';
        } elseif ($password !== $user['password']) {
            $error = 'Invalid username or password.';
        } else {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];
            header('Location: ' . BASE_URL . $user['role'] . '/dashboard.php');
            exit;
        }
    }
}

// Show access-denied message if redirected here from a role-check
if (isset($_GET['error']) && $_GET['error'] === 'access') {
    $error = 'You do not have permission to access that page.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Login — <?= HOTEL_NAME ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
</head>
<body>
<div class="login-page">
  <div class="login-box">

    <div class="login-logo">
      <span class="logo-icon">✦</span>
      <h1>Zen Hotel</h1>
      <p>Room Management System</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="login-form">
      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               placeholder="Enter your username" autofocus required>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password"
               placeholder="Enter your password" required>
      </div>
      <button type="submit" class="btn btn-primary">Sign In</button>
    </form>

    <p style="text-align:center;margin-top:20px;font-size:.78rem;color:#999;">
      For staff use only. &copy; <?= date('Y') ?> <?= HOTEL_NAME ?>
    </p>
  </div>
</div>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
