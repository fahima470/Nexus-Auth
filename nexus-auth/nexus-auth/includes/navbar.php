<?php
// ============================================================
//  includes/navbar.php  –  Top navigation bar partial
// ============================================================
// Usage: require_once __DIR__ . '/../includes/navbar.php';
// Must be called after session is started and $user is loaded.
?>
<nav class="navbar">
  <a href="<?= APP_URL ?>/pages/dashboard.php" class="navbar-brand" style="text-decoration:none">
    <span class="logo-dot"></span> Nexus Auth
  </a>
  <div class="navbar-links">
    <button class="theme-toggle" id="theme-toggle" onclick="toggleTheme()">☀️ Light</button>
    <a href="<?= APP_URL ?>/pages/profile.php" class="btn btn-outline btn-sm">
      <?= e($user['username'] ?? 'Profile') ?>
    </a>
    <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm" style="color:var(--text-muted)">Sign out</a>
  </div>
</nav>
