# RULES.md — Smart Koperasi System

| | |
|---|---|
| **Versi dokumen** | 1.0 |
| **Terakhir diperbarui** | 2026-12-09 |
| **Terkait** | `REQUIREMENTS.md` (APA), `ARCHITECTURE.md` (BAGAIMANA), `TASKS.md` (URUTAN) |

> Standar yang **wajib** dipatuhi oleh setiap kode yang dihasilkan, baik oleh manusia maupun AI: standar Clean Code, aturan ACID, penamaan, dan konvensi spesifik proyek.
> Jika permintaan dalam prompt bertentangan dengan dokumen ini, **dokumen ini menang**. Jika dokumen ini sendiri keliru, perbaiki dokumennya dulu, bukan dilanggar diam-diam.

**Kata kunci:** **WAJIB** = tidak boleh dilanggar. **DILARANG** = tidak boleh dilakukan. **SEBAIKNYA** = dianjurkan kuat, pelanggaran harus punya alasan tertulis.

---

## 1. Aturan Khusus untuk AI (Kontrak Prompting)

### 1.1 Sebelum menulis kode
1. **WAJIB** membaca `REQUIREMENTS.md`, `ARCHITECTURE.md`, dan `RULES.md`; baca bagian `TASKS.md` yang relevan.
2. Kerjakan **satu tugas dari `TASKS.md` per sesi**. DILARANG mengerjakan tugas lain "sekalian".
3. Nyatakan ulang tugas dalam satu kalimat dan sebutkan ID kebutuhan yang dipenuhi (`FR/BR/EC/SEC`).

### 1.2 Saat menulis kode
4. DILARANG mengubah skema database, kontrak API, atau struktur folder **tanpa** memperbarui `ARCHITECTURE.md` pada perubahan yang sama.
5. DILARANG **mengarang** tabel, kolom, endpoint, atau kode error yang tidak tercantum di `ARCHITECTURE.md`.
6. Untuk checkout dan mutasi stok, **WAJIB** mengikuti persis alur `ARCHITECTURE.md` §6.
7. DILARANG menambah library/dependensi baru tanpa menyebut alasan dan alternatif bawaan yang sudah dipertimbangkan.
8. DILARANG menulis ulang atau "merapikan" file di luar cakupan tugas.
9. **Stok hanya boleh berubah lewat `CheckoutService` dan `StockService`** (juga `ProductService::create` untuk stok awal). DILARANG `$product->stock = …`, `increment/decrement` langsung, atau `update(['stock' => …])` di tempat lain.

### 1.3 Berhenti dan bertanya jika
- Persyaratan ambigu atau saling bertentangan antar dokumen.
- Tugas memerlukan perubahan skema/kontrak yang belum terdokumentasi.
- Ada dorongan untuk melonggarkan aturan ACID/keamanan agar "lebih mudah".

### 1.4 Format jawaban AI yang diharapkan
```
1. Ringkasan tugas (1 kalimat) + ID kebutuhan yang dipenuhi
2. Daftar file yang dibuat/diubah
3. Kode
4. Tes yang ditambahkan dan cara menjalankannya
5. Asumsi yang dibuat
6. Risiko/hal yang harus saya review manual (terutama transaksi, lock, otorisasi)
```

### 1.5 Prinsip tanggung jawab
> "AI membantu Anda mengetik lebih cepat, namun Anda yang bertanggung jawab atas integritas sistem."
> Tidak ada kode AI yang masuk ke `main` tanpa dibaca, dijalankan, dan dipahami (lihat §15).

---

## 2. Aturan ACID, Konkurensi, dan Rollback (Prioritas Tertinggi)

