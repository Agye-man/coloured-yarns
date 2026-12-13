<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: collections (a named group of products with a story) and the products in each. SQL only.
 */
class CollectionClass extends Database
{
    /**
     * Every collection in display order, with 'product_count' and 'product_ids' (int[], in collection order).
     * Shop pages count only products that still exist (the link rows are removed with the product anyway).
     */
    public function getAll(bool $visibleOnly): array
    {
        $rows = $this->fetchAll(
            'SELECT c.*,
                    (SELECT GROUP_CONCAT(cp.product_id ORDER BY cp.sort_order, cp.product_id)
                       FROM cy_collection_products cp WHERE cp.collection_id = c.collection_id) AS product_ids
               FROM cy_collections c' . ($visibleOnly ? ' WHERE c.is_visible = 1' : '') . '
              ORDER BY c.sort_order, c.name'
        );
        foreach ($rows as &$row) {
            $row['product_ids'] = $row['product_ids'] ? array_map('intval', explode(',', $row['product_ids'])) : [];
            $row['product_count'] = count($row['product_ids']);
        }
        unset($row);
        return $rows;
    }

    public function getById(int $id): ?array
    {
        foreach ($this->getAll(false) as $c) {
            if ((int) $c['collection_id'] === $id) {
                return $c;
            }
        }
        return null;
    }

    public function getBySlug(string $slug, bool $visibleOnly): ?array
    {
        foreach ($this->getAll($visibleOnly) as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return null;
    }

    /** Visible collections a product is in: [['name' => .., 'slug' => ..], ...]. */
    public function getForProduct(int $productId): array
    {
        return $this->fetchAll(
            'SELECT c.name, c.slug FROM cy_collections c
               JOIN cy_collection_products cp ON cp.collection_id = c.collection_id
              WHERE cp.product_id = ? AND c.is_visible = 1
              ORDER BY c.sort_order, c.name',
            'i', [$productId]
        );
    }

    public function slugTaken(string $slug, int $exceptId): bool
    {
        return $this->fetchOne('SELECT 1 AS x FROM cy_collections WHERE slug = ? AND collection_id <> ?', 'si', [$slug, $exceptId]) !== null;
    }

    public function add(array $d): int
    {
        $this->execute(
            'INSERT INTO cy_collections (slug, name, tagline, story, cloth_note, cover_image, sort_order, is_visible)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssssii', [$d['slug'], $d['name'], $d['tagline'], $d['story'], $d['cloth_note'], $d['cover'], $d['sort_order'], $d['visible']]
        );
        return $this->lastId();
    }

    public function update(int $id, array $d): void
    {
        $this->execute(
            'UPDATE cy_collections SET slug = ?, name = ?, tagline = ?, story = ?, cloth_note = ?, cover_image = ?, sort_order = ?, is_visible = ?
              WHERE collection_id = ?',
            'ssssssiii', [$d['slug'], $d['name'], $d['tagline'], $d['story'], $d['cloth_note'], $d['cover'], $d['sort_order'], $d['visible'], $id]
        );
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM cy_collections WHERE collection_id = ?', 'i', [$id]) > 0;
    }

    /** Replace the products of a collection; $productIds in display order. */
    public function replaceProducts(int $id, array $productIds): void
    {
        $this->conn->begin_transaction();
        try {
            $this->execute('DELETE FROM cy_collection_products WHERE collection_id = ?', 'i', [$id]);
            foreach (array_values($productIds) as $i => $pid) {
                $this->execute(
                    'INSERT INTO cy_collection_products (collection_id, product_id, sort_order) VALUES (?, ?, ?)',
                    'iii', [$id, (int) $pid, $i]
                );
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function nextSortOrder(): int
    {
        $row = $this->fetchOne('SELECT COALESCE(MAX(sort_order), 0) + 1 AS n FROM cy_collections');
        return (int) ($row['n'] ?? 1);
    }
}
