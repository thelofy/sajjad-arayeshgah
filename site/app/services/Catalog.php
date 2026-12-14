<?php
declare(strict_types=1);

/** Read helpers for services, staff and their prices/durations. */
final class Catalog
{
    public static function categoriesWithServices(bool $onlineOnly = true): array
    {
        $cats = DB::all('SELECT * FROM service_categories WHERE active=1 ORDER BY sort, id');
        $sql = 'SELECT * FROM services WHERE active=1' . ($onlineOnly ? ' AND online=1' : '') . ' ORDER BY sort, id';
        $services = DB::all($sql);
        $by = [];
        foreach ($services as $s) $by[(int)$s['category_id']][] = $s;
        $out = [];
        foreach ($cats as $c) {
            if (!empty($by[(int)$c['id']])) { $c['services'] = $by[(int)$c['id']]; $out[] = $c; }
        }
        if (!empty($by[0])) $out[] = ['id' => 0, 'name' => 'سایر خدمات', 'services' => $by[0]];
        return $out;
    }

    public static function activeStaff(bool $onlineOnly = true): array
    {
        return DB::all('SELECT * FROM staff WHERE active=1' . ($onlineOnly ? ' AND accepts_online=1' : '') . ' ORDER BY sort, id');
    }

    /** Staff who can perform ALL given services. */
    public static function staffFor(array $serviceIds, bool $onlineOnly = true): array
    {
        $serviceIds = array_values(array_unique(array_map('intval', $serviceIds)));
        if (!$serviceIds) return self::activeStaff($onlineOnly);
        $params = $serviceIds;
        $params[] = count($serviceIds);
        // Subquery form: valid under ONLY_FULL_GROUP_BY on MariaDB too (no functional-dependency detection there).
        return DB::all('SELECT st.* FROM staff st
            WHERE st.active=1' . ($onlineOnly ? ' AND st.accepts_online=1' : '') . ' AND st.id IN (
                SELECT ss.staff_id FROM staff_services ss WHERE ss.service_id IN (' . DB::in($serviceIds) . ')
                GROUP BY ss.staff_id HAVING COUNT(DISTINCT ss.service_id)=?)
            ORDER BY st.sort, st.id', $params);
    }

    /**
     * Line items with per-staff overrides.
     * @return array{items:array, duration:int, price:int}
     */
    public static function quote(int $staffId, array $serviceIds): array
    {
        $serviceIds = array_values(array_unique(array_map('intval', $serviceIds)));
        if (!$serviceIds) return ['items' => [], 'duration' => 0, 'price' => 0];
        $params = array_merge([$staffId], $serviceIds);
        $rows = DB::all('SELECT s.*, ss.price_override, ss.duration_override FROM services s
            LEFT JOIN staff_services ss ON ss.service_id=s.id AND ss.staff_id=?
            WHERE s.id IN (' . DB::in($serviceIds) . ') AND s.active=1 ORDER BY s.sort, s.id', $params);
        $items = [];
        $dur = 0;
        $price = 0;
        foreach ($rows as $r) {
            $d = (int)($r['duration_override'] ?? $r['duration_min']);
            $p = (int)($r['price_override'] ?? $r['price']);
            $items[] = ['service_id' => (int)$r['id'], 'name' => $r['name'], 'duration_min' => $d, 'price' => $p, 'buffer' => (int)$r['buffer_min'], 'deposit_mode' => $r['deposit_mode'], 'deposit_value' => (int)$r['deposit_value']];
            $dur += $d + (int)$r['buffer_min'];
            $price += $p;
        }
        return ['items' => $items, 'duration' => $dur, 'price' => $price];
    }

    public static function staffRating(int $staffId): array
    {
        $r = DB::one("SELECT ROUND(AVG(rating),1) avg, COUNT(*) cnt FROM reviews WHERE staff_id=? AND status='approved'", [$staffId]);
        return ['avg' => (float)($r['avg'] ?? 0), 'count' => (int)($r['cnt'] ?? 0)];
    }

    public static function servicesByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) return [];
        return DB::all('SELECT * FROM services WHERE id IN (' . DB::in($ids) . ') AND active=1 ORDER BY sort,id', $ids);
    }

    /** Products suggested for the chosen services (click & collect). */
    public static function relatedProducts(array $serviceIds, int $limit = 2): array
    {
        $ids = [];
        foreach (self::servicesByIds($serviceIds) as $s) {
            foreach (explode(',', (string)$s['related_products']) as $p) if ((int)$p) $ids[] = (int)$p;
        }
        $ids = array_values(array_unique($ids));
        if (!$ids) return [];
        $params = $ids;
        $params[] = $limit;
        return DB::all('SELECT * FROM products WHERE id IN (' . DB::in($ids) . ') AND active=1 AND stock>0 ORDER BY featured DESC, sold_count DESC LIMIT ?', $params);
    }
}
