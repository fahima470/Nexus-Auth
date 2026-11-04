<?php
// ============================================================
//  includes/helpers.php  –  Utility functions
// ============================================================

require_once __DIR__ . '/../config/config.php';

// ── Safe redirect ─────────────────────────────────────────────
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// ── HTML-safe output ─────────────────────────────────────────
function e(mixed $val): string {
    return htmlspecialchars((string) $val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── CSRF token helpers ────────────────────────────────────────
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(TOKEN_LENGTH));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): void {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $posted = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $posted)) {
        http_response_code(403);
        die('CSRF token mismatch.');
    }
}

// ── Random token ─────────────────────────────────────────────
function random_token(): string {
    return bin2hex(random_bytes(TOKEN_LENGTH));
}

// ── Flash messages ────────────────────────────────────────────
function flash(string $key, string $msg = ''): ?string {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if ($msg) {
        $_SESSION['flash'][$key] = $msg;
        return null;
    }
    $val = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $val;
}

// ── User activity log ─────────────────────────────────────────
function log_activity(int $userId, string $action, string $ip = '', string $ua = ''): void {
    $ip = $ip ?: ($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = $ua ?: ($_SERVER['HTTP_USER_AGENT'] ?? '');
    db()->prepare(
        'INSERT INTO activity_logs (user_id, action, ip_address, user_agent) VALUES (?, ?, ?, ?)'
    )->execute([$userId, $action, $ip, substr($ua, 0, 255)]);
}

// ── Profile CRUD helpers ──────────────────────────────────────
function update_profile(int $userId, array $data): array {
    $allowed = ['full_name', 'bio', 'avatar_url'];
    $fields  = [];
    $values  = [];

    foreach ($allowed as $field) {
        if (array_key_exists($field, $data)) {
            $fields[] = "$field = ?";
            $values[] = trim($data[$field]);
        }
    }

    if (empty($fields)) return ['ok' => false, 'errors' => ['Nothing to update.']];

    $values[] = $userId;
    db()->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')
        ->execute($values);

    log_activity($userId, 'Updated profile');
    return ['ok' => true];
}

function delete_account(int $userId): void {
    log_activity($userId, 'Deleted account');
    db()->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
}
