<?php
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

/**
 * Controller: the gift box builder.
 * The box being built lives in the session until the shopper adds it to the bag:
 *   $_SESSION['gift_box'] = ['size' => 2|3|4|null, 'items' => [['p_id' => int, 'size' => string, 'color_id' => int|null], ...]]
 * A box opened again from the bag ("Edit box") also keeps 'replaces' (its box_id) and 'tag' (names, note,
 * hide prices). The bag keeps the old box until the edited one is closed, so leaving half-way loses nothing.
 * Box sizes (GIFT_BOX_SIZES): 2 pieces is Small, 3 Medium, 4 Large. The shopper can pick one ('size'), or not;
 * either way the box grows to fit when more pieces go in. A box closes once every space is filled.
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

    /** Fewest pieces a box can be closed with (the Small box). */
    public static function minPieces(): int
    {
        return min(array_keys(GIFT_BOX_SIZES));
    }

    /** Most pieces a box holds (the Large box). */
    public static function maxPieces(): int
    {
        return max(array_keys(GIFT_BOX_SIZES));
    }

    /** The box that fits this many pieces: the smallest one with room for them all. */
    public static function sizeFor(int $pieces): int
    {
        foreach (array_keys(GIFT_BOX_SIZES) as $size) {   // listed smallest first
            if ($size >= $pieces) {
                return $size;
            }
        }
        return self::maxPieces();
    }

    /** @return array{type:string, message:string} */
    private static function result(string $type, string $message): array
    {
        return ['type' => $type, 'message' => $message];
    }

    /** The shopper picks a box size. A box smaller than what's already in it can't be picked. */
    public function chooseSize(int $size): array
    {
        if (!isset(GIFT_BOX_SIZES[$size])) {
            return self::result('error', 'Please choose one of the box sizes.');
        }
        $draft = &$this->draft();
        if (count($draft['items']) > $size) {
            return self::result('error', 'A ' . GIFT_BOX_SIZES[$size] . ' box holds ' . $size . ' pieces. Take some out first.');
        }
        $draft['size'] = $size;
        return self::result('', '');
    }

    public function addItem(int $productId, string $size, int $colorId): array
    {
        $draft = &$this->draft();
        if (count($draft['items']) >= self::maxPieces()) {
            return self::result('info', 'Your box is full: a ' . GIFT_BOX_SIZES[self::maxPieces()] . ' box holds ' . self::maxPieces() . ' pieces. Take one out to swap it.');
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

        // Stock is per size.
        $stock = $this->products->getSizeStock($productId, $size);
        $alreadyInBox = count(array_filter($draft['items'], fn ($i) => $i['p_id'] === $productId && $i['size'] === $size));
        if ($alreadyInBox >= $stock) {
            return self::result('error', $stock <= 0
                ? 'Sorry, ' . $product['product_title'] . ' in size ' . $size . ' is sold out.'
                : 'Only ' . $stock . ' of ' . $product['product_title'] . ' in size ' . $size . ' in stock.');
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

    /** Empty the box. */
    public function startOver(): void
    {
        $_SESSION['gift_box'] = ['size' => null, 'items' => []];
    }

    /** Open a box from the bag again in the builder, with its pieces, names and note. */
    public function editFromBag(int $boxId, ?int $customerId, string $ip): array
    {
        $saved = $this->cart->getGiftBox($boxId, $customerId, $ip);
        if ($saved === null) {
            return self::result('error', 'That gift box is no longer in your bag.');
        }
        $box = $saved['box'];
        $_SESSION['gift_box'] = [
            'size'     => (int) $box['box_size'],
            'items'    => $saved['pieces'],
            'replaces' => $boxId,
            'tag'      => [
                'to'          => (string) ($box['gift_to'] ?? ''),
                'from'        => (string) ($box['gift_from'] ?? ''),
                'message'     => (string) ($box['gift_message'] ?? ''),
                'hide_prices' => (bool) $box['hide_prices'],
            ],
        ];
        return self::result('', '');   // the page heading says the box is being edited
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

        $count = count($pieces);
        // The chosen size, or bigger if more pieces went in; with no choice, the smallest box that fits.
        $chosen = isset(GIFT_BOX_SIZES[(int) ($draft['size'] ?? 0)]) ? (int) $draft['size'] : 0;
        $size = max($chosen, self::sizeFor($count));
        return [
            'size'        => $size,
            'name'        => GIFT_BOX_SIZES[$size] . ' Gift Box',
            'pieces'      => $pieces,
            'items_total' => round($total, 2),
            'wrap_fee'    => (float) GIFT_WRAP_FEE,
            'total'       => round($total + GIFT_WRAP_FEE, 2),
            'ready'       => $count >= $size,               // every space filled: the box can close
            'full'        => $count >= self::maxPieces(),   // no room for another piece
            'new_index'   => $newIndex,
            'replaces'    => (int) ($draft['replaces'] ?? 0),   // editing a box from the bag
            'tag'         => ($draft['tag'] ?? []) + ['to' => '', 'from' => '', 'message' => '', 'hide_prices' => false],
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
        if (!$box['ready']) {
            return self::result('error', 'Fill every space in the box before closing it.');
        }

        // Stock is per size: count what the box needs of each product size.
        $needed = [];
        foreach ($box['pieces'] as $piece) {
            $k = $piece['p_id'] . '|' . $piece['size'];
            $needed[$k] = ($needed[$k] ?? 0) + 1;
        }
        foreach ($box['pieces'] as $piece) {
            $stock = $this->products->getSizeStock((int) $piece['p_id'], $piece['size']);
            if ($needed[$piece['p_id'] . '|' . $piece['size']] > $stock) {
                return self::result('error', 'Only ' . $stock . ' of ' . $piece['product']['product_title'] . ' in size ' . $piece['size'] . ' left. Please swap it for another piece.');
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
        if ($box['replaces'] > 0) {
            $this->cart->removeGiftBox($box['replaces'], $customerId, $ip);   // the edited box takes its place
        }
        $this->startOver();
        $done = $box['replaces'] > 0 ? 'Your ' . $box['name'] . ' is updated and ready for checkout.' : 'Your ' . $box['name'] . ' is wrapped and ready for checkout.';
        return self::result('success', $done) + ['box_id' => $boxId];
    }
}
