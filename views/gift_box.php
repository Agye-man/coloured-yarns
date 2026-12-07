<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/GiftBoxController.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$giftCtrl = new GiftBoxController();
$productCtrl = new ProductController();
$box = $giftCtrl->getBox();

/*
 * Three steps, shown in the step bar:
 *   1 Fill your box     - choose a size, then add pieces        (views: 'size', 'fill')
 *   2 Note & delivery   - box closes, tag names, note            (view:  'note', ?step=note)
 *   3 Checkout          - the box goes in the bag and checkout opens
 */
$wantsNote = ($_GET['step'] ?? '') === 'note';
if ($wantsNote && !$box['full']) {
    flash('info', 'Fill every space in your box first.');
    redirect('views/gift_box.php');
}
$view = !$box['size'] ? 'size' : ($wantsNote ? 'note' : 'fill');
$stepNow = $view === 'note' ? 2 : 1;

// Product picker (step 1): every product, optionally narrowed to one category (?cat=N).
$categories = $productCtrl->getAllCategories();
$catId = int_param($_GET, 'cat');
if ($catId && !in_array($catId, array_map('intval', array_column($categories, 'cat_id')), true)) {
    $catId = 0;
}
$products = $view === 'fill' ? $productCtrl->getProducts($catId ? ['cat_ids' => [$catId]] : []) : [];
$returnQuery = $catId ? 'cat=' . $catId : '';

$filled = count($box['pieces']);
$spacesLeft = $box['size'] ? $box['size'] - $filled : 0;
$noteValue = old('gift_message');
$toValue = old('gift_to');
$fromValue = old('gift_from');
$hidePricesOld = old('hide_prices') === '1';
$wrapLabel = $box['wrap_fee'] > 0 ? money($box['wrap_fee']) : 'Free';

/** One small form that posts a builder step to the gift box action. */
function gift_op_form(string $op, array $fields, string $buttonHtml, string $buttonClass, string $returnQuery, string $extraAttr = ''): string
{
    $html = '<form action="' . url('actions/gift_box_action.php') . '" method="POST" class="inline-form">' . csrf_field()
          . '<input type="hidden" name="op" value="' . e($op) . '" />'
          . '<input type="hidden" name="return_query" value="' . e($returnQuery) . '" />';
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e((string) $value) . '" />';
    }
    return $html . '<button type="submit" class="' . e($buttonClass) . '"' . $extraAttr . '>' . $buttonHtml . '</button></form>';
}

/** What goes inside the open box photo: nothing while empty (just the tissue), then one card per space. */
function gift_box_contents(array $box, string $returnQuery, bool $removable): string
{
    ob_start();
    if ($box['pieces']): ?>
      <div class="gb-grid">
        <?php for ($i = 0; $i < $box['size']; $i++):
            $piece = $box['pieces'][$i] ?? null; ?>
          <?php if ($piece): ?>
            <div class="gb-slot is-filled<?= $box['new_index'] === $i ? ' is-new' : '' ?>">
              <div class="gb-card">
                <img src="<?= e(product_img($piece['product']['product_image'])) ?>" alt="<?= e($piece['product']['product_title']) ?>" />
                <div class="gb-card-label">
                  <span class="gb-card-name"><?= e($piece['product']['product_title']) ?></span>
                  <span class="gb-card-meta"><?= $piece['color'] ? e($piece['color']['color_name']) . ' · ' : '' ?>Size <?= e($piece['size']) ?></span>
                </div>
                <?php if ($removable): ?>
                  <?= gift_op_form('remove', ['index' => $i], '<i class="ri-close-line"></i>', 'gb-slot-remove', $returnQuery, ' aria-label="Take ' . e($piece['product']['product_title']) . ' out"') ?>
                <?php endif; ?>
              </div>
            </div>
          <?php else: ?>
            <div class="gb-slot"><span class="gb-slot-num">Space <?= $i + 1 ?></span></div>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
    <?php endif;
    return (string) ob_get_clean();
}

