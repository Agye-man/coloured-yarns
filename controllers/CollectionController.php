<?php
require_once __DIR__ . '/../classes/CollectionClass.php';
require_once __DIR__ . '/ProductController.php';

/**
 * Controller: collections, shown on views/collections.php and views/collection.php, managed in
 * Admin > Products > Collections. A collection's cover photo lives in images/collections/; without one,
 * the shop shows photos of its first pieces instead.
 */
class CollectionController
{
    public const NAME_MAX = 80;
    public const TAGLINE_MAX = 160;
    public const STORY_MAX = 1500;
    public const NOTE_MAX = 1500;

    private CollectionClass $model;

    public function __construct()
    {
        $this->model = new CollectionClass();
    }

    /** Collections for the admin list (hidden ones too). */
    public function getAll(): array
    {
        return $this->model->getAll(false);
    }

    public function getById(int $id): ?array
    {
        return $this->model->getById($id);
    }

    /**
     * Visible collections that have at least one piece, each with 'products' (full product rows for the
     * product card, in collection order).
     */
    public function forShop(): array
    {
        $collections = array_values(array_filter($this->model->getAll(true), fn ($c) => $c['product_count'] > 0));
        return $this->attachProducts($collections);
    }

    /** One visible collection by its slug, with 'products', or null. */
    public function getForShop(string $slug): ?array
    {
        $c = $this->model->getBySlug($slug, true);
        return $c ? $this->attachProducts([$c])[0] : null;
    }

    /** Visible collections a product belongs to: [['name', 'slug'], ...]. */
    public function forProduct(int $productId): array
    {
        return $this->model->getForProduct($productId);
    }

    /** Names and links for the Shop menu (visible collections with pieces). Worked out once per page. */
    public static function menu(): array
    {
        static $menu = null;
        if ($menu === null) {
            $menu = [];
            foreach ((new CollectionClass())->getAll(true) as $c) {
                if ($c['product_count'] > 0) {
                    $menu[] = ['name' => $c['name'], 'slug' => $c['slug']];
                }
            }
        }
        return $menu;
    }

    public static function url(string $slug): string
    {
        return url('views/collection.php?c=' . rawurlencode($slug));
    }

    /** Cover photo URL, or '' when the collection has no cover of its own. */
    public static function coverUrl(array $c): string
    {
        return !empty($c['cover_image']) ? asset('images/collections/' . $c['cover_image']) : '';
    }

    /** All products (with sizes and colours) loaded once, then handed out to each collection in its order. */
    private function attachProducts(array $collections): array
    {
        static $byId = null;
        if ($byId === null) {
            $byId = [];
            foreach ((new ProductController())->getProducts() as $p) {
                $byId[(int) $p['product_id']] = $p;
            }
        }
        foreach ($collections as &$c) {
            $c['products'] = [];
            foreach ($c['product_ids'] as $pid) {
                if (isset($byId[$pid])) {
                    $c['products'][] = $byId[$pid];
                }
            }
        }
        unset($c);
        return $collections;
    }

    // ---------------- Admin ----------------

    /**
     * Clean the collection form.
     * @return array{data: array, error: ?string}
     */
    public function readForm(array $post, int $collectionId): array
    {
        $clean = fn (string $key, int $max) => mb_substr(trim(strip_tags((string) ($post[$key] ?? ''))), 0, $max);
        $validIds = array_map('intval', array_column((new ProductController())->getProducts(), 'product_id'));
        $productIds = array_values(array_unique(array_intersect(array_map('intval', (array) ($post['product_ids'] ?? [])), $validIds)));
        $data = [
            'name'       => $clean('name', self::NAME_MAX),
            'tagline'    => $clean('tagline', self::TAGLINE_MAX),
            'story'      => $clean('story', self::STORY_MAX),
            'cloth_note' => $clean('cloth_note', self::NOTE_MAX),
            'sort_order' => max(0, min(999, (int) ($post['sort_order'] ?? 0))),
            'visible'    => empty($post['is_visible']) ? 0 : 1,
            'product_ids' => $productIds,
        ];
        $data['tagline'] = $data['tagline'] !== '' ? $data['tagline'] : null;
        $data['cloth_note'] = $data['cloth_note'] !== '' ? $data['cloth_note'] : null;
        $data['slug'] = $this->uniqueSlug($data['name'], $collectionId);

        $error = null;
        if (mb_strlen($data['name']) < 2) {
            $error = 'Please give the collection a name.';
        } elseif (mb_strlen($data['story']) < 20) {
            $error = 'Please write a few lines about the collection (at least 20 characters).';
        } elseif ($data['visible'] && !$productIds) {
            $error = 'Choose at least one piece for the collection, or untick "Show in the shop".';
        }
        return ['data' => $data, 'error' => $error];
    }

    public function add(array $d): int
    {
        if (!$d['sort_order']) {
            $d['sort_order'] = $this->model->nextSortOrder();
        }
        $id = $this->model->add($d);
        $this->model->replaceProducts($id, $d['product_ids']);
        return $id;
    }

    public function update(int $id, array $d): void
    {
        $this->model->update($id, $d);
        $this->model->replaceProducts($id, $d['product_ids']);
    }

    public function delete(int $id): bool
    {
        return $this->model->delete($id);
    }

    /** "Tie & Dye" -> "tie-and-dye"; adds -2, -3... when another collection already uses it. */
    private function uniqueSlug(string $name, int $exceptId): string
    {
        $base = strtolower(str_replace('&', ' and ', $name));
        $base = trim(preg_replace('/[^a-z0-9]+/', '-', $base), '-');
        $base = substr($base !== '' ? $base : 'collection', 0, 70);
        $slug = $base;
        for ($n = 2; $this->model->slugTaken($slug, $exceptId); $n++) {
            $slug = $base . '-' . $n;
        }
        return $slug;
    }
}
