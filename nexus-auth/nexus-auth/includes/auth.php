<?php
// ============================================================
//  includes/auth.php  –  Authentication & session helpers
// ============================================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/helpers.php';

// ── Session bootstrap ─────────────────────────────────────────
function boot_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

// ── Check if a user is logged in ─────────────────────────────
function is_logged_in(): bool {
    boot_session();
    return isset($_SESSION['user_id']);
}

// ── Require login (redirect if not) ──────────────────────────
function require_login(): void {
    if (!is_logged_in()) {
        redirect(APP_URL . '/auth/login.php');
    }
}

// ── Get the currently logged-in user row ─────────────────────
function current_user(): array|false {
    if (!is_logged_in()) return false;
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// ── Register a new user ───────────────────────────────────────
function register_user(string $username, string $email, string $password): array {
    $errors = [];

    // Validate
    if (strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be 3–50 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if ($errors) return ['ok' => false, 'errors' => $errors];

    // Duplicate check
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ? OR username = ?');
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) {
        return ['ok' => false, 'errors' => ['Email or username already exists.']];
    }

    $hash  = password_hash($password, PASSWORD_BCRYPT);
    $token = random_token();

    db()->prepare(
        'INSERT INTO users (username, email, password_hash, verify_token) VALUES (?, ?, ?, ?)'
    )->execute([$username, $email, $hash, $token]);

    $userId = (int) db()->lastInsertId();
    log_activity($userId, 'Registered account');

    return ['ok' => true, 'user_id' => $userId, 'verify_token' => $token];
}

// ── Log a user in ────────────────────────────────────────────
function login_user(string $email, string $password): array {
    $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'errors' => ['Invalid email or password.']];
    }
    if (!$user['is_verified']) {
        return ['ok' => false, 'errors' => ['Please verify your email before logging in.']];
    }

    // Regenerate session ID to prevent fixation
    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];

    log_activity($user['id'], 'Logged in', $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '');

    return ['ok' => true];
}

// ── Verify email token ────────────────────────────────────────
function verify_email(string $token): bool {
    $stmt = db()->prepare(
        'UPDATE users SET is_verified = 1, verify_token = NULL WHERE verify_token = ? AND is_verified = 0'
    );
    $stmt->execute([$token]);
    return $stmt->rowCount() > 0;
}

// ── Request password reset ────────────────────────────────────
function request_password_reset(string $email): array {
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Always return success to prevent user enumeration
    if (!$user) return ['ok' => true, 'token' => null, 'email' => $email];

    $token   = random_token();
    $expires = date('Y-m-d H:i:s', time() + 3600);

    db()->prepare(
        'UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?'
    )->execute([$token, $expires, $user['id']]);

    return ['ok' => true, 'token' => $token, 'email' => $email];
}

// ── Reset password with token ─────────────────────────────────
function reset_password(string $token, string $new_password): array {
    if (strlen($new_password) < 8) {
        return ['ok' => false, 'errors' => ['Password must be at least 8 characters.']];
    }

    $stmt = db()->prepare(
        'SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()'
    );
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['ok' => false, 'errors' => ['Invalid or expired reset link.']];
    }

    $hash = password_hash($new_password, PASSWORD_BCRYPT);
    db()->prepare(
        'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?'
    )->execute([$hash, $user['id']]);

    log_activity($user['id'], 'Password reset');
    return ['ok' => true];
}

// ── Log out ───────────────────────────────────────────────────
function logout_user(): void {
    boot_session();
    if (isset($_SESSION['user_id'])) {
        log_activity($_SESSION['user_id'], 'Logged out');
    }
    session_unset();
    session_destroy();
}
