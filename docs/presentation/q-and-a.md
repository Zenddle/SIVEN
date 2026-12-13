# Bank pertanyaan & jawaban singkat (T-37)

Berdasarkan `TASKS.md` §7. Jawaban merujuk dokumen/kartu; siap dijelaskan tanpa
membuka dokumen.

1. **Mengapa seluruh keranjang harus satu transaksi?**
   Atomicity: bila item 1–3 sudah terpotong dan item 4 gagal, versi tanpa transaksi
   meninggalkan data berantakan. Satu `DB::transaction` memastikan semua atau
   tidak ada (ARCH §6.1–6.2; TC-02). Bukti: versi naif parsial, final 0 baris berubah.

2. **Mengapa mengunci semua produk berurutan berdasarkan id?**
   Dua keranjang yang berisi produk yang sama dalam urutan berbeda dapat saling
   menunggu (deadlock). `WHERE id IN (...) ORDER BY id FOR UPDATE` + `ksort`
   membuat urutan kunci konsisten (ADR-02; ARCH §6.5). Bukti EC-04: cabang rapuh
   menimpa 1213, final 0×500 pada 200 pasangan/400 worker.

3. **Apa beda `SELECT … FOR UPDATE` dan `SELECT` biasa di REPEATABLE READ?**
   Locking read membaca versi terbaru dan mengunci baris; SELECT biasa membaca
   snapshot dan tidak mencegah modifikasi (ARCH §6.6). Karena itu stok dibaca
   setelah lock, lalu update bersyarat.

4. **Mengapa perlu update bersyarat padahal sudah ada lock?**
   Lapisan pertahanan kedua dan bukti konkurensi: `UPDATE … SET stock = stock - ?
   WHERE id = ? AND stock >= ?`, lalu cek affected rows. Jika 0, batalkan
   (ARCH §6.2; ADR-03). Lock melindungi dari pembacaan/kunci lain; update bersyarat
   mencegah oversell bila ada asumsi yang salah.

5. **Mengapa perlu `CHECK (stock >= 0)` jika kode sudah memeriksa?**
   Pagar terakhir dari jalur apa pun, termasuk bug, SQL manual, atau service lain
   (ADR-04; TC-18). Error 3819 dipetakan ke 409 + log peringatan (T-20).

6. **Kenapa tidak optimistic locking?**
   Retry optimistic banyak pada kontensi tinggi dan keranjang multi-item lebih
   kompleks; pessimistic dengan urutan kunci deterministik lebih mudah ditunjukkan
   bebas deadlock (ARCH §6.8). Retry deadlock tetap ada (≤3) lalu 503 `TRY_AGAIN`.

7. **Bagaimana membuktikan tidak ada stok negatif setelah beban?**
   Empat/satu lima query invarian di `tools/invariants.sql` (stok negatif, selisih
   ledger, total sale vs item, item sale tanpa mutasi, sale tanpa item) harus 0 baris.
   Dipakai setelah setiap tes konkurensi dan setelah k6 (TC-19; T-23).

8. **Bagaimana tes konkurensimu benar-benar paralel?**
   Bukan `artisan serve` tunggal (satu request saat ini). Dipakai 4 worker +
   proxy (opsi B k6) atau proses PHP paralel langsung ke service (opsi A) dengan
   commit nyata di `koperasi_test`, tanpa `RefreshDatabase` (ARCH §13.2; T-17).
   Versi naif terbukti gagal dulu agar harness tidak lolos palsu.

9. **Apa yang terjadi jika dua checkout klik ganda?**
   Dua request independen dapat menjadi dua penjualan; UI menonaktifkan tombol
   saat request dan menguji klik ganda (EC-11, TC-25). Idempotency key belum
   dikerjakan (ADR-10, luar cakupan basic); dikelola di sisi UI.

10. **Bagaimana mencegah harga dimanipulasi klien?**
    Harga dan total dihitung ulang dari DB (`Money`/bcmath), harga klien diabaikan;
    harga/unit dan subtotal di-snapshot di `sale_items` (BR-03/BR-05; TC-06).
    Tes: harga DB berubah antar transaksi menghasilkan total sesuai DB.

11. **Mengapa stok tidak boleh diubah lewat update produk?**
    Satu jalur tulis stok lewat Service + `stock_movements`, agar ledger dan
    audit tetap lengkap; `stock` dilarang di `PUT`/`$fillable` (ADR-07, BR-12,
    SEC-05). Tes mass assignment dan `stock` pada PUT → 422.

12. **Bagaimana mencegah kasir melihat penjualan kasir lain?**
    `SalePolicy::view` + filter `user_id` saat kasir; tes IDOR (TC-15, SEC-06).
    Admin melihat semua; rute tetap dilindungi middleware role di server.

13. **Mengapa uang tidak memakai float?**
    Galat pembulatan biner; uang disimpan `DECIMAL`, dikirim string, dan dihitung
    dengan bcmath (`Money`) (BR-04, RULES §4, ADR-06; TC-01 desimal).

14. **Apa peran AI dan peranmu?**
    AI membuat scaffolding (70%) dan menggerakkan kartu; manusia memutuskan
    arsitektur, mereview baris demi baris transaksi/keamanan, dan membuktikan
    dengan tes (REQ §2, TASKS §1). Contoh kesalahan AI dan perbaikannya ada di
    §9.3 (mis. transaksi per item, float, pemetaan 403).

15. **Apa yang AI salah kerjakan dan bagaimana menemukannya?**
    Transaksi per item pada versi naif (dibenarkan sengaja sebagai banding),
    pemetaan error/403 yang kurang tepat, dan bug UI logout/stok lama yang
    ditemukan lewat E2E (T-34, §9.2/§9.3). Temuan melalui tes dan pengujian manual,
    bukan tebak.

16. **Bagaimana memastikan dokumen konteks tidak berbohong?**
    T-35 menyelaraskan DDL/indeks, endpoint, kode error, konfigurasi, dan struktur
    folder dengan kode aktual; perubahan perilaku memeriksa `REQUIREMENTS.md`/
    `ARCHITECTURE.md` dan tes terkait (NFR-09). Log audit di §9.2.

17. **Bagaimana menangani deadlock yang tetap terjadi?**
    Retry ≤ 3 (`deadlock_retries`) dengan jeda/backoff; jika masih gagal atau lock
    timeout → 503 `TRY_AGAIN` dengan log dan request id (T-20; ARCH §7.2). Klien
    menampilkan "coba lagi" dan tidak mengosongkan keranjang.

18. **Bagaimana performa query kritis?**
    Indeks tepat + `EXPLAIN` pada data besar (10.000/20.000): Q1 `ref`
    `idx_products_active_name`, Q2/Q3 indeks `transactions_*`/`idx_sales_created`,
    Q4 unik `sale_items` + PK produk, Q5 `idx_sm_product_created`; tanpa `ALL`/
    filesort (T-26, TC-24, `docs/perf/EXPLAIN.md`).