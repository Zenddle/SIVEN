# Bukti EXPLAIN — T-26 / TC-24

- Database: `koperasi_perf` (khusus uji performa; bukan `koperasi` atau `koperasi_test`)
- Data: `products` 10.000, `sales` 10.000, `sale_items` 10.000, `stock_movements` 20.000
- Seed: `php artisan perf:seed` (`LargeDataSeeder` + `ANALYZE` pada empat tabel)
- Tanggal: 2026-12-13
- Server: MariaDB 10.4.32 (XAMPP)
- Output raw: `docs/perf/explain-raw.txt`

## Hasil

| Q | Query | type | key | rows | Extra | Kesimpulan |
|---|---|---|---|---|---|---|
| Q1 | produk aktif + prefix nama/SKU, `ORDER BY name LIMIT 20` | `ref` | `idx_products_active_name` | 10 | `Using where` | Indek dipakai; tanpa `filesort`/`ALL`. |
| Q2 | sales milik satu user, `ORDER BY created_at DESC LIMIT 20` | `ref` | `transactions_user_id_created_at_index` | 1 | `Using where` | Indek komposit `(user_id, created_at)` terpakai; nama warisan migration lama. |
| Q3 | sales rentang tanggal, `ORDER BY created_at DESC` | `range` | `transactions_created_at_index` | 1 | `Using where` | Range memakai indek `created_at`; `idx_sales_created` juga ada (kemunginan). |
| Q4 | `sale_items` + `products` untuk satu sale | `ref` + `eq_ref` | `transaction_items_sale_id_product_id_unique` + `PRIMARY` | 1 | - | Unique `(sale_id, product_id)` + PK produk terpakai. |
| Q5 | mutasi satu produk, `ORDER BY created_at DESC, id DESC` | `ref` | `idx_sm_product_created` | 1 | `Using where` | Indek `(product_id, created_at, id)` terpakai. |

Tidak ada `type=ALL` pada tabel besar untuk Q2–Q5 dan tidak ada `Using filesort` pada hasil ini. Kolom `rows` adalah estimasi optimizer, bukan jumlah baris aktual; bukti utama adalah `type`/`key`/`Extra`.

## Audit indeks (harapan vs aktual)

| Kebutuhan | Nama yang diharapkan | Indek aktual | Status |
|---|---|---|---|
| Q1 | `idx_products_active_name`, `uq_products_sku` | `idx_products_active_name`; `products_sku_unique` (unique) | Ada dan terpakai. |
| Q2 | `idx_sales_user_created` | `transactions_user_id_created_at_index` (komposit `user_id, created_at`) | Ada; nama warisan. |
| Q3 | `idx_sales_created` | `idx_sales_created` dan `transactions_created_at_index` (kemunginan) | Ada; optimizer memilih indek warisan. |
| Q4 | `uq_sale_items_sale_product` | `transaction_items_sale_id_product_id_unique` (unique `sale_id, product_id`) | Ada; nama warisan. |
| Q5 | `idx_sm_product_created` | `idx_sm_product_created` | Ada dan terpakai. |

## Keputusan

Tidak ada migrasi indeks baru: kapasitas yang diharapkan sudah ada dan terpakai. Nama beberapa indek masih warisan migration (`transactions_*`, `transaction_items_*`); rename/duplikasi indeks bukan kebutuhan performa dan tidak dilakukan pada T-26. T-35 menyelaraskan nama di dokumentasi (DDL §4.3 dan indeks §4.4 mengacu nama aktual).

## Reproduce

```bash
php artisan perf:seed
php artisan tinker --execute '...'
```

Atau lihat langsung `docs/perf/explain-raw.txt`. Perintah `perf:seed` hanya menerima database yang berakhiran `_perf` dan menjalankan `migrate:fresh` pada database tersebut.