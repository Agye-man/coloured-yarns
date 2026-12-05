<?php
/**
 * Shared page footer (View layout): site footer, cart drawer, mobile menu, toasts and scripts.
 * Uses $cartItems from header.php.
 */
$bag = CartController::summarize($cartItems);
$cartSubtotal = $bag['subtotal'];          // pieces + gift wrapping
$deliveryBase = $bag['items_subtotal'];    // free delivery is worked out on the pieces only
$cartOpen = ($_GET['cart'] ?? '') === 'open';
$progress = $deliveryBase > 0 ? min(100, ($deliveryBase / FREE_DELIVERY_THRESHOLD) * 100) : 0;
?>
  </div> <!-- /storefrontView -->

  <footer class="footer" id="mainFooter">
    <div class="container">
      <div class="footer-grid<?= (page_enabled('about') || page_enabled('contact')) ? '' : ' footer-grid-3' ?>">
        <div class="footer-brand">
          <div class="footer-logo">COLOURED <span>YARNS</span></div>
          <p class="footer-about">Handmade everyday and occasion wear that blends African prints with modern tailoring. Made to fit, made in Accra.</p>
          <div class="footer-socials">
            <a href="https://instagram.com/" class="social-link" target="_blank" rel="noopener"><i class="ri-instagram-line"></i></a>
            <a href="https://www.tiktok.com/" class="social-link" target="_blank" rel="noopener"><i class="ri-tiktok-line"></i></a>
            <a href="https://facebook.com/" class="social-link" target="_blank" rel="noopener"><i class="ri-facebook-line"></i></a>
          </div>
        </div>

        <div>
          <h4 class="footer-col-title">Browse</h4>
          <ul class="footer-links">
            <li><a href="<?= url('views/all_products.php') ?>" class="footer-link">Shop All Pieces</a></li>
            <li><a href="<?= url('views/all_products.php?type[]=1') ?>" class="footer-link">Dresses &amp; Kaftans</a></li>
            <li><a href="<?= url('views/all_products.php?type[]=2') ?>" class="footer-link">Blazers &amp; Outerwear</a></li>
            <li><a href="<?= url('views/fabrics.php') ?>" class="footer-link">Know Your Fabric</a></li>
          </ul>
        </div>

        <?php if (page_enabled('about') || page_enabled('contact')): ?>
        <div>
          <h4 class="footer-col-title">Support</h4>
          <ul class="footer-links">
            <?php if (page_enabled('contact')): ?>
              <li><a href="<?= url('views/contact.php') ?>" class="footer-link">Delivery &amp; Returns</a></li>
            <?php endif; ?>
            <?php if (page_enabled('about')): ?>
              <li><a href="<?= url('views/about.php') ?>" class="footer-link">Our Story</a></li>
            <?php endif; ?>
            <?php if (page_enabled('contact')): ?>
              <li><a href="<?= url('views/contact.php') ?>" class="footer-link">Contact Us</a></li>
            <?php endif; ?>
          </ul>
        </div>
        <?php endif; ?>

        <div>
          <h4 class="footer-col-title">Workshop</h4>
          <ul class="footer-links" style="line-height: 1.8;">
            <li>Ring Road Central,</li>
            <li>Accra, Ghana</li>
            <li>info@colouredyarns.com</li>
            <li>+233 20 000 0000</li>
          </ul>
        </div>
      </div>

      <div class="footer-bottom">
        <div class="footer-bottom-info">
          <p class="copyright">&copy; <?= date('Y') ?> Coloured Yarns and More. All rights reserved.</p>
          <a href="<?= url('views/admin/dashboard.php') ?>" class="staff-portal-link">Staff Portal</a>
        </div>
        <div class="payment-methods">
          <i class="ri-smartphone-line" title="Mobile Money"></i>
          <i class="ri-visa-fill" title="Visa"></i>
          <i class="ri-mastercard-fill" title="Mastercard"></i>
          <i class="ri-paypal-fill" title="PayPal"></i>
        </div>
      </div>
    </div>
  </footer>

  <!-- Drawers -->
  <div class="drawer-backdrop<?= $cartOpen ? ' active' : '' ?>" id="drawerBackdrop"></div>

  <div class="drawer<?= $cartOpen ? ' active' : '' ?>" id="cartDrawer">
    <div class="drawer-header">
      <h3 class="drawer-title">Shopping Bag</h3>
      <div class="drawer-close" id="cartDrawerCloseBtn"><i class="ri-close-line"></i></div>
    </div>

    <div class="drawer-body">
      <div class="cart-shipping-bar">
        <?php if ($deliveryBase <= 0): ?>
          <p class="shipping-bar-text">Add items to see your delivery savings.</p>
        <?php elseif ($deliveryBase >= FREE_DELIVERY_THRESHOLD): ?>
          <p class="shipping-bar-text">Congratulations! You qualify for <span>free local delivery in Ghana</span>.</p>
        <?php else: ?>
          <p class="shipping-bar-text">You are <span><?= money(FREE_DELIVERY_THRESHOLD - $deliveryBase) ?></span> away from free local delivery in Ghana.</p>
        <?php endif; ?>
        <div class="shipping-bar-track">
          <div class="shipping-bar-progress" style="width: <?= round($progress, 1) ?>%;"></div>
        </div>
      </div>

      <div class="cart-items">
        <?php if (!$cartItems): ?>
          <div class="cart-empty-state">
            <div class="cart-empty-icon"><i class="ri-shopping-bag-2-line"></i></div>
            <p>Your shopping bag is empty.</p>
            <a class="btn btn-secondary" href="<?= url('views/all_products.php') ?>" style="margin-top: 20px;">Start Shopping</a>
          </div>
        <?php else: ?>
          <?php foreach ($bag['boxes'] as $giftBox): ?>
            <?php require __DIR__ . '/cart_gift_box.php'; ?>
          <?php endforeach; ?>
          <?php foreach ($bag['lines'] as $line): ?>
            <div class="cart-item">
              <img src="<?= e(product_img($line['product_image'])) ?>" alt="<?= e($line['product_title']) ?>" class="cart-item-img" />
              <div class="cart-item-info">
                <div>
                  <h4 class="cart-item-title"><?= e($line['product_title']) ?></h4>
                  <p class="cart-item-options">
                    <?= $line['color_name'] ? 'Color: ' . e($line['color_name']) . ' / ' : '' ?>Size: <?= e($line['size']) ?>
                  </p>
                </div>
                <div class="cart-item-actions">
                  <div class="quantity-selector">
                    <form action="<?= url('actions/update_qty_action.php') ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="cart_id" value="<?= (int) $line['cart_id'] ?>" />
                      <input type="hidden" name="delta" value="-1" />
                      <button type="submit" class="qty-btn" aria-label="Decrease quantity"><i class="ri-subtract-line"></i></button>
                    </form>
                    <span class="qty-val"><?= (int) $line['qty'] ?></span>
                    <form action="<?= url('actions/update_qty_action.php') ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="cart_id" value="<?= (int) $line['cart_id'] ?>" />
                      <input type="hidden" name="delta" value="1" />
                      <button type="submit" class="qty-btn" aria-label="Increase quantity"><i class="ri-add-line"></i></button>
                    </form>
                  </div>
                  <form action="<?= url('actions/remove_from_cart_action.php') ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cart_id" value="<?= (int) $line['cart_id'] ?>" />
                    <button type="submit" class="item-remove">Remove</button>
                  </form>
                </div>
              </div>
              <div style="text-align: right;">
                <span class="cart-item-price"><?= money($line['qty'] * $line['product_price']) ?></span>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="drawer-footer">
      <div class="cart-summary-row">
        <span>Subtotal</span>
        <span><?= money($bag['items_subtotal']) ?></span>
      </div>
      <?php if ($bag['boxes']): ?>
        <div class="cart-summary-row">
          <span>Gift wrapping</span>
          <span><?= $bag['wrap_total'] > 0 ? money($bag['wrap_total']) : 'Free' ?></span>
        </div>
      <?php endif; ?>
      <div class="cart-summary-row">
        <span>Local Delivery</span>
        <span>Calculated at checkout</span>
      </div>
      <div class="cart-summary-row total">
        <span>Total</span>
        <span><?= money($cartSubtotal) ?></span>
      </div>
      <?php if ($cartItems && is_admin()): ?>
        <p style="font-size: .85rem; margin: 0;">You are signed in as the shop owner. <a href="<?= url('logout.php') ?>">Log out</a> and sign in with a customer account to check out.</p>
      <?php elseif ($cartItems && !is_logged_in()): ?>
        <a class="btn btn-primary" href="<?= url('views/checkout.php') ?>" style="width: 100%; text-align: center;">Log in to Checkout</a>
      <?php elseif ($cartItems): ?>
        <a class="btn btn-primary" href="<?= url('views/checkout.php') ?>" style="width: 100%; text-align: center;">Proceed to Checkout</a>
      <?php else: ?>
        <button class="btn btn-primary" type="button" disabled style="width: 100%; opacity: .5; cursor: not-allowed;">Proceed to Checkout</button>
      <?php endif; ?>
    </div>
  </div>

  <div class="drawer left" id="mobileMenuDrawer">
    <div class="drawer-header">
      <h3 class="drawer-title">Menu</h3>
      <div class="drawer-close" id="mobileMenuCloseBtn"><i class="ri-close-line"></i></div>
    </div>
    <div class="drawer-body">
      <nav style="display: flex; flex-direction: column; gap: 24px;">
        <a href="<?= url('index.php') ?>" class="nav-link mobile-nav-link<?= nav_active('home', $activeNav) ?>">Home</a>
        <a href="<?= url('views/all_products.php') ?>" class="nav-link mobile-nav-link<?= nav_active('shop', $activeNav) ?>">Shop</a>
        <a href="<?= url('views/gift_box.php') ?>" class="nav-link mobile-nav-link<?= nav_active('gift', $activeNav) ?>">Gift Box</a>
        <a href="<?= url('views/fabrics.php') ?>" class="nav-link mobile-nav-link<?= nav_active('fabrics', $activeNav) ?>">Know Your Fabric</a>
        <a href="<?= url('views/wishlist.php') ?>" class="nav-link mobile-nav-link">Wishlist</a>
        <?php if (page_enabled('about')): ?>
          <a href="<?= url('views/about.php') ?>" class="nav-link mobile-nav-link<?= nav_active('about', $activeNav) ?>">About</a>
        <?php endif; ?>
        <?php if (page_enabled('contact')): ?>
          <a href="<?= url('views/contact.php') ?>" class="nav-link mobile-nav-link<?= nav_active('contact', $activeNav) ?>">Contact</a>
        <?php endif; ?>
        <a href="<?= url(is_logged_in() ? 'views/account/my_account.php' : 'views/login.php') ?>" class="nav-link mobile-nav-link">
          <?= is_logged_in() ? e($_SESSION['customer_name']) : 'Account / Login' ?>
        </a>
      </nav>
    </div>
  </div>

  <div id="toastContainer" class="toast-container"></div>
  <script>window.CY_FLASHES = <?= json_encode(take_flashes(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="<?= asset('js/validate.js') ?>"></script>
  <script src="<?= asset('js/main.js') ?>"></script>
  <?php clear_old(); ?>
</body>
</html>
