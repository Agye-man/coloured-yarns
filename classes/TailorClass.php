<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: tailors, the categories they specialise in, and custom orders assigned to them. SQL only.
 * A job is "open" until its custom order is delivered, cancelled, declined or withdrawn.
 */
class TailorClass extends Database
{
    /** SQL condition (on custom_requests r / orders o) for a job that is still being worked on. */
    private const OPEN_JOB = "(r.status IN ('requested', 'quoted') OR (r.status = 'ordered' AND o.order_status NOT IN ('delivered', 'cancelled')))";

    /** Every tailor with specialty ids/names and job counts. Active tailors first, then by name. */
    public function getAll(): array
    {
        $rows = $this->fetchAll(
            'SELECT t.*,
                    (SELECT GROUP_CONCAT(s.cat_id ORDER BY c.cat_name) FROM cy_tailor_specialties s JOIN cy_categories c ON c.cat_id = s.cat_id WHERE s.tailor_id = t.tailor_id) AS cat_ids,
                    (SELECT GROUP_CONCAT(c.cat_name ORDER BY c.cat_name SEPARATOR \'|\') FROM cy_tailor_specialties s JOIN cy_categories c ON c.cat_id = s.cat_id WHERE s.tailor_id = t.tailor_id) AS cat_names,
                    (SELECT COUNT(*) FROM cy_custom_requests r LEFT JOIN cy_orders o ON o.order_id = r.order_id WHERE r.tailor_id = t.tailor_id AND ' . self::OPEN_JOB . ') AS open_jobs,
                    (SELECT COUNT(*) FROM cy_custom_requests r WHERE r.tailor_id = t.tailor_id) AS total_jobs
               FROM cy_tailors t
              ORDER BY t.is_active DESC, t.tailor_name'
        );
        foreach ($rows as &$row) {
            $row['cat_ids'] = $row['cat_ids'] ? array_map('intval', explode(',', $row['cat_ids'])) : [];
            $row['cat_names'] = $row['cat_names'] ? explode('|', $row['cat_names']) : [];
        }
        unset($row);
        return $rows;
    }

    public function getById(int $tailorId): ?array
    {
        foreach ($this->getAll() as $t) {
            if ((int) $t['tailor_id'] === $tailorId) {
                return $t;
            }
        }
        return null;
    }

    /** $d keys: name, phone, photo (file name or null), notes, active, cat_ids */
    public function add(array $d): int
    {
        $this->conn->begin_transaction();
        try {
            $this->execute(
                'INSERT INTO cy_tailors (tailor_name, tailor_phone, tailor_photo, tailor_notes, is_active) VALUES (?, ?, ?, ?, ?)',
                'ssssi', [$d['name'], $d['phone'], $d['photo'], $d['notes'], $d['active']]
            );
            $id = $this->lastId();
            $this->saveSpecialties($id, $d['cat_ids']);
            $this->conn->commit();
            return $id;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function update(int $tailorId, array $d): void
    {
        $this->conn->begin_transaction();
        try {
            $this->execute(
                'UPDATE cy_tailors SET tailor_name = ?, tailor_phone = ?, tailor_photo = ?, tailor_notes = ?, is_active = ? WHERE tailor_id = ?',
                'ssssii', [$d['name'], $d['phone'], $d['photo'], $d['notes'], $d['active'], $tailorId]
            );
            $this->saveSpecialties($tailorId, $d['cat_ids']);
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    private function saveSpecialties(int $tailorId, array $catIds): void
    {
        $this->execute('DELETE FROM cy_tailor_specialties WHERE tailor_id = ?', 'i', [$tailorId]);
        foreach ($catIds as $catId) {
            $this->execute('INSERT INTO cy_tailor_specialties (tailor_id, cat_id) VALUES (?, ?)', 'ii', [$tailorId, $catId]);
        }
    }

    /** Only a tailor who has never been given a job can be deleted (others are switched off instead). */
    public function delete(int $tailorId): bool
    {
        return $this->execute(
            'DELETE FROM cy_tailors WHERE tailor_id = ? AND NOT EXISTS (SELECT 1 FROM cy_custom_requests WHERE tailor_id = ?)',
            'ii', [$tailorId, $tailorId]
        ) > 0;
    }

    /** Give a custom order to a tailor, or take it off them ($tailorId null). */
    public function assign(int $requestId, ?int $tailorId): bool
    {
        return $this->execute(
            "UPDATE cy_custom_requests SET tailor_id = ?, assigned_at = IF(? IS NULL, NULL, NOW())
              WHERE request_id = ? AND status NOT IN ('declined', 'cancelled')",
            'iii', [$tailorId, $tailorId, $requestId]
        ) > 0;
    }
}
