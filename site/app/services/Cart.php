<?php
declare(strict_types=1);

/** Session cart: [product_id => qty]. Prices are always re-read from the database. */
final class Cart
{
    public function items(): array
    {
        return array_filter((array)($_SESSION['cart'] ?? []), fn($q) => (int)$q > 0);
    }

    public function add(int $productId, int $qty = 1): void
    {
        $c = $this->items();
        $c[$productId] = min(20, (int)($c[$productId] ?? 0) + max(1, $qty));
        $_SESSION['cart'] = $c;
    }

    public function set(int $productId, int $qty): void
    {
        $c = $this->items();
        if ($qty <= 0) unset($c[$productId]);
        else $c[$productId] = min(20, $qty);
        $_SESSION['cart'] = $c;
    }

    public function clear(): void
    {
        unset($_SESSION['cart'], $_SESSION['cart_coupon'], $_SESSION['cart_rx_staff'], $_SESSION['cart_rx_at']);
    }

    public function count(): int
    {
        return array_sum(array_map('intval', $this->items()));
    }

    /** Lines with live product data, clamped to stock. */
    public function lines(): array
    {
        $items = $this->items();
        if (!$items) return [];
        $ids = array_map('intval', array_keys($items));
        $rows = DB::all('SELECT * FROM products WHERE id IN (' . DB::in($ids) . ') AND active=1', $ids);
        $lines = [];
        foreach ($rows as $p) {
            $qty = min((int)$items[$p['id']], max(0, (int)$p['stock']));
            $price = ($p['sale_price'] !== null && (int)$p['sale_price'] > 0 && (int)$p['sale_price'] < (int)$p['price']) ? (int)$p['sale_price'] : (int)$p['price'];
            $lines[] = ['product' => $p, 'qty' => $qty, 'requested' => (int)$items[$p['id']], 'price' => $price, 'total' => $price * $qty];
        }
        return $lines;
    }

    public function subtotal(): int
    {
        return array_sum(array_column($this->lines(), 'total'));
    }
}
