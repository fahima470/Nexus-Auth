<?php
// ============================================================
//  index.php  –  Root entry point, redirect based on login state
// ============================================================

require_once __DIR__ . '/includes/auth.php';

boot_session();

if (is_logged_in()) {
    redirect(APP_URL . '/pages/dashboard.php');
} else {
    redirect(APP_URL . '/auth/login.php');
}
