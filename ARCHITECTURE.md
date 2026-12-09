# ARCHITECTURE.md — Smart Koperasi System

| | |
|---|---|
| **Versi dokumen** | 1.0 |
| **Terakhir diperbarui** | 2026-12-09 |
| **Terkait** | `REQUIREMENTS.md` (APA), `RULES.md` (STANDAR), `TASKS.md` (URUTAN) |

> Dokumen ini menjawab pertanyaan **BAGAIMANA** sistem disusun: definisi 3-Tier, skema database (ERD), dan aliran data.
> **Aturan emas:** jika kode berubah dari dokumen ini, **perbarui dokumen ini terlebih dahulu** (atau dalam commit yang sama).

---

## 1. Tujuan & Hubungan Dokumen

- Menjadi rujukan tunggal struktur teknis bagi developer dan AI.
- Setiap keputusan di sini menjawab persyaratan di `REQUIREMENTS.md` (ID `FR/BR/SEC/NFR/EC` dirujuk di tempat yang relevan).
- Aturan penulisan kode yang menegakkan arsitektur ini ada di `RULES.md`.

---

## 2. Keputusan Teknologi

| Lapisan | Teknologi | Alasan |
|---|---|---|
| Klien | **Vue 3** + Vite, Vue Router, Pinia, Axios | Kurva belajar landai; Pinia cocok untuk state keranjang |
| REST API | **Laravel 11+ (PHP 8.2+)**, pola **MVC** + lapisan **Service** | MVC bawaan, `DB::transaction`, `lockForUpdate`, validasi, Sanctum |
| Auth | **Laravel Sanctum** (personal access token, ber-expiry) | Sederhana untuk SPA berbasis token |
| Database | **MySQL 8.0.16+**, engine **InnoDB** | Transaksi, row-level lock, dan **CHECK constraint yang benar-benar ditegakkan** (≥ 8.0.16) |
| Pengujian | Pest/PHPUnit, k6 (atau autocannon), skrip invarian SQL | Tes fitur, konkurensi, dan beban |
| Kualitas kode | Laravel Pint (PSR-12), ESLint + Prettier | Konsistensi gaya |

> **Cek wajib sebelum mulai:** `SELECT VERSION();` harus ≥ 8.0.16. Pada MySQL lama, `CHECK` diterima tetapi **diabaikan**, sehingga pertahanan terakhir anti stok negatif tidak bekerja. Ekstensi PHP `bcmath` harus aktif.

---

## 3. Arsitektur 3-Tier (Wajib)

```mermaid
flowchart LR
    subgraph T1["TIER 1 — Klien App (Vue)"]
        UI["UI/UX Kasir dan Admin"]
        VAL["Validasi frontend"]
        STATE["Manajemen state (Pinia): auth, keranjang"]
    end
    subgraph T2["TIER 2 — Logika Bisnis (MVC REST API, Laravel)"]
        CTRL["Controller: routing"]
        SVC["Service: aturan bisnis, transaksi"]
        MODEL["Model: struktur data"]
        SEC["Pengendalian keamanan: auth, otorisasi, validasi"]
    end
    subgraph T3["TIER 3 — Relational Database (MySQL InnoDB)"]
        INT["Integritas data: constraint"]
        ACID["Eksekusi transaksi ACID"]
        QRY["Query optimal: indeks"]
    end
    T1 -- "HTTPS / JSON" --> T2
    T2 -- "SQL (binding)" --> T3
```

### 3.1 Tanggung jawab per tier (selaras brief slide 3)

| Tier | Tanggung jawab | Dilarang |
|---|---|---|
| **1. Klien App** (Vue) | Antarmuka pengguna (UI/UX); **validasi frontend** (UX); **manajemen status (state)**; menampilkan error ramah | Menjadi penjaga aturan bisnis; menentukan harga/total resmi; menyimpan rahasia |
| **2. Logika Bisnis** (MVC REST API) | **Controller** untuk routing; **Model** untuk struktur; **penegakan aturan bisnis** (Service); **pengendalian keamanan** (auth, role, validasi) | Mempercayai input klien; menaruh logika bisnis di controller; memutasi stok di luar service |
| **3. Relational Database** | **Integritas data**; **eksekusi transaksi ACID**; **query optimal** (indeks, tanpa N+1) | Menyimpan logika UI; mengandalkan aplikasi sebagai satu-satunya penjaga invarian |

### 3.2 Prinsip lintas tier
1. **Defense in depth:** aturan penting ditegakkan berlapis (UI → API → DB). UI hanya UX; API menegakkan; DB adalah pagar terakhir.
2. **Server adalah sumber kebenaran** untuk harga, total, dan stok.
3. **Satu jalur tulis stok** (`CheckoutService`, `StockService`) agar semua mutasi terkendali.

---

## 4. Skema Database (ERD)

### 4.1 Diagram ERD

```mermaid
erDiagram
    USERS ||--o{ SALES : "melayani"
    USERS ||--o{ STOCK_MOVEMENTS : "mencatat"
    SALES ||--|{ SALE_ITEMS : "berisi"
    PRODUCTS ||--o{ SALE_ITEMS : "terjual dalam"
    PRODUCTS ||--o{ STOCK_MOVEMENTS : "memiliki riwayat"
    SALES ||--o{ STOCK_MOVEMENTS : "memicu"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        enum role
    }
    PRODUCTS {
        bigint id PK
        varchar sku UK
        varchar name
        decimal price
        int stock
        boolean is_active
    }
    SALES {
        bigint id PK
        varchar invoice_no UK
        bigint user_id FK
        enum channel
        decimal total_amount
        timestamp created_at
    }
    SALE_ITEMS {
        bigint id PK
        bigint sale_id FK
        bigint product_id FK
        int quantity
        decimal unit_price
        decimal subtotal
    }
    STOCK_MOVEMENTS {
        bigint id PK
        bigint product_id FK
        bigint sale_id FK
        enum type
        int quantity_change
        int stock_after
        varchar note
        bigint created_by FK
        timestamp created_at
    }
```

> Akun pengguna dibuat lewat **seeder / perintah artisan**; tidak ada CRUD pengguna (di luar cakupan).

### 4.2 Kamus data

**users**
| Kolom | Tipe | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT |
| name | VARCHAR(100) | NOT NULL |
| email | VARCHAR(150) | NOT NULL, **UNIQUE** |
| password | VARCHAR(255) | NOT NULL (hash) |
| role | ENUM('admin','cashier') | NOT NULL |
| created_at, updated_at | TIMESTAMP | NULL |

**products**
| Kolom | Tipe | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| sku | VARCHAR(50) | NOT NULL, **UNIQUE** |
| name | VARCHAR(150) | NOT NULL |
| price | DECIMAL(12,2) | NOT NULL, **CHECK (price >= 0)** |
| stock | INT | NOT NULL, default 0, **CHECK (stock >= 0)** ← pertahanan terakhir anti stok negatif |
| is_active | TINYINT(1) | NOT NULL, default 1 |
| created_at, updated_at | TIMESTAMP | NULL |

