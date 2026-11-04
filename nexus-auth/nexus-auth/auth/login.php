<?php
// ============================================================
//  auth/login.php  –  User login
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

boot_session();
if (is_logged_in()) redirect(APP_URL . '/pages/dashboard.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $result   = login_user($email, $password);

    if ($result['ok']) {
        redirect(APP_URL . '/pages/dashboard.php');
    } else {
        $errors = $result['errors'];
    }
}

$flash_success = flash('success');
$flash_info    = flash('info');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>

<div class="auth-wrapper">
  <div class="auth-card card fade-in">

    <div class="auth-logo">
      <div class="brand-name">⬡ Nexus Auth</div>
      <div class="brand-sub">Sign in to your account</div>
    </div>

    <?php if ($flash_success): ?>
      <div class="alert alert-success"><?= e($flash_success) ?></div>
    <?php endif; ?>
    <?php if ($flash_info): ?>
      <div class="alert alert-info"><?= e($flash_info) ?></div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?><div>• <?= e($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" onsubmit="return validateLoginForm()" novalidate>
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" class="form-control"
               placeholder="you@example.com" value="<?= e($_POST['email'] ?? '') ?>" required>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control"
               placeholder="Your password" required>
      </div>

      <div style="display:flex;justify-content:flex-end;margin-bottom:1.25rem">
        <a href="<?= APP_URL ?>/auth/forgot.php" style="font-size:0.85rem">Forgot password?</a>
      </div>

      <button type="submit" class="btn btn-primary btn-full">Sign In</button>
    </form>

    <div class="divider">or</div>
    <p style="text-align:center;font-size:0.9rem">
      Don't have an account? <a href="<?= APP_URL ?>/auth/register.php">Create one</a>
    </p>

  </div>
</div>

<script src="<?= APP_URL ?>/assets/app.js"></script>
</body>
</html>
