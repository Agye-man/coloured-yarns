<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/GiftBoxController.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$giftCtrl = new GiftBoxController();
$productCtrl = new ProductController();
$box = $giftCtrl->getBox();

// Product picker: every product, optionally narrowed to one category (?cat=N).
$categories = $productCtrl->getAllCategories();
$catId = int_param($_GET, 'cat');
if ($catId && !in_array($catId, array_map('intval', array_column($categories, 'cat_id')), true)) {
    $catId = 0;
}
$products = $box['size'] ? $productCtrl->getProducts($catId ? ['cat_ids' => [$catId]] : []) : [];
$returnQuery = $catId ? 'cat=' . $catId : '';

$filled = count($box['pieces']);
$spacesLeft = $box['size'] ? $box['size'] - $filled : 0;
$step = !$box['size'] ? 1 : ($box['full'] ? 3 : 2);
$noteValue = old('gift_message');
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

$pageTitle = 'Build a Gift Box | Coloured Yarns and More';
$activeNav = 'gift';
$pageCss = ['css/giftbox.css'];
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active gb-page" id="giftBoxPage">

  <div class="container shop-wide gb-top">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">GIFT BOX</span>
    </div>

    <div class="gb-intro">
      <h1 class="gb-title">Build a Gift Box</h1>
      <p class="gb-lead">Choose a box, fill every space with pieces you love and write a note. We wrap it by hand in our Accra workshop.</p>
    </div>

    <ol class="gb-steps" aria-label="Steps">
      <?php foreach ([1 => 'Choose a box', 2 => 'Fill it', 3 => 'Close it'] as $n => $label): ?>
        <li class="gb-step<?= $n === $step ? ' is-current' : '' ?><?= $n < $step ? ' is-done' : '' ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
          <span class="gb-step-num"><?= $n < $step ? '<i class="ri-check-line"></i>' : $n ?></span><?= e($label) ?>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>

  <?php if (!$box['size']): ?>
    <!-- Step 1: choose a box -->
    <div class="container shop-wide">
      <div class="gb-sizes">
        <?php foreach (GIFT_BOX_SIZES as $pieces => $name): ?>
          <form action="<?= url('actions/gift_box_action.php') ?>" method="POST" class="gb-size-card">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="size" />
            <input type="hidden" name="box_size" value="<?= $pieces ?>" />
            <button type="submit" class="gb-size-btn">
              <span class="gb-box gb-mini size-<?= $pieces ?>" aria-hidden="true">
                <span class="gb-grid"><?= str_repeat('<span class="gb-slot"></span>', $pieces) ?></span>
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

  <?php else: ?>
    <!-- Steps 2 and 3: fill the box, then close it -->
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

        <!-- The box, seen from above. Each space fills as pieces are added; the lid and note come down when it is closed. -->
        <div class="gb-stage" id="gbStage">
          <div class="gb-box size-<?= (int) $box['size'] ?>">
            <div class="gb-grid">
              <?php for ($i = 0; $i < $box['size']; $i++):
                  $piece = $box['pieces'][$i] ?? null;
              ?>
                <?php if ($piece): ?>
                  <div class="gb-slot is-filled<?= $box['new_index'] === $i ? ' is-new' : '' ?>">
                    <img src="<?= e(product_img($piece['product']['product_image'])) ?>" alt="<?= e($piece['product']['product_title']) ?>" />
                    <?= gift_op_form('remove', ['index' => $i], '<i class="ri-close-line"></i>', 'gb-slot-remove', $returnQuery, ' aria-label="Take ' . e($piece['product']['product_title']) . ' out"') ?>
                  </div>
                <?php else: ?>
                  <div class="gb-slot"><span class="gb-slot-num"><?= $i + 1 ?></span></div>
                <?php endif; ?>
              <?php endfor; ?>
            </div>
          </div>

          <div class="gb-lid" aria-hidden="true"><span class="gb-bow"></span></div>
          <div class="gb-note" aria-hidden="true">
            <span class="gb-note-text" id="gbNoteText" data-empty="Coloured Yarns"><?= $noteValue !== '' ? e($noteValue) : 'Coloured Yarns' ?></span>
          </div>
        </div>

        <?php if ($box['pieces']): ?>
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
          <form action="<?= url('actions/gift_box_action.php') ?>" method="POST" class="gb-finish" id="gbFinishForm">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="finish" />
            <label class="gb-note-label" for="gbMessage">Write a note <span>(optional)</span></label>
            <textarea id="gbMessage" name="gift_message" rows="3" maxlength="<?= GIFT_NOTE_MAX ?>" placeholder="Happy birthday, Ama! Love, Kofi"><?= e($noteValue) ?></textarea>
            <span class="gb-note-count"><span id="gbNoteCount"><?= mb_strlen($noteValue) ?></span>/<?= GIFT_NOTE_MAX ?></span>

            <label class="sf-check gb-hide-prices">
              <input type="checkbox" name="hide_prices" value="1"<?= old('hide_prices') === '1' ? ' checked' : '' ?> />
              <span class="sf-check-mark"></span>Hide prices (no prices inside the box)
            </label>

            <button type="submit" class="gb-close-btn" id="gbCloseBtn" data-close-label="Close the box" data-bag-label="Add box to bag">Close the box</button>
            <button type="button" class="gb-link-btn gb-reopen" id="gbReopenBtn" hidden>Open the box again</button>
          </form>
        <?php else: ?>
          <p class="gb-hint"><i class="ri-gift-line"></i> Fill <?= $spacesLeft ?> more space<?= $spacesLeft === 1 ? '' : 's' ?> to close the box.</p>
        <?php endif; ?>

        <div class="gb-panel-foot">
          <?= gift_op_form('reset', [], 'Start over', 'gb-link-btn', '', ' data-confirm-reset="Empty this box and start again?"') ?>
        </div>
      </aside>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