**sales**
| Kolom | Tipe | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| invoice_no | VARCHAR(30) | **UNIQUE**; diisi setelah INSERT dalam transaksi yang sama (`INV-YYYYMMDD-` + id 6 digit) |
| user_id | BIGINT UNSIGNED | FK → users, NOT NULL |
| channel | ENUM('pos','online') | NOT NULL |
| total_amount | DECIMAL(18,2) | NOT NULL, CHECK (>= 0) |
| created_at | TIMESTAMP | NULL |

**sale_items**
| Kolom | Tipe | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| sale_id | BIGINT UNSIGNED | FK → sales, NOT NULL |
| product_id | BIGINT UNSIGNED | FK → products, NOT NULL |
| quantity | INT | NOT NULL, **CHECK (quantity > 0)** |
| unit_price | DECIMAL(12,2) | NOT NULL (snapshot harga, BR-05) |
| subtotal | DECIMAL(18,2) | NOT NULL, **CHECK (subtotal = quantity * unit_price)** |
| | | **UNIQUE (sale_id, product_id)** (duplikat sudah digabung, BR-09) |

**stock_movements**
| Kolom | Tipe | Constraint |
|---|---|---|
| id | BIGINT UNSIGNED | PK |
| product_id | BIGINT UNSIGNED | FK → products, NOT NULL |
| sale_id | BIGINT UNSIGNED | FK → sales, NULL (terisi hanya untuk `type='sale'`) |
| type | ENUM('initial','restock','sale','adjustment') | NOT NULL |
| quantity_change | INT | NOT NULL, ≠ 0; `sale` negatif; `initial`/`restock` positif |
| stock_after | INT | NOT NULL, CHECK (>= 0) |
| note | VARCHAR(255) | NULL |
| created_by | BIGINT UNSIGNED | FK → users, NOT NULL |
| created_at | TIMESTAMP | NULL |

### 4.3 DDL referensi (MySQL 8.0.16+)

> Referensi untuk memverifikasi hasil migrasi Laravel. Constraint `CHECK` ditambahkan lewat `DB::statement` di migrasi jika builder tidak mendukungnya.

```sql
CREATE TABLE users (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('admin','cashier') NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sku        VARCHAR(50) NOT NULL,
  name       VARCHAR(150) NOT NULL,
  price      DECIMAL(12,2) NOT NULL,
  stock      INT NOT NULL DEFAULT 0,
  is_active  TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_sku (sku),
  KEY idx_products_active_name (is_active, name),
  CONSTRAINT chk_products_stock CHECK (stock >= 0),
  CONSTRAINT chk_products_price CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  invoice_no   VARCHAR(30) NULL,
  user_id      BIGINT UNSIGNED NOT NULL,
  channel      ENUM('pos','online') NOT NULL,
  total_amount DECIMAL(18,2) NOT NULL,
  created_at   TIMESTAMP NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sales_invoice (invoice_no),
  KEY idx_sales_user_created (user_id, created_at),
  KEY idx_sales_channel_created (channel, created_at),
  KEY idx_sales_created (created_at),
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT chk_sales_total CHECK (total_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sale_items (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sale_id    BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  quantity   INT NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  subtotal   DECIMAL(18,2) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sale_items_sale_product (sale_id, product_id),
  KEY idx_sale_items_product (product_id),
  CONSTRAINT fk_si_sale    FOREIGN KEY (sale_id)    REFERENCES sales (id),
  CONSTRAINT fk_si_product FOREIGN KEY (product_id) REFERENCES products (id),
  CONSTRAINT chk_si_qty      CHECK (quantity > 0),
  CONSTRAINT chk_si_subtotal CHECK (subtotal = quantity * unit_price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_movements (
  id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id      BIGINT UNSIGNED NOT NULL,
  sale_id         BIGINT UNSIGNED NULL,
  type            ENUM('initial','restock','sale','adjustment') NOT NULL,
  quantity_change INT NOT NULL,
  stock_after     INT NOT NULL,
  note            VARCHAR(255) NULL,
  created_by      BIGINT UNSIGNED NOT NULL,
  created_at      TIMESTAMP NULL,
  PRIMARY KEY (id),
  KEY idx_sm_product_created (product_id, created_at, id),
  KEY idx_sm_sale (sale_id),
  CONSTRAINT fk_sm_product FOREIGN KEY (product_id) REFERENCES products (id),
  CONSTRAINT fk_sm_sale    FOREIGN KEY (sale_id)    REFERENCES sales (id),
  CONSTRAINT fk_sm_user    FOREIGN KEY (created_by) REFERENCES users (id),
  CONSTRAINT chk_sm_change CHECK (quantity_change <> 0),
  CONSTRAINT chk_sm_after  CHECK (stock_after >= 0),
  CONSTRAINT chk_sm_sale_ref CHECK (
    (type = 'sale' AND sale_id IS NOT NULL) OR (type <> 'sale' AND sale_id IS NULL)
  ),
  CONSTRAINT chk_sm_sign CHECK (
    (type = 'sale' AND quantity_change < 0)
    OR (type IN ('initial','restock') AND quantity_change > 0)
    OR type = 'adjustment'
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4.4 Indeks dan alasannya

| Indeks | Melayani query |
|---|---|
| `uq_products_sku` | Keunikan SKU, pencarian SKU |
| `idx_products_active_name (is_active, name)` | Daftar/pencarian produk aktif terurut nama |
| `uq_sales_invoice` | Keunikan invoice |
| `idx_sales_user_created (user_id, created_at)` | Riwayat kasir, terurut waktu |
| `idx_sales_channel_created`, `idx_sales_created` | Filter admin berdasarkan kanal/rentang tanggal |
| `uq_sale_items_sale_product` | Detail penjualan + pencegah duplikat baris |
| `idx_sale_items_product` | Lacak penjualan per produk, FK |
| `idx_sm_product_created (product_id, created_at, id)` | Riwayat mutasi per produk terurut tanpa filesort |
| `idx_sm_sale` | Cocokkan mutasi dengan penjualan (invarian 4) |

### 4.5 Query invarian (dijalankan setelah setiap tes konkurensi)

Seluruhnya **harus mengembalikan 0 baris**.

```sql
-- Invarian 1: stok tidak negatif
SELECT id, stock FROM products WHERE stock < 0;

-- Invarian 2: stok = jumlah seluruh mutasi
SELECT p.id, p.stock, COALESCE(SUM(m.quantity_change), 0) AS ledger
FROM products p
LEFT JOIN stock_movements m ON m.product_id = p.id
GROUP BY p.id, p.stock
HAVING p.stock <> ledger;

-- Invarian 3: total penjualan = jumlah subtotal item
SELECT s.id, s.total_amount, COALESCE(SUM(i.subtotal), 0) AS items_total
FROM sales s
LEFT JOIN sale_items i ON i.sale_id = s.id
GROUP BY s.id, s.total_amount
HAVING items_total <> s.total_amount;

