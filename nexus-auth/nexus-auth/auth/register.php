<?php
// ============================================================
//  auth/register.php  –  User registration
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';

boot_session();
if (is_logged_in()) redirect(APP_URL . '/pages/dashboard.php');

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Back-end validation
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $result = register_user($username, $email, $password);

        if ($result['ok']) {
            // Send verification email
            $sent = send_verification_email($email, $username, $result['verify_token']);
            $success = $sent
                ? 'Account created! Check your email to verify your account.'
                : 'Account created! (Email delivery failed – ask admin for a manual verify link.)';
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
  <title>Register – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>

<div class="auth-wrapper">
  <div class="auth-card card fade-in">

    <div class="auth-logo">
      <div class="brand-name">⬡ Nexus Auth</div>
      <div class="brand-sub">Create your account</div>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div>• <?= e($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success"><?= e($success) ?></div>
      <p style="text-align:center;margin-top:1rem"><a href="<?= APP_URL ?>/auth/login.php">← Back to login</a></p>
    <?php else: ?>

    <form method="post" onsubmit="return validateRegisterForm()" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control"
               placeholder="e.g. alex_42" value="<?= e($_POST['username'] ?? '') ?>" required>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control"
               placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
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

      <button type="submit" class="btn btn-primary btn-full">Create Account</button>
    </form>

    <div class="divider">or</div>
    <p style="text-align:center;font-size:0.9rem">
      Already have an account? <a href="<?= APP_URL ?>/auth/login.php">Sign in</a>
    </p>

    <?php endif; ?>
  </div>
</div>

<script src="<?= APP_URL ?>/assets/app.js"></script>
</body>
</html>
