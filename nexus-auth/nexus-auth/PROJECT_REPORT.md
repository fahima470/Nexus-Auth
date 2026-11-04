# Nexus Auth – Project Report

**Course:** Web Technologies  
**Project:** Build a Responsive Web Application with User Authentication and Profile Management  
**Student:** [Your Name]  
**Submission Date:** [Date]

---

## 1. Project Overview

**Nexus Auth** is a full-stack, responsive web application that provides complete user account management. Built with PHP, MySQL, and Bootstrap-compatible CSS, it features a dark glassmorphism UI aesthetic with full authentication, CRUD profile management, email verification, password reset, a dummy payment simulation, and a user activity log.

---

## 2. Technology Stack

| Layer       | Technology                               |
|-------------|------------------------------------------|
| Frontend    | HTML5, CSS3 (custom system), JavaScript  |
| Backend     | PHP 8.1+                                 |
| Database    | MySQL 8 (via PDO)                        |
| Email       | PHPMailer 6 (SMTP)                       |
| Font        | Google Fonts (Space Grotesk, JetBrains Mono) |
| Security    | CSRF tokens, bcrypt, session hardening   |

---

## 3. System Design

### 3.1 Directory Structure

```
nexus-auth/
├── config/
│   ├── config.php          # App constants (DB, SMTP, URLs)
│   └── db.php              # PDO singleton connection
├── includes/
│   ├── auth.php            # Register, login, verify, reset, logout
│   ├── helpers.php         # CSRF, flash messages, CRUD, activity log
│   ├── mailer.php          # PHPMailer wrapper + email templates
│   └── navbar.php          # Shared navbar partial
├── assets/
│   ├── style.css           # Full design system (dark/light mode)
│   └── app.js              # Client-side validation, card preview, theme toggle
├── auth/
│   ├── login.php           # Login form + handler
│   ├── register.php        # Registration form + handler
│   ├── verify.php          # Email verification via token
│   ├── forgot.php          # Password reset request
│   └── reset.php           # Password reset form
├── pages/
│   ├── dashboard.php       # Main dashboard (stats, profile summary)
│   ├── profile.php         # Edit profile, change password, delete account
│   ├── payment.php         # Dummy payment simulation with card preview
│   └── logs.php            # Paginated activity/login history
├── index.php               # Entry point (redirects based on auth state)
├── logout.php              # Session destroy + redirect
├── nexus.sql               # Full database schema
├── composer.json           # PHPMailer dependency
└── .htaccess               # Security headers, directory protection
```

### 3.2 Database Schema (ERD Summary)

**users** — stores all user account data including hashed password, verification token, reset token, and dark mode preference.

**activity_logs** — records every meaningful action (login, logout, profile update, etc.) with IP address and user agent.

**payments** — stores dummy payment records with plan name, amount, status, and transaction reference.

All foreign keys use `ON DELETE CASCADE` so deleting a user removes their associated records.

### 3.3 Authentication Flow

```
Register → hash password (bcrypt) → store verify_token → send email
         ↓
User clicks email link → verify.php validates token → marks is_verified = 1
         ↓
Login → check password_verify() → check is_verified → regenerate_session_id() → set $_SESSION
         ↓
All protected pages call require_login() which checks $_SESSION['user_id']
```

---

## 4. Feature Implementation

### 4.1 Registration & Validation

**Front-end (JavaScript):**
- Real-time password strength meter (checks length, uppercase, digits, special chars)
- Live pattern matching for email format
- Confirm password match check
- All errors shown inline above the form

**Back-end (PHP):**
- Username length (3–50 chars), valid email, password length checks
- Duplicate email/username check with a single SQL query
- `password_hash()` with `PASSWORD_BCRYPT` algorithm

### 4.2 Email Verification

A 64-byte hex token (`bin2hex(random_bytes(32))`) is stored in `users.verify_token` at registration. PHPMailer sends a branded HTML email with a link to `/auth/verify.php?token=...`. The handler checks the token, sets `is_verified = 1`, and clears the token column.

### 4.3 Session Management

Sessions are hardened with:
- `session.cookie_httponly = 1` (blocks JS access to session cookie)
- `session.use_strict_mode = 1` (rejects unrecognised session IDs)
- `session_regenerate_id(true)` on login (prevents session fixation attacks)
- Sessions are fully destroyed on logout (both `session_unset()` and `session_destroy()`)

### 4.4 CSRF Protection

Every form includes a hidden CSRF token field (`csrf_field()`). Every POST handler calls `verify_csrf()` which uses `hash_equals()` (timing-safe comparison) to validate the token against the one stored in `$_SESSION`.

### 4.5 Profile CRUD

| Operation | Implementation |
|-----------|---------------|
| **Create** | Registration form → `register_user()` → INSERT |
| **Read**   | `current_user()` runs SELECT on every protected page |
| **Update** | `update_profile()` builds a parameterised UPDATE, also `change_password()` |
| **Delete** | `delete_account()` runs DELETE with CASCADE clearing related rows |

