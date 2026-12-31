-- =====================================================================
-- Skrip Validasi Database Fisik TokoKita (MySQL 8.0+)
-- File: docs/database/validasi-database.sql
-- =====================================================================

-- 1. Daftar seluruh tabel pada tokokita_db
SHOW TABLES;

-- 2. Jumlah tabel domain TokoKita (30) vs tabel sistem/tambahan Laravel (migrations, personal_access_tokens)
SELECT
    COUNT(*) AS total_tabel,
    SUM(CASE WHEN TABLE_NAME IN ('migrations', 'personal_access_tokens') THEN 1 ELSE 0 END) AS tabel_tambahan_laravel,
    SUM(CASE WHEN TABLE_NAME NOT IN ('migrations', 'personal_access_tokens') THEN 1 ELSE 0 END) AS tabel_domain_tokokita
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'tokokita_db';

-- 3. Pemeriksaan Primary Key setiap tabel
SELECT k.TABLE_NAME, k.COLUMN_NAME, c.COLUMN_TYPE
FROM information_schema.KEY_COLUMN_USAGE k
INNER JOIN information_schema.COLUMNS c
    ON c.TABLE_SCHEMA = k.TABLE_SCHEMA
    AND c.TABLE_NAME = k.TABLE_NAME
    AND c.COLUMN_NAME = k.COLUMN_NAME
WHERE k.TABLE_SCHEMA = 'tokokita_db' AND k.CONSTRAINT_NAME = 'PRIMARY'
ORDER BY k.TABLE_NAME, k.ORDINAL_POSITION;

-- 4. Pemeriksaan seluruh Foreign Key & aturan ON DELETE / ON UPDATE
SELECT
    kcu.TABLE_NAME AS child_table,
    kcu.COLUMN_NAME AS fk_column,
    kcu.REFERENCED_TABLE_NAME AS parent_table,
    kcu.REFERENCED_COLUMN_NAME AS parent_column,
    rc.DELETE_RULE,
    rc.UPDATE_RULE,
    kcu.CONSTRAINT_NAME
FROM information_schema.KEY_COLUMN_USAGE kcu
INNER JOIN information_schema.REFERENTIAL_CONSTRAINTS rc
    ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
    AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
    AND rc.TABLE_NAME = kcu.TABLE_NAME
WHERE kcu.TABLE_SCHEMA = 'tokokita_db'
  AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY kcu.TABLE_NAME, kcu.COLUMN_NAME;

-- 5. Pemeriksaan Unique Constraint
SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns_list
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'tokokita_db' AND NON_UNIQUE = 0
GROUP BY TABLE_NAME, INDEX_NAME
ORDER BY TABLE_NAME, INDEX_NAME;

-- 6. Pemeriksaan Index Non-Unique (khususnya index query laporan)
SELECT TABLE_NAME, INDEX_NAME, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS columns_list
FROM information_schema.STATISTICS
WHERE TABLE_SCHEMA = 'tokokita_db' AND NON_UNIQUE = 1
GROUP BY TABLE_NAME, INDEX_NAME
ORDER BY TABLE_NAME, INDEX_NAME;

-- 7. Pemeriksaan tipe data kolom keuangan (pastikan tidak ada FLOAT/DOUBLE)
SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'tokokita_db'
  AND DATA_TYPE IN ('decimal', 'float', 'double')
ORDER BY TABLE_NAME, COLUMN_NAME;

-- 8. Pemeriksaan kolom ENUM
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'tokokita_db' AND DATA_TYPE = 'enum'
ORDER BY TABLE_NAME, COLUMN_NAME;

-- 9. Pemeriksaan kolom Timestamps & Soft Deletes
SELECT TABLE_NAME,
    MAX(CASE WHEN COLUMN_NAME = 'created_at' THEN 1 ELSE 0 END) AS has_created_at,
    MAX(CASE WHEN COLUMN_NAME = 'updated_at' THEN 1 ELSE 0 END) AS has_updated_at,
    MAX(CASE WHEN COLUMN_NAME = 'deleted_at' THEN 1 ELSE 0 END) AS has_deleted_at
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'tokokita_db' AND TABLE_NAME NOT IN ('migrations', 'personal_access_tokens')
GROUP BY TABLE_NAME
ORDER BY TABLE_NAME;

