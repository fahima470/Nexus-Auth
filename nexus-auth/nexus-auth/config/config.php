<?php
// ============================================================
//  config/config.php  –  Central app configuration
// ============================================================

define('APP_NAME',    'Nexus Auth');
define('APP_URL',     'http://localhost/nexus-auth');   // ← change to your domain
define('APP_VERSION', '1.0.0');

// ── Database ─────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'nexus_auth');
define('DB_USER', 'root');          // ← your MySQL username
define('DB_PASS', '');              // ← your MySQL password
define('DB_CHARSET', 'utf8mb4');

// ── Mail (PHPMailer / SMTP) ───────────────────────────────────
define('MAIL_HOST',     'smtp.gmail.com');   // ← your SMTP host
define('MAIL_PORT',     587);
define('MAIL_USER',     'you@gmail.com');    // ← sender email
define('MAIL_PASS',     'your_app_password'); // ← app password (not your real password)
define('MAIL_FROM',     'you@gmail.com');
define('MAIL_FROM_NAME', APP_NAME);

// ── Session ───────────────────────────────────────────────────
define('SESSION_LIFETIME', 3600); // 1 hour

// ── Security ─────────────────────────────────────────────────
define('TOKEN_LENGTH', 32);       // bytes for random tokens
