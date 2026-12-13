# SIVEN — Smart Koperasi System

Aplikasi manajemen koperasi berbasis web: POS kasir, simulasi pesanan online,
manajemen produk/stok untuk admin, dan riwayat penjualan. Backend REST API
Laravel 12 (PHP 8.5) + frontend Vue 3 + TypeScript (Vite). Studi kasus
hard problem: checkout all-or-nothing, pencegahan deadlock, dan penanganan
beban/kontensi terbukti dengan tes dan k6.

```
Kasir  →  Vue (client/)  →  REST API /api/v1  →  Laravel  →  MariaDB/MySQL
Admin  →  Vue (client/)  →  REST API /api/v1  →  Laravel  →  MariaDB/MySQL
```

## Dokumen konteks (root repository)

| Dokumen | Isi |
|---|---|
| [`REQUIREMENTS.md`](REQUIREMENTS.md) | Persyaratan fungsi/non-fungsi, edge case, kriteria penerimaan |
| [`ARCHITECTURE.md`](ARCHITECTURE.md) | Arsitektur, skema/DDL, alokasi endpoint, strategi konkurensi, error mapping, ADR |
| [`RULES.md`](RULES.md) | Aturan pengerjaan/standar kode, aturan tes dan refleksi |
| [`TASKS.md`](TASKS.md) | Papan kanban T-00…T-38, log keputusan dan bukti tiap kartu |

## Prasyarat

- PHP **8.4+** (kode membutuhkan PHP >= 8.4.1) dengan ekstensi `pdo_mysql`,
  `bcmath`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`.
- **Composer** 2.
- **Node.js 20+** dan npm (client memakai Vite 5 / Vue 3.5).
- **MySQL 8.0.16+** atau **MariaDB 10.4+** (uji pakai MariaDB 10.4.32).
  `CHECK (stock >= 0)` harus ditegakkan DB — verifikasi dengan TC-18.
- Koneksi internet untuk `composer install` / `npm install` (pertama kali).

## Instalasi server (Laravel)

```bash
composer install

cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

Isi `.env` (minimal):

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=koperasi
DB_USERNAME=root
DB_PASSWORD=
```

Buat database dan jalankan migrasi + seeder:

```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS koperasi;"
mysql -u root -e "CREATE DATABASE IF NOT EXISTS koperasi_test;"
php artisan migrate:fresh --seed
```

Seeder membuat `admin@siven.com` dan `kasir@siven.com` (password `password`),
10 produk dengan stok bervariasi, dan baris `stock_movements` tipe `initial`
untuk setiap stok awal.

Jalankan API:

```bash
php artisan serve --port=8000
```

## Instalasi klien (Vue)

```bash
cd client
npm install
npm run dev
```

Buka <http://localhost:5173>. Vite mem-proxy `/api` ke `http://localhost:8000`,
jadi `VITE_API_BASE_URL` tidak wajib untuk pengembangan. Untuk build produksi:

```bash
cd client
npm run build          # vue-tsc + vite build, output client/dist
```

Jika API ada di host/port lain, set `VITE_API_BASE_URL` sebelum build
(contoh `VITE_API_BASE_URL=https://api.domainanda.com/api/v1`).

