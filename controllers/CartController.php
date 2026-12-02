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

    public function getCartTotal(?int $customerId, string $ip): float
    {
        return $this->cart->getCartTotal($customerId, $ip);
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
        $newQty = (int) $line['qty'] + $delta;
        if ($newQty < 1) {
            $this->cart->removeFromCart($cartId, $customerId, $ip);
            return ['success' => true, 'type' => 'info', 'message' => 'Item removed from your bag.'];
        }
        if ($newQty > (int) $line['product_stock']) {
            return ['success' => false, 'type' => 'info', 'message' => 'Only ' . (int) $line['product_stock'] . ' available in stock.'];
        }
        $this->cart->updateQty($cartId, $newQty, $customerId, $ip);
        return ['success' => true, 'type' => '', 'message' => ''];
    }

    public function removeFromCart(int $cartId, ?int $customerId, string $ip): bool
    {
        return $this->cart->removeFromCart($cartId, $customerId, $ip);
    }

    /** When a guest logs in, move their IP cart and wishlist onto their account. */
    public function mergeGuestData(int $customerId, string $ip): void
    {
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
