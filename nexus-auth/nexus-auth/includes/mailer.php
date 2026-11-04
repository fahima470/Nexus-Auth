<?php
// ============================================================
//  includes/mailer.php  –  Email sending via PHPMailer
// ============================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/config.php';

function send_email(string $toEmail, string $toName, string $subject, string $htmlBody): bool {
    $mail = new PHPMailer(true);

    try {
        // SMTP settings
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;

        // Sender / recipient
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = email_template($subject, $htmlBody);
        $mail->AltBody = strip_tags($htmlBody);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Mailer error: ' . $mail->ErrorInfo);
        return false;
    }
}

// ── Verification email ────────────────────────────────────────
function send_verification_email(string $email, string $name, string $token): bool {
    $link = APP_URL . '/auth/verify.php?token=' . urlencode($token);
    $body = "
        <h2>Welcome to " . APP_NAME . ", " . htmlspecialchars($name) . "!</h2>
        <p>Please click the button below to verify your email address:</p>
        <p style='text-align:center'>
            <a href='{$link}' style='background:#7c3aed;color:#fff;padding:12px 28px;
               border-radius:8px;text-decoration:none;font-weight:600;display:inline-block'>
               Verify Email
            </a>
        </p>
        <p style='color:#888;font-size:13px'>Link expires in 24 hours. If you didn't register, ignore this email.</p>
    ";
    return send_email($email, $name, 'Verify your ' . APP_NAME . ' account', $body);
}

// ── Password reset email ──────────────────────────────────────
function send_reset_email(string $email, string $name, string $token): bool {
    $link = APP_URL . '/auth/reset.php?token=' . urlencode($token);
    $body = "
        <h2>Password Reset</h2>
        <p>We received a request to reset the password for your " . APP_NAME . " account.</p>
        <p style='text-align:center'>
            <a href='{$link}' style='background:#7c3aed;color:#fff;padding:12px 28px;
               border-radius:8px;text-decoration:none;font-weight:600;display:inline-block'>
               Reset Password
            </a>
        </p>
        <p style='color:#888;font-size:13px'>This link expires in 1 hour. If you didn't request this, ignore it.</p>
    ";
    return send_email($email, $name, 'Reset your ' . APP_NAME . ' password', $body);
}

// ── Shared HTML email wrapper ─────────────────────────────────
function email_template(string $subject, string $body): string {
    return <<<HTML
    <!DOCTYPE html><html><head><meta charset="UTF-8">
    <style>
      body { font-family: 'Segoe UI', sans-serif; background:#0f0f1a; color:#e2e8f0; margin:0; padding:20px; }
      .card { background:#1a1a2e; border:1px solid #7c3aed44; border-radius:12px; max-width:520px; margin:auto; padding:32px; }
      h2 { color:#a78bfa; margin-top:0; }
      p  { line-height:1.7; }
    </style></head>
    <body><div class="card">
      <h2>$subject</h2>
      $body
      <hr style="border-color:#ffffff11;margin:24px 0">
      <p style="color:#555;font-size:12px;text-align:center">&copy; 2025 Nexus Auth. All rights reserved.</p>
    </div></body></html>
    HTML;
}