-- Invarian 4a: setiap item punya mutasi 'sale' yang cocok
SELECT i.id
FROM sale_items i
LEFT JOIN stock_movements m
  ON m.sale_id = i.sale_id AND m.product_id = i.product_id AND m.type = 'sale'
WHERE m.id IS NULL OR m.quantity_change <> -i.quantity;

-- Invarian 4b: tidak ada penjualan tanpa item
SELECT s.id
FROM sales s
LEFT JOIN sale_items i ON i.sale_id = s.id
WHERE i.id IS NULL;
```

---

## 5. Arsitektur Backend (MVC + Service)

### 5.1 Struktur folder repositori

```
smart-koperasi-system/
├── client/                         # Vue 3 (Tier 1)
│   ├── src/
│   │   ├── views/                  # LoginView, PosView, SalesView, SaleDetailView, admin/*
│   │   ├── components/             # ProductList, CartPanel, CartItemRow, CheckoutResult, ErrorBanner
│   │   ├── stores/                 # auth.js, cart.js
│   │   ├── services/               # api.js (axios instance), authService, productService, saleService
│   │   ├── router/                 # index.js (guard login + role)
│   │   └── utils/                  # money.js, errorMapper.js
│   └── .env.example
├── server/                         # Laravel (Tier 2)
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/        # AuthController, ProductController, StockController, SaleController, OnlineOrderController
│   │   │   ├── Requests/           # FormRequest per endpoint
│   │   │   ├── Resources/          # API Resource: bentuk respons
│   │   │   └── Middleware/         # EnsureRole, RequestId
│   │   ├── Models/                 # User, Product, Sale, SaleItem, StockMovement
│   │   ├── Policies/               # SalePolicy
│   │   ├── Services/               # CheckoutService, StockService
│   │   ├── Exceptions/             # CheckoutRejectedException, StockWouldBeNegativeException, Handler mapping
│   │   └── Support/                # Money (bcmath helper), InvoiceNumber
│   ├── config/koperasi.php         # konstanta bisnis (MAX_*, retry, threshold)
│   ├── database/
│   │   ├── migrations/
│   │   ├── factories/
│   │   └── seeders/
│   ├── routes/api.php
│   ├── tests/
│   │   ├── Unit/
│   │   ├── Feature/
│   │   ├── Security/
│   │   └── Concurrency/            # tes paralel + pemeriksa invarian
│   └── .env.example
├── tools/                          # skrip beban (k6/autocannon), invariants.sql
├── REQUIREMENTS.md
├── ARCHITECTURE.md
├── RULES.md
├── TASKS.md
├── README.md
└── .gitignore
```

### 5.2 Pembagian peran (MVC + Service)

| Komponen | Peran | Contoh |
|---|---|---|
| **Route** (`routes/api.php`) | Memetakan URL + middleware (auth, role, throttle) | `Route::post('/sales', ...)->middleware(['auth:sanctum'])` |
| **Controller** | **Tipis**: terima request tervalidasi → panggil Service → kembalikan Resource | `SaleController@store` |
| **FormRequest** | Validasi input + otorisasi awal | `CheckoutRequest` |
| **Service** | **Aturan bisnis dan transaksi** | `CheckoutService::checkout()` |
| **Model** | Struktur data, relasi, `$fillable`, scope | `Product::scopeActive()` |
| **Policy** | Otorisasi berbasis kepemilikan | `SalePolicy::view()` |
| **Resource** | Membentuk JSON keluaran (tanpa field sensitif) | `SaleResource` |
| **Exception Handler** | Memetakan exception → respons error seragam | `Handler::register()` |

---

## 6. Strategi Konkurensi, Transaksi, dan Rollback — The 30% Hard Problem

> Ini inti penilaian. Pastikan kamu bisa menjelaskan setiap baris bagian ini tanpa membaca.

### 6.1 Masalah: mengapa versi naif gagal

Versi naif memproses item satu per satu tanpa transaksi tunggal dan tanpa lock:

```
foreach item:
    stok = SELECT stock FROM products WHERE id = item      -- cek
    if stok >= qty: UPDATE products SET stock = stock - qty -- tulis
    else: error
```

| Waktu | Kasir (naif, keranjang P1…P5) | Pesanan online |
|---|---|---|
| t1 | Cek P4: stok 1 → "cukup" | |
| t2 | | Beli P4×1 → stok P4 = 0 |
| t3 | Kurangi P1, P2, P3 (sudah **permanen**) | |
| t4 | Kurangi P4 → gagal/negatif | |
| Hasil | **P1–P3 sudah terpotong** padahal transaksi gagal → stok berantakan | |

Ini adalah **TOCTOU** (*time-of-check to time-of-use*) ditambah **tidak adanya atomicity**.

### 6.2 Pertahanan berlapis

| Lapis | Mekanisme | Apa yang dicegah |
|---|---|---|
| 1 | **Satu transaksi ACID** untuk seluruh checkout | Perubahan parsial (atomicity) |
| 2 | **`SELECT … FOR UPDATE`** semua baris produk keranjang, **diurutkan `id` naik**, di awal transaksi | TOCTOU dan deadlock antar-transaksi |
| 3 | **Update bersyarat** `UPDATE … SET stock = stock - ? WHERE id = ? AND stock >= ?` + cek `affected rows = 1` | Stok negatif bila lapis 2 bocor |
| 4 | **`CHECK (stock >= 0)`** di database | Stok negatif dari jalur apa pun (termasuk SQL manual) |
| 5 | **Retry deadlock (maks. 3)** + `innodb_lock_wait_timeout` rendah + pemetaan error | Server hang, error 500 |
| 6 | **Satu jalur tulis** (`CheckoutService`/`StockService`) + larangan di `RULES.md` | Jalur tulis liar yang melewati pertahanan |

### 6.3 Algoritma `CheckoutService::checkout(items, actor, channel)`

```mermaid
flowchart TD
    A["Mulai: items, actor, channel"] --> B["Normalisasi: gabungkan produk duplikat, urutkan product_id naik"]
    B --> C{"Validasi struktur lolos? (1..50 baris, qty 1..10000)"}
    C -- tidak --> C1["422 VALIDATION_ERROR (sebelum transaksi)"]
    C -- ya --> D["BEGIN TRANSACTION"]
    D --> E["SELECT produk WHERE id IN (...) ORDER BY id FOR UPDATE"]
    E --> F["Kumpulkan SEMUA masalah: tidak ada, nonaktif, stok kurang"]
    F --> G{"Ada masalah?"}
    G -- ya --> H["ROLLBACK, 409 CHECKOUT_REJECTED + details"]
    G -- tidak --> I["Hitung total dari harga DB (bcmath)"]
    I --> J["INSERT sales, UPDATE invoice_no"]
    J --> K["Untuk tiap item: INSERT sale_items, UPDATE stok bersyarat, INSERT stock_movements"]
    K --> L{"affected rows = 1 untuk semua?"}
    L -- tidak --> H2["Lempar exception, ROLLBACK, 409"]
    L -- ya --> M["COMMIT, 201 + invoice"]