### 4.6 Password Reset

1. User enters email → `request_password_reset()` generates a token and sets `reset_expires = NOW() + 1 hour`
2. PHPMailer sends a reset link (always shows success to prevent email enumeration)
3. `reset.php` validates token expiry with `reset_expires > NOW()` in SQL, then `password_hash()` on the new password and clears the token

### 4.7 Dark/Light Mode Toggle

The `theme-toggle` button calls `toggleTheme()` (app.js). The class `light-mode` is toggled on `<body>`, CSS variables re-resolve instantly. The preference is saved to `localStorage`. On every page load, a script in the `<head>` reads localStorage and sets the class before any content renders (avoids flash of wrong theme).

### 4.8 Dummy Payment Simulation

The payment page shows three subscription plans (Starter $9.99, Pro $24.99, Business $79.99). A live credit card preview updates as the user types. On submission, PHP validates card number format (16 digits), expiry (MM/YY), CVV (3–4 digits), and cardholder name. A random transaction reference is generated and the payment is recorded in the `payments` table with `status = 'success'`. No real payment gateway is involved.

### 4.9 Activity Log

Every significant action calls `log_activity()` which inserts into `activity_logs` with the action string, IP address, and user agent. The logs page paginates results (15 per page) and shows action icons based on keyword matching.

---

## 5. Security Measures

| Threat | Mitigation |
|--------|-----------|
| SQL Injection | All queries use PDO prepared statements |
| XSS | All output passes through `e()` → `htmlspecialchars()` |
| CSRF | Per-session CSRF tokens on every form |
| Session Fixation | `session_regenerate_id(true)` on login |
| Brute Force | (Extension: add rate-limiting with login_attempts table) |
| Password Storage | bcrypt via `password_hash()` + `password_verify()` |
| Directory Traversal | `.htaccess` blocks direct access to config/, includes/, vendor/ |
| Sensitive Files | `.htaccess` blocks .sql, .env, .log files |
| Email Enumeration | Password reset always returns success regardless of email existence |

---

## 6. Setup & Installation

### Prerequisites
- PHP 8.1+
- MySQL 8.0+
- Composer
- A web server (Apache/Nginx) or PHP built-in server
- A Gmail/SMTP account for sending emails

### Step-by-step Setup

**Step 1 — Clone / copy project files**
```bash
# Place the nexus-auth folder inside your web root, e.g.:
cp -r nexus-auth /var/www/html/
# or for XAMPP:
cp -r nexus-auth C:/xampp/htdocs/
```

**Step 2 — Install PHPMailer**
```bash
cd nexus-auth
composer install
```

**Step 3 — Create the database**
```sql
-- In phpMyAdmin or MySQL CLI:
mysql -u root -p < nexus.sql
```

**Step 4 — Configure the app**

Edit `config/config.php`:
```php
define('APP_URL', 'http://localhost/nexus-auth');  // Your base URL
define('DB_USER', 'root');     // Your MySQL username
define('DB_PASS', '');         // Your MySQL password

define('MAIL_USER', 'you@gmail.com');        // Gmail address
define('MAIL_PASS', 'your_app_password');    // Gmail App Password (not your login password)
```

> **Gmail App Password:** Go to Google Account → Security → 2-Step Verification → App Passwords → Create one for "Mail".

**Step 5 — Run the app**
```
http://localhost/nexus-auth/
```

---

## 7. Usage Instructions

1. **Register** — fill in username, email, and password. A verification email is sent.
2. **Verify** — click the link in your email inbox.
3. **Login** — enter your credentials. The app redirects to your dashboard.
4. **Dashboard** — view account stats, recent activity, and profile summary.
5. **Profile** — update your full name, bio, avatar URL, or change your password. You can also delete your account.
6. **Upgrade Plan** — select a plan, enter (dummy) card details, and complete the simulated payment.
7. **Activity Logs** — view a full paginated history of all actions on your account.
8. **Dark/Light Mode** — toggle the theme using the button in the top navigation bar.
9. **Password Reset** — if you forget your password, use the "Forgot password?" link on the login page.

---

## 8. Possible Extensions

- Rate limiting (track failed logins, lock account after N attempts)
- OAuth login (Google, GitHub)
- Two-factor authentication (TOTP)
- Admin panel to view/manage all users
- Profile photo upload (store on server or cloud)
- Real payment gateway integration (Stripe, PayPal)

---

## 9. References

- PHP Manual: https://www.php.net/manual
- PDO Documentation: https://www.php.net/manual/en/book.pdo.php
- PHPMailer: https://github.com/PHPMailer/PHPMailer
- OWASP Authentication Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html
- Bootstrap Docs: https://getbootstrap.com/docs/5.3