| ID | Aturan |
|---|---|
| **R-ACID-01** | Seluruh checkout (hitung, simpan penjualan, kurangi stok, catat mutasi) **WAJIB** dalam **satu** transaksi (`DB::transaction`). DILARANG satu transaksi per item. |
| **R-ACID-02** | DILARANG pola "cek stok lalu tulis" di luar transaksi atau tanpa lock (TOCTOU). |
| **R-ACID-03** | Semua baris produk dalam keranjang **WAJIB** dikunci dengan `lockForUpdate()` **sekaligus di awal transaksi**, dengan `orderBy('id')` ascending. |
| **R-ACID-04** | DILARANG mengunci produk satu per satu mengikuti urutan keranjang (penyebab deadlock). Urutan lock selalu `id` naik, di semua alur multi-baris. |
| **R-ACID-05** | Pengurangan stok **WAJIB** memakai update bersyarat (`… SET stock = stock - ? WHERE id = ? AND stock >= ?`). Jika `affected rows <> 1`, lempar exception → rollback. |
| **R-ACID-06** | DILARANG menangkap exception di dalam closure transaksi lalu melanjutkan seolah berhasil (*swallow exception*). Exception **harus keluar** dari closure agar rollback terjadi. |
| **R-ACID-07** | Validasi keranjang **WAJIB** mengumpulkan **semua** item bermasalah sebelum menolak, agar kasir melihat seluruh masalah sekaligus. |
| **R-ACID-08** | Transaksi **WAJIB pendek**: tanpa `sleep`, panggilan HTTP, I/O file, atau pekerjaan berat di dalamnya. |
| **R-ACID-09** | Constraint database (`CHECK`, `UNIQUE`, `FOREIGN KEY`, `NOT NULL`) **WAJIB** ada sebagai lapis terakhir; jangan hanya mengandalkan validasi aplikasi. |
| **R-ACID-10** | Pemetaan error: 1213 → retry ≤ 3× lalu 503 `TRY_AGAIN`; 1205 → 503 `TRY_AGAIN`; 3819 pada `chk_products_stock` → 409 + log peringatan. **Tidak boleh bocor sebagai 500.** |
| **R-ACID-11** | Semua tabel **WAJIB** engine **InnoDB**; MySQL **≥ 8.0.16** agar CHECK ditegakkan. |
| **R-ACID-12** | Setiap perubahan stok **WAJIB** disertai baris `stock_movements` dalam **transaksi yang sama**. |
| **R-ACID-13** | Stok hanya berubah lewat Service (lihat §1.2 poin 9). |
| **R-ACID-14** | DILARANG `SELECT` biasa atas stok sebelum `FOR UPDATE` di transaksi yang sama untuk dasar keputusan (jebakan snapshot REPEATABLE READ). Pakai nilai dari hasil `FOR UPDATE`. |
| **R-ACID-15** | Retry hanya untuk deadlock dan **terbatas** (default 3). DILARANG loop retry tak terbatas. |
| **R-ACID-16** | Pesanan online **WAJIB** memakai `CheckoutService` yang sama dengan POS (hanya `channel` yang berbeda). DILARANG menduplikasi logika. |
| **R-ACID-17** | Setiap perubahan yang menyentuh jalur stok **WAJIB** diuji ulang dengan tes rollback dan konkurensi (§12). |

---

## 3. Aturan Keamanan & Otorisasi (bagian dari The 30%)

| ID | Aturan |
|---|---|
| **R-SEC-01** | Semua route kecuali `/auth/login` **WAJIB** di grup `auth:sanctum`. |
| **R-SEC-02** | Otorisasi diperiksa **di server**: role (middleware) **dan** kepemilikan (Policy/Service). Menyembunyikan tombol di UI bukan kontrol keamanan. |
| **R-SEC-03** | Password di-hash (bcrypt/argon2); DILARANG disimpan, dicatat di log, atau dikirim dalam respons. Model `User` memakai `$hidden = ['password']`. |
| **R-SEC-04** | Model **WAJIB** memakai `$fillable` eksplisit. DILARANG `$guarded = []`. `stock` **tidak boleh** ada di `$fillable` `Product`; `role` tidak boleh dapat diisi dari input. |
| **R-SEC-05** | DILARANG menyusun SQL dengan penggabungan string/interpolasi. Gunakan binding (`?` atau named). |
| **R-SEC-06** | Setiap input **WAJIB** divalidasi lewat `FormRequest` sesuai REQ §11, termasuk tipe, rentang, dan panjang. |
| **R-SEC-07** | Respons memakai API Resource; DILARANG mengembalikan model mentah (`return $model`) yang dapat membocorkan field. |
| **R-SEC-08** | Cegah IDOR: query data milik pengguna **WAJIB** difilter pemilik atau dilindungi Policy. Kasir tidak boleh melihat penjualan kasir lain. |
| **R-SEC-09** | Login dibatasi laju; pesan gagal login **generik**. |
| **R-SEC-10** | Rahasia hanya di `.env`; `.env` di `.gitignore`; sediakan `.env.example` tanpa nilai asli. |
| **R-SEC-11** | CORS hanya untuk origin yang sah. |
| **R-SEC-12** | Frontend DILARANG memakai `v-html` untuk data dari pengguna/API. |
| **R-SEC-13** | Aksi sensitif (stok masuk, penyesuaian, ubah harga, nonaktifkan produk, pesanan online) **WAJIB** meninggalkan jejak pelaku dan waktu. |
| **R-SEC-14** | `APP_DEBUG=false` pada demo akhir; tidak ada stack trace ke klien. |