```

**Langkah rinci:**

```
SEBELUM TRANSAKSI
  a. Normalisasi: gabungkan baris produk yang sama (jumlahkan kuantitas)      -- BR-09
  b. Validasi: 1..50 baris; qty integer 1..10000                               -- BR-08
  c. Urutkan product_id ascending
  d. Abaikan field price/total dari klien                                      -- BR-03

BEGIN TRANSACTION
  1. SELECT * FROM products WHERE id IN (...) ORDER BY id FOR UPDATE           -- kunci semua baris sekaligus
  2. Untuk SETIAP item (jangan berhenti di masalah pertama), tentukan:
       - tidak ditemukan  → PRODUCT_NOT_FOUND
       - nonaktif         → PRODUCT_INACTIVE
       - stok < qty       → INSUFFICIENT_STOCK (catat requested vs available)
  3. Jika ada masalah → throw CheckoutRejectedException (→ ROLLBACK otomatis) → 409
  4. total = Σ bcmul(qty, harga_DB)                                            -- BR-03, BR-04
  5. INSERT sales (invoice_no = NULL)
  6. UPDATE sales SET invoice_no = 'INV-YYYYMMDD-' + LPAD(id, 6, '0')
  7. Untuk setiap item (urutan product_id naik):
       a. INSERT sale_items (qty, unit_price snapshot, subtotal)
       b. UPDATE products SET stock = stock - :q, updated_at = NOW()
          WHERE id = :id AND stock >= :q      → jika affected rows <> 1: throw → ROLLBACK
       c. INSERT stock_movements (type='sale', quantity_change=-q,
          stock_after = stok_terkunci - q, sale_id, created_by)
COMMIT
```

### 6.4 Kerangka kode referensi (bukan untuk disalin tanpa review)

```php
<?php
declare(strict_types=1);

namespace App\Services;

use App\Exceptions\CheckoutRejectedException;
use App\Models\{Product, Sale, User};
use Illuminate\Support\Facades\DB;

final class CheckoutService
{
    /** @param array<int, array{product_id:int, quantity:int}> $items */
    public function checkout(array $items, User $actor, string $channel): Sale
    {
        $lines = $this->normalize($items); // [product_id => qty], ksort, duplikat digabung

        // Argumen ke-2: Laravel mengulang transaksi bila terdeteksi deadlock.
        return DB::transaction(function () use ($lines, $actor, $channel) {
            // Kunci semua baris sekaligus, urutan id naik (anti-deadlock).
            $products = Product::query()
                ->whereIn('id', array_keys($lines))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $problems = $this->collectProblems($lines, $products);
            if ($problems !== []) {
                throw new CheckoutRejectedException($problems); // memicu rollback
            }

            $sale = $this->createSale($actor, $channel, $lines, $products);

            foreach ($lines as $productId => $qty) {
                $affected = DB::update(
                    'UPDATE products SET stock = stock - ?, updated_at = NOW() WHERE id = ? AND stock >= ?',
                    [$qty, $productId, $qty]
                );
                if ($affected !== 1) {
                    throw new CheckoutRejectedException([/* INSUFFICIENT_STOCK */]);
                }
                // INSERT sale_items + stock_movements (stock_after dari baris terkunci)
            }

            return $sale;
        }, config('koperasi.deadlock_retries', 3));
    }
}
```

### 6.5 Mengapa mengunci semua baris di awal dan berurutan?

```
Tanpa urutan:   A: lock P1 → minta P2      B: lock P2 → minta P1     ⇒ DEADLOCK
Dengan urutan:  A: lock P1 → lock P2       B: tunggu P1 → lalu P2    ⇒ aman (B menunggu A selesai)
```

Jika semua transaksi mengunci baris dalam urutan `id` yang sama, siklus tunggu tidak mungkin terbentuk.

### 6.6 Catatan isolasi (jebakan umum)

- Level isolasi default InnoDB: **REPEATABLE READ**. *Locking read* (`FOR UPDATE`) membaca versi **terbaru yang sudah di-commit**, sedangkan `SELECT` biasa membaca *snapshot* lama.
- **Jangan** melakukan `SELECT` biasa atas data stok **sebelum** `FOR UPDATE` di dalam transaksi yang sama, lalu memakainya untuk keputusan. Gunakan nilai dari hasil `FOR UPDATE`.
- Tidak ada `sleep`, panggilan HTTP, atau pekerjaan berat di dalam transaksi: durasi lock harus sependek mungkin.
- ID produk yang tidak ada dapat menimbulkan *gap lock* pada REPEATABLE READ. Dapat diterima karena transaksi pendek.

### 6.7 Alur lain yang memutasi stok

**`StockService::stockIn(productId, quantity, note, actor)`**
```
BEGIN
  1. SELECT product FOR UPDATE
  2. Jika stok + qty > MAX_STOCK → 422 STOCK_LIMIT_EXCEEDED
  3. UPDATE products SET stock = stock + :q WHERE id = :id
  4. INSERT stock_movements (type='restock', +q, stock_after)
COMMIT
```

**`StockService::adjust(productId, delta, note, actor)`**
```
BEGIN
  1. SELECT product FOR UPDATE
  2. Jika stok + delta < 0 → 409 STOCK_WOULD_BE_NEGATIVE
  3. Jika stok + delta > MAX_STOCK → 422 STOCK_LIMIT_EXCEEDED
  4. UPDATE products SET stock = stock + :delta WHERE id = :id AND stock + :delta >= 0
  5. INSERT stock_movements (type='adjustment', delta, stock_after, note wajib)
