<?php
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'views/admin/dashboard.php' : 'index.php');
}

$pageTitle = 'Log In | Coloured Yarns and More';
$bodyClass = 'account-page-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active auth-page" id="accountPage">
  <a href="<?= url('index.php') ?>" class="auth-home-btn" title="Back to Home" aria-label="Back to Home">
    <i class="ri-home-line"></i>
  </a>

  <div class="auth-shell">
    <a href="<?= url('index.php') ?>" class="auth-logo" aria-label="<?= e(SHOP_NAME) ?>, home"><?= brand_logo() ?></a>

    <h1 class="auth-title">Login</h1>
    <p class="auth-subtitle">Shop handmade pieces, save favourites to your wishlist and keep track of your orders.</p>

    <form id="loginForm" class="auth-form js-login-form" action="<?= url('actions/login_action.php') ?>" method="POST" novalidate>
      <?= csrf_field() ?>

      <div class="auth-field">
        <div class="float-field">
          <input type="email" id="loginEmail" name="email" placeholder=" " required maxlength="100" autocomplete="email" value="<?= e(old('email')) ?>" />
          <label for="loginEmail">Email address*</label>
        </div>
        <small class="field-error" data-for="loginEmail"></small>
      </div>

      <div class="auth-field">
        <div class="float-field has-toggle">
          <input type="password" id="loginPassword" name="password" placeholder=" " required autocomplete="current-password" />
          <label for="loginPassword">Password*</label>
          <span class="password-toggle-icon" data-toggle="loginPassword" role="button" aria-label="Show password"><i class="ri-eye-off-line"></i></span>
        </div>
        <small class="field-error" data-for="loginPassword"></small>
      </div>
      <a class="auth-forgot" href="<?= url('views/forgot_password.php') ?>">Forgot password?</a>

      <button type="submit" class="auth-submit">Log In</button>
    </form>

    <?php require __DIR__ . '/layout/google_button.php'; ?>

    <p class="auth-switch">Don't have an account? <a href="<?= url('views/register.php') ?>">Sign up</a></p>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
