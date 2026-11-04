<?php
// ============================================================
//  pages/dashboard.php  –  Main user dashboard
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();

// Fetch stats
$stmt = db()->prepare('SELECT COUNT(*) FROM activity_logs WHERE user_id = ?');
$stmt->execute([$user['id']]);
$activityCount = $stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM payments WHERE user_id = ? AND status = "success"');
$stmt->execute([$user['id']]);
$paymentsCount = $stmt->fetchColumn();

$memberDays = (int) round((time() - strtotime($user['created_at'])) / 86400);

// Recent activity (last 5)
$stmt = db()->prepare(
    'SELECT action, ip_address, logged_at FROM activity_logs WHERE user_id = ? ORDER BY logged_at DESC LIMIT 5'
);
$stmt->execute([$user['id']]);
$recentActivity = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="dashboard-grid">

  <!-- Sidebar -->
  <aside class="sidebar">
    <a href="<?= APP_URL ?>/pages/dashboard.php" class="sidebar-link active">
      <span class="icon">🏠</span> Dashboard
    </a>
    <a href="<?= APP_URL ?>/pages/profile.php" class="sidebar-link">
      <span class="icon">👤</span> Profile
    </a>
    <a href="<?= APP_URL ?>/pages/payment.php" class="sidebar-link">
      <span class="icon">💳</span> Upgrade Plan
    </a>
    <a href="<?= APP_URL ?>/pages/logs.php" class="sidebar-link">
      <span class="icon">📋</span> Activity Logs
    </a>
  </aside>

  <!-- Main content -->
  <main class="main-content">
    <div class="fade-in">
      <h2>Welcome back, <?= e($user['full_name'] ?: $user['username']) ?> 👋</h2>
      <p style="margin-bottom:1.5rem">Here's a summary of your account activity.</p>

      <!-- Stat tiles -->
      <div class="stat-grid">
        <div class="stat-tile">
          <div class="stat-value"><?= $activityCount ?></div>
          <div class="stat-label">Total Actions</div>
        </div>
        <div class="stat-tile">
          <div class="stat-value"><?= $paymentsCount ?></div>
          <div class="stat-label">Payments</div>
        </div>
        <div class="stat-tile">
          <div class="stat-value"><?= $memberDays ?></div>
          <div class="stat-label">Days Member</div>
        </div>
        <div class="stat-tile">
          <div class="stat-value"><?= $user['is_verified'] ? '✅' : '❌' ?></div>
          <div class="stat-label">Verified</div>
        </div>
      </div>

      <!-- Profile summary card -->
      <div class="card" style="margin-bottom:1.25rem">
        <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
          <?php if ($user['avatar_url']): ?>
            <img src="<?= e($user['avatar_url']) ?>" alt="Avatar" class="avatar avatar-lg">
          <?php else: ?>
            <div style="width:80px;height:80px;border-radius:50%;background:var(--accent);
                        display:flex;align-items:center;justify-content:center;font-size:2rem;color:#fff">
              <?= strtoupper(substr($user['username'], 0, 1)) ?>
            </div>
          <?php endif; ?>
          <div>
            <h3><?= e($user['full_name'] ?: $user['username']) ?></h3>
            <p style="margin:4px 0">@<?= e($user['username']) ?> · <?= e($user['email']) ?></p>
            <?php if ($user['bio']): ?>
              <p style="margin-top:6px;font-size:0.9rem"><?= e($user['bio']) ?></p>
            <?php endif; ?>
          </div>
          <div style="margin-left:auto">
            <a href="<?= APP_URL ?>/pages/profile.php" class="btn btn-outline btn-sm">Edit Profile</a>
          </div>
        </div>
      </div>

      <!-- Recent activity -->
      <div class="card">
        <h3 style="margin-bottom:1rem">Recent Activity</h3>
        <?php if ($recentActivity): ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr><th>Action</th><th>IP Address</th><th>When</th></tr>
              </thead>
              <tbody>
                <?php foreach ($recentActivity as $log): ?>
                <tr>
                  <td><?= e($log['action']) ?></td>
                  <td><code><?= e($log['ip_address'] ?: '—') ?></code></td>
                  <td><?= e(date('M j, Y H:i', strtotime($log['logged_at']))) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <p style="margin-top:1rem;font-size:0.85rem">
            <a href="<?= APP_URL ?>/pages/logs.php">View all logs →</a>
          </p>
        <?php else: ?>
          <p>No activity recorded yet.</p>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<script src="<?= APP_URL ?>/assets/app.js"></script>
</body>
</html>
