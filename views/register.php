<?php
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect('index.php');
}

$prefix = old('phone_prefix', '+233');
$pageTitle = 'Create Account | Coloured Yarns and More';
$bodyClass = 'account-page-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active auth-page" id="accountPage">
  <a href="<?= url('index.php') ?>" class="auth-home-btn" title="Back to Home" aria-label="Back to Home">
    <i class="ri-home-line"></i>
  </a>

  <div class="auth-shell">
    <a href="<?= url('index.php') ?>" class="auth-logo" aria-label="<?= e(SHOP_NAME) ?>, home"><?= brand_logo() ?></a>

    <h1 class="auth-title">Sign Up</h1>
    <p class="auth-subtitle">One account for your orders, wishlist and delivery details. We'll email you a code to confirm it's you.</p>

    <form id="registerForm" class="auth-form" action="<?= url('actions/register_action.php') ?>" method="POST" novalidate>
      <?= csrf_field() ?>

      <div class="auth-row-split">
        <div class="auth-field">
          <div class="float-field">
            <input type="text" id="registerFirstName" name="first_name" placeholder=" " required maxlength="50" autocomplete="given-name" value="<?= e(old('first_name')) ?>" />
            <label for="registerFirstName">First name*</label>
          </div>
          <small class="field-error" data-for="registerFirstName"></small>
        </div>
        <div class="auth-field">
          <div class="float-field">
            <input type="text" id="registerLastName" name="last_name" placeholder=" " required maxlength="50" autocomplete="family-name" value="<?= e(old('last_name')) ?>" />
            <label for="registerLastName">Last name*</label>
          </div>
          <small class="field-error" data-for="registerLastName"></small>
        </div>
      </div>

      <div class="auth-field">
        <div class="float-field has-prefix">
          <div class="auth-prefix">
            <select name="phone_prefix" aria-label="Country code">
              <?php foreach (['+233', '+1', '+44'] as $p): ?>
                <option value="<?= e($p) ?>"<?= $prefix === $p ? ' selected' : '' ?>><?= e($p) ?></option>
              <?php endforeach; ?>
            </select>
            <i class="ri-arrow-down-s-line"></i>
          </div>
          <div class="float-field-inner">
            <input type="tel" id="registerPhone" name="phone" placeholder=" " required maxlength="15" autocomplete="tel-national" value="<?= e(old('phone')) ?>" />
            <label for="registerPhone">Phone number*</label>
          </div>
        </div>
        <small class="field-error" data-for="registerPhone"></small>
      </div>

      <div class="auth-field">
        <div class="float-field">
          <input type="email" id="registerEmail" name="email" placeholder=" " required maxlength="100" autocomplete="email" value="<?= e(old('email')) ?>" />
          <label for="registerEmail">Email address*</label>
        </div>
        <small class="field-error" data-for="registerEmail"></small>
      </div>

      <div class="auth-field">
        <div class="float-field has-toggle">
          <input type="password" id="registerPassword" name="password" placeholder=" " required autocomplete="new-password" />
          <label for="registerPassword">Password*</label>
          <span class="password-toggle-icon" data-toggle="registerPassword" role="button" aria-label="Show password"><i class="ri-eye-off-line"></i></span>
        </div>
        <small class="auth-hint">At least 8 characters, including a number.</small>
        <small class="field-error" data-for="registerPassword"></small>
      </div>

      <div class="auth-field">
        <div class="float-field has-toggle">
          <input type="password" id="registerConfirmPassword" name="confirm_password" placeholder=" " required autocomplete="new-password" />
          <label for="registerConfirmPassword">Confirm password*</label>
          <span class="password-toggle-icon" data-toggle="registerConfirmPassword" role="button" aria-label="Show password"><i class="ri-eye-off-line"></i></span>
        </div>
        <small class="field-error" data-for="registerConfirmPassword"></small>
      </div>

      <button type="submit" class="auth-submit">Continue</button>
      <p class="legal-note">By creating an account you agree to our <a href="<?= url('views/terms.php') ?>">Terms &amp; Conditions</a> and <a href="<?= url('views/privacy.php') ?>">Privacy Policy</a>.</p>
    </form>

    <?php require __DIR__ . '/layout/google_button.php'; ?>

    <p class="auth-switch">Already have an account? <a href="<?= url('views/login.php') ?>">Log in</a></p>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
