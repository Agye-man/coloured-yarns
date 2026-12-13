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
        return $this->fetchAll('SELECT * FROM cy_categories ORDER BY cat_name ASC');
    }

    public function getCategoryById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM cy_categories WHERE cat_id = ?', 'i', [$id]);
    }

    /**
     * The picture in the Shop menu: the newest clothing piece with the "New" badge (clothes fill the
     * frame better than bags), then any "New" piece, then simply the newest product.
     */
    public function getMenuFeature(int $accessoriesCatId): ?array
    {
        return $this->fetchOne(
            "SELECT product_id, product_title, product_image, product_cat FROM cy_products
             ORDER BY (product_badge = 'New') DESC, (product_cat <> ?) DESC, product_id DESC LIMIT 1",
            'i', [$accessoriesCatId]
        );
    }

    /** Every category with how many products use it (admin list). */
    public function getCategoriesWithCounts(): array
    {
        return $this->fetchAll(
            'SELECT c.cat_id, c.cat_name, COUNT(p.product_id) AS product_count
             FROM cy_categories c LEFT JOIN cy_products p ON p.product_cat = c.cat_id
             GROUP BY c.cat_id, c.cat_name
             ORDER BY c.cat_name ASC'
        );
    }

    /** True when another category already has this name (case-insensitive). */
    public function categoryNameTaken(string $name, int $exceptId = 0): bool
    {
        return $this->fetchOne(
            'SELECT cat_id FROM cy_categories WHERE LOWER(cat_name) = LOWER(?) AND cat_id <> ?',
            'si', [$name, $exceptId]
        ) !== null;
    }

    public function countProductsInCategory(int $id): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS n FROM cy_products WHERE product_cat = ?', 'i', [$id]);
        return (int) ($row['n'] ?? 0);
    }

    public function addCategory(string $name): int
    {
        $this->execute('INSERT INTO cy_categories (cat_name) VALUES (?)', 's', [$name]);
        return $this->lastId();
    }

    public function updateCategory(int $id, string $name): void
    {
        $this->execute('UPDATE cy_categories SET cat_name = ? WHERE cat_id = ?', 'si', [$name, $id]);
    }

    public function deleteCategory(int $id): bool
    {
        return $this->execute('DELETE FROM cy_categories WHERE cat_id = ?', 'i', [$id]) > 0;
    }

    // ---------------- Product lists ----------------
    /**
     * Products for the shop page and admin list.
     * $f keys (all optional): section ('women'|'men'|'accessories'), cat_ids (int[]),
     * min_price, max_price, in_stock_only (bool), search (string), sort.
     */
    public function getProducts(array $f = []): array
    {
        $sql = 'SELECT p.*, c.cat_name FROM cy_products p JOIN cy_categories c ON c.cat_id = p.product_cat WHERE 1 = 1';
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
        if (!empty($f['new_only'])) {
            $sql .= " AND p.product_badge = 'New'";   // "New In": the pieces the shop has marked New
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
            'SELECT p.*, c.cat_name FROM cy_products p JOIN cy_categories c ON c.cat_id = p.product_cat WHERE p.product_id = ?',
            'i', [$id]
        );
    }

    /**
     * "You may also like": in-stock pieces first, then the same category, then pieces that share a collection.
     * $exclude: ids already shown elsewhere on the page.
     */
    public function getRelatedProducts(int $productId, int $catId, int $limit = 5, array $exclude = []): array
    {
        $exclude = array_values(array_unique(array_map('intval', array_merge([$productId], $exclude))));
        $marks = implode(',', array_fill(0, count($exclude), '?'));
        return $this->fetchAll(
            "SELECT p.*, c.cat_name FROM cy_products p JOIN cy_categories c ON c.cat_id = p.product_cat
              WHERE p.product_id NOT IN ($marks)
              ORDER BY (p.product_stock > 0) DESC,
                       (p.product_cat = ?) DESC,
                       EXISTS (SELECT 1 FROM cy_collection_products a JOIN cy_collection_products b ON b.collection_id = a.collection_id
                                WHERE a.product_id = ? AND b.product_id = p.product_id) DESC,
                       p.product_id DESC
              LIMIT ?",
            str_repeat('i', count($exclude)) . 'iii', array_merge($exclude, [$catId, $productId, $limit])
        );
    }

    /**
     * "Customers also bought": other pieces that were in the same orders as this one (cancelled orders left out),
     * most often first. Only pieces still in stock.
     */
    public function getBoughtTogether(int $productId, int $limit = 5): array
    {
        return $this->fetchAll(
            "SELECT p.*, c.cat_name, COUNT(DISTINCT mine.order_id) AS times
               FROM cy_orderdetails mine
               JOIN cy_orders o ON o.order_id = mine.order_id AND o.order_status <> 'cancelled'
               JOIN cy_orderdetails other ON other.order_id = mine.order_id AND other.product_id <> mine.product_id
               JOIN cy_products p ON p.product_id = other.product_id
               JOIN cy_categories c ON c.cat_id = p.product_cat
              WHERE mine.product_id = ? AND p.product_stock > 0
              GROUP BY p.product_id
              ORDER BY times DESC, p.product_id DESC
              LIMIT ?",
            'ii', [$productId, $limit]
        );
    }

    /** Products by id, kept in the order of $ids (missing ones skipped). */
    public function getProductsByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $rows = $this->fetchAll(
            "SELECT p.*, c.cat_name FROM cy_products p JOIN cy_categories c ON c.cat_id = p.product_cat WHERE p.product_id IN ($marks)",
            str_repeat('i', count($ids)), $ids
        );
        $byId = array_column($rows, null, 'product_id');
        return array_values(array_filter(array_map(fn ($id) => $byId[$id] ?? null, $ids)));
    }

    public function getHighestPrice(): float
    {
        $row = $this->fetchOne('SELECT MAX(product_price) AS top FROM cy_products');
        return (float) ($row['top'] ?? 0);
    }

    /** Sizes running low: one row per product size with fewer than $limit left (size_label, size_stock). */
    public function getLowStockProducts(int $limit): array
    {
        return $this->fetchAll(
            'SELECT p.*, c.cat_name, s.size_label, s.stock AS size_stock
               FROM cy_product_sizes s
               JOIN cy_products p ON p.product_id = s.product_id
               JOIN cy_categories c ON c.cat_id = p.product_cat
              WHERE s.stock < ?
              ORDER BY s.stock ASC, p.product_title ASC, s.sort_order ASC',
            'i', [$limit]
        );
    }

    // ---------------- Sizes and colours ----------------
    /** Sizes for many products at once: [product_id => ['S', 'M', ...]]. */
    public function getSizesFor(array $productIds): array
    {
        $map = [];
        foreach ($this->fetchForIds('SELECT product_id, size_label FROM cy_product_sizes WHERE product_id IN (%s) ORDER BY sort_order, size_id', $productIds) as $row) {
            $map[(int) $row['product_id']][] = $row['size_label'];
        }
        return $map;
    }

    /** Stock of each size for many products at once: [product_id => ['S' => 2, 'M' => 0, ...]]. */
    public function getSizeStockFor(array $productIds): array
    {
        $map = [];
        foreach ($this->fetchForIds('SELECT product_id, size_label, stock FROM cy_product_sizes WHERE product_id IN (%s) ORDER BY sort_order, size_id', $productIds) as $row) {
            $map[(int) $row['product_id']][$row['size_label']] = max(0, (int) $row['stock']);
        }
        return $map;
    }

    /** Stock of one size (0 when the product does not come in that size). */
    public function getSizeStock(int $productId, string $size): int
    {
        $row = $this->fetchOne('SELECT stock FROM cy_product_sizes WHERE product_id = ? AND size_label = ?', 'is', [$productId, $size]);
        return max(0, (int) ($row['stock'] ?? 0));
    }

    /** Set one size's stock, then the product total. */
    public function setSizeStock(int $productId, string $size, int $stock): void
    {
        $this->execute('UPDATE cy_product_sizes SET stock = ? WHERE product_id = ? AND size_label = ?', 'iis', [max(0, $stock), $productId, $size]);
        $this->syncStock($productId);
    }

    /** Stock sheet: every product with its category, by category name then product name. */
    public function getStockSheetProducts(): array
    {
        return $this->fetchAll(
            'SELECT p.product_id, p.product_title, p.product_image, p.product_stock, c.cat_id, c.cat_name
               FROM cy_products p JOIN cy_categories c ON c.cat_id = p.product_cat
              ORDER BY c.cat_name ASC, p.product_title ASC'
        );
    }

    /**
     * Stock sheet save for one product: [size => new count]. Only sizes the product is sold in are touched.
     * Then the product's total is worked out again. Returns how many sizes changed.
     */
    public function setSizeStockMany(int $productId, array $counts): int
    {
        $changed = 0;
        $this->conn->begin_transaction();
        try {
            foreach ($counts as $size => $stock) {
                $changed += $this->execute(
                    'UPDATE cy_product_sizes SET stock = ? WHERE product_id = ? AND size_label = ?',
                    'iis', [max(0, (int) $stock), $productId, (string) $size]
                );
            }
            $this->syncStock($productId);
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
        return $changed;
    }

    /** The product's stock is the sum of its sizes. */
    public function syncStock(int $productId): void
    {
        $this->execute(
            'UPDATE cy_products SET product_stock = (SELECT COALESCE(SUM(stock), 0) FROM cy_product_sizes WHERE product_id = ?) WHERE product_id = ?',
            'ii', [$productId, $productId]
        );
    }

    /** Colours for many products at once: [product_id => [row, row]]. */
    public function getColorsFor(array $productIds): array
    {
        $map = [];
        foreach ($this->fetchForIds('SELECT * FROM cy_product_colors WHERE product_id IN (%s) ORDER BY sort_order, color_id', $productIds) as $row) {
            $map[(int) $row['product_id']][] = $row;
        }
        return $map;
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
            'INSERT INTO cy_products (product_cat, product_title, product_price, product_old_price, product_desc, product_details,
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
            'UPDATE cy_products SET product_cat = ?, product_title = ?, product_price = ?, product_old_price = ?, product_desc = ?,
                    product_details = ?, product_image = ?, product_hover_image = ?, product_keywords = ?, product_badge = ?,
                    product_stock = ?, product_gender = ?, allow_custom = ?
             WHERE product_id = ?',
            'isddssssssisii',
            [$d['cat'], $d['title'], $d['price'], $d['old_price'], $d['desc'], $d['details'],
             $d['image'], $d['hover_image'], $d['keywords'], $d['badge'], $d['stock'], $d['gender'], $d['allow_custom'], $id]
        );
        return true;
    }

    // ---------- More photos (cy_product_images) ----------
    /** Extra photos for a product in display order: [['image_id' => .., 'image_file' => ..], ...]. */
    public function getGalleryImages(int $productId): array
    {
        return $this->fetchAll(
            'SELECT image_id, image_file FROM cy_product_images WHERE product_id = ? ORDER BY sort_order, image_id',
            'i', [$productId]
        );
    }

    /** Add photos after the existing ones. */
    public function addGalleryImages(int $productId, array $files): void
    {
        $row = $this->fetchOne('SELECT COALESCE(MAX(sort_order), -1) AS top FROM cy_product_images WHERE product_id = ?', 'i', [$productId]);
        $order = (int) ($row['top'] ?? -1);
        foreach ($files as $file) {
            $this->execute(
                'INSERT INTO cy_product_images (product_id, image_file, sort_order) VALUES (?, ?, ?)',
                'isi', [$productId, $file, ++$order]
            );
        }
    }

    /** Remove the given photos of this product. Returns the file names that were removed. */
    public function removeGalleryImages(int $productId, array $imageIds): array
    {
        $removed = [];
        foreach ($this->getGalleryImages($productId) as $img) {
            if (in_array((int) $img['image_id'], $imageIds, true)) {
                $this->execute('DELETE FROM cy_product_images WHERE image_id = ? AND product_id = ?', 'ii', [(int) $img['image_id'], $productId]);
                $removed[] = $img['image_file'];
            }
        }
        return $removed;
    }

    public function deleteProduct(int $id): bool
    {
        return $this->execute('DELETE FROM cy_products WHERE product_id = ?', 'i', [$id]) > 0;
    }

    /** The quick edit on Admin > Categories: category, price and "was" price (stock is set per size). */
    public function quickUpdate(int $id, int $catId, float $price, ?float $oldPrice): void
    {
        $this->execute(
            'UPDATE cy_products SET product_cat = ?, product_price = ?, product_old_price = ? WHERE product_id = ?',
            'iddi',
            [$catId, $price, $oldPrice, $id]
        );
    }

    /** Replace a product's sizes with the given list, in order, each with its stock ($stock: [size => count]). */
    public function replaceSizes(int $productId, array $sizes, array $stock = []): void
    {
        $this->execute('DELETE FROM cy_product_sizes WHERE product_id = ?', 'i', [$productId]);
        foreach (array_values($sizes) as $i => $size) {
            $this->execute(
                'INSERT INTO cy_product_sizes (product_id, size_label, stock, sort_order) VALUES (?, ?, ?, ?)',
                'isii', [$productId, $size, max(0, (int) ($stock[$size] ?? 0)), $i + 1]
            );
        }
        $this->syncStock($productId);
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
            if ($colorId > 0 && $this->fetchOne('SELECT color_id FROM cy_product_colors WHERE color_id = ? AND product_id = ?', 'ii', [$colorId, $productId])) {
                $this->execute(
                    'UPDATE cy_product_colors SET color_name = ?, color_hex = ?, sort_order = ? WHERE color_id = ?',
                    'ssii', [$c['name'], $c['hex'], $i + 1, $colorId]
                );
            } else {
                $this->execute(
                    'INSERT INTO cy_product_colors (product_id, color_name, color_hex, sort_order) VALUES (?, ?, ?, ?)',
                    'issi', [$productId, $c['name'], $c['hex'], $i + 1]
                );
                $colorId = $this->lastId();
            }
            $keepIds[] = $colorId;
        }

        if ($keepIds) {
            $marks = implode(',', array_fill(0, count($keepIds), '?'));
            $this->execute(
                "DELETE FROM cy_product_colors WHERE product_id = ? AND color_id NOT IN ($marks)",
                'i' . str_repeat('i', count($keepIds)), array_merge([$productId], $keepIds)
            );
        }
    }
}