---

## 4. Aturan Uang & Perhitungan

1. Nilai uang di database memakai `DECIMAL`; **DILARANG** `FLOAT`/`DOUBLE`.
2. Di PHP, perhitungan uang memakai **`bcmath`** (`bcmul`, `bcadd`) dengan skala 2, melalui helper `App\Support\Money`. DILARANG operator `*` `+` pada float untuk uang.
3. API mengirim dan menerima uang sebagai **string desimal** (`"5000.00"`).
4. **Harga dan total selalu dihitung server** (BR-03). Field `price`/`total` dari klien diabaikan.
5. `sale_items.unit_price` adalah **snapshot** harga saat transaksi.
6. Di klien, total perkiraan memakai integer sen atau library desimal; tampilkan dengan `Intl.NumberFormat('id-ID')`.

---

## 5. Konvensi Penamaan

| Objek | Konvensi | Contoh |
|---|---|---|
| Tabel DB | snake_case, jamak | `sale_items`, `stock_movements` |
| Kolom DB | snake_case | `unit_price`, `stock_after` |
| Nama constraint/indeks | prefiks `pk_`/`uq_`/`idx_`/`fk_`/`chk_` | `uq_products_sku`, `chk_products_stock` |
| Class PHP | PascalCase | `CheckoutService` |
| Method/variabel PHP | camelCase | `collectProblems()`, `$productIds` |
| Konstanta PHP/JS | UPPER_SNAKE_CASE | `MAX_CART_LINES` |
| Model | singular PascalCase | `Product`, `SaleItem` |
| Controller | `NamaResourceController` | `SaleController` |
| FormRequest | `AksiNamaRequest` | `CheckoutRequest` |
| Policy | `NamaPolicy` | `SalePolicy` |
| Exception | `NamaException` | `CheckoutRejectedException` |
| Route (URL) | kebab-case, jamak | `/online-orders`, `/stock-movements` |
| Komponen Vue | PascalCase | `CartPanel.vue` |
| File JS/composable | camelCase | `errorMapper.js`, `useCart` |
| Variabel/fungsi JS | camelCase | `addToCart()` |
| Boolean | awalan `is`/`has`/`can` | `isActive`, `hasProblems` |
| Kode error API | UPPER_SNAKE_CASE | `CHECKOUT_REJECTED` |
| Branch git | `feat/…`, `fix/…`, `docs/…`, `test/…` | `feat/checkout-service` |
| Bahasa | Kode, nama, komentar teknis: **Inggris**. Teks UI dan pesan error ke pengguna: **Indonesia** | |

**Hindari** singkatan samar (`prd`, `tmp`, `data2`), nama generik (`handle()`, `process()`), dan nama yang berbohong (fungsi `getX` yang mengubah data).

---

## 6. Standar Clean Code

