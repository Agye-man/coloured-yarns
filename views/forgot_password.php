<?php
/**
 * Forgot password, step 1: enter your email and we send a reset link.
 */
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect('views/account/my_account.php');
}
$sent = isset($_GET['sent']);

$pageTitle = 'Forgot Password | Coloured Yarns and More';
$bodyClass = 'account-page-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active auth-page" id="accountPage">
  <a href="<?= url('index.php') ?>" class="auth-home-btn" title="Back to Home" aria-label="Back to Home">
    <i class="ri-home-line"></i>
  </a>

  <div class="auth-shell">
    <a href="<?= url('index.php') ?>" class="auth-logo" aria-label="<?= e(SHOP_NAME) ?>, home"><?= brand_logo() ?></a>

    <?php if ($sent): ?>
      <h1 class="auth-title">Check your email</h1>
      <p class="auth-subtitle">If <strong><?= e(old('email')) ?: 'that email' ?></strong> has an account with us, we've sent a link to reset your password. It works for one hour.</p>
      <p class="auth-subtitle">No email after a few minutes? Check your spam folder, or <a href="<?= url('views/forgot_password.php') ?>">try again</a>.</p>
    <?php else: ?>
      <h1 class="auth-title">Forgot password?</h1>
      <p class="auth-subtitle">Enter the email you signed up with and we'll send you a link to choose a new password.</p>

      <form class="auth-form" id="forgotForm" action="<?= url('actions/forgot_password_action.php') ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="auth-field">
          <div class="float-field">
            <input type="email" id="forgotEmail" name="email" placeholder=" " required maxlength="150" autocomplete="email" value="<?= e(old('email')) ?>" />
            <label for="forgotEmail">Email address*</label>
          </div>
          <small class="field-error" data-for="forgotEmail"></small>
        </div>
        <button type="submit" class="auth-submit">Send reset link</button>
      </form>
    <?php endif; ?>

    <p class="auth-switch">Remembered it? <a href="<?= url('views/login.php') ?>">Log in</a></p>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