COMMIT
```

**`ProductService::create(data, actor)`:** dalam satu transaksi: INSERT product (stock = initial_stock) lalu, jika `initial_stock > 0`, INSERT `stock_movements (type='initial')`.

### 6.8 Alternatif yang dipertimbangkan

| Alternatif | Kelebihan | Kekurangan | Keputusan |
|---|---|---|---|
| **Pessimistic lock (`FOR UPDATE`)** ✔ | Sederhana, benar, mudah dijelaskan | Antrian pada produk "panas" | **Dipilih** |
| Optimistic lock (kolom `version`) | Tanpa blokir | Banyak retry saat kontensi tinggi; keranjang multi-item rumit | Tidak dipilih |
| Isolation `SERIALIZABLE` | Aman otomatis | Banyak deadlock/timeout, performa buruk | Tidak dipilih |
| Mutex aplikasi (Redis/file) | Tidak menyentuh DB | Tidak menjaga akses di luar aplikasi; satu titik gagal | Tidak dipilih |
| Update bersyarat saja (tanpa lock) | Ringan | Sulit mengumpulkan semua item bermasalah sebelum menulis | Dipakai sebagai **lapis 3**, bukan satu-satunya |

---

## 7. Penanganan Error & Pemetaan

### 7.1 Katalog kode error

| HTTP | `code` | Arti | Sumber |
|---|---|---|---|
| 201 | — | Berhasil dibuat | |
| 401 | `UNAUTHENTICATED` | Tidak login/token tidak valid/kedaluwarsa | Sanctum |
| 403 | `FORBIDDEN` | Role/kepemilikan tidak sesuai | Middleware/Policy |
| 404 | `NOT_FOUND` | Sumber daya tidak ada | |
| 409 | `CHECKOUT_REJECTED` | Checkout ditolak (lihat `details[].reason`: `INSUFFICIENT_STOCK`, `PRODUCT_INACTIVE`, `PRODUCT_NOT_FOUND`) | `CheckoutService` |
| 409 | `STOCK_WOULD_BE_NEGATIVE` | Penyesuaian membuat stok negatif | `StockService` |
| 422 | `VALIDATION_ERROR` | Input tidak valid (termasuk SKU duplikat, `stock` dilarang) | FormRequest |
| 422 | `STOCK_LIMIT_EXCEEDED` | Stok melebihi `MAX_STOCK` | `StockService` |
| 429 | `TOO_MANY_REQUESTS` | Rate limit terlampaui | Throttle |
| 503 | `TRY_AGAIN` | Deadlock berulang / lock timeout / koneksi DB hilang | Pemetaan DB |
| 500 | `INTERNAL_ERROR` | Kesalahan tak terduga (**tidak boleh muncul di tes**) | Handler |

### 7.2 Pemetaan error MySQL → respons

| MySQL errno | Arti | Penanganan |
|---|---|---|
| 1213 | Deadlock | Retry otomatis ≤ 3×; jika tetap gagal → 503 `TRY_AGAIN` |
| 1205 | Lock wait timeout | 503 `TRY_AGAIN` |
| 3819 | CHECK constraint dilanggar | Jika `chk_products_stock` → 409 `CHECKOUT_REJECTED` (reason `INSUFFICIENT_STOCK`) + **log peringatan** (lapis 2–3 bocor); selain itu 500 + log |
| 1062 | Duplicate key | SKU → 422 `VALIDATION_ERROR`; lainnya → log + 500 |
| 1452 | Pelanggaran foreign key | 422/409 sesuai konteks + log |
| 2002 / 2006 | Koneksi DB hilang | 503 `TRY_AGAIN` |
| Lainnya | Tak terduga | 500 `INTERNAL_ERROR` + log dengan `request_id` |

### 7.3 Bentuk respons

**Sukses**
```json
{ "data": { "id": 31, "invoice_no": "INV-20261209-000031", "total_amount": "45000.00" } }
```

**Daftar berpaginasi**
```json
{ "data": [ ], "meta": { "page": 1, "per_page": 20, "total": 134, "last_page": 7 } }
```

**Error seragam**
```json
{
  "error": {
    "code": "CHECKOUT_REJECTED",
    "message": "Beberapa item tidak dapat diproses. Transaksi dibatalkan seluruhnya.",
    "request_id": "9f2c0b7e-5d1a-4c33-8b8e-1d2f7a6c4e10",
    "details": [
      { "product_id": 4, "name": "Buku Tulis A5", "reason": "INSUFFICIENT_STOCK", "requested": 2, "available": 1 }
    ]
  }
}
```

**Error validasi (422)**
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Data tidak valid.",
    "request_id": "…",
    "details": { "items.0.quantity": ["Kuantitas harus bilangan bulat antara 1 dan 10000."] }
  }
}
```

---

## 8. Aliran Data (Data Flow)

### 8.1 Checkout sukses

```mermaid
sequenceDiagram
    autonumber
    actor K as Kasir
    participant C as Klien Vue
    participant A as REST API Laravel
    participant D as MySQL InnoDB
    K->>C: Klik Bayar (tombol dinonaktifkan)
    C->>A: POST /api/sales dengan items
    A->>A: Auth, role, FormRequest, normalisasi keranjang
    A->>D: BEGIN
    A->>D: SELECT produk WHERE id IN, ORDER BY id, FOR UPDATE
    D-->>A: baris produk terkunci
    A->>A: cek semua item, hitung total dari harga DB
    A->>D: INSERT sales dan sale_items
    A->>D: UPDATE stok bersyarat tiap item
    A->>D: INSERT stock_movements
    A->>D: COMMIT
    A-->>C: 201 invoice dan total
    C-->>K: Tampilkan invoice, kosongkan keranjang
```

### 8.2 Checkout ditolak: rollback seluruh keranjang (EC-01)

```mermaid
sequenceDiagram
    autonumber
    actor K as Kasir
    participant C as Klien Vue
    participant A as REST API Laravel
    participant D as MySQL InnoDB
    K->>C: Bayar keranjang 5 barang
    C->>A: POST /api/sales
    A->>D: BEGIN
    A->>D: SELECT P1 sampai P5 ORDER BY id FOR UPDATE
    D-->>A: stok P4 hanya 1, diminta 2
    A->>D: ROLLBACK
    A-->>C: 409 CHECKOUT_REJECTED dengan details P4
    C-->>K: Keranjang tetap utuh, P4 ditandai bermasalah
    Note over D: Stok P1 sampai P5 tidak berubah, tidak ada baris baru
```

### 8.3 Berebut stok terakhir: POS vs pesanan online (EC-02)

```mermaid
sequenceDiagram
    participant P as Checkout POS (T1)
    participant O as Pesanan Online (T2)
    participant D as MySQL InnoDB
    P->>D: BEGIN
    O->>D: BEGIN
    O->>D: SELECT P4 FOR UPDATE (lock didapat)
    P->>D: SELECT P1 sampai P5 FOR UPDATE
    Note over P,D: T1 mengunci P1, P2, P3 lalu MENUNGGU P4
    O->>D: UPDATE stok P4 menjadi 0, COMMIT
    D-->>P: lock P4 dilepas, baris terbaru stok 0
    P->>P: stok P4 tidak cukup
    P->>D: ROLLBACK
    Note over P,D: Stok P1, P2, P3, P5 tidak berubah
```

### 8.4 Alur stok masuk

`Admin → POST /products/{id}/stock-in → StockService (BEGIN, FOR UPDATE produk, UPDATE stok, INSERT mutasi, COMMIT) → 200 stok baru`.

---

## 9. Kontrak REST API

Prefiks `/api`. Auth: `Authorization: Bearer <token>`. Semua request/respons `application/json`.
Throttle: login 5/menit (email+IP); endpoint lain 120/menit per pengguna (nilai dari konfigurasi).

### 9.1 Matriks endpoint & otorisasi

