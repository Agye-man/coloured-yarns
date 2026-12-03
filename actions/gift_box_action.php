<?php
/**
 * Gift box builder steps. Every button on views/gift_box.php posts here with an "op":
 *   size    - choose / change the box size
 *   add     - put a product (with its size and colour) in the next free space
 *   remove  - take the piece at "index" out
 *   reset   - empty the box and start again
 *   finish  - box closed: save the note and put the whole box in the bag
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
    case 'reset':
        $ctrl->startOver();
        $result = ['type' => 'info', 'message' => 'Your box has been emptied.'];
        break;
    case 'finish':
        $message = (string) ($_POST['gift_message'] ?? '');
        $result = $ctrl->addToBag($message, !empty($_POST['hide_prices']), current_customer_id(), get_ip());
        if ($result['type'] === 'success') {
            flash('success', $result['message']);
            redirect('views/gift_box.php?cart=open');
        }
        keep_old(['gift_message' => GiftBoxController::cleanMessage($message), 'hide_prices' => empty($_POST['hide_prices']) ? '' : '1']);
        break;
    default:
        $result = ['type' => 'error', 'message' => 'Something went wrong. Please try again.'];
}

if ($result['message'] !== '') {
    flash($result['type'], $result['message']);
}
redirect($back);
