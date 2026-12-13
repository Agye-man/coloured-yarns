<?php
/**
 * Custom orders, shop side (views/admin/custom_order.php). Posts an "op":
 *   quote   - send or change the price per piece, ready-by time and a note
 *   decline - say it can't be made, with a reason the customer sees
 *   assign  - give the job to a tailor (tailor_id 0 takes it off them)
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/CustomOrderController.php';
require_once APP_ROOT . '/controllers/EmailController.php';

require_post();
verify_csrf();

$ctrl = new CustomOrderController();
$requestId = int_param($_POST, 'request_id');
$back = 'views/admin/custom_order.php?id=' . $requestId;
$op = (string) ($_POST['op'] ?? '');
$note = post_str('note', 500);

if ($op === 'quote') {
    $price = trim((string) ($_POST['price'] ?? ''));
    $leadTime = post_str('lead_time', 60);
    $result = $ctrl->sendQuote($requestId, $price, $leadTime, $note);
    if (!$result['success']) {
        keep_old(['price' => $price, 'lead_time' => $leadTime, 'note' => $note]);
        flash('error', $result['error'], 'ctQuote');
        redirect($back);
    }
    EmailController::customQuote($requestId);
    flash('success', 'Quote sent and emailed to the customer. They can now accept and pay from their account.', 'orderNext');
    redirect($back);
}

if ($op === 'assign') {
    require_once APP_ROOT . '/controllers/TailorController.php';
    $result = (new TailorController())->assign($requestId, int_param($_POST, 'tailor_id'));
    if (!$result['success']) {
        flash('error', $result['error'], 'ctAssign');
    } else {
        flash('success', $result['tailor'] ? 'Given to ' . $result['tailor']['tailor_name'] . '.' : 'Tailor removed from this job.', 'ctAssign');
    }
    redirect($back . '#tailor');
}

if ($op === 'decline') {
    $result = $ctrl->decline($requestId, $note);
    if ($result['success']) {
        EmailController::customDeclined($requestId);
    }
    flash($result['success'] ? 'info' : 'error', $result['success'] ? 'Request declined. The customer has been emailed.' : $result['error'], $result['success'] ? null : 'ctDecline');
    redirect($back);
}

redirect('views/admin/custom_orders.php');
