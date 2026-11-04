<?php
// ============================================================
//  config/db.php  –  PDO database connection (singleton)
// ============================================================

require_once __DIR__ . '/config.php';

function db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST, DB_NAME, DB_CHARSET
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Never expose DB errors to users in production!
            error_log('DB connection failed: ' . $e->getMessage());
            die('<p style="color:red;font-family:monospace">Database connection failed. Check config/config.php.</p>');
        }
    }

    return $pdo;
}