| ID | Aturan |
|---|---|
| **R-CC-01** | **Controller tipis**: terima request tervalidasi → panggil Service → kembalikan Resource. Tidak ada logika bisnis atau query kompleks di controller. |
| **R-CC-02** | Logika bisnis ada di `Services/`; Model hanya struktur, relasi, scope, cast. |
| **R-CC-03** | **Satu fungsi = satu tanggung jawab**; target ≤ 30 baris. Class ≤ 300 baris. |
| **R-CC-04** | Gunakan *early return* untuk mengurangi nesting (maks. 3 level). |
| **R-CC-05** | Tidak ada angka/string ajaib: gunakan `config/koperasi.php`, konstanta, atau enum. |
| **R-CC-06** | PHP: `declare(strict_types=1);`, type hint dan return type pada semua method publik, `final` untuk Service. |
| **R-CC-07** | Dependensi disuntikkan lewat constructor (DI); hindari state global/static. |
| **R-CC-08** | Komentar menjelaskan **mengapa**, bukan **apa**. Bagian lock, transaksi, dan urutan lock **WAJIB** diberi komentar alasan. |
| **R-CC-09** | DILARANG meninggalkan kode mati, kode yang di-comment, `dd()`, `dump()`, `var_dump`, `console.log`. |
| **R-CC-10** | `TODO` hanya boleh dengan ID tugas (`TODO(T-23): …`). |
| **R-CC-11** | DRY secukupnya: duplikasi ≥ 3 kali diekstrak; jangan membuat abstraksi prematur (YAGNI). |
| **R-CC-12** | Gunakan exception domain yang spesifik; DILARANG `catch (\Exception $e) {}` kosong. |
| **R-CC-13** | Tidak ada logika bisnis di migrasi, seeder produksi, atau komponen Vue. |
| **R-CC-14** | Format otomatis: **Laravel Pint** (PSR-12), **ESLint + Prettier**. Lint **WAJIB** bersih sebelum commit. |
| **R-CC-15** | Satu perubahan = satu tujuan; hindari commit "campur aduk". |

---

## 7. Konvensi Backend (Laravel / MVC)

1. **Struktur** sesuai `ARCHITECTURE.md` §5.1. Tidak ada folder baru tanpa memperbarui dokumen.
2. **Route**: nama kebab-case, jamak; middleware `auth:sanctum`, `role:admin`, `throttle` dipasang eksplisit di grup route.
3. **FormRequest** untuk setiap endpoint tulis dan setiap endpoint dengan query parameter; aturan `prohibited` untuk `stock` pada update produk.
4. **API Resource** untuk setiap bentuk respons; uang sebagai string.
5. **Policy** untuk otorisasi kepemilikan (`SalePolicy`); middleware `EnsureRole` untuk role.
6. **Eager loading** (`with`) untuk relasi yang ditampilkan; `lazy loading` dicegah (`Model::preventLazyLoading()` di non-produksi).
7. **Config**: konstanta bisnis di `config/koperasi.php`, bukan hardcode.
8. **Exception Handler** adalah satu-satunya tempat yang memetakan exception → respons error seragam.
9. **Request ID**: middleware `RequestId` menambahkan `X-Request-Id` dan menyertakannya di log serta respons error.
10. **Transaksi**: hanya di `Services/`. Controller/Model DILARANG membuka transaksi.

---

## 8. Konvensi Frontend (Vue 3)

1. Gunakan **Composition API** dengan `<script setup>`.
2. **Tidak ada logika bisnis** di komponen; logika di store/composable/service.
3. Komponen **kecil** dan tunggal tujuan; props bertipe dan *emits* dideklarasikan.
4. **Komponen DILARANG memanggil Axios langsung**; semua lewat `services/`.
5. State keranjang **hanya** di Pinia store `cart`. Keranjang bukan sumber kebenaran stok/harga.
6. Semua error dipetakan oleh `utils/errorMapper.js` menjadi objek seragam; pesan UI berbahasa Indonesia.
7. Tombol aksi yang memanggil API **WAJIB** nonaktif selama request berjalan (cegah klik ganda).
8. Saat 409 pada checkout: **pertahankan keranjang**, tandai item bermasalah, muat ulang stok.
9. `v-for` selalu punya `:key` yang stabil; tombol punya `type`; input punya `label`.
10. DILARANG `v-html` untuk data pengguna. Token tidak dicatat ke konsol.
11. Format mata uang lewat util tunggal (`utils/money.js`).
12. Layout responsif ≥ 360 px; status loading, kosong, dan error selalu ditampilkan.

