<?php
// ============================================================
//  pages/profile.php  –  View & edit user profile (CRUD)
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
require_login();

$user    = current_user();
$errors  = [];
$success = '';

// ── UPDATE profile ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update') {
    verify_csrf();

    $result = update_profile($user['id'], [
        'full_name'  => $_POST['full_name']  ?? '',
        'bio'        => $_POST['bio']        ?? '',
        'avatar_url' => $_POST['avatar_url'] ?? '',
    ]);

    if ($result['ok']) {
        $success = 'Profile updated successfully.';
        $user    = current_user(); // Refresh
    } else {
        $errors = $result['errors'];
    }
}

// ── CHANGE PASSWORD ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    verify_csrf();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password_hash'])) {
        $errors[] = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $errors[] = 'New password must be at least 8 characters.';
    } elseif ($new !== $confirm) {
        $errors[] = 'New passwords do not match.';
    } else {
        $hash = password_hash($new, PASSWORD_BCRYPT);
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['id']]);
        log_activity($user['id'], 'Changed password');
        $success = 'Password changed successfully.';
    }
}

// ── DELETE account ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    delete_account($user['id']);
    logout_user();
    redirect(APP_URL . '/auth/register.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Profile – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="dashboard-grid">
  <aside class="sidebar">
    <a href="<?= APP_URL ?>/pages/dashboard.php" class="sidebar-link"><span class="icon">🏠</span> Dashboard</a>
    <a href="<?= APP_URL ?>/pages/profile.php"   class="sidebar-link active"><span class="icon">👤</span> Profile</a>
    <a href="<?= APP_URL ?>/pages/payment.php"   class="sidebar-link"><span class="icon">💳</span> Upgrade Plan</a>
    <a href="<?= APP_URL ?>/pages/logs.php"      class="sidebar-link"><span class="icon">📋</span> Activity Logs</a>
  </aside>

  <main class="main-content">
    <div class="fade-in">
      <h2 style="margin-bottom:1.5rem">Edit Profile</h2>

      <?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $e): ?><div>• <?= e($e) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- ── UPDATE INFO ──────────────────────────────────── -->
      <div class="card" style="margin-bottom:1.25rem">
        <h3 style="margin-bottom:1.25rem">Personal Information</h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
            <div class="form-group">
              <label for="username">Username</label>
              <input type="text" class="form-control" value="<?= e($user['username']) ?>" disabled>
              <small style="color:var(--text-muted);font-size:0.78rem">Usernames cannot be changed.</small>
            </div>
            <div class="form-group">
              <label for="full_name">Full Name</label>
              <input type="text" id="full_name" name="full_name" class="form-control"
                     placeholder="Your full name" value="<?= e($user['full_name']) ?>">
            </div>
          </div>

          <div class="form-group">
            <label for="avatar_url">Avatar URL</label>
            <input type="url" id="avatar_url" name="avatar_url" class="form-control"
                   placeholder="https://example.com/photo.jpg" value="<?= e($user['avatar_url']) ?>">
          </div>

          <div class="form-group">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" class="form-control"
                      placeholder="Tell us a bit about yourself..."><?= e($user['bio']) ?></textarea>
          </div>

          <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
      </div>

      <!-- ── CHANGE PASSWORD ─────────────────────────────── -->
      <div class="card" style="margin-bottom:1.25rem">
        <h3 style="margin-bottom:1.25rem">Change Password</h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">

          <div class="form-group">
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" class="form-control" required>
          </div>
          <div class="form-group">
            <label for="new_password">New Password</label>
            <input type="password" id="new_password" name="new_password" class="form-control"
                   placeholder="Min. 8 characters" required>
            <div style="height:4px;background:var(--bg-input);border-radius:99px;margin-top:8px;overflow:hidden">
              <div id="strength-bar" class="strength-bar" style="width:0%"></div>
            </div>
            <small id="strength-label" style="color:var(--text-muted);font-size:0.78rem"></small>
          </div>
          <div class="form-group">
            <label for="confirm_password">Confirm New Password</label>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
          </div>

          <button type="submit" class="btn btn-outline">Update Password</button>
        </form>
      </div>

      <!-- ── DELETE ACCOUNT ─────────────────────────────── -->
      <div class="card" style="border-color:rgba(239,68,68,0.25)">
        <h3 style="color:var(--danger);margin-bottom:0.5rem">Danger Zone</h3>
        <p style="margin-bottom:1rem;font-size:0.9rem">
          Permanently deletes your account and all associated data. This action cannot be undone.
        </p>
        <form method="post" onsubmit="return confirmDelete()">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete">
          <button type="submit" class="btn btn-danger">Delete My Account</button>
        </form>
      </div>

    </div>
  </main>
</div>

<script>
// Override the strength bar to target new_password field on this page
document.addEventListener('DOMContentLoaded', () => {
  updateStrengthBar('new_password', 'strength-bar', 'strength-label');
});
</script>
<script src="<?= APP_URL ?>/assets/app.js"></script>
</body>
</html>