| Method | Endpoint | Tamu | Kasir | Admin | Keterangan |
|---|---|:---:|:---:|:---:|---|
| POST | `/auth/login` | ✓ | ✓ | ✓ | Login → token ber-expiry |
| POST | `/auth/logout` | ✗ | ✓ | ✓ | Cabut token saat ini |
| GET | `/me` | ✗ | ✓ | ✓ | Profil sendiri |
| GET | `/products` | ✗ | ✓ | ✓ | Daftar/cari; kasir hanya melihat produk aktif |
| GET | `/products/{id}` | ✗ | ✓ | ✓ | Detail |
| POST | `/products` | ✗ | ✗ | ✓ | Tambah produk (+ mutasi `initial`) |
| PUT | `/products/{id}` | ✗ | ✗ | ✓ | Ubah sku/nama/harga (**bukan stok**) |
| PATCH | `/products/{id}/deactivate` | ✗ | ✗ | ✓ | Nonaktifkan |
| PATCH | `/products/{id}/activate` | ✗ | ✗ | ✓ | Aktifkan |
| POST | `/products/{id}/stock-in` | ✗ | ✗ | ✓ | Stok masuk |
| POST | `/products/{id}/stock-adjustments` | ✗ | ✗ | ✓ | Penyesuaian stok (S) |
| GET | `/products/{id}/stock-movements` | ✗ | ✗ | ✓ | Riwayat mutasi |
| POST | `/sales` | ✗ | ✓ | ✓ | **Checkout POS** (`channel = pos`) |
| POST | `/online-orders` | ✗ | ✗ | ✓ | **Simulasi pesanan online** (`channel = online`) |
| GET | `/sales` | ✗ | ✓ (miliknya) | ✓ (semua) | Riwayat; filter tanggal/kanal |
| GET | `/sales/{id}` | ✗ | ✓ (miliknya) | ✓ | Detail penjualan |

### 9.2 Kontrak endpoint utama

**POST `/auth/login`**
```json
// request
{ "email": "kasir@koperasi.test", "password": "••••••••" }
// 200
{ "data": { "token": "…", "token_type": "Bearer", "expires_at": "2026-12-09T18:00:00Z",
            "user": { "id": 2, "name": "Kasir 1", "email": "kasir@koperasi.test", "role": "cashier" } } }
// 401 → UNAUTHENTICATED (pesan generik, tidak menyebut email atau password yang salah)
// 429 → TOO_MANY_REQUESTS
```

**POST `/products`** (admin)
```json
// request
{ "sku": "ATK-001", "name": "Buku Tulis A5", "price": "5000.00", "initial_stock": 15 }
// 201
{ "data": { "id": 7, "sku": "ATK-001", "name": "Buku Tulis A5", "price": "5000.00", "stock": 15, "is_active": true } }
```

**POST `/sales`** dan **POST `/online-orders`**
```json
// request (field lain seperti price/total DIABAIKAN)
{ "items": [ { "product_id": 1, "quantity": 2 }, { "product_id": 4, "quantity": 1 } ] }

// 201
{ "data": {
    "id": 31, "invoice_no": "INV-20261209-000031", "channel": "pos",
    "total_amount": "45000.00", "created_at": "2026-12-09T09:12:00Z",
    "items": [
      { "product_id": 1, "name": "Pensil 2B", "quantity": 2, "unit_price": "3000.00", "subtotal": "6000.00" },
      { "product_id": 4, "name": "Buku Tulis A5", "quantity": 1, "unit_price": "5000.00", "subtotal": "5000.00" }
    ] } }

// 409 CHECKOUT_REJECTED → lihat §7.3
// 422 VALIDATION_ERROR  → lihat §7.3
```

**POST `/products/{id}/stock-in`** (admin)
```json
{ "quantity": 20, "note": "Pasokan Desember" }
// 200 → { "data": { "product_id": 1, "stock": 28, "movement_id": 88 } }
```

**GET `/products/{id}/stock-movements`** (admin)
```json
{ "data": [
    { "id": 88, "type": "restock", "quantity_change": 20, "stock_after": 28, "sale_id": null,
      "note": "Pasokan Desember", "created_by": "Admin", "created_at": "2026-12-09T08:00:00Z" } ],
  "meta": { "page": 1, "per_page": 20, "total": 1, "last_page": 1 } }
```

### 9.3 Aturan kontrak
- Nilai uang selalu dikirim sebagai **string desimal** (`"5000.00"`), bukan float.
- Waktu dalam ISO 8601 UTC.
- Respons **tidak pernah** memuat `password`, `remember_token`, atau detail internal.
- Perubahan kontrak ⇒ perbarui bagian ini dan tes terkait.

---

## 10. Arsitektur Klien (Vue)

### 10.1 Rute dan guard

| Rute | Halaman | Akses |
|---|---|---|
| `/login` | LoginView | Tamu |
| `/pos` | PosView (produk + keranjang + bayar) | Kasir, Admin |
| `/sales` | SalesView (riwayat) | Kasir, Admin |
| `/sales/:id` | SaleDetailView | Kasir, Admin (pemilik) |
| `/admin/products` | Kelola produk dan stok masuk | Admin |
| `/admin/products/:id/movements` | Riwayat mutasi stok | Admin |
| `/admin/online-orders` | Simulasi pesanan online | Admin |

**Guard:** belum login → `/login`; role tidak sesuai → halaman "tidak diizinkan". Guard hanya UX; keamanan sebenarnya di server (SEC-02).

### 10.2 State (Pinia)

**`auth` store:** `token`, `user`, `isAuthenticated`, `isAdmin`, `login()`, `logout()`, `restore()`.
> Token disimpan di `localStorage` (trade-off: rentan jika ada XSS). Mitigasi: Vue meng-escape output, **dilarang** `v-html` untuk data pengguna, token ber-expiry, dicabut saat logout (SEC-09, SEC-13).

**`cart` store**
```
state:   items: [{ productId, sku, name, unitPriceHint, quantity, problem?: { reason, available } }]
getters: lineCount, estimatedTotal, hasProblems
actions: add(product), setQuantity(productId, qty), remove(productId), clear(),
         markProblems(details), clearProblems(), refreshHints(products)
```
- `estimatedTotal` memakai aritmetika **integer sen** (atau library decimal), bukan float, dan diberi label "perkiraan".
- Kuantitas dibatasi ≥ 1 dan ≤ stok yang terlihat sebagai bantuan UX (FR-25); server tetap memvalidasi.

### 10.3 Lapisan API

- `services/api.js`: instance Axios, `baseURL` dari `VITE_API_BASE_URL`, interceptor request menambah token.
- Interceptor respons: **401 → logout + redirect login**; **429/503 → pesan "coba lagi"**; jaringan putus → error khusus; semua dipetakan ke objek error seragam `{ code, message, details, requestId }` oleh `utils/errorMapper.js`.
- Komponen **tidak** memanggil Axios langsung; selalu lewat `services/`.

### 10.4 Perilaku halaman POS

| Situasi | Perilaku UI |
|---|---|
| Klik Bayar | Tombol nonaktif + indikator loading sampai respons (FR-37) |
| 201 | Tampilkan invoice dan total resmi; kosongkan keranjang |
| 409 `CHECKOUT_REJECTED` | **Pertahankan keranjang**, tandai item bermasalah (diminta vs tersedia), muat ulang stok produk |
| 422 | Tampilkan pesan per field |
| 503 `TRY_AGAIN` | Pesan "Sistem sibuk, coba lagi" + tombol coba lagi |
| Jaringan putus | Pesan jelas; keranjang **tidak dikosongkan**; sarankan cek riwayat sebelum mengulang (EC-19) |
| Total resmi ≠ perkiraan | Tampilkan total resmi dan penjelasan perbedaan harga (EC-17) |

