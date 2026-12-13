# Skrip demo presentasi (±14 menit, edge case bukan happy path)

Dipakai untuk T-37. Semua perintah dijalankan dari root repository. Demo ini
memakai database `koperasi` (bukan `koperasi_test`); `demo:reset` sengaja
menolak `koperasi_test`.

## Persiapan satu perintah

```bash
# 1) MySQL/XAMPP harus berjalan (port 3306)
php artisan demo:reset          # migrate:fresh --seed + SKU-004 stok 1
```

Lalu jalankan yang dibutuhkan segmen:

```bash
# API untuk demo HTTP/parallel (opsional)
php artisan serve --port=8000

# Untuk uji beban/k6 (4 worker + proxy)
php artisan serve --port=8081 &
php artisan serve --port=8082 &
php artisan serve --port=8083 &
php artisan serve --port=8084 &
PORT=8090 node tests/load/proxy.cjs &
```

Akun: `admin@siven.com` / `password`, `kasir@siven.com` / `password`.
Klien dev: `cd client && npm run dev` → http://localhost:5173.

Data demo: 10 produk; **Pensil 2B (SKU-004) stok 1**, produk lain stok normal.

## Alur segmen

| # | Segmen | Waktu | Bahan/komando | Hasil yang ditunjukkan |
|---|---|---:|---|---|
| 1 | Masalah | 1 mnt | narasi: kasir checkout 5 barang, barang ke-4 hilang di tengah proses | kenapa all-or-nothing dan urutan lock penting |
| 2 | Pendekatan | 2 mnt | 70/30, 3-tier, 4 dokumen, siklus workflow | AI scaffold vs keputusan/buktinya |
| 3 | Demo 1 — naif gagal | 2 mnt | `php artisan concurrency:run --implementation=naive --requests=10 --stock=5` | 500/parsial, stok/sale tidak konsisten |
| 4 | Demo 2 — final tolak total | 2 mnt | `php artisan demo:reset`; login kasir; tambah Pensil ×2 + 1 item lain; Bayar | 409 dengan item bermasalah, keranjang utuh, stok lain tidak berubah |
| 5 | Demo 3 — beban paralel | 3 mnt | `php artisan concurrency:run --implementation=final --requests=20 --stock=5`; lalu `mysql ... < tools/invariants.sql` | 5×201, 15×409, 0×500, stok 0, invarian 0 baris |
| 6 | Demo 4 — POS vs online | 1,5 mnt | dua request paralel ke `/api/v1/sales` dan `/api/v1/online-orders` untuk stok terakhir (lihat bawah) | tepat satu 201, satu 409, stok 0, tidak negatif |
| 7 | Deadlock & keamanan | 1,5 mnt | `php artisan concurrency:run --deadlock` (cabang uji per-item) + ringkas tes security | 1213 di cabang rapuh; final 0×500; 401/403/IDOR/ mass assignment lulus |
| 8 | Penutup | 1 mnt | refleksi 70/30 | apa AI kerjakan, apa keputusan manusia, bukti |

### Demo 1 — naif vs final (segmen 3)

```bash
php artisan concurrency:run --implementation=naive --requests=10 --stock=5
php artisan concurrency:run --implementation=final --requests=10 --stock=5
```

Yang dibaca: jumlah 201/409/500, stok akhir, jumlah sale/item, dan baris
invarian. Final: tepat 5 berhasil, sisanya 409, 0×500, stok 0, 5 sale/5 item.
Naif: menampilkan 500 dan/atau penjualan parsial (stok atau item tidak sinkron).

### Demo 2 — final menolak total (segmen 4)

Di UI kasir: tambah **Pensil 2B ×2** (stok 1) dan satu item lain, lalu **Bayar**.
Harapan: respons 409, item Pensil ditandai "diminta 2, tersedia 1", keranjang
tetap, stok item lain tidak berubah, tidak ada baris sale baru. Lalu
`php artisan demo:reset` untuk melanjutkan.

### Demo 3 — beban paralel (segmen 5)

```bash
php artisan concurrency:run --implementation=final --requests=20 --stock=5
mysql -u root koperasi_perf < tools/invariants.sql   # output kosong = bersih
```

Ringkasan yang ditampilkan: `201=5 409=15 500=0 stock=0 sales=5 items=5`,
invarian 0 baris. Jika menggunakan k6 (opsi B), jalankan
`k6 run tests/load/mixed.js` dan tunjukkan `server_error_5xx=0` plus
`docs/load/T-25.md`.

### Demo 4 — POS vs online (segmen 6)

Dua request paralel untuk produk dengan stok 1 (Pensil 2B), masing-masing qty 1:

```bash
TOKEN_KASIR=...   # dari POST /api/v1/login kasir@siven.com
TOKEN_ADMIN=...   # dari POST /api/v1/login admin@siven.com

curl -s -o /tmp/pos.json -w 'pos=%{http_code}\n' -X POST http://localhost:8000/api/v1/sales \
  -H "Authorization: Bearer $TOKEN_KASIR" -H 'Content-Type: application/json' \
  -d '{"items":[{"product_id":4,"quantity":1}]}' &

curl -s -o /tmp/online.json -w 'online=%{http_code}\n' -X POST http://localhost:8000/api/v1/online-orders \
  -H "Authorization: Bearer $TOKEN_ADMIN" -H 'Content-Type: application/json' \
  -d '{"items":[{"product_id":4,"quantity":1}]}' &

wait
```

Satu harus 201, satu 409; stok Pensil 0; tidak ada negatif. Jalankan ulang
setelah `demo:reset` untuk pengulangan. Bukti otomatis: `OnlineOrderContentionTest`
(5 iterasi, tepat satu menang, invarian bersih).

### Demo 5 — deadlock & keamanan (segmen 7)

```bash
php artisan concurrency:run --deadlock
php artisan test --filter=AuthorizationTest
php artisan test --filter=CheckoutErrorMappingTest
```

Cabang uji per-item (tanpa order/ksort, retries=1) menghasilkan 1213 pada
beberapa request; setelah dipulihkan ke cabang final (single query terurut +
ksort, retries=3), 200 pasangan/400 worker: 400 OK, 0×500, invarian 0. Tes
otorisasi menunjukkan 401/403/IDOR tertangani. Catatan teknis: single-query PK
tanpa orderBy tidak reproduksi 1213 di MariaDB 10.4 (lock efek urutan id), jadi
bukti 1213 memakai cabang uji per-item; production memakai query terurut.

## Rencana cadangan

1. Live gagal: putar rekaman layar cadangan (siap sebelum presentasi).
2. Tunjukkan log/tangkapan layar tes dan jalankan `php artisan test` di terminal.
3. Jika koneksi/UI bermasalah: demo harness `concurrency:run` (terminal saja)
   dan tunjukkan `docs/load/T-25.md`, `docs/E2E-T-34.md`,
   `docs/perf/EXPLAIN.md`.
4. Pastikan rekaman cadangan + tangkapan layar hasil EXPLAIN/beban ada di
   perangkat dan akun demo tidak memakai rahasia asli.

## Latihan (minimal 2× dengan timer)

Lakukan siklus penuh `demo:reset` → segmen 3 → 4 → 5 → 6 minimal dua kali,
mencatat durasi tiap segmen di `docs/presentation/practice-log.md`. Target:
total ±14 menit, segmen 3–5 tidak lebih dari 7 menit, dan tidak ada perintah
yang perlu diulang lebih dari satu kali.