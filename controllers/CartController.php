<?php
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/WishlistClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/StoreListsController.php';

/**
 * Controller: cart and wishlist for the current shopper (customer id, or the shopper key for guests).
 */
class CartController
{
    private CartClass $cart;
    private WishlistClass $wishlist;
    private ProductClass $products;

    public function __construct()
    {
        $this->cart = new CartClass();
        $this->wishlist = new WishlistClass();
        $this->products = new ProductClass();
    }

    /**
     * Add a product to the cart. If the same product, size and colour is already there, the quantity goes up.
     * Quantities are capped at the stock available.
     * @return array{success:bool, message:string, type:string}
     */
    public function addToCart(int $productId, string $size, int $colorId, int $qty, ?int $customerId, string $ip): array
    {
        $product = $this->products->getProductById($productId);
        if ($product === null) {
            return ['success' => false, 'type' => 'error', 'message' => 'That product could not be found.'];
        }

        $sizes = $this->products->getSizesFor([$productId])[$productId] ?? [];
        if (!in_array($size, $sizes, true)) {
            return ['success' => false, 'type' => 'error', 'message' => 'Please choose a size.'];
        }

        $colors = $this->products->getColorsFor([$productId])[$productId] ?? [];
        $colorIds = array_map('intval', array_column($colors, 'color_id'));
        if ($colorIds && !in_array($colorId, $colorIds, true)) {
            $colorId = $colorIds[0];
        }
        $colorId = $colorIds ? $colorId : null;

        // Stock is kept per size.
        $stock = $this->products->getSizeStock($productId, $size);
        if ($stock <= 0) {
            return ['success' => false, 'type' => 'error', 'message' => 'Sorry, size ' . $size . ' is sold out.'];
        }

        $line = $this->cart->findLine($productId, $size, $colorId, $customerId, $ip);
        // Everything of this piece in this size already in the bag (any colour, loose or in a gift box).
        $inCart = 0;
        foreach ($this->cart->getCartItems($customerId, $ip) as $row) {
            if ((int) $row['p_id'] === $productId && $row['size'] === $size && empty($row['custom_id'])) {
                $inCart += (int) $row['qty'];
            }
        }
        $qty = max(1, $qty);

        if ($inCart + $qty > $stock) {
            $canAdd = $stock - $inCart;
            if ($canAdd <= 0) {
                return ['success' => false, 'type' => 'error', 'message' => "You already have all {$stock} available in size {$size} in your bag."];
            }
            $qty = $canAdd;
            $message = "Only {$stock} in size {$size}, so {$qty} more was added to your bag.";
            $type = 'info';
        } else {
            $message = $product['product_title'] . ' was added to your bag.';
            $type = 'success';
        }

        if ($line) {
            $this->cart->updateQty((int) $line['cart_id'], (int) $line['qty'] + $qty, $customerId, $ip);
        } else {
            $this->cart->addToCart($productId, $qty, $size, $colorId, $ip, $customerId);
        }
        return ['success' => true, 'type' => $type, 'message' => $message];
    }

    public function getCartItems(?int $customerId, string $ip): array
    {
        return $this->cart->getCartItems($customerId, $ip);
    }

