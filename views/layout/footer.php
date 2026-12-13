<?php
/**
 * Shared page footer (View layout): site footer, cart drawer, mobile menu, toasts and scripts.
 * Uses $cartItems from header.php.
 */
$bag = CartController::summarize($cartItems);
$cartSubtotal = $bag['subtotal'];          // pieces + gift wrapping
$deliveryBase = $bag['items_subtotal'];    // free delivery is worked out on the pieces only
$cartOpen = ($_GET['cart'] ?? '') === 'open';
$freeOver = StoreListsController::freeDeliveryOver();   // 0 = no free delivery
$progress = $deliveryBase > 0 && $freeOver > 0 ? min(100, ($deliveryBase / $freeOver) * 100) : 0;
?>
  </div> <!-- /storefrontView -->
  <?php $festive = $festive ?? ['snow' => false, 'snowmen' => false]; ?>

  <?php if (!empty($festive['snowmen'])): ?>
    <div class="xmas-ground" aria-hidden="true">
      <svg class="xmas-bank" viewBox="0 0 1440 60" preserveAspectRatio="none">
        <path d="M0 60 L0 34 C90 14 170 30 260 22 C360 12 430 32 540 26 C650 20 720 8 830 20 C930 30 1010 14 1120 18 C1230 22 1300 34 1440 24 L1440 60 Z" fill="#fff"/>
        <path d="M0 34 C90 14 170 30 260 22 C360 12 430 32 540 26 C650 20 720 8 830 20 C930 30 1010 14 1120 18 C1230 22 1300 34 1440 24" fill="none" stroke="#DCE5EE" stroke-width="2"/>
      </svg>
      <svg class="xmas-scene xmas-scene--right" viewBox="0 0 360 150">
        <g transform="translate(48 138) scale(1.15)">
            <rect x="-4" y="-6" width="8" height="12" fill="#6B4A2E"/>
            <path d="M0 -92 L26 -50 L14 -50 L34 -20 L18 -20 L40 6 L-40 6 L-18 -20 L-34 -20 L-14 -50 L-26 -50 Z" fill="#1F5A3A"/>
            <path d="M0 -92 L12 -72 Q4 -66 -2 -72 Q-8 -66 -12 -72 Z M-26 -50 L26 -50 L22 -44 Q12 -40 4 -46 Q-6 -40 -14 -46 Q-20 -42 -22 -46 Z M-34 -20 L34 -20 L30 -14 Q18 -10 8 -16 Q-4 -10 -16 -16 Q-26 -12 -30 -16 Z" fill="#fff"/>
            <circle cx="-8" cy="-36" r="2.6" fill="#E8463A"/><circle cx="10" cy="-30" r="2.6" fill="#F6C445"/><circle cx="-14" cy="-4" r="2.6" fill="#3D8BE0"/><circle cx="16" cy="-2" r="2.6" fill="#E8463A"/><circle cx="2" cy="-60" r="2.4" fill="#F6C445"/>
            <path d="M0 -100 l3 7 7 0 -5.5 4.5 2 7 -6.5 -4 -6.5 4 2 -7 -5.5 -4.5 7 0 z" fill="#F6C445"/>
          </g>
        <g transform="translate(102 140) scale(0.8)">
            <rect x="-4" y="-6" width="8" height="12" fill="#6B4A2E"/>
            <path d="M0 -92 L26 -50 L14 -50 L34 -20 L18 -20 L40 6 L-40 6 L-18 -20 L-34 -20 L-14 -50 L-26 -50 Z" fill="#1F5A3A"/>
            <path d="M0 -92 L12 -72 Q4 -66 -2 -72 Q-8 -66 -12 -72 Z M-26 -50 L26 -50 L22 -44 Q12 -40 4 -46 Q-6 -40 -14 -46 Q-20 -42 -22 -46 Z M-34 -20 L34 -20 L30 -14 Q18 -10 8 -16 Q-4 -10 -16 -16 Q-26 -12 -30 -16 Z" fill="#fff"/>
            <circle cx="-8" cy="-36" r="2.6" fill="#E8463A"/><circle cx="10" cy="-30" r="2.6" fill="#F6C445"/><circle cx="-14" cy="-4" r="2.6" fill="#3D8BE0"/><circle cx="16" cy="-2" r="2.6" fill="#E8463A"/><circle cx="2" cy="-60" r="2.4" fill="#F6C445"/>
            <path d="M0 -100 l3 7 7 0 -5.5 4.5 2 7 -6.5 -4 -6.5 4 2 -7 -5.5 -4.5 7 0 z" fill="#F6C445"/>
          </g>
        <g transform="translate(130 140)">
            <rect x="0" y="-22" width="30" height="22" rx="2" fill="#C84B31"/>
            <rect x="12.0" y="-22" width="6" height="22" fill="#F6C445"/>
            <rect x="-2" y="-28" width="34" height="8" rx="2" fill="#C84B31" stroke="rgba(0,0,0,.08)"/>
            <rect x="12.0" y="-28" width="6" height="8" fill="#F6C445"/>
            <path d="M15.0 -28 q-12 -12 -14 -2 q2 6 14 2 q12 -12 14 -2 q-2 6 -14 2" fill="none" stroke="#F6C445" stroke-width="3"/>
            <path d="M0 -28 h32 v3 q-15.0 4 -32 0 z" fill="#fff" opacity=".9"/>
          </g>
        <g transform="translate(170 32)"><g transform="translate(0 0)">
            <circle cx="52" cy="88" r="24" fill="#fff" stroke="#D3DCE6" stroke-width="2"/>
            <circle cx="52" cy="52" r="17" fill="#fff" stroke="#D3DCE6" stroke-width="2"/>
            <circle cx="52" cy="82" r="2.2" fill="#2B2B2B"/><circle cx="52" cy="92" r="2.2" fill="#2B2B2B"/><circle cx="52" cy="102" r="2.2" fill="#2B2B2B"/>
            <circle cx="46" cy="48" r="1.9" fill="#2B2B2B"/><circle cx="58" cy="48" r="1.9" fill="#2B2B2B"/>
            <path d="M52 53 l11 3 -11 2 z" fill="#E07B2E"/>
            <path d="M45 59 q7 5 14 0" stroke="#2B2B2B" stroke-width="1.6" fill="none" stroke-linecap="round"/>
            <path d="M36 66 q16 7 32 0 l0 6 q-16 7 -32 0 z" fill="#C84B31"/>
            <path d="M60 70 l5 16 -6 1 -4 -15 z" fill="#B23A2E"/>
            <rect x="39" y="33" width="26" height="4" rx="1" fill="#1F1F1F"/>
            <rect x="43" y="17" width="18" height="17" rx="1.5" fill="#1F1F1F"/>
            <rect x="43" y="28" width="18" height="3.5" fill="#2E6B3A"/>
            <path class="xg-arm" d="M30 82 l-18 -16 M17 70 l-6 1 M17 70 l-1 -6" stroke="#6B4A2E" stroke-width="2.4" fill="none" stroke-linecap="round"/>
            <path d="M74 82 l18 -10 M86 75 l5 -5" stroke="#6B4A2E" stroke-width="2.4" fill="none" stroke-linecap="round"/>
            <g class="xg-small">
              <circle cx="112" cy="97" r="16" fill="#fff" stroke="#D3DCE6" stroke-width="2"/>
              <circle cx="112" cy="72" r="12" fill="#fff" stroke="#D3DCE6" stroke-width="2"/>
              <circle cx="108" cy="70" r="1.6" fill="#2B2B2B"/><circle cx="116" cy="70" r="1.6" fill="#2B2B2B"/>
              <path d="M112 74 l8 2 -8 1.5 z" fill="#E07B2E"/>
              <path d="M100 66 q12 -18 24 0 z" fill="#1F4E8C"/>
              <rect x="99" y="64" width="26" height="4" rx="2" fill="#F2F2F2" stroke="#D3DCE6"/>
              <circle cx="112" cy="50" r="3.5" fill="#F2F2F2" stroke="#D3DCE6"/>
              <circle cx="112" cy="93" r="1.8" fill="#2B2B2B"/><circle cx="112" cy="101" r="1.8" fill="#2B2B2B"/>
            </g>
          </g></g>
        <g transform="translate(312 140)">
            <rect x="0" y="-18" width="24" height="18" rx="2" fill="#1F5A3A"/>
            <rect x="9.0" y="-18" width="6" height="18" fill="#E8463A"/>
            <rect x="-2" y="-24" width="28" height="8" rx="2" fill="#1F5A3A" stroke="rgba(0,0,0,.08)"/>
            <rect x="9.0" y="-24" width="6" height="8" fill="#E8463A"/>
            <path d="M12.0 -24 q-12 -12 -14 -2 q2 6 14 2 q12 -12 14 -2 q-2 6 -14 2" fill="none" stroke="#E8463A" stroke-width="3"/>
            <path d="M0 -24 h26 v3 q-12.0 4 -26 0 z" fill="#fff" opacity=".9"/>
          </g>
      </svg>
      <svg class="xmas-scene xmas-scene--left" viewBox="0 0 160 150">
        <g transform="translate(46 140) scale(0.95)">
            <rect x="-4" y="-6" width="8" height="12" fill="#6B4A2E"/>
            <path d="M0 -92 L26 -50 L14 -50 L34 -20 L18 -20 L40 6 L-40 6 L-18 -20 L-34 -20 L-14 -50 L-26 -50 Z" fill="#1F5A3A"/>
            <path d="M0 -92 L12 -72 Q4 -66 -2 -72 Q-8 -66 -12 -72 Z M-26 -50 L26 -50 L22 -44 Q12 -40 4 -46 Q-6 -40 -14 -46 Q-20 -42 -22 -46 Z M-34 -20 L34 -20 L30 -14 Q18 -10 8 -16 Q-4 -10 -16 -16 Q-26 -12 -30 -16 Z" fill="#fff"/>
            <circle cx="-8" cy="-36" r="2.6" fill="#E8463A"/><circle cx="10" cy="-30" r="2.6" fill="#F6C445"/><circle cx="-14" cy="-4" r="2.6" fill="#3D8BE0"/><circle cx="16" cy="-2" r="2.6" fill="#E8463A"/><circle cx="2" cy="-60" r="2.4" fill="#F6C445"/>
            <path d="M0 -100 l3 7 7 0 -5.5 4.5 2 7 -6.5 -4 -6.5 4 2 -7 -5.5 -4.5 7 0 z" fill="#F6C445"/>
          </g>
        <g transform="translate(84 140)">
            <rect x="0" y="-20" width="26" height="20" rx="2" fill="#1F4E8C"/>
            <rect x="10.0" y="-20" width="6" height="20" fill="#F6C445"/>
            <rect x="-2" y="-26" width="30" height="8" rx="2" fill="#1F4E8C" stroke="rgba(0,0,0,.08)"/>
            <rect x="10.0" y="-26" width="6" height="8" fill="#F6C445"/>
            <path d="M13.0 -26 q-12 -12 -14 -2 q2 6 14 2 q12 -12 14 -2 q-2 6 -14 2" fill="none" stroke="#F6C445" stroke-width="3"/>
            <path d="M0 -26 h28 v3 q-13.0 4 -28 0 z" fill="#fff" opacity=".9"/>
          </g>
        <g transform="translate(116 140)">
            <rect x="0" y="-14" width="20" height="14" rx="2" fill="#C84B31"/>
            <rect x="7.0" y="-14" width="6" height="14" fill="#fff"/>
            <rect x="-2" y="-20" width="24" height="8" rx="2" fill="#C84B31" stroke="rgba(0,0,0,.08)"/>
            <rect x="7.0" y="-20" width="6" height="8" fill="#fff"/>
            <path d="M10.0 -20 q-12 -12 -14 -2 q2 6 14 2 q12 -12 14 -2 q-2 6 -14 2" fill="none" stroke="#fff" stroke-width="3"/>
            <path d="M0 -20 h22 v3 q-10.0 4 -22 0 z" fill="#fff" opacity=".9"/>
          </g>
      </svg>
    </div>
  <?php endif; ?>
  <footer class="footer" id="mainFooter">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <div class="footer-logo">COLOURED <span>YARNS</span></div>
          <p class="footer-about">Handmade everyday and occasion wear that blends African prints with modern tailoring. Made to fit, made in Accra.</p>
          <div class="footer-socials">
            <a href="https://www.instagram.com/<?= e(SHOP_INSTAGRAM) ?>/" class="social-link" target="_blank" rel="noopener" aria-label="Coloured Yarns on Instagram" title="@<?= e(SHOP_INSTAGRAM) ?>"><i class="ri-instagram-line" aria-hidden="true"></i></a>
            <a href="https://wa.me/<?= e(SHOP_PHONE_INTL) ?>" class="social-link" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp" title="WhatsApp <?= e(SHOP_PHONE) ?>"><i class="ri-whatsapp-line" aria-hidden="true"></i></a>
            <a href="mailto:<?= e(SHOP_EMAIL) ?>" class="social-link" aria-label="Email us" title="<?= e(SHOP_EMAIL) ?>"><i class="ri-mail-line" aria-hidden="true"></i></a>
          </div>
        </div>

        <div>
          <h4 class="footer-col-title">Browse</h4>
          <ul class="footer-links">
            <li><a href="<?= url('views/all_products.php') ?>" class="footer-link">Shop All Pieces</a></li>
            <li><a href="<?= url('views/all_products.php?type[]=1') ?>" class="footer-link">Dresses</a></li>
            <li><a href="<?= url('views/all_products.php?type[]=2') ?>" class="footer-link">Outerwear</a></li>
            <li><a href="<?= url('views/collections.php') ?>" class="footer-link">Collections</a></li>
            <li><a href="<?= url('views/gift_box.php') ?>" class="footer-link">Gift Box</a></li>
          </ul>
        </div>

        <div>
          <h4 class="footer-col-title">Help</h4>
          <ul class="footer-links">
            <?php if (page_enabled('about')): ?>
              <li><a href="<?= url('views/about.php') ?>" class="footer-link">Our Story</a></li>
            <?php endif; ?>
            <li><a href="<?= url('views/returns.php') ?>" class="footer-link">Delivery &amp; Returns</a></li>
            <li><a href="<?= url('views/terms.php') ?>" class="footer-link">Terms &amp; Conditions</a></li>
            <li><a href="<?= url('views/privacy.php') ?>" class="footer-link">Privacy Policy</a></li>
            <?php if (page_enabled('contact')): ?>
              <li><a href="<?= url('views/contact.php') ?>" class="footer-link">Contact Us</a></li>
            <?php endif; ?>
          </ul>
        </div>

        <div>
          <h4 class="footer-col-title">Find Us</h4>
          <ul class="footer-links" style="line-height: 1.8;">
            <li><a href="<?= e(SHOP_MAP_URL) ?>" class="footer-link" target="_blank" rel="noopener" title="Open in Google Maps">Adjiringanor, Legon<br>Accra, Ghana</a></li>
            <li><a href="tel:+<?= e(SHOP_PHONE_INTL) ?>" class="footer-link"><?= e(SHOP_PHONE) ?></a></li>
            <li><a href="mailto:<?= e(SHOP_EMAIL) ?>" class="footer-link"><?= e(SHOP_EMAIL) ?></a></li>
            <li><a href="https://www.instagram.com/<?= e(SHOP_INSTAGRAM) ?>/" class="footer-link" target="_blank" rel="noopener">@<?= e(SHOP_INSTAGRAM) ?></a></li>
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
        </div>
      </div>
    </div>
  </footer>

  <!-- Drawers -->
  <div class="drawer-backdrop<?= $cartOpen ? ' active' : '' ?>" id="drawerBackdrop"></div>

  <div class="drawer bag-drawer<?= $cartOpen ? ' active' : '' ?>" id="cartDrawer" role="dialog" aria-label="Your bag">
    <div class="bag-head">
      <h3 class="bag-title">Your Bag<?php if ($cartCount): ?> <span class="bag-title-count">(<?= (int) $cartCount ?>)</span><?php endif; ?></h3>
      <div class="bag-head-actions">
        <span class="bag-tab is-active" title="Your bag" aria-current="page"><i class="ri-shopping-bag-line" aria-hidden="true"></i></span>
        <a class="bag-tab" href="<?= url('views/wishlist.php') ?>" title="Your wishlist" aria-label="Your wishlist">
          <i class="ri-heart-line" aria-hidden="true"></i>
          <span class="bag-tab-count js-wishlist-count"<?= $wishlistIds ? '' : ' hidden' ?>><?= count($wishlistIds) ?></span>
        </a>
        <button type="button" class="bag-close" id="cartDrawerCloseBtn" aria-label="Close your bag"><i class="ri-close-line" aria-hidden="true"></i></button>
      </div>
    </div>

    <div class="drawer-body bag-body">
      <?php if ($cartItems): ?>
        <?php if ($freeOver > 0): ?>
        <div class="bag-ship">
          <p class="bag-ship-text">
            <?php if ($deliveryBase >= $freeOver): ?>
              You've qualified for <strong>free delivery</strong> in Ghana
            <?php else: ?>
              You're <strong><?= money($freeOver - $deliveryBase) ?></strong> away from free delivery in Ghana
            <?php endif; ?>
          </p>
          <div class="bag-ship-track"><div class="bag-ship-fill" style="width: <?= round($progress, 1) ?>%;"></div></div>
        </div>
        <?php endif; ?>

        <p class="bag-reserve"><i class="ri-information-fill" aria-hidden="true"></i>
          <span><strong>Your items aren't reserved.</strong> Check out soon so you don't miss out.</span></p>
      <?php endif; ?>

      <div class="cart-items bag-items">
        <?php if (!$cartItems): ?>
          <div class="cart-empty-state">
            <div class="cart-empty-icon"><i class="ri-shopping-bag-2-line"></i></div>
            <p>Your shopping bag is empty.</p>
            <a class="btn btn-secondary" href="<?= url('views/all_products.php') ?>" style="margin-top: 20px;">Start Shopping</a>
            <?php if ($wishlistIds): ?>
              <a class="bag-empty-wish" href="<?= url('views/wishlist.php') ?>"><i class="ri-heart-line" aria-hidden="true"></i> See your wishlist (<?= count($wishlistIds) ?>)</a>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <?php foreach ($bag['boxes'] as $giftBox): ?>
            <?php require __DIR__ . '/cart_gift_box.php'; ?>
          <?php endforeach; ?>
          <?php foreach ($bag['lines'] as $line): ?>
            <?php
              $lineUrl = url('views/single_product.php?id=' . (int) $line['p_id']);
              $lineWished = in_array((int) $line['p_id'], $wishlistIds, true);
              $lineBadge = trim((string) ($line['product_badge'] ?? ''));
              $lineMeta = implode(', ', array_filter([(string) $line['color_name'], (string) $line['size']]));
            ?>
            <div class="bag-line<?= $line['stock_short'] ? ' is-short' : '' ?>">
              <a href="<?= e($lineUrl) ?>" class="bag-line-img" tabindex="-1" aria-hidden="true">
                <img src="<?= e(product_img($line['product_image'])) ?>" alt="" />
              </a>
              <div class="bag-line-body">
                <div class="bag-line-top">
                  <div class="bag-line-text">
                    <?php if ($lineBadge !== ''): ?><span class="bag-line-badge"><?= e($lineBadge) ?></span><?php endif; ?>
                    <a href="<?= e($lineUrl) ?>" class="bag-line-title"><?= e($line['product_title']) ?></a>
                    <p class="bag-line-meta"><?= e($lineMeta) ?></p>
                    <?php if ($line['stock_short']): ?>
                      <p class="cart-stock-warning"><i class="ri-error-warning-line" aria-hidden="true"></i>
                        <?= $line['stock_left'] === 0 ? 'Sold out. Please remove it to check out.' : 'Only ' . $line['stock_left'] . ' left. Please lower the quantity.' ?>
                      </p>
                    <?php endif; ?>
                  </div>
                  <form action="<?= url('actions/wishlist_action.php') ?>" method="POST" class="js-wishlist-form bag-line-heart">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $line['p_id'] ?>" />
                    <button type="submit" title="<?= $lineWished ? 'Remove from wishlist' : 'Save to wishlist' ?>" aria-label="<?= $lineWished ? 'Remove from wishlist' : 'Save to wishlist' ?>">
                      <i class="<?= $lineWished ? 'ri-heart-fill' : 'ri-heart-line' ?>"<?= $lineWished ? ' style="color: var(--accent-terracotta);"' : '' ?>></i>
                    </button>
                  </form>
                </div>
                <div class="bag-line-bottom">
                  <span class="bag-line-price"><?= money($line['qty'] * $line['product_price']) ?></span>
                  <div class="bag-qty">
                    <form action="<?= url('actions/update_qty_action.php') ?>" method="POST"
                          class="inline-form<?= (int) $line['qty'] === 1 ? ' js-bag-remove' : '' ?>"
                          data-cart-id="<?= (int) $line['cart_id'] ?>" data-title="<?= e($line['product_title']) ?>"
                          data-img="<?= e(product_img($line['product_image'])) ?>" data-wished="<?= $lineWished ? '1' : '0' ?>">
                      <?= csrf_field() ?>
                      <input type="hidden" name="cart_id" value="<?= (int) $line['cart_id'] ?>" />
                      <input type="hidden" name="delta" value="-1" />
                      <button type="submit" class="bag-qty-btn" aria-label="Decrease quantity"><i class="ri-subtract-line"></i></button>
                    </form>
                    <span class="bag-qty-val" aria-label="Quantity"><?= (int) $line['qty'] ?></span>
                    <form action="<?= url('actions/update_qty_action.php') ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="cart_id" value="<?= (int) $line['cart_id'] ?>" />
                      <input type="hidden" name="delta" value="1" />
                      <button type="submit" class="bag-qty-btn" aria-label="Increase quantity"><i class="ri-add-line"></i></button>
                    </form>
                  </div>
                </div>
                <form action="<?= url('actions/remove_from_cart_action.php') ?>" method="POST" class="inline-form bag-line-remove js-bag-remove"
                      data-cart-id="<?= (int) $line['cart_id'] ?>" data-title="<?= e($line['product_title']) ?>"
                      data-img="<?= e(product_img($line['product_image'])) ?>" data-wished="<?= $lineWished ? '1' : '0' ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="cart_id" value="<?= (int) $line['cart_id'] ?>" />
                  <button type="submit" class="item-remove">Remove</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($cartItems): ?>
      <?php $bagDelivery = CartController::deliveryFee($deliveryBase); /* null = depends on the area, set at checkout */ ?>
      <div class="drawer-footer bag-foot">
        <h4 class="bag-sum-title">Order Summary</h4>
        <div class="bag-sum-row"><span>Subtotal</span><span><?= money($bag['items_subtotal']) ?></span></div>
        <?php if ($bag['boxes']): ?>
          <div class="bag-sum-row"><span>Gift wrapping</span><span><?= $bag['wrap_total'] > 0 ? money($bag['wrap_total']) : 'Free' ?></span></div>
        <?php endif; ?>
        <div class="bag-sum-row"><span>Delivery in Ghana</span><span><?= $bagDelivery === null ? 'By location, at checkout' : 'Free' ?></span></div>
        <div class="bag-sum-row is-total"><span><?= $bagDelivery === null ? 'Total before delivery' : 'Total' ?></span><span><?= money($cartSubtotal) ?></span></div>

        <?php if (is_admin()): ?>
          <p class="bag-foot-note">You are signed in as the shop owner. <a href="<?= url('logout.php') ?>">Log out</a> and sign in with a customer account to check out.</p>
        <?php elseif ($bag['stock_problem']): ?>
          <p class="cart-stock-block">Some pieces in your bag have sold out. Remove them or lower the quantity to check out.</p>
          <button class="btn btn-primary bag-checkout" type="button" disabled>Checkout</button>
        <?php else: ?>
          <a class="btn btn-primary bag-checkout" href="<?= url('views/checkout.php') ?>">Checkout <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <!-- Remove from bag: remove it, or keep it for later in the wishlist -->
  <dialog class="bag-dialog" id="bagRemoveDialog" aria-labelledby="bagRemoveHeading"<?= is_logged_in() ? '' : ' data-guest="1"' ?>>
    <form method="POST" action="<?= url('actions/remove_from_cart_action.php') ?>" class="bag-dialog-form">
      <?= csrf_field() ?>
      <input type="hidden" name="cart_id" id="bagRemoveId" value="" />
      <input type="hidden" name="move" id="bagRemoveMoveField" value="" />
      <button type="button" class="bag-dialog-close" id="bagRemoveCancel" aria-label="Keep it in my bag"><i class="ri-close-line" aria-hidden="true"></i></button>
      <div class="bag-dialog-item">
        <img id="bagRemoveImg" src="" alt="" />
        <div>
          <h4 id="bagRemoveHeading">Remove from your bag?</h4>
          <p id="bagRemoveName"></p>
        </div>
      </div>
      <p class="bag-dialog-hint" id="bagRemoveHint">Not ready to buy? Move it to your wishlist and find it again later.</p>
      <div class="bag-dialog-actions">
        <button type="submit" class="btn btn-primary" id="bagRemoveMove" data-move="wishlist"><i class="ri-heart-line" aria-hidden="true"></i> Move to wishlist</button>
        <button type="submit" class="btn btn-secondary" data-move="">Remove</button>
      </div>
    </form>
  </dialog>

  <div class="drawer left" id="mobileMenuDrawer">
    <div class="drawer-header">
      <h3 class="drawer-title">Menu</h3>
      <div class="drawer-close" id="mobileMenuCloseBtn"><i class="ri-close-line"></i></div>
    </div>
    <div class="drawer-body">
      <nav style="display: flex; flex-direction: column; gap: 24px;">
        <a href="<?= url('index.php') ?>" class="nav-link mobile-nav-link<?= nav_active('home', $activeNav) ?>">Home</a>
        <details class="mobile-shop"<?= $activeNav === 'shop' ? ' open' : '' ?>>
          <summary class="nav-link mobile-nav-link<?= nav_active('shop', $activeNav) ?>">Shop <i class="ri-arrow-down-s-line" aria-hidden="true"></i></summary>
          <div class="mobile-shop-links">
            <a href="<?= url('views/all_products.php?sort=newest') ?>">New In</a>
            <a href="<?= url('views/all_products.php') ?>">Shop All</a>
            <?php foreach ($shopMenu['clothing'] ?? [] as $cat): ?>
              <a href="<?= url('views/all_products.php?type[]=' . $cat['id']) ?>"><?= e($cat['name']) ?></a>
            <?php endforeach; ?>
            <?php if (!empty($shopMenu['accessories'])): ?>
              <a href="<?= url('views/all_products.php?section=accessories') ?>">Bags &amp; Clutches</a>
            <?php endif; ?>
          </div>
        </details>
        <a href="<?= url('views/collections.php') ?>" class="nav-link mobile-nav-link<?= nav_active('collections', $activeNav) ?>">Collections</a>
        <a href="<?= url('views/gift_box.php') ?>" class="nav-link mobile-nav-link<?= nav_active('gift', $activeNav) ?>">Gift Box</a>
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
  <?php if ($festive['snow']): ?>
    <canvas class="festive-snow" id="festiveSnow" aria-hidden="true"></canvas>
    <script src="<?= asset('js/festive.js') ?>" defer></script>
  <?php endif; ?>
  <?php clear_old(); ?>
  <?php require_once APP_ROOT . '/controllers/NotificationsController.php'; NotificationsController::runIfDue(); /* bag reminders, back-in-stock emails */ ?>
</body>
</html>
