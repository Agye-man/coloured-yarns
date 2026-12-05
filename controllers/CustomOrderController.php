<?php
require_once __DIR__ . '/../classes/CustomOrderClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

/**
 * Controller: custom orders (F4).
 * A signed-in customer asks for a product in another fabric, colour or size. The shop sends a price
 * and a ready-by time; the customer accepts and pays for that one piece through the normal checkout.
 */
class CustomOrderController
{
    public const MAX_QTY = 10;
    public const MAX_OPEN = 10;          // open requests one customer may have at a time
    public const MEASURE_MIN = 20;       // cm
    public const MEASURE_MAX = 250;      // cm
    public const MEASUREMENTS = ['bust' => 'Bust / chest', 'waist' => 'Waist', 'hips' => 'Hips', 'length' => 'Length'];

    private CustomOrderClass $model;
    private ProductClass $products;

    public function __construct()
    {
        $this->model = new CustomOrderClass();
        $this->products = new ProductClass();
    }

    /** The product, with its sizes, if it can be customised; otherwise null. */
    public function getCustomisableProduct(int $productId): ?array
    {
        $product = $this->products->getProductById($productId);
        if ($product === null || !(int) $product['allow_custom']) {
            return null;
        }
        $product['sizes'] = $this->products->getSizesFor([$productId])[$productId] ?? [];
        return $product;
    }

    /**
     * Check the request form and save it.
     * $in keys: fabric, colour, size_mode ('standard' | 'measure'), size, bust, waist, hips, length, qty, notes
     * @return array{success:bool, error?:string, request_id?:int}
     */
    public function submitRequest(int $productId, array $in, int $customerId): array
    {
        $product = $this->getCustomisableProduct($productId);
        if ($product === null) {
            return ['success' => false, 'error' => 'This piece can\'t be customised.'];
        }
        if ($this->countOpen($customerId) >= self::MAX_OPEN) {
            return ['success' => false, 'error' => 'You already have ' . self::MAX_OPEN . ' open requests. Please wait for our replies, or cancel one in My Account.'];
        }

        $fabric = $in['fabric'];
        $colour = $in['colour'];
        $size = null;
        $m = array_fill_keys(array_keys(self::MEASUREMENTS), null);

        if ($in['size_mode'] === 'measure') {
            foreach (array_keys(self::MEASUREMENTS) as $key) {
                $value = filter_var(str_replace(',', '.', (string) $in[$key]), FILTER_VALIDATE_FLOAT);
                if ($value === false || $value < self::MEASURE_MIN || $value > self::MEASURE_MAX) {
                    return ['success' => false, 'error' => 'Please give your ' . strtolower(self::MEASUREMENTS[$key]) . ' in centimetres (' . self::MEASURE_MIN . '-' . self::MEASURE_MAX . ').'];
                }
                $m[$key] = round($value, 1);
            }
        } elseif ($in['size_mode'] === 'standard') {
            if (!in_array($in['size'], ALL_SIZES, true)) {
                return ['success' => false, 'error' => 'Please choose a size.'];
            }
            $size = $in['size'];
        } else {
            return ['success' => false, 'error' => 'Please choose a size or give your measurements.'];
        }

        // Something has to be different from what the shop already sells.
        $newSize = $size !== null && !in_array($size, $product['sizes'], true);
        if ($fabric === '' && $colour === '' && !$newSize && $in['size_mode'] !== 'measure') {
            return ['success' => false, 'error' => 'Tell us what you\'d like different: a fabric, a colour, or a size we don\'t sell this piece in.'];
        }

        $qty = (int) $in['qty'];
        if ($qty < 1 || $qty > self::MAX_QTY) {
            return ['success' => false, 'error' => 'Quantity must be between 1 and ' . self::MAX_QTY . '.'];
        }

        $id = $this->model->create($customerId, [
            'product_id'    => (int) $product['product_id'],
            'product_title' => $product['product_title'],
            'product_image' => $product['product_image'],
            'base_price'    => (float) $product['product_price'],
            'fabric'        => $fabric !== '' ? $fabric : null,
            'colour'        => $colour !== '' ? $colour : null,
            'size'          => $size,
            'bust'          => $m['bust'],
            'waist'         => $m['waist'],
            'hips'          => $m['hips'],
            'length'        => $m['length'],
            'qty'           => $qty,
            'notes'         => $in['notes'] !== '' ? $in['notes'] : null,
        ]);
        return ['success' => true, 'request_id' => $id];
    }

    private function countOpen(int $customerId): int
    {
        return count(array_filter(
            $this->model->getByCustomer($customerId),
            fn ($r) => in_array($r['status'], ['requested', 'quoted'], true)
        ));
    }

