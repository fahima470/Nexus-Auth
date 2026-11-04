<?php
// ============================================================
//  pages/logs.php  –  User activity / login history
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();

// Paginate activity logs
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset  = ($page - 1) * $perPage;

$stmt = db()->prepare(
    'SELECT action, ip_address, user_agent, logged_at FROM activity_logs
     WHERE user_id = ? ORDER BY logged_at DESC LIMIT ? OFFSET ?'
);
$stmt->execute([$user['id'], $perPage, $offset]);
$logs = $stmt->fetchAll();

$total = db()->prepare('SELECT COUNT(*) FROM activity_logs WHERE user_id = ?');
$total->execute([$user['id']]);
$totalPages = (int) ceil($total->fetchColumn() / $perPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Activity Logs – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="dashboard-grid">
  <aside class="sidebar">
    <a href="<?= APP_URL ?>/pages/dashboard.php" class="sidebar-link"><span class="icon">🏠</span> Dashboard</a>
    <a href="<?= APP_URL ?>/pages/profile.php"   class="sidebar-link"><span class="icon">👤</span> Profile</a>
    <a href="<?= APP_URL ?>/pages/payment.php"   class="sidebar-link"><span class="icon">💳</span> Upgrade Plan</a>
    <a href="<?= APP_URL ?>/pages/logs.php"      class="sidebar-link active"><span class="icon">📋</span> Activity Logs</a>
  </aside>

  <main class="main-content">
    <div class="fade-in">
      <h2 style="margin-bottom:0.5rem">Activity Logs</h2>
      <p style="margin-bottom:1.5rem">A complete history of actions taken on your account.</p>

      <div class="card">
        <?php if ($logs): ?>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Action</th>
                  <th>IP Address</th>
                  <th>Browser / Device</th>
                  <th>Date & Time</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                  <td>
                    <?php
                    $icon = match(true) {
                        str_contains($log['action'], 'Login')    => '🔐',
                        str_contains($log['action'], 'password') => '🔑',
                        str_contains($log['action'], 'profile')  => '✏️',
                        str_contains($log['action'], 'Deleted')  => '🗑️',
                        str_contains($log['action'], 'Logged out') => '🚪',
                        default => '📌'
                    };
                    ?>
                    <?= $icon ?> <?= e($log['action']) ?>
                  </td>
                  <td><code><?= e($log['ip_address'] ?: '—') ?></code></td>
                  <td style="font-size:0.8rem;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"
                      title="<?= e($log['user_agent']) ?>">
                    <?= e(substr($log['user_agent'], 0, 60)) ?><?= strlen($log['user_agent']) > 60 ? '…' : '' ?>
                  </td>
                  <td style="white-space:nowrap"><?= e(date('M j, Y H:i:s', strtotime($log['logged_at']))) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <!-- Pagination -->
          <?php if ($totalPages > 1): ?>
          <div style="display:flex;gap:8px;margin-top:1rem;justify-content:center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
              <a href="?page=<?= $i ?>"
                 class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-outline' ?>">
                <?= $i ?>
              </a>
            <?php endfor; ?>
          </div>
          <?php endif; ?>

        <?php else: ?>
          <p style="text-align:center;padding:2rem;color:var(--text-muted)">No activity recorded yet.</p>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<script src="<?= APP_URL ?>/assets/app.js"></script>
</body>
</html>
