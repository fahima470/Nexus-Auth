<?php
// ============================================================
//  auth/reset.php  –  Set new password via token
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

boot_session();

$token   = $_GET['token'] ?? $_POST['token'] ?? '';
$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $token    = $_POST['token'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $result = reset_password($token, $password);
        if ($result['ok']) {
            flash('success', 'Password reset successfully. Please log in.');
            redirect(APP_URL . '/auth/login.php');
        } else {
            $errors = $result['errors'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reset Password – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card card fade-in">
    <div class="auth-logo">
      <div class="brand-name">⬡ Nexus Auth</div>
      <div class="brand-sub">Choose a new password</div>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div>• <?= e($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!$token): ?>
      <div class="alert alert-danger">Missing or invalid reset token.</div>
      <p style="text-align:center"><a href="<?= APP_URL ?>/auth/forgot.php">Request a new link</a></p>
    <?php else: ?>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">

      <div class="form-group">
        <label for="password">New Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="Min. 8 characters" required>
        <div style="height:4px;background:var(--bg-input);border-radius:99px;margin-top:8px;overflow:hidden">
          <div id="strength-bar" class="strength-bar" style="width:0%"></div>
        </div>
        <small id="strength-label" style="color:var(--text-muted);font-size:0.78rem"></small>
      </div>

      <div class="form-group">
        <label for="confirm_password">Confirm Password</label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control"
               placeholder="Repeat your password" required>
      </div>

      <button type="submit" class="btn btn-primary btn-full">Set New Password</button>
    </form>
    <?php endif; ?>
  </div>
</div>
<script src="<?= APP_URL ?>/assets/app.js"></script>
</body>
</html>
