<?php
// ============================================================
//  auth/verify.php  –  Email verification via token
// ============================================================

require_once __DIR__ . '/../includes/auth.php';

boot_session();

$token   = $_GET['token'] ?? '';
$success = false;
$message = 'Invalid or expired verification link.';

if ($token) {
    $success = verify_email($token);
    if ($success) {
        $message = 'Your email has been verified! You can now log in.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Verify Email – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card card fade-in" style="text-align:center">
    <div style="font-size:3rem;margin-bottom:1rem"><?= $success ? '✅' : '❌' ?></div>
    <h2><?= $success ? 'Email Verified!' : 'Verification Failed' ?></h2>
    <p style="margin:1rem 0"><?= e($message) ?></p>
    <a href="<?= APP_URL ?>/auth/login.php" class="btn btn-primary">Go to Login</a>
  </div>
</div>
</body>
</html>
