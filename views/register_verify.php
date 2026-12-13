<?php
/**
 * Sign up, step 2: type the 6-digit code we emailed.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/SignupController.php';

if (is_logged_in()) {
    redirect('index.php');
}
$pending = SignupController::pending();
if ($pending === null) {
    redirect('views/register.php');
}
$wait = max(0, SignupController::RESEND_SECONDS - (time() - (int) ($pending['sent_at'] ?? 0)));

$pageTitle = 'Check Your Email | Coloured Yarns and More';
$bodyClass = 'account-page-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active auth-page" id="accountPage">
  <a href="<?= url('index.php') ?>" class="auth-home-btn" title="Back to Home" aria-label="Back to Home">
    <i class="ri-home-line"></i>
  </a>

  <div class="auth-shell">
    <a href="<?= url('index.php') ?>" class="auth-logo" aria-label="<?= e(SHOP_NAME) ?>, home"><?= brand_logo() ?></a>

    <h1 class="auth-title">Check your email</h1>
    <p class="auth-subtitle">We sent a 6-digit code to <strong><?= e($pending['email']) ?></strong>. Type it below to finish creating your account.</p>

    <form id="signupCodeForm" class="auth-form" action="<?= url('actions/signup_verify_action.php') ?>" method="POST" novalidate>
      <?= csrf_field() ?>
      <div class="auth-field">
        <div class="code-boxes" id="signupCode" role="group" aria-label="6-digit code">
          <?php for ($i = 0; $i < 6; $i++): ?>
            <input type="text" name="digits[]" class="code-box" inputmode="numeric" pattern="[0-9]*"
                   autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>" aria-label="Digit <?= $i + 1 ?>"<?= $i === 0 ? ' autofocus' : '' ?> />
          <?php endfor; ?>
        </div>
        <small class="field-error" data-for="signupCode"></small>
      </div>
      <button type="submit" class="auth-verify-btn">Create Account</button>
    </form>

    <form class="auth-resend" action="<?= url('actions/signup_verify_action.php') ?>" method="POST">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="resend" />
      <span>No email? Check your spam folder, or</span>
      <button type="submit" class="auth-link-btn" data-resend-wait="<?= (int) $wait ?>">Send a new code</button>
    </form>

    <p class="auth-switch">Wrong email? <a href="<?= url('views/register.php') ?>">Go back and change it</a></p>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