    public function getCustomerRequests(int $customerId): array
    {
        return $this->model->getByCustomer($customerId);
    }

    public function cancelRequest(int $requestId, int $customerId): bool
    {
        return $this->model->cancel($requestId, $customerId);
    }

    /** A quoted request of this customer, ready to pay; otherwise null. */
    public function getQuotedRequest(int $requestId, int $customerId): ?array
    {
        $r = $this->model->getForCustomer($requestId, $customerId);
        return $r !== null && $r['status'] === 'quoted' && $r['quote_price'] !== null ? $r : null;
    }

    /**
     * The request as a checkout line, shaped like a cart row so CartController::summarize()
     * and OrderClass::createOrder() can use it. custom_id tells createOrder not to touch stock.
     */
    public static function checkoutItems(array $r): array
    {
        return [[
            'cart_id'       => null,
            'p_id'          => $r['product_id'] !== null ? (int) $r['product_id'] : null,
            'product_title' => $r['product_title'],
            'product_image' => $r['product_image'],
            'product_price' => (float) $r['quote_price'],
            'size'          => $r['want_size'] ?? 'Made to measure',
            'color_name'    => $r['want_colour'],
            'color_hex'     => null,
            'qty'           => (int) $r['qty'],
            'box_id'        => null,
            'custom_id'     => (int) $r['request_id'],
            'want_fabric'   => $r['want_fabric'],
            'want_colour'   => $r['want_colour'],
            'want_size'     => $r['want_size'],
            'bust_cm'       => $r['bust_cm'],
            'waist_cm'      => $r['waist_cm'],
            'hips_cm'       => $r['hips_cm'],
            'length_cm'     => $r['length_cm'],
        ]];
    }

    /**
     * What was asked for, as short labelled parts, e.g.
     * ['Fabric' => 'Kente', 'Colour' => 'Navy', 'Size' => 'XXL'] or ['Size' => 'Made to measure: bust 92 · waist 74 · hips 100 · length 120 cm'].
     * Works on a request row or an order line joined with its request.
     */
    public static function spec(array $r): array
    {
        $parts = [];
        if (!empty($r['want_fabric'])) $parts['Fabric'] = $r['want_fabric'];
        if (!empty($r['want_colour'])) $parts['Colour'] = $r['want_colour'];
        if (!empty($r['want_size'])) {
            $parts['Size'] = $r['want_size'];
        } elseif (isset($r['bust_cm']) && $r['bust_cm'] !== null) {
            $nums = [];
            foreach (array_keys(self::MEASUREMENTS) as $key) {
                $nums[] = strtolower(explode(' ', self::MEASUREMENTS[$key])[0]) . ' ' . self::cm($r[$key . '_cm']);
            }
            $parts['Size'] = 'Made to measure: ' . implode(' · ', $nums) . ' cm';
        }
        return $parts;
    }

    /** 92.0 -> "92", 92.5 -> "92.5" */
    public static function cm($value): string
    {
        return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
    }

    /** Customer-facing wording for each status. */
    public static function statusLabel(string $status): string
    {
        return [
            'requested' => 'Waiting for quote',
            'quoted'    => 'Quote ready',
            'ordered'   => 'Ordered',
            'declined'  => 'Not possible',
            'cancelled' => 'Cancelled',
        ][$status] ?? $status;
    }

    // ---------------- Admin ----------------
    public function getAll(string $status, int $tailorId = 0): array
    {
        return $this->model->getAll($status, $tailorId);
    }

    public function countByStatus(): array
    {
        return $this->model->countByStatus();
    }

    public function getById(int $requestId): ?array
    {
        return $this->model->getById($requestId);
    }

    /** @return array{success:bool, error?:string} */
    public function sendQuote(int $requestId, string $priceRaw, string $leadTime, string $note): array
    {
        $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);
        if ($price === false || $price <= 0 || $price > 100000) {
            return ['success' => false, 'error' => 'Please enter a price per piece.'];
        }
        if (mb_strlen($leadTime) < 2) {
            return ['success' => false, 'error' => 'Please say how long it will take to make, e.g. "2-3 weeks".'];
        }
        if (!$this->model->quote($requestId, round($price, 2), $leadTime, $note !== '' ? $note : null)) {
            return ['success' => false, 'error' => 'This request can no longer be quoted.'];
        }
        return ['success' => true];
    }

    /** @return array{success:bool, error?:string} */
    public function decline(int $requestId, string $note): array
    {
        if (mb_strlen($note) < 5) {
            return ['success' => false, 'error' => 'Please tell the customer why it isn\'t possible.'];
        }
        if (!$this->model->decline($requestId, $note)) {
            return ['success' => false, 'error' => 'This request can no longer be declined.'];
        }
        return ['success' => true];
    }
}
