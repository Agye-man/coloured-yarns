<?php
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

/**
 * Controller: the gift box builder.
 * The box being built lives in the session until the shopper adds it to the bag:
 *   $_SESSION['gift_box'] = ['size' => 2|3|4|null, 'items' => [['p_id' => int, 'size' => string, 'color_id' => int|null], ...]]
 * Only ids are stored; product details are looked up fresh every time, so prices and stock are always current.
 */
class GiftBoxController
{
    private ProductClass $products;
    private CartClass $cart;

    public function __construct()
    {
        $this->products = new ProductClass();
        $this->cart = new CartClass();
    }

    private function &draft(): array
    {
        if (!isset($_SESSION['gift_box']) || !is_array($_SESSION['gift_box'])) {
            $_SESSION['gift_box'] = ['size' => null, 'items' => []];
        }
        return $_SESSION['gift_box'];
    }

    /** @return array{type:string, message:string} */
    private static function result(string $type, string $message): array
    {
        return ['type' => $type, 'message' => $message];
    }

    public function chooseSize(int $size): array
    {
        if (!isset(GIFT_BOX_SIZES[$size])) {
            return self::result('error', 'Please choose one of the box sizes.');
        }
        $draft = &$this->draft();
        if (count($draft['items']) > $size) {
            return self::result('error', 'That box holds ' . $size . ' pieces. Take some out first.');
        }
        $draft['size'] = $size;
        return self::result('', '');
    }

    public function addItem(int $productId, string $size, int $colorId): array
    {
        $draft = &$this->draft();
        if ($draft['size'] === null) {
            return self::result('error', 'Choose a box size first.');
        }
        if (count($draft['items']) >= $draft['size']) {
            return self::result('info', 'Your box is full. Take a piece out to swap it.');
        }

        $product = $this->products->getProductById($productId);
        if ($product === null) {
            return self::result('error', 'That product could not be found.');
        }
        $sizes = $this->products->getSizesFor([$productId])[$productId] ?? [];
        if (!in_array($size, $sizes, true)) {
            return self::result('error', 'Please choose a size for ' . $product['product_title'] . '.');
        }
        $colorIds = array_map('intval', array_column($this->products->getColorsFor([$productId])[$productId] ?? [], 'color_id'));
        $colorId = $colorIds ? (in_array($colorId, $colorIds, true) ? $colorId : $colorIds[0]) : null;

        $alreadyInBox = count(array_filter($draft['items'], fn ($i) => $i['p_id'] === $productId));
        if ($alreadyInBox >= (int) $product['product_stock']) {
            return self::result('error', (int) $product['product_stock'] <= 0
                ? 'Sorry, ' . $product['product_title'] . ' is out of stock.'
                : 'Only ' . (int) $product['product_stock'] . ' of ' . $product['product_title'] . ' in stock.');
        }

        $draft['items'][] = ['p_id' => $productId, 'size' => $size, 'color_id' => $colorId];
        $_SESSION['gift_box_new'] = count($draft['items']) - 1; // lets the page animate the piece dropping in
        return self::result('', '');
    }

    public function removeItem(int $index): void
    {
        $draft = &$this->draft();
        if (isset($draft['items'][$index])) {
            array_splice($draft['items'], $index, 1);
        }
    }

    public function startOver(): void
    {
        $_SESSION['gift_box'] = ['size' => null, 'items' => []];
    }

    /** Take every piece out but keep the chosen box size. */
    public function clearItems(): void
    {
        $draft = &$this->draft();
        $draft['items'] = [];
    }

    /**
     * The box as the page shows it: size and each piece with its product details.
     * Pieces whose product was deleted since are dropped.
     */
    public function getBox(): array
    {
        $draft = &$this->draft();
        $ids = array_column($draft['items'], 'p_id');
        $byId = [];
        foreach (array_unique($ids) as $id) {
            if ($p = $this->products->getProductById($id)) {
                $byId[$id] = $p;
            }
        }
        $colors = $this->products->getColorsFor($ids);

        $draft['items'] = array_values(array_filter($draft['items'], fn ($i) => isset($byId[$i['p_id']])));
        $pieces = [];
        $total = 0.0;
        foreach ($draft['items'] as $i => $item) {
            $product = $byId[$item['p_id']];
            $color = null;
            foreach ($colors[$item['p_id']] ?? [] as $c) {
                if ((int) $c['color_id'] === $item['color_id']) {
                    $color = $c;
                }
            }
            $pieces[] = $item + ['index' => $i, 'product' => $product, 'color' => $color];
            $total += (float) $product['product_price'];
        }

        $newIndex = $_SESSION['gift_box_new'] ?? null;
        unset($_SESSION['gift_box_new']);

        $size = $draft['size'];
        return [
            'size'        => $size,
            'name'        => $size ? GIFT_BOX_SIZES[$size] . ' Gift Box' : '',
            'pieces'      => $pieces,
            'items_total' => round($total, 2),
            'wrap_fee'    => (float) GIFT_WRAP_FEE,
            'total'       => round($total + GIFT_WRAP_FEE, 2),
            'full'        => $size !== null && count($pieces) === $size,
            'new_index'   => $newIndex,
        ];
    }

    /** Clean a "To" / "From" name for the tag: one line, no control characters, trimmed to the limit. */
    public static function cleanName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) preg_replace('/\p{C}/u', '', $name)));
        return mb_substr($name, 0, GIFT_NAME_MAX);
    }

    /** Clean a gift note: keeps line breaks, no control characters, trimmed to the limit. */
    public static function cleanMessage(string $message): string
    {
        $message = (string) preg_replace('/[^\P{C}\n]/u', '', str_replace("\r", '', $message));
        $message = (string) preg_replace("/\n{3,}/", "\n\n", trim($message));
        return mb_substr($message, 0, GIFT_NOTE_MAX);
    }

    /** Put the finished box in the bag. Every piece is checked again against today's products and stock. */
    public function addToBag(string $to, string $from, string $message, bool $hidePrices, ?int $customerId, string $ip): array
    {
        $box = $this->getBox();
        if (!$box['full']) {
            return self::result('error', 'Fill every space in the box before closing it.');
        }

        $needed = [];
        foreach ($box['pieces'] as $piece) {
            $needed[$piece['p_id']] = ($needed[$piece['p_id']] ?? 0) + 1;
        }
        foreach ($box['pieces'] as $piece) {
            $stock = (int) $piece['product']['product_stock'];
            if ($needed[$piece['p_id']] > $stock) {
                return self::result('error', 'Only ' . max(0, $stock) . ' of ' . $piece['product']['product_title'] . ' left. Please swap it for another piece.');
            }
        }

        $message = self::cleanMessage($message);
        $to = self::cleanName($to);
        $from = self::cleanName($from);
        $boxId = $this->cart->addGiftBox(
            (int) $box['size'],
            $to === '' ? null : $to,
            $from === '' ? null : $from,
            $message === '' ? null : $message,
            $hidePrices,
            (float) GIFT_WRAP_FEE,
            array_map(fn ($p) => ['p_id' => $p['p_id'], 'size' => $p['size'], 'color_id' => $p['color_id']], $box['pieces']),
            $customerId,
            $ip
        );
        $this->startOver();
        return self::result('success', 'Your ' . $box['name'] . ' is wrapped and ready for checkout.') + ['box_id' => $boxId];
    }
}