Menjalankan kedua proses: terminal 1 untuk `php artisan serve`, terminal 2 untuk
`npm run dev` di `client/`.

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@siven.com` | `password` |
| Kasir | `kasir@siven.com` | `password` |

Admin memiliki akses `/admin/*` (produk, stok masuk, penyesuaian stok, riwayat
mutasi, simulasi pesanan online). Kasir hanya `/pos` dan `/sales` (miliknya).

## Tes

### Suite otomatis (feature/unit/security)

```bash
php artisan test
```

Hasil rilis ini: **111 tes, 525 assertion, lulus** (termasuk TC-02/03/04/05/10/11/19/23,
deadlock, kontensi stok, edge case, pemetaan error, dan invarian).

### Tes konkurensi level service (opsi A, tanpa k6)

Memakai database uji `koperasi_test` dan commit nyata (tanpa `RefreshDatabase`):

```bash
php artisan concurrency:run --both --requests=20 --stock=5
```

Final harus `5×201 / 15×409 / 0×500`, stok 0, 5 sale/5 item; versi naif harus
gagal all-or-nothing (bukti harness valid). Lihat `tools/concurrency/README.md`.

### Uji beban k6 (opsi B, T-25) — server multi-worker

`php artisan serve` tunggal memproses satu request pada satu waktu, sehingga
kontensi tidak terasa. Untuk uji beban nyata, jalankan 4 worker + proxy
round-robin, lalu k6. Contoh di Linux/macOS/WSL:

```bash
php artisan serve --port=8081 &
php artisan serve --port=8082 &
php artisan serve --port=8083 &
php artisan serve --port=8084 &
PORT=8090 node tests/load/proxy.cjs &

k6 run --summary-export=docs/load/t25-summary.json tests/load/mixed.js
```

`tests/load/mixed.js` menjalankan 220 iterasi: 120 checkout, 40 stok masuk,
60 baca produk. Threshold: nol 5xx/status tak terduga, p95 < 2 s. Di Windows
(Git Bash), gunakan biner k6 dan path PHP yang benar; `tests/load/proxy.cjs`
menerima `PORT` dan `BACKENDS` (default 8080 dan 8081–8084).

Setelah beban, periksa invarian (harus **tanpa baris output**):

```bash
mysql -u root koperasi_perf < tools/invariants.sql
mysql -u root koperasi_test < tools/invariants.sql
```

`tools/invariants.sql` memuat 5 query: stok negatif, selisih stok vs buku besar,
total sale vs jumlah item, item sale tanpa mutasi, dan sale tanpa item.

Bukti T-25: [`docs/load/T-25.md`](docs/load/T-25.md) (ringkasan, hasil, dan
langkah ulang). Bukti E2E T-34: [`docs/E2E-T-34.md`](docs/E2E-T-34.md).

### Performa query (opsional, data besar)

```bash
php artisan perf:seed     # 10.000 produk/sale/item, 20.000 mutasi + ANALYZE
```

Bukti `EXPLAIN` Q1–Q5 (tanpa `ALL`/filesort) ada di
[`docs/perf/EXPLAIN.md`](docs/perf/EXPLAIN.md) dan `explain-raw.txt`.
Q1 memakai `idx_products_active_name`; Q2/Q3 memakai indeks `transactions_*`
(warisan migrasi) / `idx_sales_created`; Q4 unik `sale_items` + PK produk;
Q5 memakai `idx_sm_product_created`.

### Klien

```bash
cd client
npm run lint       # ESLint + fix
npm run build      # vue-tsc + vite build
npm run test:unit  # vitest (bila ada file tes)
```

## Struktur folder

```
app/                        Controller (Api/V1, Admin), Service, Model, Policy, Resource, Exception, Support/Money
config/koperasi.php         Konstanta bisnis (batas keranjang, qty, retry, threshold)
database/                   Migrasi, seeder, factory
routes/api.php              Rute /api/v1 + rute admin legacy /admin/api
tests/                      Feature, Unit, load/ (mixed.js k6, proxy.cjs), invariants
tools/concurrency/          README, invariants.sql, deadlock_http_client.php
client/                     Vue 3 + TS + Vite (src/views, stores, router, api, utils)
docs/load/                  Bukti T-25 (T-25.md, summary JSON, log)
docs/perf/                  Bukti EXPLAIN
README.md, REQUIREMENTS.md, ARCHITECTURE.md, RULES.md, TASKS.md
```

Alur utama: `POST /api/v1/sales` memakai `CheckoutService` — satu transaksi,
kunci semua produk terurut `id` dengan `FOR UPDATE`, validasi semua item sebelum
menolak, update stok bersyarat + cek affected rows, tulis `sale_items` dan
`stock_movements`, lalu invoice. Versi naif ada di `/api/v1/naive/sales`
(sengaja rapuh, demo banding; tag `v0-naive`).

## Demonstrasi cepat (edge case, bukan happy path)

1. `php artisan migrate:fresh --seed`, lalu login kasir.
2. Tambah 4+ item di POS, koskan stok salah satu lewat admin
   (`/admin/adjust-stock`), bayar → **409** dengan daftar item bermasalah;
   keranjang tetap dan stok terbaru.
3. Jalankan `php artisan concurrency:run --both` untuk membuktikan final
   all-or-nothing dan naif gagal.
4. Jalankan k6 (bagian Tes) untuk 220 request campuran, lalu periksa invarian.

Rencana demo lengkap, skrip reset, rencana cadangan, dan bank pertanyaan:
[`docs/presentation/`](docs/presentation/) (T-37).

## Memecahkan masalah umum

- **`SQLSTATE[2002]` / tidak bisa konek MySQL**: MySQL/XAMPP belum berjalan.
  Nyalakan mysqld (di Windows sering perlu dijalankan manual; bukan service).
  Cek `SELECT VERSION();` dan pastikan `DB_DATABASE` sesuai.
- **Composer menolak PHP**: pastikan `php -v` >= 8.4.1. Pada beberapa Windows,
  `php` di PATH lebih tua/lemah; pakai binary PHP 8.5 secara eksplisit.
- **`vendor/bin/pint` gagal karena shebang**: jalankan `php vendor/bin/pint`.
- **Build client gagal/“Unable to locate file in Vite manifest”**: hapus
  `client/dist` dan `public/build`, lalu `cd client && npm run build`; untuk
  dev, pastikan `php artisan serve` dan `npm run dev` berjalan.
- **Banyak 429 saat uji beban**: login throttle 5/menit per email+IP. k6
  melakukan login sekali di `setup()` dan memakai token; jangan login berulang
  dalam skenario beban.
- **Port sudah dipakai**: ganti port (`--port=8000`, `npm run dev -- --port
  5174`, `PORT=8090 node tests/load/proxy.cjs`) dan sesuaikan `APP_URL`/proxy.

## Keamanan dan rahasia

Jangan commit `.env`, token, atau kunci. `.env.example` sengaja tanpa nilai
rahasia. Token auth disimpan di `localStorage` (Bearer Sanctum) dan logout
mencabut token. Aplikasi tidak memakai `v-html`; error di production tidak
menampilkan stack trace (`APP_DEBUG=false`).

## Lisensi

MIT (lihat `LICENSE` bila ada), sejajar kerangka Laravel.