-- 10. Jumlah baris data setiap tabel domain
SELECT 'users' AS tabel, COUNT(*) AS jumlah FROM users
UNION ALL SELECT 'password_reset_tokens', COUNT(*) FROM password_reset_tokens
UNION ALL SELECT 'sessions', COUNT(*) FROM sessions
UNION ALL SELECT 'user_addresses', COUNT(*) FROM user_addresses
UNION ALL SELECT 'stores', COUNT(*) FROM stores
UNION ALL SELECT 'categories', COUNT(*) FROM categories
UNION ALL SELECT 'store_categories', COUNT(*) FROM store_categories
UNION ALL SELECT 'products', COUNT(*) FROM products
UNION ALL SELECT 'product_images', COUNT(*) FROM product_images
UNION ALL SELECT 'product_variants', COUNT(*) FROM product_variants
UNION ALL SELECT 'stock_mutations', COUNT(*) FROM stock_mutations
UNION ALL SELECT 'carts', COUNT(*) FROM carts
UNION ALL SELECT 'cart_items', COUNT(*) FROM cart_items
UNION ALL SELECT 'couriers', COUNT(*) FROM couriers
UNION ALL SELECT 'courier_services', COUNT(*) FROM courier_services
UNION ALL SELECT 'shipping_rates', COUNT(*) FROM shipping_rates
UNION ALL SELECT 'vouchers', COUNT(*) FROM vouchers
UNION ALL SELECT 'payments', COUNT(*) FROM payments
UNION ALL SELECT 'orders', COUNT(*) FROM orders
UNION ALL SELECT 'order_items', COUNT(*) FROM order_items
UNION ALL SELECT 'order_status_logs', COUNT(*) FROM order_status_logs
UNION ALL SELECT 'withdrawals', COUNT(*) FROM withdrawals
UNION ALL SELECT 'store_balance_logs', COUNT(*) FROM store_balance_logs
UNION ALL SELECT 'reviews', COUNT(*) FROM reviews
UNION ALL SELECT 'complaints', COUNT(*) FROM complaints
UNION ALL SELECT 'notifications', COUNT(*) FROM notifications
UNION ALL SELECT 'audit_logs', COUNT(*) FROM audit_logs
UNION ALL SELECT 'monthly_sales_summaries', COUNT(*) FROM monthly_sales_summaries
UNION ALL SELECT 'product_sales_stats', COUNT(*) FROM product_sales_stats
UNION ALL SELECT 'seller_performance_stats', COUNT(*) FROM seller_performance_stats;

-- 11. Pemeriksaan data orphan (khususnya relasi logis payment_group_code & referensi mutasi/audit)
SELECT COUNT(*) AS orphan_orders_without_payment
FROM orders o
LEFT JOIN payments p ON p.payment_group_code = o.payment_group_code
WHERE p.id IS NULL;

SELECT COUNT(*) AS orphan_order_items
FROM order_items oi
LEFT JOIN orders o ON o.id = oi.order_id
WHERE o.id IS NULL;

-- 12. Pemeriksaan duplikasi cart_items dengan variant_id NULL
SELECT cart_id, product_id, COUNT(*) AS duplikat_null_variant
FROM cart_items
WHERE variant_id IS NULL
GROUP BY cart_id, product_id
HAVING COUNT(*) > 1;

-- 13. Konsistensi subtotal order_items (price_snapshot * quantity = subtotal)
SELECT COUNT(*) AS mismatch_order_item_subtotal
FROM order_items
WHERE subtotal <> ROUND(price_snapshot * quantity, 2);

-- 14. Konsistensi subtotal & total_amount pada orders
SELECT COUNT(*) AS mismatch_order_totals
FROM orders o
INNER JOIN (
    SELECT order_id, SUM(subtotal) AS sum_items
    FROM order_items
    GROUP BY order_id
) x ON x.order_id = o.id
WHERE o.subtotal <> x.sum_items
   OR o.total_amount <> (o.subtotal - o.discount_amount + o.shipping_cost);

-- 15. Konsistensi total pembayaran (payments.amount = SUM orders.total_amount per payment_group_code)
SELECT COUNT(*) AS mismatch_payment_amounts
FROM payments p
INNER JOIN (
    SELECT payment_group_code, SUM(total_amount) AS sum_orders
    FROM orders
    GROUP BY payment_group_code
) x ON x.payment_group_code = p.payment_group_code
WHERE p.amount <> x.sum_orders;

-- 16. Konsistensi stok produk bervarian (products.stock = SUM product_variants.stock)
SELECT COUNT(*) AS mismatch_variant_stock_sync
FROM products p
INNER JOIN (
    SELECT product_id, SUM(stock) AS sum_var_stock
    FROM product_variants
    GROUP BY product_id
) v ON v.product_id = p.id
WHERE p.has_variants = 1 AND p.stock <> v.sum_var_stock;

