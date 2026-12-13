<?php
/**
 * Forgot password, step 2: the link from the email opens this page to choose a new password.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/PasswordResetController.php';

$token = (string) ($_GET['token'] ?? '');
$valid = (new PasswordResetController())->findToken($token) !== null;

$pageTitle = 'Choose a New Password | Coloured Yarns and More';
$bodyClass = 'account-page-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active auth-page" id="accountPage">
  <a href="<?= url('index.php') ?>" class="auth-home-btn" title="Back to Home" aria-label="Back to Home">
    <i class="ri-home-line"></i>
  </a>

  <div class="auth-shell">
    <a href="<?= url('index.php') ?>" class="auth-logo" aria-label="<?= e(SHOP_NAME) ?>, home"><?= brand_logo() ?></a>

    <?php if (!$valid): ?>
      <h1 class="auth-title">Link expired</h1>
      <p class="auth-subtitle">This reset link has expired or was already used. Links work once, for one hour.</p>
      <a class="auth-submit" href="<?= url('views/forgot_password.php') ?>" style="display:block;text-align:center;text-decoration:none;">Get a new link</a>
    <?php else: ?>
      <h1 class="auth-title">Choose a new password</h1>
      <p class="auth-subtitle">Pick something you haven't used here before.</p>

      <form class="auth-form" id="resetForm" action="<?= url('actions/reset_password_action.php') ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>" />
        <div class="auth-field">
          <div class="float-field has-toggle">
            <input type="password" id="resetPassword" name="password" placeholder=" " required autocomplete="new-password" />
            <label for="resetPassword">New password*</label>
            <span class="password-toggle-icon" data-toggle="resetPassword" role="button" aria-label="Show password"><i class="ri-eye-off-line"></i></span>
          </div>
          <small class="auth-hint">At least 8 characters, including a number.</small>
          <small class="field-error" data-for="resetPassword"></small>
        </div>
        <div class="auth-field">
          <div class="float-field has-toggle">
            <input type="password" id="resetConfirm" name="confirm_password" placeholder=" " required autocomplete="new-password" />
            <label for="resetConfirm">Confirm new password*</label>
            <span class="password-toggle-icon" data-toggle="resetConfirm" role="button" aria-label="Show password"><i class="ri-eye-off-line"></i></span>
          </div>
          <small class="field-error" data-for="resetConfirm"></small>
        </div>
        <button type="submit" class="auth-submit">Save new password</button>
      </form>
    <?php endif; ?>

    <p class="auth-switch"><a href="<?= url('views/login.php') ?>">Back to log in</a></p>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
