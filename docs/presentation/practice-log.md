# Log latihan presentasi (T-37)

Dua latihan penuh dengan penghitung waktu, menggunakan `php artisan demo:reset`
lalu `php artisan concurrency:run --both --requests=20 --stock=5`.
Semua perintah keluar 0; hasil harness sama di kedua latihan.

| Latihan | Waktu `demo:reset` | Waktu harness | Total | Hasil |
|---|---:|---:|---:|---|
| 1 | 5 s | 30 s | ~35 s | final 5×201/15×409/0×500, stok 0, 5 sale/5 item; naive 5/12/3 dengan sales 20 & item 5 (parsial/oversell); `HARNESS VALID` |
| 2 | 6 s | 36 s | ~42 s | identik: final 5/15/0; naive 5/12/3, sales 20, item 5; `HARNESS VALID` |

Catatan:
- `demo:reset` memakai `migrate:fresh --seed` + menetapkan SKU-004 (Pensil 2B) ke stok 1; sekitar 5–6 detik.
- Harness `--both` memakai `koperasi_test` dan memeriksa invarian; tidak ada baris invarian yang tercetak.
- Durasi sesi demo (segmen 3–5) jauh di bawah target 7 menit; tidak ada perintah yang perlu diulang lebih dari satu kali.
- Bukti mentah: `tmp-run-1.log`, `tmp-run-2.log` (dapat dihapus setelah arsip).