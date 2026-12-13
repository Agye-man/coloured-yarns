<?php
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/StoreListsController.php';

/**
 * Controller: products and categories. Views call these methods; they never call the Model directly.
 */
class ProductController
{
    private ProductClass $model;

    public function __construct()
    {
        $this->model = new ProductClass();
    }

    public function getAllCategories(): array
    {
        return $this->model->getAllCategories();
    }

    /** Products for a list page, each with 'sizes' and 'colors' attached. */
    public function getProducts(array $filters = []): array
    {
        return $this->attachOptions($this->model->getProducts($filters));
    }

    public function searchProducts(string $query): array
    {
        return $this->getProducts(['search' => $query]);
    }

    /** How many extra photos (beyond the main and hover images) a product can have. */
    public const MAX_EXTRA_IMAGES = 6;

    /** One product with sizes, colours and 'gallery' (its extra photos), or null. */
    public function getProductById(int $id): ?array
    {
        $product = $this->model->getProductById($id);
        if ($product === null) {
            return null;
        }
        $product = $this->attachOptions([$product])[0];
        $product['gallery'] = $this->model->getGalleryImages($id);
        return $product;
    }

    /** Every photo of a product in display order: main, hover, then the extra photos. File names only. */
    public static function allImages(array $product): array
    {
        $files = [$product['product_image'] ?? null, $product['product_hover_image'] ?? null];
        foreach ($product['gallery'] ?? [] as $img) {
            $files[] = $img['image_file'];
        }
        return array_values(array_unique(array_filter($files)));
    }

    public function addGalleryImages(int $productId, array $files): void
    {
        if ($files) {
            $this->model->addGalleryImages($productId, $files);
        }
    }

    /** Remove extra photos by id. Returns the removed file names so the caller can delete the files. */
    public function removeGalleryImages(int $productId, array $imageIds): array
    {
        return $imageIds ? $this->model->removeGalleryImages($productId, $imageIds) : [];
    }

    public function getRelatedProducts(array $product, int $limit = 5, array $exclude = []): array
    {
        return $this->attachOptions($this->model->getRelatedProducts((int) $product['product_id'], (int) $product['product_cat'], $limit, $exclude));
    }

    // ---- Stock sheet (Admin > Products > Stock) -----------------------------------------

    public const STOCK_SHEET_MAX = 99999;   // most of one size the sheet accepts

    /**
     * Every product's stock per size, grouped by category, with totals.
     * @return array{sizes: list<string>, categories: list<array>, by_size: array<string,int>, total: int, products: int}
     */
    public function getStockSheet(): array
    {
        $rows = $this->model->getStockSheetProducts();
        $stock = $this->model->getSizeStockFor(array_column($rows, 'product_id'));

        // Columns: the standard sizes in their usual order, only the ones some product is sold in.
        $used = [];
        foreach ($stock as $sizes) {
            $used += array_fill_keys(array_keys($sizes), true);
        }
        $columns = array_values(array_filter(ALL_SIZES, fn ($s) => isset($used[$s])));
        foreach (array_keys($used) as $s) {
            if (!in_array($s, $columns, true)) {
                $columns[] = $s;   // a size outside the standard list still gets a column
            }
        }

        $empty = array_fill_keys($columns, 0);
        $categories = [];
        $grand = $empty;
        foreach ($rows as $p) {
            $cid = (int) $p['cat_id'];
            $categories[$cid] ??= ['cat_id' => $cid, 'cat_name' => $p['cat_name'], 'products' => [], 'by_size' => $empty, 'total' => 0];
            $sizes = $stock[(int) $p['product_id']] ?? [];
            $p['sizes'] = $sizes;
            $p['total'] = array_sum($sizes);
            $categories[$cid]['products'][] = $p;
            foreach ($sizes as $s => $n) {
                $categories[$cid]['by_size'][$s] += $n;
                $grand[$s] += $n;
            }
            $categories[$cid]['total'] += $p['total'];
        }
        return [
            'sizes'      => $columns,
            'categories' => array_values($categories),
            'by_size'    => $grand,
            'total'      => array_sum($grand),
            'products'   => count($rows),
        ];
    }

