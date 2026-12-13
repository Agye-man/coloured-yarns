<?php
require_once __DIR__ . '/../classes/TailorClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';

/**
 * Controller: the shop's tailors (admin only) and giving custom orders to them.
 */
class TailorController
{
    private TailorClass $model;

    public function __construct()
    {
        $this->model = new TailorClass();
    }

    public function getAll(): array
    {
        return $this->model->getAll();
    }

    public function getById(int $tailorId): ?array
    {
        return $this->model->getById($tailorId);
    }

    /** Categories a tailor can specialise in: every clothing category (accessories are bought in, not sewn). */
    public function getSpecialtyOptions(): array
    {
        return array_values(array_filter(
            (new ProductClass())->getAllCategories(),
            fn ($c) => (int) $c['cat_id'] !== ACCESSORIES_CAT_ID
        ));
    }

    /**
     * Clean the tailor form.
     * @return array{data: array, error: ?string}
     */
    public function readForm(array $post): array
    {
        $validCats = array_map('intval', array_column($this->getSpecialtyOptions(), 'cat_id'));
        $catIds = array_values(array_intersect($validCats, array_map('intval', (array) ($post['cat_ids'] ?? []))));
        $data = [
            'name'    => mb_substr(trim(strip_tags((string) ($post['tailor_name'] ?? ''))), 0, 100),
            'phone'   => mb_substr(trim(strip_tags((string) ($post['tailor_phone'] ?? ''))), 0, 20),
            'notes'   => mb_substr(trim(strip_tags((string) ($post['tailor_notes'] ?? ''))), 0, 255),
            'active'  => empty($post['is_active']) ? 0 : 1,
            'cat_ids' => $catIds,
        ];
        $error = null;
        if (mb_strlen($data['name']) < 2) {
            $error = 'Please enter the tailor\'s name.';
        } elseif (!valid_person_name($data['name'])) {
            $error = 'The name can only have letters, spaces, hyphens and apostrophes.';
        } elseif (!preg_match('/^[0-9+\-\s]{7,20}$/', $data['phone'])) {
            $error = 'Please enter a valid phone number, e.g. 024 123 4567.';
        }
        $data['notes'] = $data['notes'] !== '' ? $data['notes'] : null;
        return ['data' => $data, 'error' => $error];
    }

    public function add(array $d): int
    {
        return $this->model->add($d);
    }

    public function update(int $tailorId, array $d): void
    {
        $this->model->update($tailorId, $d);
    }

    public function delete(int $tailorId): bool
    {
        return $this->model->delete($tailorId);
    }

    /**
     * Give a custom order to an active tailor (or 0 to take it off whoever has it).
     * @return array{success:bool, error?:string, tailor?:?array}
     */
    public function assign(int $requestId, int $tailorId): array
    {
        $tailor = null;
        if ($tailorId > 0) {
            $tailor = $this->model->getById($tailorId);
            if ($tailor === null || !(int) $tailor['is_active']) {
                return ['success' => false, 'error' => 'Please choose an active tailor.'];
            }
        }
        if (!$this->model->assign($requestId, $tailor ? $tailorId : null)) {
            return ['success' => false, 'error' => 'A declined or cancelled request can\'t be given to a tailor.'];
        }
        return ['success' => true, 'tailor' => $tailor];
    }

    /**
     * Active tailors for the assign list, split into those who specialise in $catId and the rest.
     * @return array{match: array, other: array}
     */
    public function choicesFor(?int $catId): array
    {
        $match = [];
        $other = [];
        foreach ($this->model->getAll() as $t) {
            if (!(int) $t['is_active']) {
                continue;
            }
            if ($catId !== null && in_array($catId, $t['cat_ids'], true)) {
                $match[] = $t;
            } else {
                $other[] = $t;
            }
        }
        return ['match' => $match, 'other' => $other];
    }

    /** International number for wa.me links: 024... -> 23324... */
    public static function waNumber(string $phone): string
    {
        $n = preg_replace('/\D+/', '', $phone);
        return str_starts_with($n, '0') ? '233' . substr($n, 1) : $n;
    }
}