$pageTitle = 'Build a Gift Box | Coloured Yarns and More';
$activeNav = 'gift';
$pageCss = ['css/giftbox.css'];
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active gb-page gb-view-<?= e($view) ?>" id="giftBoxPage">

  <div class="container shop-wide gb-top">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">GIFT BOX</span>
    </div>

    <div class="gb-intro">
      <h1 class="gb-title"><?= $view === 'note' ? 'Your box is closed' : 'Build a Gift Box' ?></h1>
      <p class="gb-lead">
        <?= $view === 'note'
            ? 'Add the names for the tag and a note to go inside. We wrap it by hand in our Accra workshop.'
            : 'Choose a box and fill every space with pieces you love. Then close it and add your note.' ?>
      </p>
    </div>

    <ol class="gb-steps" aria-label="Steps">
      <?php foreach ([1 => 'Fill your box', 2 => 'Note & delivery', 3 => 'Checkout'] as $n => $label): ?>
        <li class="gb-step<?= $n === $stepNow ? ' is-current' : '' ?><?= $n < $stepNow ? ' is-done' : '' ?>"<?= $n === $stepNow ? ' aria-current="step"' : '' ?>>
          <?php if ($n === 1 && $stepNow === 2): ?>
            <a class="gb-step-link" href="<?= url('views/gift_box.php') ?>"><span class="gb-step-num"><i class="ri-check-line"></i></span><?= e($label) ?></a>
          <?php else: ?>
            <span class="gb-step-num"><?= $n < $stepNow ? '<i class="ri-check-line"></i>' : $n ?></span><?= e($label) ?>
          <?php endif; ?>
        </li>
        <?php if ($n < 3): ?><li class="gb-step-line" aria-hidden="true"></li><?php endif; ?>
      <?php endforeach; ?>
    </ol>
  </div>

  <?php if ($view === 'size'): ?>
    <!-- Step 1a: choose a box -->
    <div class="container shop-wide">
      <div class="gb-sizes">
        <?php foreach (GIFT_BOX_SIZES as $pieces => $name): ?>
          <form action="<?= url('actions/gift_box_action.php') ?>" method="POST" class="gb-size-card">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="size" />
            <input type="hidden" name="box_size" value="<?= $pieces ?>" />
            <button type="submit" class="gb-size-btn">
              <span class="gb-photo-stage gb-mini size-<?= $pieces ?>" aria-hidden="true">
                <img class="gb-photo" src="<?= url('images/giftbox/box_open.jpg') ?>" alt="" loading="lazy" />
                <span class="gb-contents"><span class="gb-grid"><?= str_repeat('<span class="gb-slot"></span>', $pieces) ?></span></span>
              </span>
              <span class="gb-size-name"><?= e($name) ?></span>
              <span class="gb-size-meta"><?= $pieces ?> pieces</span>
              <span class="gb-size-cta">Choose this box <i class="ri-arrow-right-line"></i></span>
            </button>
          </form>
        <?php endforeach; ?>
      </div>
      <p class="gb-sizes-note">Gift wrapping: <strong><?= e($wrapLabel) ?></strong> per box. Any piece from the shop can go in.</p>
    </div>

  <?php elseif ($view === 'fill'): ?>
    <!-- Step 1b: fill the box -->
    <div class="container shop-wide gb-layout">

      <main class="gb-picker" aria-label="Choose pieces">
        <div class="gb-picker-head">
          <h2 class="gb-h2"><?= $box['full'] ? 'Your box is full' : 'Add ' . $spacesLeft . ' more piece' . ($spacesLeft === 1 ? '' : 's') ?></h2>
          <nav class="gb-chips" aria-label="Filter by category">
            <a class="gb-chip<?= $catId === 0 ? ' active' : '' ?>" href="<?= url('views/gift_box.php') ?>">All</a>
            <?php foreach ($categories as $cat): ?>
              <a class="gb-chip<?= $catId === (int) $cat['cat_id'] ? ' active' : '' ?>" href="<?= url('views/gift_box.php?cat=' . (int) $cat['cat_id']) ?>"><?= e($cat['cat_name']) ?></a>
            <?php endforeach; ?>
          </nav>
        </div>

        <?php if (!$products): ?>
          <p class="gb-empty">No pieces in this category yet.</p>
        <?php endif; ?>

        <div class="gb-products">
          <?php foreach ($products as $p):
              $pid = (int) $p['product_id'];
              $soldOut = (int) $p['product_stock'] <= 0;
          ?>
            <form action="<?= url('actions/gift_box_action.php') ?>" method="POST" class="gb-product<?= $soldOut ? ' is-sold-out' : '' ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="op" value="add" />
              <input type="hidden" name="product_id" value="<?= $pid ?>" />
              <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>" />

              <div class="gb-product-img">
                <img src="<?= e(product_img($p['product_image'])) ?>" alt="<?= e($p['product_title']) ?>" loading="lazy" />
                <?php if ($soldOut): ?><span class="gb-product-flag">Sold out</span><?php endif; ?>
              </div>
              <div class="gb-product-body">
                <h3 class="gb-product-title"><?= e($p['product_title']) ?></h3>
                <span class="gb-product-price"><?= money($p['product_price']) ?></span>

                <div class="gb-product-options">
                  <?php if (count($p['colors']) > 1): ?>
                    <label class="visually-hidden" for="gbColor<?= $pid ?>">Colour</label>
                    <select id="gbColor<?= $pid ?>" name="color_id" class="gb-select">
                      <?php foreach ($p['colors'] as $c): ?>
                        <option value="<?= (int) $c['color_id'] ?>"><?= e($c['color_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php elseif ($p['colors']): ?>
                    <input type="hidden" name="color_id" value="<?= (int) $p['colors'][0]['color_id'] ?>" />
                  <?php endif; ?>

                  <?php if (count($p['sizes']) > 1): ?>
                    <label class="visually-hidden" for="gbSize<?= $pid ?>">Size</label>
                    <select id="gbSize<?= $pid ?>" name="size" class="gb-select">
                      <?php foreach ($p['sizes'] as $s): ?>
                        <option value="<?= e($s) ?>"><?= e($s) ?></option>
                      <?php endforeach; ?>
                    </select>
                  <?php elseif ($p['sizes']): ?>
                    <input type="hidden" name="size" value="<?= e($p['sizes'][0]) ?>" />
                  <?php endif; ?>
                </div>

                <button type="submit" class="gb-add-btn"<?= $soldOut || $box['full'] ? ' disabled' : '' ?>>
                  <?= $soldOut ? 'Sold out' : ($box['full'] ? 'Box is full' : '<i class="ri-add-line"></i> Add to box') ?>
                </button>
              </div>
            </form>
          <?php endforeach; ?>
        </div>
      </main>

      <aside class="gb-panel" id="giftBoxPanel" aria-label="Your gift box">
        <div class="gb-panel-head">
          <div>
            <h2 class="gb-h2"><?= e($box['name']) ?></h2>
            <p class="gb-count"><span id="gbFilledCount"><?= $filled ?></span> of <?= (int) $box['size'] ?> spaces filled</p>
          </div>
          <div class="gb-size-switch" role="group" aria-label="Box size">
            <?php foreach (GIFT_BOX_SIZES as $pieces => $name): ?>
              <?= gift_op_form('size', ['box_size' => $pieces], (string) $pieces, 'gb-size-pill' . ($pieces === $box['size'] ? ' active' : ''), $returnQuery,
                  ' title="' . e($name) . ' box, ' . $pieces . ' pieces"' . ($pieces === $box['size'] ? ' aria-pressed="true"' : '') . ($pieces < $filled ? ' disabled' : '')) ?>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- The open box (photo); the pieces sit on its tissue paper -->
        <div class="gb-photo-stage size-<?= (int) $box['size'] ?>">
          <img class="gb-photo" src="<?= url('images/giftbox/box_open.jpg') ?>" alt="An open gift box lined with tissue paper" />
          <div class="gb-contents"><?= gift_box_contents($box, $returnQuery, true) ?></div>
        </div>

        <?php if ($box['pieces']): ?>
          <div class="gb-list-head">
            <span>In the box</span>
            <?= gift_op_form('clear', [], '<i class="ri-delete-bin-6-line"></i> Clear box', 'gb-clear-btn', $returnQuery, ' data-confirm-reset="Take every piece out of the box?"') ?>
          </div>
          <ul class="gb-list">
            <?php foreach ($box['pieces'] as $piece): ?>
              <li class="gb-list-item">
                <img src="<?= e(product_img($piece['product']['product_image'])) ?>" alt="" />
                <div class="gb-list-info">
                  <span class="gb-list-title"><?= e($piece['product']['product_title']) ?></span>
                  <span class="gb-list-meta"><?= $piece['color'] ? e($piece['color']['color_name']) . ' / ' : '' ?><?= e($piece['size']) ?></span>
                </div>
                <span class="gb-list-price"><?= money($piece['product']['product_price']) ?></span>
                <?= gift_op_form('remove', ['index' => $piece['index']], 'Remove', 'gb-link-btn', $returnQuery) ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <dl class="gb-totals">
          <div><dt>Pieces</dt><dd><?= money($box['items_total']) ?></dd></div>
          <div><dt>Gift wrapping</dt><dd><?= e($wrapLabel) ?></dd></div>
          <div class="gb-total"><dt>Box total</dt><dd><?= money($box['total']) ?></dd></div>
        </dl>

        <?php if ($box['full']): ?>
          <a class="gb-close-btn" href="<?= url('views/gift_box.php?step=note') ?>">Close the box <i class="ri-arrow-right-line"></i></a>
        <?php else: ?>
          <p class="gb-hint"><i class="ri-gift-line"></i> Fill <?= $spacesLeft ?> more space<?= $spacesLeft === 1 ? '' : 's' ?> to close the box.</p>
        <?php endif; ?>

        <div class="gb-panel-foot">
          <?= gift_op_form('reset', [], 'Choose a different box', 'gb-link-btn', '', ' data-confirm-reset="Empty this box and choose a different one?"') ?>
        </div>
      </aside>
    </div>

  <?php else: ?>
    <!-- Step 2: the box closes, then names for the tag, the note and delivery -->
    <div class="container shop-wide gb-note-layout">
      <section class="gb-note-visual" aria-label="Your gift box">
        <div class="gb-photo-stage size-<?= (int) $box['size'] ?> is-closed" id="gbStage">
          <img class="gb-photo" src="<?= url('images/giftbox/box_open.jpg') ?>" alt="" />
          <div class="gb-contents"><?= gift_box_contents($box, '', false) ?></div>

          <div class="gb-lid" aria-hidden="true">
            <img src="<?= url('images/giftbox/box_closed.jpg') ?>" alt="" />
          </div>
          <div class="gb-tag" aria-hidden="true">
            <span class="gb-tag-brand">Coloured Yarns &amp; More</span>
            <p class="gb-tag-line"><span class="gb-tag-label">To</span><span class="gb-tag-name" id="gbTagTo"><?= e($toValue) ?></span></p>
            <p class="gb-tag-line"><span class="gb-tag-label">From</span><span class="gb-tag-name" id="gbTagFrom"><?= e($fromValue) ?></span></p>
          </div>
        </div>

        <div class="gb-note-summary">
          <div class="gb-note-summary-head">
            <h2 class="gb-h2"><?= e($box['name']) ?></h2>
            <p class="gb-count"><?= (int) $box['size'] ?> pieces, wrapped by hand</p>
          </div>
          <ul class="gb-list gb-note-list">
            <?php foreach ($box['pieces'] as $piece): ?>
              <li class="gb-list-item">
                <img src="<?= e(product_img($piece['product']['product_image'])) ?>" alt="" />
                <div class="gb-list-info">
                  <span class="gb-list-title"><?= e($piece['product']['product_title']) ?></span>
                  <span class="gb-list-meta"><?= $piece['color'] ? e($piece['color']['color_name']) . ' / ' : '' ?><?= e($piece['size']) ?></span>
                </div>
                <span class="gb-list-price"><?= money($piece['product']['product_price']) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
          <a class="gb-link-btn gb-change" href="<?= url('views/gift_box.php') ?>"><i class="ri-arrow-left-line" aria-hidden="true"></i> Change pieces</a>
        </div>
      </section>

      <form action="<?= url('actions/gift_box_action.php') ?>" method="POST" class="gb-finish" id="gbFinishForm">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="finish" />

        <section class="gb-finish-section">
          <h2 class="gb-finish-title">The tag on the lid</h2>
          <div class="gb-names">
            <label class="gb-field">
              <span>To</span>
              <input type="text" id="gbTo" name="gift_to" maxlength="<?= GIFT_NAME_MAX ?>" placeholder="Ama" value="<?= e($toValue) ?>" autocomplete="off" />
            </label>
            <label class="gb-field">
              <span>From</span>
              <input type="text" id="gbFrom" name="gift_from" maxlength="<?= GIFT_NAME_MAX ?>" placeholder="Kofi" value="<?= e($fromValue) ?>" autocomplete="off" />
            </label>
          </div>
        </section>

        <section class="gb-finish-section">
          <label class="gb-finish-title" for="gbMessage">Your note <span>(optional)</span></label>
          <textarea id="gbMessage" name="gift_message" rows="5" maxlength="<?= GIFT_NOTE_MAX ?>" placeholder="Write as much as you like..."><?= e($noteValue) ?></textarea>
          <div class="gb-note-help">
            <span><i class="ri-mail-line"></i> Your note is printed on a card and placed inside the box. Only the names go on the lid.</span>
            <span class="gb-note-count"><span id="gbNoteCount"><?= mb_strlen($noteValue) ?></span>/<?= GIFT_NOTE_MAX ?></span>
          </div>
          <label class="sf-check gb-hide-prices">
            <input type="checkbox" id="gbHidePrices" name="hide_prices" value="1"<?= $hidePricesOld ? ' checked' : '' ?> />
            <span class="sf-check-mark"></span>Hide prices (no prices inside the box)
          </label>
        </section>

        <section class="gb-finish-section">
          <h2 class="gb-finish-title">Delivery</h2>
          <p class="gb-delivery">
            <i class="ri-truck-line"></i>
            <span>You'll enter the delivery address at checkout. Send it straight to <?= $toValue !== '' ? e($toValue) : 'the person' ?> or to yourself.
            Free delivery in Ghana on orders over <?= money(FREE_DELIVERY_THRESHOLD) ?>, otherwise <?= money(DELIVERY_FEE) ?>.</span>
          </p>
        </section>

        <dl class="gb-totals">
          <div><dt>Pieces (<?= (int) $box['size'] ?>)</dt><dd><?= money($box['items_total']) ?></dd></div>
          <div><dt>Gift wrapping</dt><dd><?= e($wrapLabel) ?></dd></div>
        </dl>

        <!-- On phones this bar stays at the bottom of the screen while the form is in view -->
        <div class="gb-finish-bar">
          <div class="gb-finish-total"><span>Box total</span><strong><?= money($box['total']) ?></strong></div>
          <button type="submit" class="gb-close-btn">Add to bag &amp; checkout <i class="ri-arrow-right-line"></i></button>
        </div>
      </form>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
