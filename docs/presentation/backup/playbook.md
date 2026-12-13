# Playbook cadangan presentasi (T-37/T-38)

Jika demo langsung gagal, jalankan urutan ini di terminal. Semua perintah
memakai `C:/php85/php` (PHP 8.5.11) karena composer mensyaratkan PHP >= 8.4.1.

## 1. Reset keadaan terkenal

```
cd /d/SIVEN
C:/php85/php artisan demo:reset
```

Hasil: `migrate:fresh --seed`, SKU-004 (Pensil 2B) stok 1, sales 0.
Perwaktu: sekitar 5–6 detik.

## 2. Tunjukkan versi naif gagal

```
C:/php85/php artisan concurrency:run --naive --requests=20 --stock=5
```

Hasil yang diharapkan: `201=5 409=12 500=3`, stok 0, sales 20, item 5
(transaksi parsial/oversell), lalu `HARNESS VALID` untuk mode final.

## 3. Tunjukkan versi final menolak total

```
C:/php85/php artisan concurrency:run --both --requests=20 --stock=5
```

Hasil yang diharapkan:

```
final: contention 201=5 409=15 500=0 stock=0 sales=5 items=5
       atomicity 409=1 stock=10 sales=0 items=0
naive: 201=5 409=12 500=3 stock=0 sales=20 items=5
       atomicity 409=1 stock=9 sales=1 items=1
HARNESS VALID
```

## 4. Pemeriksa invarian

```
C:/xampp/mysql/bin/mysql.exe -uroot koperasi_perf < tools/invariants.sql
```

Tidak ada baris output = invarian 1–4 bersih.

## 5. Bukti cadangan

- `explain.html` / `explain.txt`: hasil EXPLAIN Q1–Q5 dan penyelasan indek.
- `load.html` / `load.txt`: hasil beban k6 dan latihan konkurensi.
- `explain.png` / `load.png`: tangkapan layar hasil yang sama (dari txt).
- `demo-recording.mp4`: rekaman layar 70 detik dari `demo:reset` + `concurrency:run --both`.
- `tmp-run-1.log` dan `tmp-run-2.log`: output dua latihan penuh.

Jika file gambar/video rusak, tampilkan `explain.html`/`load.html` di
browser dan jalankan ulang perintah di atas; log di `tmp-run-*.log` tetap
berbukti.

## 6. Koneksi dan instalasi

Server demo berjalan di `localhost:8081`–`8084` (empat worker) dan proxy
`localhost:8090`. Klien dev di `localhost:5173`. Untuk perangkat lain,
gunakan checkout tag `v1.0-final`, `composer install`, salin `.env` dari
`.env.example`, jalankan `php artisan migrate:fresh --seed`, lalu
`C:/php85/php artisan serve --port=8081`.