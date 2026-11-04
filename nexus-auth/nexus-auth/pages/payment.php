<?php
// ============================================================
//  pages/payment.php  –  Dummy payment / plan upgrade
// ============================================================

require_once __DIR__ . '/../includes/auth.php';
require_login();

$user    = current_user();
$errors  = [];
$success = '';

$plans = [
    'starter'  => ['name' => 'Starter',  'price' => 9.99,  'perks' => ['5 GB Storage', 'Email Support', 'Basic Analytics']],
    'pro'      => ['name' => 'Pro',      'price' => 24.99, 'perks' => ['50 GB Storage', 'Priority Support', 'Advanced Analytics', 'API Access']],
    'business' => ['name' => 'Business', 'price' => 79.99, 'perks' => ['Unlimited Storage', '24/7 Support', 'Custom Analytics', 'API Access', 'Team Management']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $plan   = $_POST['plan']        ?? '';
    $cardNo = preg_replace('/\s/', '', $_POST['card_number'] ?? '');
    $expiry = $_POST['card_expiry'] ?? '';
    $cvv    = $_POST['card_cvv']    ?? '';
    $name   = trim($_POST['card_name'] ?? '');

    // Back-end card validation (dummy rules)
    if (!isset($plans[$plan])) $errors[] = 'Please select a valid plan.';
    if (!preg_match('/^\d{16}$/', $cardNo)) $errors[] = 'Card number must be 16 digits.';
    if (!preg_match('/^\d{2}\/\d{2}$/', $expiry)) $errors[] = 'Expiry must be MM/YY format.';
    if (!preg_match('/^\d{3,4}$/', $cvv)) $errors[] = 'CVV must be 3–4 digits.';
    if (strlen($name) < 2) $errors[] = 'Cardholder name is required.';

    if (!$errors) {
        // Simulate payment processing (always succeeds in demo)
        $txRef  = strtoupper(bin2hex(random_bytes(8)));
        $amount = $plans[$plan]['price'];

        db()->prepare(
            'INSERT INTO payments (user_id, plan, amount, status, transaction_ref, paid_at)
             VALUES (?, ?, ?, "success", ?, NOW())'
        )->execute([$user['id'], $plan, $amount, $txRef]);

        log_activity($user['id'], "Upgraded to {$plans[$plan]['name']} plan (\${$amount})");

        $success = "Payment successful! 🎉 Transaction ref: <code>{$txRef}</code>. You are now on the {$plans[$plan]['name']} plan.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Upgrade Plan – Nexus Auth</title>
  <link rel="stylesheet" href="<?= APP_URL ?>/assets/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<div class="dashboard-grid">
  <aside class="sidebar">
    <a href="<?= APP_URL ?>/pages/dashboard.php" class="sidebar-link"><span class="icon">🏠</span> Dashboard</a>
    <a href="<?= APP_URL ?>/pages/profile.php"   class="sidebar-link"><span class="icon">👤</span> Profile</a>
    <a href="<?= APP_URL ?>/pages/payment.php"   class="sidebar-link active"><span class="icon">💳</span> Upgrade Plan</a>
    <a href="<?= APP_URL ?>/pages/logs.php"      class="sidebar-link"><span class="icon">📋</span> Activity Logs</a>
  </aside>

  <main class="main-content">
    <div class="fade-in">
      <h2 style="margin-bottom:0.25rem">Upgrade Your Plan</h2>
      <p style="margin-bottom:1.5rem">
        <span class="badge badge-purple">⚡ Demo</span> &nbsp; This is a simulated payment. No real charges occur.
      </p>

      <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <?php foreach ($errors as $e): ?><div>• <?= e($e) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form method="post" id="payment-form">
        <?= csrf_field() ?>

        <!-- Plan selector -->
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:1.5rem">
          <?php foreach ($plans as $key => $plan): ?>
          <label style="cursor:pointer">
            <input type="radio" name="plan" value="<?= $key ?>" style="display:none"
                   <?= ($key === 'pro') ? 'checked' : '' ?> class="plan-radio" data-price="<?= $plan['price'] ?>">
            <div class="card plan-card" data-key="<?= $key ?>">
              <div style="font-weight:600;font-size:1.05rem;margin-bottom:4px"><?= $plan['name'] ?></div>
              <div style="font-size:1.5rem;font-weight:700;color:var(--accent-light);margin-bottom:0.75rem">
                $<?= number_format($plan['price'], 2) ?><span style="font-size:0.75rem;color:var(--text-muted)">/mo</span>
              </div>
              <?php foreach ($plan['perks'] as $perk): ?>
                <div style="font-size:0.83rem;color:var(--text-secondary);margin-bottom:3px">✓ <?= e($perk) ?></div>
              <?php endforeach; ?>
            </div>
          </label>
          <?php endforeach; ?>
        </div>

        <!-- Card preview -->
        <div class="payment-card-preview" style="margin-bottom:1.25rem" id="card-preview">
          <div style="display:flex;justify-content:space-between;align-items:center;opacity:0.7;font-size:0.78rem">
            <span>NEXUS CARD</span>
            <span>💳</span>
          </div>
          <div class="card-number" id="preview-number">•••• •••• •••• ••••</div>
          <div class="card-info">
            <span id="preview-name">CARDHOLDER NAME</span>
            <span>EXP <span id="preview-expiry">MM/YY</span></span>
          </div>
        </div>

        <!-- Card inputs -->
        <div class="card" style="margin-bottom:1.25rem">
          <h3 style="margin-bottom:1rem">Payment Details</h3>
          <div class="form-group">
            <label for="card_number">Card Number</label>
            <input type="text" id="card_number" name="card_number" class="form-control"
                   placeholder="1234 5678 9012 3456" maxlength="19" required>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
            <div class="form-group">
              <label for="card_expiry">Expiry Date</label>
              <input type="text" id="card_expiry" name="card_expiry" class="form-control"
                     placeholder="MM/YY" maxlength="5" required>
            </div>
            <div class="form-group">
              <label for="card_cvv">CVV</label>
              <input type="text" id="card_cvv" name="card_cvv" class="form-control"
                     placeholder="123" maxlength="4" required>
            </div>
          </div>
          <div class="form-group">
            <label for="card_name">Cardholder Name</label>
            <input type="text" id="card_name" name="card_name" class="form-control"
                   placeholder="As it appears on card" required>
          </div>
          <button type="submit" class="btn btn-primary btn-full" style="margin-top:0.5rem">
            💳 Pay Now
          </button>
        </div>
      </form>

    </div>
  </main>
</div>

<style>
.plan-card { transition: all 0.2s; cursor:pointer; }
.plan-radio:checked + .plan-card {
  border-color: var(--accent) !important;
  box-shadow: 0 0 0 2px var(--accent-glow);
}
</style>
<script src="<?= APP_URL ?>/assets/app.js"></script>
<script>
// Auto-format expiry
document.getElementById('card_expiry').addEventListener('input', function () {
  let v = this.value.replace(/\D/g, '').slice(0, 4);
  if (v.length >= 2) v = v.slice(0,2) + '/' + v.slice(2);
  this.value = v;
});
</script>
</body>
</html>
