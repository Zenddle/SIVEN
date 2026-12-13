# Harness konkurensi (T-17/T-18)

Perintah ini memakai database uji `koperasi_test` dan **bukan** `RefreshDatabase`:
ia mereset/migrate/seed, lalu meluncurkan proses PHP paralel yang masing-masing
memiliki koneksi DB sendiri dan commit sungguhan.

## Perintah

```bash
php artisan concurrency:run --both --requests=20 --stock=5
```

Opsi:

- `--implementation=final|naive` — jalankan salah satu versi.
- `--both` — jalankan final lalu naif, reset antara kedua fase, dan evaluasi.
- `--requests=20` — jumlah request paralel pada skenario kontensi.
- `--stock=5` — stok produk uji pada skenario kontensi.
- `--database=koperasi_test` — database uji; perintah menolak database lain.

Dua fase:

1. `contention`: 20 request paralel, 1 item qty 1, stok 5. Final harus 5×201,
   15×409, 0×500, stok 0, 5 sale, 5 sale item.
2. `atomicity`: 1 request 2 item (P1 stok 10, P2 stok 0). Final harus 409 dengan
   P1 tetap 10 dan tanpa sale/item; naif harus meninggalkan P1 9, sale 1, item 1.

Hasil 2026-12-12:

```text
final:   contention 201=5 409=15 500=0 stock=0 sales=5 items=5 | atomicity 409=1 stock_p1=10 sales=0 items=0
naive:   contention 201=5 409=11 500=4 stock=0 sales=20 items=5 | atomicity 409=1 stock_p1=9 sales=1 items=1
HARNESS VALID: final benar dan naif gagal all-or-nothing.
```

Catatan: opsi A (proses paralel ke service, bukan HTTP multi-worker/k6) untuk bukti
deadlock 1213 dan atomicity. Opsi B (HTTP multi-worker/k6) sudah diterapkan untuk
T-25 — lihat `docs/load/T-25.md` dan `tests/load/mixed.js`: 4 worker `php artisan serve`
(8081–8084) + proxy round-robin (`PORT=8090 node tests/load/proxy.cjs`), lalu k6
220 request campuran (120 checkout, 40 stock-in, 60 baca produk) → 0 error 5xx,
invarian 0 baris, `Threads_connected` 1 pasca-beban.