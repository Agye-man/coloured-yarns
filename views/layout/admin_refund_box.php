<?php
/**
 * Refund panel for a cancelled order that was paid (admin order page and custom order page).
 * Expects $order. Optional $refundBackCustom: a custom request id, so the buttons come back to that page.
 */
$refundBackCustom = (int) ($refundBackCustom ?? 0);
$refundAmount = money($order['refund_amount'] ?? $order['total']);
$refundStatus = $order['refund_status'] ?? 'none';
$viaPaystack = PaystackController::enabled() && !empty($order['payment_ref']);
?>
<div class="od-refund is-<?= e($refundStatus) ?>">
  <?php if ($refundStatus === 'refunded'): ?>
    <p class="od-refund-title"><i class="ri-checkbox-circle-fill" aria-hidden="true"></i> Refunded <?= $refundAmount ?></p>
    <p class="od-muted">
      <?= $order['refund_ref'] === 'manual' ? 'Marked as refunded by hand' : 'Through Paystack' ?>
      <?= $order['refunded_at'] ? ' &middot; ' . e(date('j M Y, g:ia', strtotime($order['refunded_at']))) : '' ?>. The customer was emailed.
    </p>
  <?php elseif ($refundStatus === 'requested'): ?>
    <p class="od-refund-title"><i class="ri-time-line" aria-hidden="true"></i> Refund of <?= $refundAmount ?> on its way</p>
    <p class="od-muted">Sent to Paystack<?= $order['refunded_at'] ? ' on ' . e(date('j M Y, g:ia', strtotime($order['refunded_at']))) : '' ?>. Paystack is returning it to the customer's <?= $order['payment_method'] === 'momo' ? 'MoMo wallet' : 'card' ?>; this page shows "Refunded" once it's done. The customer was emailed.</p>
  <?php else: ?>
    <p class="od-refund-title"><i class="ri-error-warning-fill" aria-hidden="true"></i> Refund due: <?= money($order['total']) ?></p>
    <p class="od-muted">
      <?= $refundStatus === 'failed'
          ? 'Paystack could not complete the last refund. Try again, or refund the customer another way and mark it below.'
          : 'This order was paid and then cancelled. Refund the customer, who will be emailed.' ?>
    </p>
    <?php if ($viaPaystack): ?>
      <form action="<?= url('actions/refund_order_action.php') ?>" method="POST" class="js-confirm"
            data-confirm="Refund <?= money($order['total']) ?> to the customer's <?= $order['payment_method'] === 'momo' ? 'MoMo wallet' : 'card' ?> through Paystack?">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
        <input type="hidden" name="op" value="paystack" />
        <?php if ($refundBackCustom): ?><input type="hidden" name="back_custom" value="<?= $refundBackCustom ?>" /><?php endif; ?>
        <button type="submit" class="btn btn-primary od-next-btn">Refund <?= money($order['total']) ?> through Paystack</button>
      </form>
    <?php endif; ?>
    <form action="<?= url('actions/refund_order_action.php') ?>" method="POST" class="js-confirm"
          data-confirm="Mark order #<?= e($order['order_ref']) ?> as refunded? Only do this once you have sent the money back yourself.">
      <?= csrf_field() ?>
      <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
      <input type="hidden" name="op" value="manual" />
      <?php if ($refundBackCustom): ?><input type="hidden" name="back_custom" value="<?= $refundBackCustom ?>" /><?php endif; ?>
      <button type="submit" class="od-refund-manual"><?= $viaPaystack ? 'Refunded another way? Mark as refunded' : 'I\'ve refunded it: mark as refunded' ?></button>
    </form>
  <?php endif; ?>
</div>
