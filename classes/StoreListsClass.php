<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: custom order colours and delivery areas.
 *   cy_product_custom_colours - colours a customer can pick for a custom order, per product
 *   cy_delivery_zones  - delivery areas and their fees
 */
class StoreListsClass extends Database
{
    // ---- Custom order colours (per product) ---------------------------------

    public function getProductColours(int $productId): array
    {
        return $this->fetchAll('SELECT colour_name, colour_hex FROM cy_product_custom_colours WHERE product_id = ? ORDER BY sort_order, colour_id',
            'i', [$productId]);
    }

    /** Replace a product's custom order colours. $rows each: name, hex. */
    public function replaceProductColours(int $productId, array $rows): void
    {
        $this->conn->begin_transaction();
        try {
            $this->execute('DELETE FROM cy_product_custom_colours WHERE product_id = ?', 'i', [$productId]);
            foreach (array_values($rows) as $i => $r) {
                $this->execute('INSERT INTO cy_product_custom_colours (product_id, colour_name, colour_hex, sort_order) VALUES (?, ?, ?, ?)',
                    'issi', [$productId, $r['name'], $r['hex'], $i + 1]);
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // ---- Delivery zones ----------------------------------------------------

    public function getZones(): array
    {
        return $this->fetchAll('SELECT zone_id, zone_name, zone_areas, fee FROM cy_delivery_zones ORDER BY sort_order, zone_id');
    }

    /**
     * Save the whole list in one go.
     * @param array $rows each: id (0 = new), name, areas, fee, remove (bool)
     */
    public function saveZones(array $rows): void
    {
        $this->conn->begin_transaction();
        try {
            $sort = 0;
            foreach ($rows as $r) {
                if ($r['id'] > 0 && $r['remove']) {
                    $this->execute('DELETE FROM cy_delivery_zones WHERE zone_id = ?', 'i', [$r['id']]);
                } elseif ($r['id'] > 0) {
                    $this->execute('UPDATE cy_delivery_zones SET zone_name = ?, zone_areas = ?, fee = ?, sort_order = ? WHERE zone_id = ?',
                        'ssdii', [$r['name'], $r['areas'], $r['fee'], ++$sort, $r['id']]);
                } elseif (!$r['remove']) {
                    $this->execute('INSERT INTO cy_delivery_zones (zone_name, zone_areas, fee, sort_order) VALUES (?, ?, ?, ?)',
                        'ssdi', [$r['name'], $r['areas'], $r['fee'], ++$sort]);
                }
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
