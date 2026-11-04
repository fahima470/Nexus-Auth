<?php
// ============================================================
//  auth/forgot.php  –  Request password reset
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

boot_session();
if (is_logged_in()) redirect(APP_URL . '/pages/dashboard.php');

$message = '';
$type    = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email  = trim($_POST['email'] ?? '');
    $result = request_password_reset($email);

    if ($result['ok'] && $result['token']) {
        // Fetch username for email
        $stmt = db()->prepare('SELECT username FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        send_reset_email($email, $user['username'] ?? 'User', $result['token']);
    }

    // Always show success to prevent email enumeration
    $message = 'If an account exists for that email, a reset link has been sent.';
    $type    = 'success';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Forgot Password – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card card fade-in">
    <div class="auth-logo">
      <div class="brand-name">⬡ Nexus Auth</div>
      <div class="brand-sub">Reset your password</div>
    </div>

    <?php if ($message): ?>
      <div class="alert alert-<?= $type ?>"><?= e($message) ?></div>
    <?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="email">Your Email Address</label>
        <input type="email" id="email" name="email" class="form-control"
               placeholder="you@example.com" required>
      </div>
      <button type="submit" class="btn btn-primary btn-full">Send Reset Link</button>
    </form>

    <p style="text-align:center;margin-top:1.25rem;font-size:0.9rem">
      <a href="<?= APP_URL ?>/auth/login.php">← Back to login</a>
    </p>
  </div>
</div>
<script src="<?= APP_URL ?>/assets/app.js"></script>
</body>
</html>
