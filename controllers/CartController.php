<?php
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/WishlistClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

/**
 * Controller: cart and wishlist for the current shopper (customer id, or IP for guests).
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

        $stock = (int) $product['product_stock'];
        if ($stock <= 0) {
            return ['success' => false, 'type' => 'error', 'message' => 'Sorry, this piece is out of stock.'];
        }

        $line = $this->cart->findLine($productId, $size, $colorId, $customerId, $ip);
        $inCart = $line ? (int) $line['qty'] : 0;
        $qty = max(1, $qty);

        if ($inCart + $qty > $stock) {
            $canAdd = $stock - $inCart;
            if ($canAdd <= 0) {
                return ['success' => false, 'type' => 'error', 'message' => "You already have all {$stock} available pieces in your bag."];
            }
            $qty = $canAdd;
            $message = "Only {$stock} in stock, so {$qty} more was added to your bag.";
            $type = 'info';
        } else {
            $message = $product['product_title'] . ' was added to your bag.';
            $type = 'success';
        }

        if ($line) {
            $this->cart->updateQty((int) $line['cart_id'], $inCart + $qty, $customerId, $ip);
        } else {
            $this->cart->addToCart($productId, $qty, $size, $colorId, $ip, $customerId);
        }
        return ['success' => true, 'type' => $type, 'message' => $message];
    }

    public function getCartItems(?int $customerId, string $ip): array
    {
        return $this->cart->getCartItems($customerId, $ip);
    }

    public function getCartCount(?int $customerId, string $ip): int
    {
        return $this->cart->getCartCount($customerId, $ip);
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
        // Stock is per product, so add up what the whole bag needs of each one (loose and boxed).
        // Made-to-order lines (custom_id) never use stock.
        $needed = [];
        foreach ($items as $item) {
            if (empty($item['custom_id']) && isset($item['product_stock'])) {
                $needed[(int) $item['p_id']] = ($needed[(int) $item['p_id']] ?? 0) + (int) $item['qty'];
            }
        }
        $stockProblem = false;
        foreach ($items as &$item) {
            $tracked = empty($item['custom_id']) && isset($item['product_stock']);
            $item['stock_left'] = $tracked ? max(0, (int) $item['product_stock']) : 0;
            $item['stock_short'] = $tracked && $needed[(int) $item['p_id']] > (int) $item['product_stock'];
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

    /** Free delivery over the threshold, otherwise the flat fee. */
    public static function deliveryFee(float $subtotal): float
    {
        return $subtotal >= FREE_DELIVERY_THRESHOLD || $subtotal <= 0 ? 0.0 : DELIVERY_FEE;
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
        if ($delta > 0 && $newQty > (int) $line['product_stock']) {
            return ['success' => false, 'type' => 'info', 'message' => (int) $line['product_stock'] <= 0
                ? 'Sorry, this piece has sold out.'
                : 'Only ' . (int) $line['product_stock'] . ' available in stock.'];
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

    /** When a guest logs in, move their IP cart and wishlist onto their account. */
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
    }

    // ---------------- Wishlist ----------------
    /** @return int[] */
    public function getWishlistIds(?int $customerId, string $ip): array
    {
        return $this->wishlist->getProductIds($customerId, $ip);
    }

    public function getWishlistProducts(?int $customerId, string $ip): array
    {
        return $this->wishlist->getProducts($customerId, $ip);
    }

    /** Add or remove a product. Returns true when it is now in the wishlist. */
    public function toggleWishlist(int $productId, ?int $customerId, string $ip): ?bool
    {
        if ($this->products->getProductById($productId) === null) {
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