-- 17. Konsistensi status orders vs order_status_logs (entri terakhir harus sama dengan orders.status)
SELECT COUNT(*) AS mismatch_last_status_log
FROM orders o
LEFT JOIN (
    SELECT l1.order_id, l1.to_status
    FROM order_status_logs l1
    INNER JOIN (
        SELECT order_id, MAX(id) AS max_id
        FROM order_status_logs
        GROUP BY order_id
    ) l2 ON l2.order_id = l1.order_id AND l2.max_id = l1.id
) last_log ON last_log.order_id = o.id
WHERE last_log.to_status IS NULL OR last_log.to_status <> o.status;

-- 18. Konsistensi review hanya pada pesanan berstatus 'completed'
SELECT COUNT(*) AS invalid_review_non_completed_order
FROM reviews r
INNER JOIN orders o ON o.id = r.order_id
WHERE o.status <> 'completed';

-- 19. Konsistensi saldo toko & penarikan dana (stores.balance = SUM credit - SUM debit pada store_balance_logs)
SELECT COUNT(*) AS mismatch_store_balance_ledger
FROM stores s
LEFT JOIN (
    SELECT store_id,
           SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END) AS net_ledger
    FROM store_balance_logs
    GROUP BY store_id
) l ON l.store_id = s.id
WHERE s.balance <> COALESCE(l.net_ledger, 0.00);

-- 20. Konsistensi tabel summary laporan (monthly_sales_summaries vs agregasi orders valid)
SELECT COUNT(*) AS mismatch_monthly_sales_summary
FROM monthly_sales_summaries m
LEFT JOIN (
    SELECT store_id, YEAR(paid_at) AS yr, MONTH(paid_at) AS mo,
           COUNT(*) AS total_orders,
           SUM(subtotal) AS gross_sales,
           SUM(discount_amount) AS total_discount,
           SUM(shipping_cost) AS total_shipping,
           SUM(platform_fee) AS total_platform_fee,
           SUM(subtotal - discount_amount + shipping_cost - platform_fee) AS net_revenue
    FROM orders
    WHERE status IN ('paid', 'processing', 'shipped', 'completed') AND paid_at IS NOT NULL
    GROUP BY store_id, YEAR(paid_at), MONTH(paid_at)
) o ON o.store_id = m.store_id AND o.yr = m.year AND o.mo = m.month
WHERE m.total_orders <> COALESCE(o.total_orders, 0)
   OR m.gross_sales <> COALESCE(o.gross_sales, 0.00)
   OR m.net_revenue <> COALESCE(o.net_revenue, 0.00);

SELECT COUNT(*) AS mismatch_product_sales_stats
FROM product_sales_stats pss
LEFT JOIN (
    SELECT oi.product_id, COALESCE(oi.variant_id, 0) AS variant_key,
           YEAR(o.paid_at) AS yr, MONTH(o.paid_at) AS mo,
           SUM(oi.quantity) AS qty_sold, SUM(oi.subtotal) AS tot_rev
    FROM order_items oi
    INNER JOIN orders o ON o.id = oi.order_id
    WHERE o.status IN ('paid', 'processing', 'shipped', 'completed') AND o.paid_at IS NOT NULL
    GROUP BY oi.product_id, COALESCE(oi.variant_id, 0), YEAR(o.paid_at), MONTH(o.paid_at)
) x ON x.product_id = pss.product_id AND x.variant_key = pss.variant_key AND x.yr = pss.year AND x.mo = pss.month
WHERE pss.quantity_sold <> COALESCE(x.qty_sold, 0)
   OR pss.total_revenue <> COALESCE(x.tot_rev, 0.00);

SELECT COUNT(*) AS mismatch_seller_performance_stats
FROM seller_performance_stats sps
LEFT JOIN (
    SELECT store_id, YEAR(created_at) AS yr, MONTH(created_at) AS mo,
           COUNT(*) AS total_orders,
           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_orders
    FROM orders
    GROUP BY store_id, YEAR(created_at), MONTH(created_at)
) x ON x.store_id = sps.store_id AND x.yr = sps.year AND x.mo = sps.month
WHERE sps.total_orders <> COALESCE(x.total_orders, 0)
   OR sps.completed_orders <> COALESCE(x.completed_orders, 0);
