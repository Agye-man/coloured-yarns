<?php
require_once APP_ROOT . '/controllers/StoreListsController.php';
/**
 * Shared by add_product_action.php and update_product_action.php:
 * reads and cleans the product form fields from $_POST.
 */
function read_product_form(): array
{
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $oldPriceRaw = trim((string) ($_POST['old_price'] ?? ''));
    $oldPrice = $oldPriceRaw === '' ? null : filter_var($oldPriceRaw, FILTER_VALIDATE_FLOAT);
    $sizes = array_values(array_intersect(ALL_SIZES, (array) ($_POST['sizes'] ?? [])));
    // Stock per size: only the ticked sizes count; a missing or invalid number is left out (validation catches it).
    $sizeStock = [];
    $postedStock = (array) ($_POST['size_stock'] ?? []);
    foreach ($sizes as $size) {
        $n = filter_var($postedStock[$size] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($n !== false) {
            $sizeStock[$size] = $n;
        }
    }

    $colors = [];
    $names = (array) ($_POST['color_name'] ?? []);
    $hexes = (array) ($_POST['color_hex'] ?? []);
    $ids = (array) ($_POST['color_id'] ?? []);
    foreach ($names as $i => $name) {
        $name = mb_substr(trim(strip_tags((string) $name)), 0, 50);
        $hex = strtoupper((string) ($hexes[$i] ?? ''));
        if ($name === '' || !preg_match('/^#[0-9A-F]{6}$/', $hex)) {
            continue;
        }
        $colors[] = ['id' => max(0, (int) ($ids[$i] ?? 0)), 'name' => $name, 'hex' => $hex];
    }

    $badge = post_str('badge', 30);
    return [
        'cat'       => int_param($_POST, 'cat'),
        'title'     => post_str('title', 200),
        'price'     => $price === false ? null : round($price, 2),
        'old_price' => $oldPrice === false || $oldPrice === null || $oldPrice <= 0 ? null : round($oldPrice, 2),
        'stock'     => array_sum($sizeStock),   // the product total, kept equal to the sum of its sizes
        'size_stock' => $sizeStock,
        'badge'     => $badge === '' ? null : $badge,
        'gender'    => post_str('gender', 10),
        'keywords'  => post_str('keywords', 255),
        'desc'      => post_str('desc', 3000),
        'details'   => post_str('details', 1000),
        'sizes'     => $sizes,
        'colors'    => $colors,
        'allow_custom' => empty($_POST['allow_custom']) ? 0 : 1,
        'custom_colours' => StoreListsController::readProductColours($_POST),
    ];
}
