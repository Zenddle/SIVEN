-- Invarian konkurensi (ARCHITECTURE.md 4.5). Setiap query wajib mengembalikan 0 baris.

-- name: negative_stock
SELECT id, stock FROM products WHERE stock < 0;

-- name: stock_ledger
SELECT p.id, p.stock, COALESCE(SUM(m.quantity_change), 0) AS ledger
FROM products p
LEFT JOIN stock_movements m ON m.product_id = p.id
GROUP BY p.id, p.stock
HAVING p.stock <> ledger;

-- name: sale_total
SELECT s.id, s.total_amount, COALESCE(SUM(i.subtotal), 0) AS items_total
FROM sales s
LEFT JOIN sale_items i ON i.sale_id = s.id
GROUP BY s.id, s.total_amount
HAVING items_total <> s.total_amount;

-- name: sale_item_movement
SELECT i.id
FROM sale_items i
LEFT JOIN stock_movements m
  ON m.sale_id = i.sale_id AND m.product_id = i.product_id AND m.type = 'sale'
WHERE m.id IS NULL OR m.quantity_change <> -i.quantity;

-- name: sale_without_items
SELECT s.id
FROM sales s
LEFT JOIN sale_items i ON i.sale_id = s.id
WHERE i.id IS NULL;