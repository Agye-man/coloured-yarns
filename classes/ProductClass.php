<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: products, their sizes and colours, and categories. SQL only.
 */
class ProductClass extends Database
{
    // ---------------- Categories ----------------
    public function getAllCategories(): array
    {
        return $this->fetchAll('SELECT * FROM categories ORDER BY cat_name ASC');
    }

    public function getCategoryById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM categories WHERE cat_id = ?', 'i', [$id]);
    }

    /** Every category with how many products use it (admin list). */
    public function getCategoriesWithCounts(): array
    {
        return $this->fetchAll(
            'SELECT c.cat_id, c.cat_name, COUNT(p.product_id) AS product_count
             FROM categories c LEFT JOIN products p ON p.product_cat = c.cat_id
             GROUP BY c.cat_id, c.cat_name
             ORDER BY c.cat_name ASC'
        );
    }

    /** True when another category already has this name (case-insensitive). */
    public function categoryNameTaken(string $name, int $exceptId = 0): bool
    {
        return $this->fetchOne(
            'SELECT cat_id FROM categories WHERE LOWER(cat_name) = LOWER(?) AND cat_id <> ?',
            'si', [$name, $exceptId]
        ) !== null;
    }

    public function countProductsInCategory(int $id): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS n FROM products WHERE product_cat = ?', 'i', [$id]);
        return (int) ($row['n'] ?? 0);
    }

    public function addCategory(string $name): int
    {
        $this->execute('INSERT INTO categories (cat_name) VALUES (?)', 's', [$name]);
        return $this->lastId();
    }

    public function updateCategory(int $id, string $name): void
    {
        $this->execute('UPDATE categories SET cat_name = ? WHERE cat_id = ?', 'si', [$name, $id]);
    }

    public function deleteCategory(int $id): bool
    {
        return $this->execute('DELETE FROM categories WHERE cat_id = ?', 'i', [$id]) > 0;
    }

    // ---------------- Product lists ----------------
    /**
     * Products for the shop page and admin list.
     * $f keys (all optional): section ('women'|'men'|'accessories'), cat_ids (int[]),
     * min_price, max_price, in_stock_only (bool), search (string), sort.
     */
    public function getProducts(array $f = []): array
    {
        $sql = 'SELECT p.*, c.cat_name FROM products p JOIN categories c ON c.cat_id = p.product_cat WHERE 1 = 1';
        $types = '';
        $params = [];

        $section = $f['section'] ?? '';
        if ($section === 'women') {
            $sql .= " AND p.product_gender IN ('women', 'unisex')";
        } elseif ($section === 'men') {
            $sql .= " AND p.product_gender IN ('men', 'unisex')";
        } elseif ($section === 'accessories') {
            $sql .= ' AND p.product_cat = ?';
            $types .= 'i';
            $params[] = ACCESSORIES_CAT_ID;
        }

        $catIds = array_values(array_filter(array_map('intval', $f['cat_ids'] ?? [])));
        if ($catIds) {
            $sql .= ' AND p.product_cat IN (' . implode(',', array_fill(0, count($catIds), '?')) . ')';
            $types .= str_repeat('i', count($catIds));
            array_push($params, ...$catIds);
        }

        if (isset($f['min_price'])) {
            $sql .= ' AND p.product_price >= ?';
            $types .= 'd';
            $params[] = (float) $f['min_price'];
        }
        if (isset($f['max_price'])) {
            $sql .= ' AND p.product_price <= ?';
            $types .= 'd';
            $params[] = (float) $f['max_price'];
        }
        if (!empty($f['in_stock_only'])) {
            $sql .= ' AND p.product_stock > 0';
        }

        $search = trim((string) ($f['search'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (p.product_title LIKE ? OR p.product_keywords LIKE ? OR c.cat_name LIKE ?)';
            $types .= 'sss';
            array_push($params, $like, $like, $like);
        }

        $orderBy = [
            'price-low-high' => 'p.product_price ASC',
            'price-high-low' => 'p.product_price DESC',
            'alpha-a-z'      => 'p.product_title ASC',
            'newest'         => 'p.product_id DESC',
            'oldest'         => 'p.product_id ASC',
            'category'       => 'c.cat_name ASC, p.product_title ASC',
            'stock-low'      => 'p.product_stock ASC, p.product_title ASC',
        ];
        $sql .= ' ORDER BY ' . ($orderBy[$f['sort'] ?? ''] ?? 'p.product_id ASC');

        return $this->fetchAll($sql, $types, $params);
    }

    public function getProductById(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT p.*, c.cat_name FROM products p JOIN categories c ON c.cat_id = p.product_cat WHERE p.product_id = ?',
            'i', [$id]
        );
    }

    /** "You may also like": same category first, then anything else. */
    public function getRelatedProducts(int $productId, int $catId, int $limit = 5): array
    {
        return $this->fetchAll(
            'SELECT p.*, c.cat_name FROM products p JOIN categories c ON c.cat_id = p.product_cat
             WHERE p.product_id <> ?
             ORDER BY (p.product_cat = ?) DESC, p.product_id ASC
             LIMIT ?',
            'iii', [$productId, $catId, $limit]
        );
    }

    public function getHighestPrice(): float
    {
        $row = $this->fetchOne('SELECT MAX(product_price) AS top FROM products');
        return (float) ($row['top'] ?? 0);
    }

    public function getLowStockProducts(int $limit): array
    {
        return $this->fetchAll(
            'SELECT p.*, c.cat_name FROM products p JOIN categories c ON c.cat_id = p.product_cat
             WHERE p.product_stock < ? ORDER BY p.product_stock ASC',
            'i', [$limit]
        );
    }

    // ---------------- Sizes and colours ----------------
    /** Sizes for many products at once: [product_id => ['S', 'M', ...]]. */
    public function getSizesFor(array $productIds): array
    {
        $map = [];
        foreach ($this->fetchForIds('SELECT product_id, size_label FROM product_sizes WHERE product_id IN (%s) ORDER BY sort_order, size_id', $productIds) as $row) {
            $map[(int) $row['product_id']][] = $row['size_label'];
        }
        return $map;
    }

    /** Colours for many products at once: [product_id => [row, row]]. */
    public function getColorsFor(array $productIds): array
    {
        $map = [];
        foreach ($this->fetchForIds('SELECT * FROM product_colors WHERE product_id IN (%s) ORDER BY sort_order, color_id', $productIds) as $row) {
            $map[(int) $row['product_id']][] = $row;
        }
        return $map;
    }

    public function getColorById(int $colorId): ?array
    {
        return $this->fetchOne('SELECT * FROM product_colors WHERE color_id = ?', 'i', [$colorId]);
    }

    private function fetchForIds(string $sqlPattern, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $sql = sprintf($sqlPattern, implode(',', array_fill(0, count($ids), '?')));
        return $this->fetchAll($sql, str_repeat('i', count($ids)), $ids);
    }

    // ---------------- Admin: create / update / delete ----------------
    /** $d keys: cat, title, price, old_price (float|null), desc, details, image, hover_image, keywords, badge, stock, gender */
    public function addProduct(array $d): int
    {
        $this->execute(
            'INSERT INTO products (product_cat, product_title, product_price, product_old_price, product_desc, product_details,
                                   product_image, product_hover_image, product_keywords, product_badge, product_stock, product_gender, allow_custom)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'isddssssssisi',
            [$d['cat'], $d['title'], $d['price'], $d['old_price'], $d['desc'], $d['details'],
             $d['image'], $d['hover_image'], $d['keywords'], $d['badge'], $d['stock'], $d['gender'], $d['allow_custom']]
        );
        return $this->lastId();
    }

    public function updateProduct(int $id, array $d): bool
    {
        $this->execute(
            'UPDATE products SET product_cat = ?, product_title = ?, product_price = ?, product_old_price = ?, product_desc = ?,
                    product_details = ?, product_image = ?, product_hover_image = ?, product_keywords = ?, product_badge = ?,
                    product_stock = ?, product_gender = ?, allow_custom = ?
             WHERE product_id = ?',
            'isddssssssisii',
            [$d['cat'], $d['title'], $d['price'], $d['old_price'], $d['desc'], $d['details'],
             $d['image'], $d['hover_image'], $d['keywords'], $d['badge'], $d['stock'], $d['gender'], $d['allow_custom'], $id]
        );
        return true;
    }

    public function deleteProduct(int $id): bool
    {
        return $this->execute('DELETE FROM products WHERE product_id = ?', 'i', [$id]) > 0;
    }

    /** The quick edit on Admin > Categories: category, price, "was" price and stock only. */
    public function quickUpdate(int $id, int $catId, float $price, ?float $oldPrice, int $stock): void
    {
        $this->execute(
            'UPDATE products SET product_cat = ?, product_price = ?, product_old_price = ?, product_stock = ? WHERE product_id = ?',
            'iddii',
            [$catId, $price, $oldPrice, $stock, $id]
        );
    }

    /** Replace a product's sizes with the given list, in order. */
    public function replaceSizes(int $productId, array $sizes): void
    {
        $this->execute('DELETE FROM product_sizes WHERE product_id = ?', 'i', [$productId]);
        foreach (array_values($sizes) as $i => $size) {
            $this->execute(
                'INSERT INTO product_sizes (product_id, size_label, sort_order) VALUES (?, ?, ?)',
                'isi', [$productId, $size, $i + 1]
            );
        }
    }

    /**
     * Save a product's colours. $colors is a list of ['id' => int|0, 'name' => ..., 'hex' => ...].
     * Existing colours keep their id (so carts that point at them stay valid); removed ones are deleted.
     */
    public function saveColors(int $productId, array $colors): void
    {
        $keepIds = [];
        foreach (array_values($colors) as $i => $c) {
            $colorId = (int) $c['id'];
            if ($colorId > 0 && $this->fetchOne('SELECT color_id FROM product_colors WHERE color_id = ? AND product_id = ?', 'ii', [$colorId, $productId])) {
                $this->execute(
                    'UPDATE product_colors SET color_name = ?, color_hex = ?, sort_order = ? WHERE color_id = ?',
                    'ssii', [$c['name'], $c['hex'], $i + 1, $colorId]
                );
            } else {
                $this->execute(
                    'INSERT INTO product_colors (product_id, color_name, color_hex, sort_order) VALUES (?, ?, ?, ?)',
                    'issi', [$productId, $c['name'], $c['hex'], $i + 1]
                );
                $colorId = $this->lastId();
            }
            $keepIds[] = $colorId;
        }

        if ($keepIds) {
            $marks = implode(',', array_fill(0, count($keepIds), '?'));
            $this->execute(
                "DELETE FROM product_colors WHERE product_id = ? AND color_id NOT IN ($marks)",
                'i' . str_repeat('i', count($keepIds)), array_merge([$productId], $keepIds)
            );
        }
    }
}