---

## 9. Aturan Database & Migrasi

1. **Satu migrasi per perubahan**. DILARANG mengedit migrasi yang sudah dijalankan/di-commit; buat migrasi baru.
2. Setiap migrasi mengimplementasikan `down()` yang benar.
3. Semua constraint dan indeks diberi **nama eksplisit** sesuai konvensi §5.
4. `CHECK` ditambahkan lewat `DB::statement` bila builder tidak mendukung; verifikasi dengan `SHOW CREATE TABLE`.
5. Setelah `migrate`, **WAJIB** membuktikan constraint bekerja (mis. `UPDATE products SET stock = -1` ditolak, TC-18).
6. Seeder **idempoten** dan konsisten: stok awal > 0 selalu diiringi mutasi `initial`.
7. DILARANG mengubah data stok lewat SQL manual di luar tes dan skrip resmi (merusak invarian 2).
8. Foreign key tanpa aksi cascade; penghapusan fisik data transaksi dilarang (BR-10).

---

## 10. Aturan Kontrak API

1. REST: nama sumber daya jamak; aksi non-CRUD sebagai sub-resource atau `PATCH` (`/products/{id}/deactivate`).
2. Status HTTP sesuai katalog `ARCHITECTURE.md` §7.1; DILARANG mengembalikan 200 untuk kegagalan.
3. Bentuk sukses `{ "data": … }`; daftar `{ "data": [], "meta": {…} }`; error `{ "error": { code, message, request_id, details? } }`.
4. Uang sebagai string desimal; waktu ISO 8601 UTC.
5. Daftar **wajib** berpaginasi (maks. 100).
6. Respons tidak memuat `password`, `remember_token`, atau detail internal.
7. Perubahan kontrak ⇒ perbarui `ARCHITECTURE.md` §9 dan tes terkait **dalam commit yang sama**.

---

## 11. Penanganan Error & Logging

1. Error domain memakai exception spesifik; Handler memetakannya ke kode di katalog.
2. **Tidak ada 500** untuk kondisi yang dapat diprediksi (stok kurang, validasi, otorisasi, deadlock, timeout).
3. Pesan kepada pengguna: jelas, berbahasa Indonesia, tanpa detail teknis.
4. Log **terstruktur** dengan `request_id`, level `info`/`warning`/`error`.
5. **Dicatat:** login gagal (tanpa password), checkout ditolak (kode alasan), retry deadlock, lock timeout, pelanggaran CHECK, aksi admin sensitif.
6. **DILARANG dicatat:** password, token, `APP_KEY`, isi `.env`, data pribadi yang tidak perlu.
7. Error yang tak terduga dicatat lengkap di log server tetapi hanya `INTERNAL_ERROR` + `request_id` yang dikirim ke klien.

---

## 12. Aturan Pengujian

| ID | Aturan |
|---|---|
| **R-TEST-01** | Setiap fitur backend punya minimal satu tes sukses dan satu tes gagal. |
| **R-TEST-02** | Tes **WAJIB** untuk seluruh EC-01 s.d. EC-19 sesuai matriks TC-01…TC-25 di `REQUIREMENTS.md` §12. |
| **R-TEST-03** | **Tes ditulis lebih dulu** untuk bagian The 30%: buktikan versi naif **gagal**, baru implementasi final. |
| **R-TEST-04** | Tes rollback **WAJIB** memeriksa bahwa stok semua produk, `sales`, `sale_items`, dan `stock_movements` **tidak berubah** setelah penolakan. |
| **R-TEST-05** | Tes konkurensi **WAJIB** memakai **database uji khusus** dengan data yang di-*commit* sungguhan. **DILARANG** `RefreshDatabase`/`DatabaseTransactions` pada tes konkurensi. |
| **R-TEST-06** | Tes konkurensi HTTP **WAJIB** memakai server **multi-worker**; `php artisan serve` satu-thread **tidak valid** (hasil lolos palsu). |
| **R-TEST-07** | Setelah **setiap** tes konkurensi, jalankan **4 invarian** (`ARCHITECTURE.md` §4.5); semua harus 0 baris. |
| **R-TEST-08** | Tes fault injection (EC-05) memakai titik injeksi yang hanya aktif di lingkungan tes. |
| **R-TEST-09** | Throttle dinaikkan/dinonaktifkan di `.env.testing` agar tidak mengaburkan hasil beban. |
| **R-TEST-10** | Tes **deterministik**: data awal dikenal, tidak bergantung urutan tes lain. |
| **R-TEST-11** | Setiap bug yang ditemukan **WAJIB** dibuatkan tes regresi. |
| **R-TEST-12** | Semua tes dapat dijalankan ulang dengan perintah yang tercantum di `README.md`. |
| **R-TEST-13** | Tugas dianggap selesai hanya bila tes terkait **lolos**. |
| **R-TEST-14** | Pada versi `v0-naive`, celah balapan boleh dilebarkan dengan `usleep(50000)`; **hanya** di versi naif untuk demo. |