    /**
     * Group cart rows for display and work out the money, in one place for the bag, checkout and orders.
     * Returns:
     *   lines          loose cart rows
     *   boxes          [box_id => [box_id, size, name, message, hide_prices, wrap_fee, items[], items_total, complete]]
     *   items_subtotal price of every piece (loose and boxed); free delivery is based on this
     *   wrap_total     gift wrapping fees of all boxes
     *   subtotal       items_subtotal + wrap_total
     *   stock_problem  true when a piece has sold out (or has fewer left than the bag holds) since it was added
     * Each row also gets 'stock_short' (bool) and 'stock_left' (int).
     */
    public static function summarize(array $items): array
    {
        // Stock is per size (each row's product_stock is the stock of its size), so add up what the whole
        // bag needs of each product size (any colour, loose and boxed). Made-to-order lines (custom_id) never use stock.
        $needed = [];
        $key = fn (array $i) => (int) $i['p_id'] . '|' . $i['size'];
        foreach ($items as $item) {
            if (empty($item['custom_id']) && isset($item['product_stock'])) {
                $needed[$key($item)] = ($needed[$key($item)] ?? 0) + (int) $item['qty'];
            }
        }
        $stockProblem = false;
        foreach ($items as &$item) {
            $tracked = empty($item['custom_id']) && isset($item['product_stock']);
            $item['stock_left'] = $tracked ? max(0, (int) $item['product_stock']) : 0;
            $item['stock_short'] = $tracked && $needed[$key($item)] > (int) $item['product_stock'];
            $stockProblem = $stockProblem || $item['stock_short'];
        }
        unset($item);

        $lines = [];
        $boxes = [];
        $itemsSubtotal = 0.0;
        foreach ($items as $item) {
            $lineTotal = $item['qty'] * $item['product_price'];
            $itemsSubtotal += $lineTotal;
            if (empty($item['box_id'])) {
                $lines[] = $item;
                continue;
            }
            $id = (int) $item['box_id'];
            if (!isset($boxes[$id])) {
                $size = (int) $item['box_size'];
                $boxes[$id] = [
                    'box_id'      => $id,
                    'size'        => $size,
                    'name'        => (GIFT_BOX_SIZES[$size] ?? '') . ' Gift Box',
                    'to'          => (string) ($item['gift_to'] ?? ''),
                    'from'        => (string) ($item['gift_from'] ?? ''),
                    'message'     => (string) ($item['gift_message'] ?? ''),
                    'hide_prices' => (bool) $item['hide_prices'],
                    'wrap_fee'    => (float) $item['wrap_fee'],
                    'items'       => [],
                    'items_total' => 0.0,
                    'first_cart_id' => (int) $item['cart_id'],
                ];
            }
            $boxes[$id]['items'][] = $item;
            $boxes[$id]['items_total'] += $lineTotal;
        }
        $wrapTotal = 0.0;
        foreach ($boxes as &$box) {
            $box['complete'] = count($box['items']) === $box['size'];
            $box['stock_short'] = (bool) array_filter(array_column($box['items'], 'stock_short'));
            $wrapTotal += $box['wrap_fee'];
        }
        unset($box);
        return [
            'lines'          => $lines,
            'boxes'          => $boxes,
            'items_subtotal' => round($itemsSubtotal, 2),
            'wrap_total'     => round($wrapTotal, 2),
            'subtotal'       => round($itemsSubtotal + $wrapTotal, 2),
            'stock_problem'  => $stockProblem,
        ];
    }

    /** Only the cart rows of one gift box (used when a single box is checked out on its own). */
    public static function onlyBox(array $items, int $boxId): array
    {
        return array_values(array_filter($items, fn ($i) => (int) ($i['box_id'] ?? 0) === $boxId));
    }

    /** True when this amount of pieces gets free delivery (admin sets the amount; 0 = never). */
    public static function isFreeDelivery(float $subtotal): bool
    {
        $over = StoreListsController::freeDeliveryOver();
        return $subtotal <= 0 || ($over > 0 && $subtotal >= $over);
    }

    /**
     * Delivery fee: free over the free-delivery amount, otherwise the fee of the customer's
     * delivery area. Returns null when it depends on an area that hasn't been chosen yet.
     */
    public static function deliveryFee(float $subtotal, ?array $zone = null): ?float
    {
        if (self::isFreeDelivery($subtotal)) {
            return 0.0;
        }
        return $zone !== null ? (float) $zone['fee'] : null;
    }

    /** Change a line's quantity by +1 or -1. Going below 1 removes the line. */
    public function changeQty(int $cartId, int $delta, ?int $customerId, string $ip): array
    {
        $line = $this->cart->getLine($cartId, $customerId, $ip);
        if ($line === null) {
            return ['success' => false, 'type' => 'error', 'message' => 'That item is no longer in your bag.'];
        }
        if ($line['box_id'] !== null) {
            return ['success' => false, 'type' => 'info', 'message' => 'Pieces in a gift box can\'t be changed one by one. Remove the box to change it.'];
        }
        $newQty = (int) $line['qty'] + $delta;
        if ($newQty < 1) {
            $this->cart->removeFromCart($cartId, $customerId, $ip);
            return ['success' => true, 'type' => 'info', 'message' => 'Item removed from your bag.'];
        }
        // Only adding is capped: lowering must always work, even when stock dropped below the bag amount.
        // product_stock is this line's size; other lines of the same size (another colour, a gift box) count too.
        if ($delta > 0) {
            $sameSize = 0;
            foreach ($this->cart->getCartItems($customerId, $ip) as $row) {
                if ((int) $row['p_id'] === (int) $line['p_id'] && $row['size'] === $line['size'] && empty($row['custom_id']) && (int) $row['cart_id'] !== $cartId) {
                    $sameSize += (int) $row['qty'];
                }
            }
            $left = (int) $line['product_stock'] - $sameSize;
            if ($newQty > $left) {
                return ['success' => false, 'type' => 'info', 'message' => (int) $line['product_stock'] <= 0
                    ? 'Sorry, size ' . $line['size'] . ' has sold out.'
                    : 'Only ' . (int) $line['product_stock'] . ' available in size ' . $line['size'] . '.'];
            }
        }
        $this->cart->updateQty($cartId, $newQty, $customerId, $ip);
        return ['success' => true, 'type' => '', 'message' => ''];
    }