Format mata uang memakai `Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' })`. Teks UI berbahasa Indonesia.

---

## 11. Arsitektur Keamanan (Security & Otorisasi)

### 11.1 Pemetaan kebutuhan → mekanisme

| SEC | Mekanisme |
|---|---|
| SEC-01 | Group route `auth:sanctum`; hanya `/auth/login` publik |
| SEC-02 | Middleware `EnsureRole:admin`, `SalePolicy`, dan pemeriksaan kepemilikan di Service |
| SEC-03 | `Hash::make` (bcrypt/argon2); `$hidden = ['password']`; log tidak memuat password |
| SEC-04 | `RateLimiter::for('login')` berdasarkan email+IP |
| SEC-05 | `$fillable` eksplisit; `stock` tidak pernah di `$fillable` produk; aturan `prohibited` untuk `stock` |
| SEC-06 | `SalePolicy::view`: kasir hanya jika `sale.user_id = user.id`; query riwayat kasir selalu difilter `user_id` |
| SEC-07 | `FormRequest` untuk setiap endpoint (lihat REQ §11) |
| SEC-08 | Eloquent/Query Builder dengan binding; `DB::update` memakai placeholder `?` |
| SEC-09 | `SANCTUM_EXPIRATION` (menit); `currentAccessToken()->delete()` saat logout |
| SEC-10 | `config/cors.php` dengan `allowed_origins` dari `.env` |
| SEC-11 | Exception Handler membungkus semua error; `APP_DEBUG=false` saat demo akhir |
| SEC-12 | `.env` di `.gitignore`; `.env.example` tanpa nilai asli |
| SEC-13 | Tidak ada `v-html`; Vue meng-escape secara default |
| SEC-14 | `created_by` pada mutasi; log aplikasi untuk aksi sensitif (siapa, apa, kapan, `request_id`) |

### 11.2 Aturan otorisasi berlapis
1. **Middleware** (kasar): terautentikasi? role cocok?
2. **Policy / Service** (halus): pemilik data? status mengizinkan?
3. **Database** (terakhir): constraint dan FK.

### 11.3 Pencatatan (logging)
- Format terstruktur dengan `request_id` pada setiap baris.
- **Dicatat:** login gagal (tanpa password), checkout ditolak (kode alasan), retry deadlock, lock timeout, pelanggaran CHECK, aksi admin sensitif.
- **Tidak dicatat:** password, token, `APP_KEY`, isi `.env`.

---

## 12. Desain Query & Performa (Query Optimal)

### 12.1 Query kritis dan indeksnya

| # | Kebutuhan | Pola query | Indeks yang diharapkan |
|---|---|---|---|
| Q1 | Daftar/cari produk aktif | `WHERE is_active = 1 AND (name LIKE 'abc%' OR sku LIKE 'abc%') ORDER BY name LIMIT 20` | `idx_products_active_name`, `uq_products_sku` (index merge/range) |
| Q2 | Riwayat penjualan kasir | `WHERE user_id = ? ORDER BY created_at DESC LIMIT 20` | `idx_sales_user_created` (tanpa filesort) |
| Q3 | Riwayat semua (admin, filter tanggal) | `WHERE created_at BETWEEN ? AND ? ORDER BY created_at DESC` | `idx_sales_created` |
| Q4 | Detail penjualan | `sale_items WHERE sale_id = ?` + produk | `uq_sale_items_sale_product` |
| Q5 | Mutasi per produk | `WHERE product_id = ? ORDER BY created_at DESC, id DESC` | `idx_sm_product_created` |
| Q6 | Kunci produk saat checkout | `WHERE id IN (...) ORDER BY id FOR UPDATE` | PK |

### 12.2 Aturan performa
1. **Hindari N+1:** gunakan *eager loading* (`with('items.product')`) pada riwayat dan detail.
2. **Paginasi wajib** pada semua daftar (maks. 100 per halaman).
3. **Pilih kolom seperlunya** (`select`) untuk daftar besar.
4. Pencarian memakai **prefix** (`LIKE 'abc%'`) agar indeks terpakai; `LIKE '%abc%'` tidak memakai indeks B-tree.
5. **Bukti:** jalankan `EXPLAIN` untuk Q1–Q5 dan simpan hasil/tangkapan layar (TC-24). Tidak boleh ada `type = ALL` pada tabel besar untuk Q2–Q5.
6. Transaksi checkout singkat: satu `SELECT … FOR UPDATE`, lalu insert/update terukur sebanyak jumlah item.

---

## 13. Arsitektur Pengujian

### 13.1 Lapisan tes

| Lapisan | Alat | Cakupan |
|---|---|---|
| Unit | Pest/PHPUnit | Helper uang, normalisasi keranjang, pembentuk invoice |
| Feature | Pest + DB uji | Endpoint, validasi, aturan bisnis (TC-01, 02, 05–09, 12, 13, 20–22) |
| Security | Pest | 401/403, IDOR, mass assignment, rate limit (TC-14–17) |
| Concurrency | Proses paralel / k6 | Race, deadlock, berebut stok (TC-03, 04, 10, 11) |
| Invariant | Skrip SQL §4.5 | Dijalankan setelah **setiap** tes konkurensi (TC-19) |
| Database | SQL langsung | CHECK menolak stok negatif (TC-18) |
| Query | `EXPLAIN` | Indeks terpakai (TC-24) |
| UI/Manual | Browser | Klik ganda, UX 409, jaringan putus (TC-25) |

### 13.2 Jebakan yang membuat tes konkurensi "lolos palsu" (WAJIB dipahami)

| Jebakan | Akibat | Solusi |
|---|---|---|
| `php artisan serve` memproses **satu request pada satu waktu** (di Windows tanpa worker) | Request terserialisasi → race tidak pernah terjadi → versi naif ikut "lolos" | Uji lewat **server multi-worker** (Apache/Nginx + PHP-FPM, Laragon/XAMPP, atau Docker), **atau** uji langsung di level service dengan proses PHP paralel |
| `RefreshDatabase`/`DatabaseTransactions` membungkus tes dalam satu transaksi | Koneksi lain **tidak melihat** data tes → hasil salah | Tes konkurensi memakai **database uji khusus** dan menyiapkan data dengan *commit* sungguhan (migrate + seed, bukan trait tadi) |
| Rate limit aktif saat beban tinggi | Banyak 429 yang mengaburkan hasil | Naikkan/nonaktifkan throttle di `.env.testing` |
| Race window terlalu sempit | Versi naif tidak gagal walau ada bug | Pada versi `v0-naive` **saja**, sisipkan `usleep(50000)` antara cek dan tulis untuk melebarkan celah |
| Koneksi DB terbatas | Error koneksi dianggap bug logika | Pastikan `max_connections` cukup; bedakan 503 dari 500 |

