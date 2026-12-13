<?php
require_once __DIR__ . '/../classes/StoreListsClass.php';
require_once __DIR__ . '/../classes/SettingsClass.php';

/**
 * Controller: custom order colours (per product) and the delivery list on the Settings page.
 *   - colours a customer can pick for a custom order, set on each product's edit page
 *   - delivery areas, their fees, and the free-delivery amount
 * Everything is read once per page and kept in memory.
 */
class StoreListsController
{
    public const COLOUR_NAME_MAX = 40;
    public const ZONE_NAME_MAX = 80;
    public const ZONE_AREAS_MAX = 255;
    public const FEE_MAX = 9999;

    private static ?array $zones = null;
    private static ?float $freeOver = null;

    // ---- Reading -------------------------------------------------------------

    /** Colours this product can be made in for a custom order: name => hex (set on the product's edit page). */
    public static function productColours(int $productId): array
    {
        return array_column(self::productColourRows($productId), 'colour_hex', 'colour_name');
    }

    /** The same colours as rows: colour_name, colour_hex. */
    public static function productColourRows(int $productId): array
    {
        try {
            return (new StoreListsClass())->getProductColours($productId);
        } catch (Throwable $e) {
            error_log('Custom colours unavailable (run migration 011): ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Clean the colour rows posted from the product form: custom_colour_name[i], custom_colour_hex[i].
     * Empty rows are skipped, names are trimmed, and a name listed twice is kept once.
     * @return array<array{name:string, hex:string}>
     */
    public static function readProductColours(array $post): array
    {
        $rows = [];
        $seen = [];
        foreach ((array) ($post['custom_colour_name'] ?? []) as $i => $name) {
            $name = mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string) $name))), 0, self::COLOUR_NAME_MAX);
            $hex = strtoupper(trim((string) ($post['custom_colour_hex'][$i] ?? '')));
            $key = mb_strtolower($name);
            if ($name === '' || isset($seen[$key]) || !preg_match('/^#[0-9A-F]{6}$/', $hex)) {
                continue;
            }
            $seen[$key] = true;
            $rows[] = ['name' => $name, 'hex' => $hex];
        }
        return $rows;
    }

    public static function saveProductColours(int $productId, array $rows): void
    {
        try {
            (new StoreListsClass())->replaceProductColours($productId, $rows);
        } catch (Throwable $e) {
            error_log('Custom colours not saved (run migration 011): ' . $e->getMessage());
        }
    }

    /** Delivery areas, in the admin's order. Each: zone_id, zone_name, zone_areas, fee. */
    public static function zones(): array
    {
        if (self::$zones === null) {
            try {
                self::$zones = (new StoreListsClass())->getZones();
            } catch (Throwable $e) {
                error_log('Delivery zones unavailable (run migration 007): ' . $e->getMessage());
                self::$zones = [];
            }
        }
        return self::$zones;
    }

    /** The delivery area with this name, or null. */
    public static function zone(string $name): ?array
    {
        foreach (self::zones() as $z) {
            if ($z['zone_name'] === $name) {
                return $z;
            }
        }
        return null;
    }

    /** Lowest delivery fee, for "from ..." wording. */
    public static function cheapestFee(): ?float
    {
        $fees = array_map('floatval', array_column(self::zones(), 'fee'));
        return $fees ? min($fees) : null;
    }

    /** Orders at or over this amount get free delivery. 0 = no free delivery. */
    public static function freeDeliveryOver(): float
    {
        if (self::$freeOver === null) {
            try {
                $all = (new SettingsClass())->getAll();
                self::$freeOver = isset($all['free_delivery_over']) ? max(0.0, (float) $all['free_delivery_over']) : (float) FREE_DELIVERY_THRESHOLD;
            } catch (Throwable $e) {
                self::$freeOver = (float) FREE_DELIVERY_THRESHOLD;
            }
        }
        return self::$freeOver;
    }

    // ---- Saving (admin Settings page) -----------------------------------------

    /** Rows posted as parallel arrays: zone_name[i], zone_areas[i], zone_fee[i], zone_id[i], zone_remove[i]. */
    public static function saveDelivery(array $post): ?string
    {
        $freeOver = str_replace(',', '.', trim((string) ($post['free_delivery_over'] ?? '0')));
        if ($freeOver === '') {
            $freeOver = '0';
        }
        if (!is_numeric($freeOver) || (float) $freeOver < 0 || (float) $freeOver > 100000) {
            return 'Please enter a valid amount for free delivery (0 turns it off).';
        }

        $rows = [];
        $seen = [];
        foreach ((array) ($post['zone_name'] ?? []) as $i => $name) {
            $id = (int) ($post['zone_id'][$i] ?? 0);
            $remove = !empty($post['zone_remove'][$i]);
            $name = trim(preg_replace('/\s+/', ' ', (string) $name));
            $areas = trim(preg_replace('/\s+/', ' ', (string) ($post['zone_areas'][$i] ?? '')));
            $fee = str_replace(',', '.', trim((string) ($post['zone_fee'][$i] ?? '')));
            if ($id === 0 && $name === '') {
                continue;   // empty "add" row
            }
            if (!$remove) {
                if (mb_strlen($name) < 2 || mb_strlen($name) > self::ZONE_NAME_MAX) {
                    return 'Each delivery location needs a name of 2 to ' . self::ZONE_NAME_MAX . ' characters.';
                }
                if (mb_strlen($areas) > self::ZONE_AREAS_MAX) {
                    return 'The places listed for "' . $name . '" are too long.';
                }
                if (!is_numeric($fee) || (float) $fee < 0 || (float) $fee > self::FEE_MAX) {
                    return 'Please enter a delivery fee for "' . $name . '" (0 for free).';
                }
                $key = mb_strtolower($name);
                if (isset($seen[$key])) {
                    return 'The location "' . $name . '" is listed twice.';
                }
                $seen[$key] = true;
            }
            $rows[] = ['id' => $id, 'name' => $name, 'areas' => $areas, 'fee' => round((float) $fee, 2), 'remove' => $remove];
        }
        if (!$seen) {
            return 'Keep at least one delivery location, or customers can\'t check out.';
        }
        try {
            (new StoreListsClass())->saveZones($rows);
            (new SettingsClass())->save(['free_delivery_over' => (string) round((float) $freeOver, 2)]);
        } catch (Throwable $e) {
            error_log('Saving delivery areas failed: ' . $e->getMessage());
            return 'The delivery locations could not be saved. Please try again.';
        }
        self::$zones = null;
        self::$freeOver = null;
        return null;
    }
}
