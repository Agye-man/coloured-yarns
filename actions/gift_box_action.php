<?php
/**
 * Gift box builder steps. Every button on views/gift_box.php posts here with an "op":
 *   size    - choose / change the box size
 *   add     - put a product (with its size and colour) in the next free space
 *   remove  - take the piece at "index" out
 *   clear   - take every piece out and forget the chosen size
 *   finish  - step 2 done: save names + note, put the whole box in the bag, go to checkout
 *   edit    - open a box from the bag ("box_id") again in the builder to change it
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/GiftBoxController.php';

require_post();
verify_csrf();

$ctrl = new GiftBoxController();
$op = (string) ($_POST['op'] ?? '');
$back = 'views/gift_box.php';
$query = (string) ($_POST['return_query'] ?? '');
if ($query !== '' && preg_match('/^cat=\d+$/', $query)) {
    $back .= '?' . $query;
}

switch ($op) {
    case 'size':
        $result = $ctrl->chooseSize(int_param($_POST, 'box_size'));
        break;
    case 'add':
        $result = $ctrl->addItem(int_param($_POST, 'product_id'), post_str('size', 20), int_param($_POST, 'color_id'));
        break;
    case 'remove':
        $ctrl->removeItem((int) ($_POST['index'] ?? -1));
        $result = ['type' => '', 'message' => ''];
        break;
    case 'clear':
        $ctrl->startOver();
        $result = ['type' => '', 'message' => ''];   // the empty box says it all
        break;
    case 'edit':
        $result = $ctrl->editFromBag(int_param($_POST, 'box_id'), current_customer_id(), shopper_key());
        if ($result['type'] === 'error') {
            flash('error', $result['message'], 'bag');
            redirect('views/all_products.php?cart=open');
        }
        break;
    case 'finish':
        $message = (string) ($_POST['gift_message'] ?? '');
        $to = (string) ($_POST['gift_to'] ?? '');
        $from = (string) ($_POST['gift_from'] ?? '');
        $result = $ctrl->addToBag($to, $from, $message, !empty($_POST['hide_prices']), current_customer_id(), shopper_key());
        if ($result['type'] === 'success') {
            // No message: checkout opens with this box in the summary.
            redirect('views/checkout.php?box=' . (int) $result['box_id']); // step 3: just this box; guests sign in first and come back here
        }
        keep_old([
            'gift_to'      => GiftBoxController::cleanName($to),
            'gift_from'    => GiftBoxController::cleanName($from),
            'gift_message' => GiftBoxController::cleanMessage($message),
            'hide_prices'  => empty($_POST['hide_prices']) ? '' : '1',
        ]);
        flash($result['type'], $result['message'], 'gbFinishForm');
        redirect('views/gift_box.php' . ($ctrl->getBox()['ready'] ? '?step=note' : ''));
    default:
        $result = ['type' => 'error', 'message' => 'Something went wrong. Please try again.'];
}

if ($result['message'] !== '') {
    flash($result['type'], $result['message'], 'giftBoxPanel');   // beside the box, where the pieces are
}
redirect($back);