**Pola nama tes (Pest):** `it('rolls back the whole cart when one item is out of stock')`. Struktur Arrange–Act–Assert.

---

## 13. Aturan Git & Repositori

1. Repositori GitHub khusus proyek ini; **kerja individu** (riwayat commit mencerminkan pengerjaan bertahap).
2. **Commit kecil dan sering**: satu commit = satu perubahan logis.
3. Format pesan (Conventional Commits): `feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`; contoh `feat(checkout): lock products in id order`.
4. Branch utama `main`; kerja fitur di `feat/nama-fitur` (opsional untuk individu) dan digabung setelah tes lolos.
5. **DILARANG** commit: `.env`, `vendor/`, `node_modules/`, file build, kredensial, token, dump DB berisi data sensitif.
6. `.gitignore` **WAJIB** mencakup `.env`, `.env.testing`, `vendor/`, `node_modules/`, `dist/`, `storage/*.key`, `*.log`.
7. **Tag** penting: `v0-naive` (checkout naif untuk demo), `v1.0-final` (rilis akhir).
8. DILARANG `git push --force` ke `main`.
9. Empat dokumen Markdown berada di **root repository** dan di-commit bersama kode yang mengubahnya.
10. Sebelum pindah perangkat: `git push`; saat mulai kerja: `git pull`.

---

## 14. Aturan Dokumentasi

1. **README.md** WAJIB memuat: deskripsi proyek, prasyarat (versi PHP/Node/MySQL), langkah instalasi server dan klien, cara menjalankan, **cara menjalankan tes (termasuk konkurensi)**, akun demo, struktur folder ringkas, tautan ke empat dokumen konteks.
2. Method publik di Service diberi docblock (tujuan, bentuk array, exception yang mungkin dilempar).
3. **Sinkronisasi dokumen:** setiap perubahan skema/endpoint/kode error memperbarui `ARCHITECTURE.md`; perubahan perilaku/aturan memperbarui `REQUIREMENTS.md`.
4. Keputusan arsitektur baru dicatat di `ARCHITECTURE.md` §15 (ADR).
5. Catatan masalah dan keputusan selama pengerjaan dicatat di `TASKS.md` §9.

---


> Audit final 2026-12-13: seluruh butir §15 dan §16 diaudit terhadap kode, tes, dan log (lihat TASKS.md §9.2).

## 15. Checklist Review Keluaran AI (WAJIB sebelum menerima kode)

**Transaksi dan konkurensi**
- [x] Seluruh checkout dalam **satu** `DB::transaction`?
- [x] Produk dikunci dengan `lockForUpdate()` + `orderBy('id')` **sekaligus di awal**?
- [x] Update stok memakai kondisi `AND stock >= ?` dan memeriksa `affected rows`?
- [x] Tidak ada `try/catch` yang menelan exception di dalam transaksi?
- [x] Mutasi stok dicatat di transaksi yang sama?
- [x] Tidak ada `SELECT` stok biasa sebelum `FOR UPDATE` untuk dasar keputusan?
- [x] Produk duplikat di keranjang digabung sebelum validasi?