### 13.3 Cara menjalankan beban

**Opsi A — Proses paralel di level service** (lintas platform): satu perintah artisan/tes meluncurkan N proses (mis. `Process::pool()` pada Laravel 10+) yang masing-masing memanggil `CheckoutService` dengan koneksi DB sendiri. Setelah selesai, hitung sukses/gagal dan jalankan invarian.

**Opsi B — HTTP end-to-end dengan k6** (kerangka):
```js
import http from 'k6/http';
import { Counter } from 'k6/metrics';

const created  = new Counter('checkout_201');
const rejected = new Counter('checkout_409');
const other    = new Counter('checkout_other');

export const options = {
  scenarios: { burst: { executor: 'shared-iterations', vus: 20, iterations: 20, maxDuration: '30s' } },
};

export default function () {
  const res = http.post(
    `${__ENV.BASE_URL}/api/sales`,
    JSON.stringify({ items: [{ product_id: Number(__ENV.PRODUCT_ID), quantity: 1 }] }),
    { headers: { 'Content-Type': 'application/json', Accept: 'application/json',
                 Authorization: `Bearer ${__ENV.TOKEN}` } },
  );
  if (res.status === 201) created.add(1);
  else if (res.status === 409) rejected.add(1);
  else other.add(1);
}
```
**Hasil yang benar untuk EC-03:** `checkout_201 = 5`, `checkout_409 = 15`, `checkout_other = 0`, lalu invarian bersih.

### 13.4 Data uji
- Seeder menyiapkan: 1 admin, 2 kasir, ≥ 10 produk, termasuk produk berstok **1–3** (untuk edge case) dan produk nonaktif.
- Seeder memakai jalur yang konsisten dengan mutasi: setiap stok awal > 0 diiringi baris `stock_movements` bertipe `initial` (agar invarian 2 benar sejak awal).
- Setiap tes konkurensi memulai dari keadaan data yang diketahui (reset + seed).

---

## 14. Konfigurasi & Lingkungan

### 14.1 Variabel `.env` server (`.env.example`, tanpa nilai rahasia)

| Variabel | Contoh | Keterangan |
|---|---|---|
| `APP_ENV`, `APP_DEBUG` | `local`, `true` | `APP_DEBUG=false` saat demo akhir |
| `APP_KEY` | *(generate)* | Jangan di-commit |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` | |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | `koperasi`, … | Database uji terpisah: `koperasi_test` |
| `SANCTUM_EXPIRATION` | `480` | Menit (8 jam) |
| `CORS_ALLOWED_ORIGINS` | `http://localhost:5173` | |
| `LOGIN_THROTTLE_PER_MINUTE` | `5` | Naikkan di `.env.testing` |
| `API_THROTTLE_PER_MINUTE` | `120` | Naikkan di `.env.testing` |
| `CHECKOUT_DEADLOCK_RETRIES` | `3` | |
| `LOW_STOCK_THRESHOLD` | `5` | FR-18 |

**`config/koperasi.php`:** `max_cart_lines=50`, `max_qty_per_line=10000`, `max_page_size=100`, `max_stock=2000000000`, `deadlock_retries`, `low_stock_threshold`. Tidak ada angka ajaib di kode.

### 14.2 Variabel klien
`VITE_API_BASE_URL=http://localhost:8000/api`

### 14.3 Pengaturan MySQL
```
innodb_lock_wait_timeout = 5      # detik; atau SET SESSION pada koneksi aplikasi
transaction_isolation    = REPEATABLE-READ   # default; dicatat agar eksplisit
```

### 14.4 Port & proses lokal
API `:8000`, klien `:5173`, MySQL `:3306`. Untuk tes konkurensi HTTP gunakan server multi-worker (lihat §13.2).

---

## 15. Log Keputusan Arsitektur (ADR)

| ID | Keputusan | Alasan | Konsekuensi |
|---|---|---|---|
| ADR-01 | Pessimistic locking (`FOR UPDATE`) | Sederhana, benar, mudah dijelaskan | Antrian pada produk populer |
| ADR-02 | Kunci semua baris di awal, urut `id` naik | Mencegah deadlock antar keranjang | Wajib dipatuhi semua alur multi-baris |
| ADR-03 | Update stok bersyarat + cek `affected rows` | Pertahanan kedua | Sedikit lebih verbose |
| ADR-04 | `CHECK (stock >= 0)` | Pagar terakhir di DB | Butuh MySQL ≥ 8.0.16 |
| ADR-05 | Kumpulkan **semua** item bermasalah sebelum rollback | UX kasir lebih baik | Logika validasi sedikit lebih panjang |
| ADR-06 | Uang sebagai `DECIMAL` + string + bcmath | Hindari galat float | Perlu helper `Money` |
| ADR-07 | Stok hanya berubah via Service; `stock` dilarang di update produk | Satu jalur tulis, anti mass assignment | Endpoint update produk lebih ketat |
| ADR-08 | Pesanan online = endpoint admin yang memakai `CheckoutService` | Bukti dua kanal berebut stok tanpa membangun sistem kedua | Hanya simulasi |
| ADR-09 | `stock_movements` sebagai buku besar; `stock = Σ mutasi` | Keterlacakan dan invarian terverifikasi | Setiap tulis stok wajib menulis mutasi |
| ADR-10 | Tanpa idempotency key (bonus) | Cakupan basic | EC-11 didokumentasikan; UI mencegah klik ganda |
| ADR-11 | Token Bearer (Sanctum) di `localStorage` | Sederhana untuk SPA | Risiko XSS dimitigasi (tanpa `v-html`, expiry) |
| ADR-12 | `invoice_no` diisi setelah INSERT dalam transaksi | Unik dan berurutan tanpa tabel sekuens | Kolom sementara `NULL` (UNIQUE mengizinkan banyak NULL) |
| ADR-13 | Tes konkurensi di DB uji dengan commit nyata, server multi-worker | Menghindari lolos palsu | Setup tes lebih berat |

---

## 16. Risiko Teknis

| Risiko | Dampak | Mitigasi |
|---|---|---|
| MySQL < 8.0.16 | CHECK diabaikan | Cek versi di T-02 |
| Tes konkurensi lolos palsu | Klaim tidak terbukti | §13.2; versi naif harus **terbukti gagal** dulu |
| AI memakai float untuk uang | Galat pembulatan | `RULES.md` §4; tes TC-01/06 dengan angka desimal |
| AI membuat transaksi per item | Atomicity hilang | R-ACID-01; review checklist |
| Deadlock tak terduga | Error 500 | Lock berurutan; retry; TC-04 |
| Dokumen tidak sinkron dengan kode | Konteks AI menyesatkan | T-35 sinkronisasi; tinjau tiap fase |
| Waktu terbatas | Fitur 30% tidak selesai | Kerjakan Fase 5 lebih awal dari polishing UI; prioritas M > S > C |