    /** Remove a cart line. A line inside a gift box removes the whole box. Returns what was removed, or null. */
    public function removeFromCart(int $cartId, ?int $customerId, string $ip): ?string
    {
        $line = $this->cart->getLine($cartId, $customerId, $ip);
        if ($line === null) {
            return null;
        }
        if ($line['box_id'] !== null) {
            return $this->cart->removeGiftBox((int) $line['box_id'], $customerId, $ip) ? 'box' : null;
        }
        return $this->cart->removeFromCart($cartId, $customerId, $ip) ? 'item' : null;
    }

    /** When a guest logs in, move their guest bag and wishlist onto their account. */
    public function mergeGuestData(int $customerId, string $ip): void
    {
        $this->cart->moveGuestBoxes($customerId, $ip);
        foreach ($this->cart->getGuestLines($ip) as $line) {
            $colorId = $line['color_id'] !== null ? (int) $line['color_id'] : null;
            $existing = $this->cart->findLine((int) $line['p_id'], $line['size'], $colorId, $customerId, $ip);
            if ($existing) {
                $this->cart->updateQty((int) $existing['cart_id'], (int) $existing['qty'] + (int) $line['qty'], $customerId, $ip);
            } else {
                $this->cart->addToCart((int) $line['p_id'], (int) $line['qty'], $line['size'], $colorId, $ip, $customerId);
            }
        }
        $this->cart->deleteGuestLines($ip);
        $this->wishlist->mergeGuest($customerId, $ip);

        // A guest tapped a heart and was asked to sign in first: save that product now.
        $pending = (int) ($_SESSION['wish_after_login'] ?? 0);
        unset($_SESSION['wish_after_login']);
        if ($pending > 0 && !is_admin() && $this->products->getProductById($pending) !== null
            && !$this->wishlist->isInWishlist($pending, $customerId, $ip)) {
            $this->wishlist->add($pending, $customerId, $ip);
            flash('success', 'Saved to your wishlist.');
        }
    }

    // ---------------- Wishlist ----------------
    /** @return int[] The wishlist is for signed-in customers only, so a guest's is always empty. */
    public function getWishlistIds(?int $customerId, string $ip): array
    {
        return $customerId === null ? [] : $this->wishlist->getProductIds($customerId, $ip);
    }

    /**
     * "Move to wishlist" from the bag: save the product to the wishlist (if it isn't there yet)
     * and take the line out of the bag. Gift box pieces can't be moved one by one.
     * Returns the product's name, or null when nothing was moved.
     */
    public function moveToWishlist(int $cartId, ?int $customerId, string $ip): ?string
    {
        if ($customerId === null) {
            return null;   // signed-in customers only
        }
        $line = $this->cart->getLine($cartId, $customerId, $ip);
        if ($line === null || $line['box_id'] !== null) {
            return null;
        }
        $product = $this->products->getProductById((int) $line['p_id']);
        if ($product === null) {
            return null;
        }
        if (!$this->wishlist->isInWishlist((int) $line['p_id'], $customerId, $ip)) {
            $this->wishlist->add((int) $line['p_id'], $customerId, $ip);
        }
        $this->cart->removeFromCart($cartId, $customerId, $ip);
        return $product['product_title'];
    }

    /** Add or remove a product (signed-in customers only). Returns true when it is now in the wishlist. */
    public function toggleWishlist(int $productId, ?int $customerId, string $ip): ?bool
    {
        if ($customerId === null || $this->products->getProductById($productId) === null) {
            return null;
        }
        if ($this->wishlist->isInWishlist($productId, $customerId, $ip)) {
            $this->wishlist->remove($productId, $customerId, $ip);
            return false;
        }
        $this->wishlist->add($productId, $customerId, $ip);
        return true;
    }
}
