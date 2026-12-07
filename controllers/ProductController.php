<?php
require_once __DIR__ . '/../classes/ProductClass.php';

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

    /** One product with sizes and colours, or null. */
    public function getProductById(int $id): ?array
    {
        $product = $this->model->getProductById($id);
        if ($product === null) {
            return null;
        }
        return $this->attachOptions([$product])[0];
    }

    public function getRelatedProducts(array $product, int $limit = 5): array
    {
        return $this->attachOptions($this->model->getRelatedProducts((int) $product['product_id'], (int) $product['product_cat'], $limit));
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

    public function getColorById(int $colorId): ?array
    {
        return $this->model->getColorById($colorId);
    }

    private function attachOptions(array $products): array
    {
        $ids = array_column($products, 'product_id');
        $sizes = $this->model->getSizesFor($ids);
        $colors = $this->model->getColorsFor($ids);
        foreach ($products as &$p) {
            $p['sizes'] = $sizes[(int) $p['product_id']] ?? [];
            $p['colors'] = $colors[(int) $p['product_id']] ?? [];
        }
        return $products;
    }

    // ---------------- Admin ----------------
    /**
     * Check product form data. Returns an error message, or null when valid.
     * $d keys: cat, title, price, old_price, stock, badge, desc, details, keywords, gender, sizes (string[]), colors (list)
     */
    public function validateProduct(array $d): ?string
    {
        if ($d['title'] === '' || mb_strlen($d['title']) > 200) {
            return 'Please enter a product name (up to 200 characters).';
        }
        if ($this->model->getCategoryById($d['cat']) === null) {
            return 'Please choose a category.';
        }
        if ($d['price'] === null || $d['price'] <= 0) {
            return 'Please enter a price above zero.';
        }
        if ($d['old_price'] !== null && $d['old_price'] <= $d['price']) {
            return 'The original price must be higher than the selling price (or left empty).';
        }
        if ($d['stock'] === null || $d['stock'] < 0) {
            return 'Please enter the stock as a whole number (0 or more).';
        }
        if (!in_array($d['gender'], ['women', 'men', 'unisex'], true)) {
            return 'Please choose who the product is for.';
        }
        if (!$d['sizes']) {
            return 'Please select at least one size.';
        }
        if (!$d['colors']) {
            return 'Please add at least one colour.';
        }
        if ($d['desc'] === '' || $d['details'] === '') {
            return 'Please fill in the description and the product details.';
        }
        return null;
    }

    public function addProduct(array $d): int
    {
        $id = $this->model->addProduct($d);
        $this->model->replaceSizes($id, $d['sizes']);
        $this->model->saveColors($id, $d['colors']);
        return $id;
    }

    public function updateProduct(int $id, array $d): void
    {
        $this->model->updateProduct($id, $d);
        $this->model->replaceSizes($id, $d['sizes']);
        $this->model->saveColors($id, $d['colors']);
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
        if ($d['stock'] === null || $d['stock'] < 0) {
            return 'Please enter the stock as a whole number (0 or more).';
        }
        $this->model->quickUpdate($id, $d['cat'], $d['price'], $d['old_price'], $d['stock']);
        return null;
    }

    // ---------------- Admin: categories ----------------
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