**Keamanan**
- [x] Route dilindungi `auth:sanctum`, role, dan Policy kepemilikan?
- [x] Input divalidasi lewat FormRequest; `stock` tidak dapat diisi lewat update produk?
- [x] Harga/total dari klien diabaikan?
- [x] Tidak ada SQL dengan interpolasi string?
- [x] Respons memakai Resource (tanpa field sensitif)?

**Kualitas**
- [x] Controller tipis; logika di Service?
- [x] Uang memakai `DECIMAL`/bcmath/string?
- [x] Tidak ada N+1; daftar berpaginasi?
- [x] Tidak ada angka ajaib, kode mati, atau debug tertinggal?
- [x] Penamaan sesuai §5; lint bersih?

**Tes dan dokumen**
- [x] Tes sukses dan gagal ada serta **lolos**?
- [x] Untuk jalur stok: tes rollback/konkurensi + invarian dijalankan?
- [x] `ARCHITECTURE.md`/`REQUIREMENTS.md` diperbarui bila ada perubahan?
- [x] Saya sudah **membaca dan memahami** setiap baris yang menyentuh transaksi dan lock?

---

## 16. Definition of Done per Tugas

Tugas di `TASKS.md` baru boleh dipindah ke **Done** dan ditandai `[x]` (judul kartu, Papan Status, dan seluruh butir "Selesai jika") jika:
- [x] Kode berjalan tanpa error dan lint bersih
- [x] Sesuai `REQUIREMENTS.md` dan `ARCHITECTURE.md`
- [x] Mematuhi seluruh aturan di dokumen ini
- [x] Tes terkait lolos (termasuk tes gagal/edge case)
- [x] Checklist §15 terpenuhi
- [x] Dokumen terkait diperbarui
- [x] Sudah di-commit dengan pesan sesuai §13

---

## 17. Anti-Pattern yang Sering Dihasilkan AI

| ❌ Anti-pattern | Mengapa berbahaya | ✅ Gantinya |
|---|---|---|
| `foreach ($items as $i) { DB::transaction(fn() => …); }` | Atomicity hilang: item 1–3 permanen walau item 4 gagal | Satu transaksi untuk seluruh keranjang |
| `if ($product->stock >= $qty) { $product->stock -= $qty; $product->save(); }` | TOCTOU + lost update | `lockForUpdate()` + update bersyarat |
| `$product->decrement('stock', $qty)` tanpa kondisi | Dapat membuat stok negatif | `UPDATE … WHERE id = ? AND stock >= ?` |
| `Product::find($id)` lalu validasi, **di luar** transaksi | Data basi saat ditulis | Kunci dan baca di dalam transaksi |
| Mengunci produk satu per satu sesuai urutan keranjang | Deadlock | `whereIn(...)->orderBy('id')->lockForUpdate()` |
| `try { … } catch (\Exception $e) { log; }` di dalam transaksi | Rollback tidak terjadi; data parsial | Biarkan exception keluar; tangani di Handler |
| `$total = $request->total` | Manipulasi harga | Hitung dari harga DB |
| `$price * $qty` dengan float | Galat pembulatan | `bcmul()` / DECIMAL |
| `Product::create($request->all())` | Mass assignment (`stock`, dll.) | `$request->validated()` + `$fillable` eksplisit |
| `return $sale;` (model mentah) | Membocorkan field | `new SaleResource($sale)` |
| `Sale::find($id)` tanpa cek pemilik | IDOR | Policy / filter `user_id` |
| `DB::select("… WHERE name = '$q'")` | SQL injection | Binding parameter |
| Menampilkan `$e->getMessage()` ke klien | Kebocoran informasi | Kode error + `request_id` |
| Komponen memanggil `axios.post` langsung | Logika tersebar, error tak seragam | Lewat `services/` + `errorMapper` |
| Mengosongkan keranjang saat 409 atau jaringan putus | Kasir kehilangan data | Pertahankan keranjang, tandai masalah |
| `RefreshDatabase` pada tes konkurensi | Koneksi lain tidak melihat data → hasil salah | DB uji + commit nyata |
| Menguji konkurensi lewat `php artisan serve` | Request terserialisasi → lolos palsu | Server multi-worker / proses paralel |
| Mengedit migrasi lama | Skema tiap perangkat berbeda | Buat migrasi baru |