    /**
     * Save the stock sheet. $new and $was are [product_id => [size => value]] from the form; a cell is saved only
     * when it differs from what the page showed ($was), so a sale made while the sheet was open isn't overwritten
     * unless that same cell was changed.
     * @return array{error: ?string, cells: int, products: int, restocked: list<int>}
     */
    public function saveStockSheet(array $new, array $was): array
    {
        $current = $this->model->getSizeStockFor(array_map('intval', array_keys($new)));
        $plan = [];
        foreach ($new as $pid => $sizes) {
            $pid = (int) $pid;
            if (!is_array($sizes) || !isset($current[$pid])) {
                continue;
            }
            foreach ($sizes as $size => $raw) {
                $size = (string) $size;
                if (!array_key_exists($size, $current[$pid])) {
                    continue;   // not a size this piece is sold in
                }
                $raw = trim((string) $raw);
                $before = trim((string) ($was[$pid][$size] ?? ''));
                if ($raw === $before) {
                    continue;
                }
                if (!preg_match('/^\d{1,5}$/', $raw) || (int) $raw > self::STOCK_SHEET_MAX) {
                    $title = $this->model->getProductById($pid)['product_title'] ?? 'a product';
                    return ['error' => 'Stock must be a whole number from 0 to ' . self::STOCK_SHEET_MAX . ' (' . $title . ', size ' . $size . ').',
                            'cells' => 0, 'products' => 0, 'restocked' => []];
                }
                $plan[$pid][$size] = (int) $raw;
            }
        }

        $cells = 0;
        $restocked = [];
        foreach ($plan as $pid => $counts) {
            $wasEmpty = array_sum($current[$pid]) === 0;
            $cells += $this->model->setSizeStockMany($pid, $counts);
            if ($wasEmpty && array_sum(array_replace($current[$pid], $counts)) > 0) {
                $restocked[] = $pid;
            }
        }
        return ['error' => null, 'cells' => $cells, 'products' => count($plan), 'restocked' => $restocked];
    }

    /** The sheet as CSV rows: one row per product, a total row per category, and a grand total. */
    public function stockSheetCsv(): array
    {
        $sheet = $this->getStockSheet();
        $header = array_merge(['Category', 'Product'], $sheet['sizes'], ['Total']);
        $rows = [];
        foreach ($sheet['categories'] as $cat) {
            foreach ($cat['products'] as $p) {
                $cells = array_map(fn ($s) => array_key_exists($s, $p['sizes']) ? (int) $p['sizes'][$s] : '', $sheet['sizes']);
                $rows[] = array_merge([$cat['cat_name'], $p['product_title']], $cells, [(int) $p['total']]);
            }
            $rows[] = array_merge([$cat['cat_name'] . ' total', ''], array_map(fn ($s) => (int) $cat['by_size'][$s], $sheet['sizes']), [(int) $cat['total']]);
            $rows[] = [];
        }
        $rows[] = array_merge(['All products', $sheet['products'] . ' products'], array_map(fn ($s) => (int) $sheet['by_size'][$s], $sheet['sizes']), [(int) $sheet['total']]);
        return ['stock-' . date('Y-m-d') . '.csv', $header, $rows];
    }

    /** "Customers also bought". Shown only when there are at least $min, so one stray order doesn't make a lonely row. */
    public function getBoughtTogether(int $productId, int $limit = 5, int $min = 2): array
    {
        $rows = $this->model->getBoughtTogether($productId, $limit);
        return count($rows) >= $min ? $this->attachOptions($rows) : [];
    }

    // ---- Recently viewed (kept in a cookie on this device) ----------------------------

    public const RECENT_COOKIE = 'cy_recent';
    public const RECENT_KEEP = 12;

    /** Ids this device looked at, newest first. */
    public static function recentIds(): array
    {
        $raw = (string) ($_COOKIE[self::RECENT_COOKIE] ?? '');
        if (!preg_match('/^\d+(\.\d+)*$/', $raw)) {
            return [];
        }
        return array_slice(array_values(array_unique(array_map('intval', explode('.', $raw)))), 0, self::RECENT_KEEP);
    }

    /** Put this product at the front of the list. Call before any output. */
    public static function rememberViewed(int $productId): void
    {
        $ids = array_slice(array_values(array_unique(array_merge([$productId], self::recentIds()))), 0, self::RECENT_KEEP);
        $value = implode('.', $ids);
        $_COOKIE[self::RECENT_COOKIE] = $value;
        if (!headers_sent()) {
            setcookie(self::RECENT_COOKIE, $value, [
                'expires'  => time() + 60 * 60 * 24 * 60,
                'path'     => BASE_URL,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /** Recently viewed products, newest first, without $skipId (the page being shown). */
    public function getRecentlyViewed(int $skipId = 0, int $limit = 5): array
    {
        $ids = array_values(array_filter(self::recentIds(), fn ($id) => $id !== $skipId));
        return $this->attachOptions(array_slice($this->model->getProductsByIds($ids), 0, $limit));
    }

    /** Price-slider ceiling for the shop filters: the dearest product, rounded up to the next 50. */
    public function getPriceCeiling(): int
    {
        return max(50, (int) (ceil($this->model->getHighestPrice() / 50) * 50));
    }

    public function getLowStockProducts(): array
    {
        return $this->model->getLowStockProducts(LOW_STOCK_LIMIT);
    }

    private function attachOptions(array $products): array
    {
        $ids = array_column($products, 'product_id');
        $sizes = $this->model->getSizesFor($ids);
        $sizeStock = $this->model->getSizeStockFor($ids);
        $colors = $this->model->getColorsFor($ids);
        foreach ($products as &$p) {
            $p['sizes'] = $sizes[(int) $p['product_id']] ?? [];
            $p['size_stock'] = $sizeStock[(int) $p['product_id']] ?? [];   // ['S' => 2, 'M' => 0, ...]
            $p['colors'] = $colors[(int) $p['product_id']] ?? [];
        }
        return $products;
    }

    // ---------------- Admin ----------------
    /**
     * Check product form data. Returns the problem and the form field it belongs to, or null when valid.
     * $d keys: cat, title, price, old_price, stock, badge, desc, details, keywords, gender, sizes (string[]), colors (list)
     * @return array{field:string, error:string}|null
     */
    public function validateProduct(array $d): ?array
    {
        $problem = fn (string $field, string $error) => ['field' => $field, 'error' => $error];
        if ($d['title'] === '' || mb_strlen($d['title']) > 200) {
            return $problem('formProductName', 'Please enter a product name (up to 200 characters).');
        }
        if ($this->model->getCategoryById($d['cat']) === null) {
            return $problem('formProductCategory', 'Please choose a category.');
        }
        if ($d['price'] === null || $d['price'] <= 0) {
            return $problem('formProductPrice', 'Please enter a price above zero.');
        }
        if ($d['old_price'] !== null && $d['old_price'] <= $d['price']) {
            return $problem('formProductOriginalPrice', 'The original price must be higher than the selling price (or left empty).');
        }
        if (!in_array($d['gender'], ['women', 'men', 'unisex'], true)) {
            return $problem('formProductGender', 'Please choose who the product is for.');
        }
        if (!$d['sizes']) {
            return $problem('sizes', 'Please select at least one size.');
        }
        foreach ($d['sizes'] as $size) {
            if (!isset($d['size_stock'][$size])) {
                return $problem('sizes', 'Please enter the stock for size ' . $size . ' as a whole number (0 or more).');
            }
        }
        if (!$d['colors']) {
            return $problem('colors', 'Please add at least one colour.');
        }
        if ($d['desc'] === '') {
            return $problem('formProductDesc', 'Please fill in the description.');
        }
        if ($d['details'] === '') {
            return $problem('formProductDetails', 'Please fill in the product details.');
        }
        return null;
    }

    public function addProduct(array $d): int
    {
        $id = $this->model->addProduct($d);
        $this->model->replaceSizes($id, $d['sizes'], $d['size_stock']);
        $this->model->saveColors($id, $d['colors']);
        StoreListsController::saveProductColours($id, $d['custom_colours'] ?? []);
        return $id;
    }

    public function updateProduct(int $id, array $d): void
    {
        $this->model->updateProduct($id, $d);
        $this->model->replaceSizes($id, $d['sizes'], $d['size_stock']);
        $this->model->saveColors($id, $d['colors']);
        StoreListsController::saveProductColours($id, $d['custom_colours'] ?? []);
    }

    public function deleteProduct(int $id): bool
    {
        return $this->model->deleteProduct($id);
    }

    /**
     * Quick edit from Admin > Categories. $d keys: cat (int), price (?float), old_price (?float), stock (?int).
     * Same rules as the full product form. Returns an error message, or null once saved.
     */
    public function quickUpdate(int $id, array $d): ?string
    {
        if ($this->model->getCategoryById($d['cat']) === null) {
            return 'Please choose a category.';
        }
        if ($d['price'] === null || $d['price'] <= 0) {
            return 'Please enter a price above zero.';
        }
        if ($d['old_price'] !== null && $d['old_price'] <= $d['price']) {
            return 'The "was" price must be higher than the price (or left empty).';
        }
        // Stock can be changed here only for one-size pieces; pieces with several sizes are set per size in the full edit.
        if ($d['stock'] !== false && ($d['stock'] === null || $d['stock'] < 0)) {
            return 'Please enter the stock as a whole number (0 or more).';
        }
        $this->model->quickUpdate($id, $d['cat'], $d['price'], $d['old_price']);
        $sizes = $this->model->getSizesFor([$id])[$id] ?? [];
        if ($d['stock'] !== false && count($sizes) === 1) {
            $this->model->setSizeStock($id, $sizes[0], (int) $d['stock']);
        }
        return null;
    }

    // ---------------- Admin: categories ----------------
    /**
     * What the Shop menu and the shop page's category chips show: categories that have products
     * (clothing apart from accessories), how many accessories there are, and a product to picture.
     * Worked out once per page.
     */
    public function shopMenu(): array
    {
        static $menu = null;
        if ($menu === null) {
            $clothing = [];
            $accessories = 0;
            foreach ($this->model->getCategoriesWithCounts() as $c) {
                if ((int) $c['product_count'] === 0) {
                    continue;
                }
                if ((int) $c['cat_id'] === ACCESSORIES_CAT_ID) {
                    $accessories = (int) $c['product_count'];
                } else {
                    $clothing[] = ['id' => (int) $c['cat_id'], 'name' => $c['cat_name'], 'count' => (int) $c['product_count']];
                }
            }
            $menu = ['clothing' => $clothing, 'accessories' => $accessories, 'feature' => $this->model->getMenuFeature(ACCESSORIES_CAT_ID)];
        }
        return $menu;
    }

    public function getCategoriesWithCounts(): array
    {
        return $this->model->getCategoriesWithCounts();
    }

    public function getCategoryById(int $id): ?array
    {
        return $this->model->getCategoryById($id);
    }

    /** Trim and squeeze inner spaces: "  Head   Wraps " -> "Head Wraps". */
    public function cleanCategoryName(string $name): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $name));
    }

    /** Returns an error message, or null when the name can be saved. */
    public function validateCategory(string $name, int $exceptId = 0): ?string
    {
        $length = mb_strlen($name);
        if ($length < 2 || $length > 100) {
            return 'Please enter a category name of 2 to 100 characters.';
        }
        if (!preg_match('/^[\p{L}\p{N} &\'\-\/,.]+$/u', $name)) {
            return 'Category names can use letters, numbers, spaces and & \' - / , . only.';
        }
        if ($this->model->categoryNameTaken($name, $exceptId)) {
            return 'There is already a category called "' . $name . '".';
        }
        return null;
    }

    public function addCategory(string $name): int
    {
        return $this->model->addCategory($name);
    }

    public function updateCategory(int $id, string $name): void
    {
        $this->model->updateCategory($id, $name);
    }

    /** Returns an error message when the category can't be deleted, or null once it is gone. */
    public function deleteCategory(int $id): ?string
    {
        if ($id === ACCESSORIES_CAT_ID) {
            return 'This category powers the shop\'s Accessories tab, so it can be renamed but not deleted.';
        }
        $count = $this->model->countProductsInCategory($id);
        if ($count > 0) {
            return 'This category still has ' . $count . ' product' . ($count === 1 ? '' : 's') . '. Move them to another category first.';
        }
        $this->model->deleteCategory($id);
        return null;
    }
}
