# REQUIREMENTS.md — Smart Koperasi System

| | |
|---|---|
| **Proyek** | Vibe Coding Final Project: Orchestrating the Future |
| **Level** | Basic: Rekayasa Perangkat Lunak |
| **Tema** | Tema 3 — Inventaris & Kasir Koperasi (Smart Koperasi System) |
| **Mode kerja** | Individu (bukan kelompok) |
| **Versi dokumen** | 1.0 |
| **Terakhir diperbarui** | 2026-12-09 |

> Dokumen ini menjawab pertanyaan **APA** yang dibangun: aturan bisnis, spesifikasi fungsional, dan skenario.
> Ini adalah "otak" bagi AI: tanpa konteks yang solid, AI akan berhalusinasi dan menghasilkan kode yang rapuh.

---

## 0. Cara Membaca Dokumen Ini

### 0.1 Hubungan empat dokumen konteks

| Dokumen | Menjawab | Isi utama |
|---|---|---|
| `REQUIREMENTS.md` (ini) | **APA** | Aturan bisnis, spesifikasi fungsional, skenario |
| `ARCHITECTURE.md` | **BAGAIMANA strukturnya** | Definisi 3-Tier, skema database (ERD), aliran data |
| `RULES.md` | **STANDAR apa yang dipatuhi** | Clean Code, aturan ACID, penamaan, konvensi spesifik |
| `TASKS.md` | **URUTAN kerja** | Papan Kanban langkah demi langkah untuk memandu eksekusi AI |

**Aturan konflik:** `REQUIREMENTS.md` menentukan *perilaku*, `ARCHITECTURE.md` menentukan *struktur*, `RULES.md` menentukan *standar*. Jika ketiganya bertentangan, jangan biarkan: perbaiki dokumennya terlebih dahulu, baru lanjut menulis kode.

### 0.2 Kode ID yang dipakai

| Prefiks | Arti |
|---|---|
| `FR-xx` | Functional Requirement |
| `BR-xx` | Business Rule |
| `SEC-xx` | Kebutuhan keamanan & otorisasi |
| `NFR-xx` | Non-Functional Requirement |
| `EC-xx` | Edge Case |
| `TC-xx` | Test Case |

**Prioritas (MoSCoW):** **M** = Must (wajib), **S** = Should (sebaiknya ada), **C** = Could (bonus bila waktu tersisa).

---

## 1. Ringkasan Proyek

**Smart Koperasi System** adalah sistem POS (*Point of Sales*) untuk koperasi kampus, dengan **pelacakan stok barang riil** dan **keranjang belanja**.

**Fitur wajib menurut brief (slide 7):**
1. **Klien App Kasir** (antarmuka untuk kasir)
2. **REST API** untuk perhitungan total dan mutasi stok
3. **Database inventaris** (relasional)

**The 30% Hard Problem untuk tema ini:**
- **Fokus:** Integritas Transaksi Multi-Item & Rollback
- **Tantangan ekstrem:** Kasir men-checkout 5 jenis barang berbeda. Di tengah proses penyimpanan database, barang ke-4 ternyata stoknya habis karena dibeli lewat sistem online.
- **Solusi yang dicari:** Implementasi *All-or-Nothing Transaction*. Jika satu item gagal divalidasi saat checkout, seluruh transaksi keranjang harus di-rollback agar stok tidak berantakan.

Menurut matriks diagnostik (slide 10), profil tema ini:

| Aspek | Nilai untuk Koperasi |
|---|---|
| Jenis Race Condition | Konflik Stok Gabungan |
| Kebutuhan Rollback ACID | **Multi-Item (All-or-Nothing)** |
| Fokus Validasi Edge Case | **Inventaris Negatif** |

---

## 2. Paradigma 70/30 untuk Proyek Ini

Menghindari *The Demo-Quality Trap*: aplikasi yang tampak sempurna di permukaan (happy path) tetapi runtuh saat diuji di dunia nyata.

| Domain | Cakupan di proyek ini | Dikerjakan oleh |
|---|---|---|
| **70% — Scaffolding & Boilerplate** | Setup Laravel & Vue, CRUD produk dasar, UI daftar produk/keranjang, endpoint standar (login, list, detail), migrasi dasar | AI (cepat), tetap di-review |
| **30% — Engineering Foundation** | Transaksi ACID checkout multi-item, rollback, penanganan race condition & deadlock, **security & otorisasi**, arsitektur sistem, edge case (stok negatif, harga manipulasi, dll.) | **Developer (kamu)**; AI hanya membantu |

> Bagian 30% adalah area evaluasi utama. Tanpa itu, sistem menjadi *house of cards*.

---

## 3. Ruang Lingkup, Asumsi, dan Batasan

### 3.1 Dalam cakupan
- Autentikasi dan otorisasi berbasis role (admin, kasir)
- Manajemen produk dan stok (stok masuk, penyesuaian, riwayat mutasi)
- Keranjang belanja di klien dan checkout multi-item di server
- Simulasi pesanan online sebagai kanal penjualan kedua yang berebut stok
- Riwayat penjualan dan detail invoice
- Bukti tes konkurensi/rollback yang bisa dijalankan ulang

### 3.2 Asumsi
| ID | Asumsi |
|---|---|
| A-01 | Stack: **Laravel (PHP) + Vue 3 + MySQL 8.0.16+ (InnoDB)**. Dapat diganti, tetapi seluruh dokumen harus diperbarui. |
| A-02 | Satu koperasi, satu lokasi, satu mata uang (Rupiah, tanpa pecahan sen yang berarti, disimpan DECIMAL(12,2)). |
| A-03 | Pembelian online **disimulasikan** lewat endpoint khusus admin yang memakai logika checkout yang sama. |
| A-04 | Pembayaran dianggap selesai di luar sistem (tunai); sistem hanya mencatat transaksi. |
| A-05 | Satu pengguna login pada satu waktu per perangkat; tidak ada multi-tenant. |
| A-06 | Aplikasi dijalankan di jaringan lokal/demo, bukan produksi publik. |

### 3.3 Batasan
- Kerja **individu**; tema diundi dosen.
- Fitur yang tidak tercantum di dokumen ini tidak dikerjakan sebelum dokumen diperbarui.

---

## 4. Aktor & Hak Akses

| Aktor | Deskripsi |
|---|---|
| **Kasir** (`cashier`) | Petugas yang melayani pembeli di koperasi. Fokus pada penjualan. |
| **Admin** (`admin`) | Pengelola koperasi. Mengelola produk dan stok, melihat semua penjualan, mensimulasikan pesanan online. |
| **Tamu** (guest) | Belum login. Hanya dapat mengakses halaman login. |

### 4.1 Use Case Diagram

```mermaid
flowchart LR
    K([Kasir])
    A([Admin])

    K --> UC1[Login / Logout]
    K --> UC2[Cari & lihat produk]
    K --> UC3[Susun keranjang belanja]
    K --> UC4[Checkout multi-item]
    K --> UC5[Lihat riwayat penjualan sendiri]

    A --> UC1
    A --> UC2
    A --> UC4
    A --> UC6[Kelola produk]
    A --> UC7[Stok masuk dan penyesuaian stok]
    A --> UC8[Lihat riwayat mutasi stok]
    A --> UC9[Lihat semua penjualan]
    A --> UC10[Simulasi pesanan online]

    UC4 -. memicu .-> UCX[(Mutasi stok + rollback otomatis)]
    UC10 -. memicu .-> UCX
```

### 4.2 Matriks hak akses ringkas

| Kemampuan | Tamu | Kasir | Admin |
|---|:---:|:---:|:---:|
| Login | ✓ | ✓ | ✓ |
| Lihat produk | ✗ | ✓ | ✓ |
| Checkout POS | ✗ | ✓ | ✓ |
| Riwayat penjualan sendiri | ✗ | ✓ | ✓ |
| Riwayat semua penjualan | ✗ | ✗ | ✓ |
| Tambah/ubah/nonaktifkan produk | ✗ | ✗ | ✓ |
| Stok masuk / penyesuaian | ✗ | ✗ | ✓ |
| Lihat mutasi stok | ✗ | ✗ | ✓ |
| Simulasi pesanan online | ✗ | ✗ | ✓ |

Matriks endpoint yang lengkap ada di `ARCHITECTURE.md`.

---

## 5. Kebutuhan Fungsional

### 5.1 Autentikasi
| ID | Pri | Kebutuhan | Kriteria penerimaan |
|---|:---:|---|---|
| FR-01 | M | Pengguna dapat **login** dengan email dan password. | Kredensial benar → token; salah → 401 tanpa membocorkan apakah email atau password yang salah. |
| FR-02 | M | Pengguna dapat **logout** (token dicabut). | Token lama tidak bisa dipakai lagi (401). |
| FR-03 | M | Pengguna dapat melihat **profil sendiri** (`/me`). | Mengembalikan nama, email, role; tidak pernah mengembalikan hash password. |
| FR-04 | M | Akses fitur dibatasi **role** sesuai matriks hak akses. | Pelanggaran → 403 dan tidak ada efek samping data. |

### 5.2 Manajemen Produk
| ID | Pri | Kebutuhan | Kriteria penerimaan |
|---|:---:|---|---|
| FR-10 | M | Admin dapat **menambah produk** (SKU, nama, harga, stok awal). | SKU unik; stok awal > 0 otomatis mencatat mutasi `initial`. |
| FR-11 | M | Admin dapat **mengubah** nama, harga, dan SKU produk. | **Stok tidak dapat diubah** lewat endpoint ini (422 jika `stock` dikirim). |
| FR-12 | M | Admin dapat **menonaktifkan/mengaktifkan** produk. | Produk nonaktif tidak muncul di POS dan tidak dapat dijual; riwayatnya tetap ada. |
| FR-13 | M | Kasir/admin dapat **mencari dan melihat daftar** produk dengan paginasi. | Pencarian berdasarkan nama/SKU; hasil terurut; maksimal 100 per halaman. |
| FR-14 | M | Kasir/admin dapat melihat **detail** produk. | Menampilkan harga dan stok terkini. |

### 5.3 Manajemen Stok
| ID | Pri | Kebutuhan | Kriteria penerimaan |
|---|:---:|---|---|
| FR-15 | M | Admin dapat mencatat **stok masuk** (restock) dengan catatan. | Stok bertambah atomik; mutasi `restock` tercatat; stok akhir tidak melebihi batas. |
| FR-16 | M | Admin dapat melihat **riwayat mutasi stok** per produk. | Setiap baris: jenis, perubahan, stok setelahnya, referensi penjualan (jika ada), pelaku, waktu. |
| FR-17 | S | Admin dapat melakukan **penyesuaian stok** (koreksi hasil hitung fisik) dengan alasan wajib. | Tidak boleh membuat stok negatif; mutasi `adjustment` tercatat. |
| FR-18 | C | Admin dapat memfilter produk **stok menipis** (≤ ambang konfigurasi). | Ambang dari konfigurasi (`LOW_STOCK_THRESHOLD`), bukan angka ajaib. |

### 5.4 Keranjang Belanja (Klien)
| ID | Pri | Kebutuhan | Kriteria penerimaan |
|---|:---:|---|---|
| FR-20 | M | Kasir dapat **menambah produk** ke keranjang. | Produk yang sama ditambah lagi → kuantitas bertambah, bukan baris baru. |
| FR-21 | M | Kasir dapat **mengubah kuantitas** item. | Hanya bilangan bulat ≥ 1; nilai tidak valid ditolak di UI. |
| FR-22 | M | Kasir dapat **menghapus** item dari keranjang. | Total diperbarui seketika. |
| FR-23 | M | Kasir dapat **mengosongkan** keranjang. | Meminta konfirmasi bila isi > 0. |
| FR-24 | M | Klien menampilkan **total perkiraan**. | Diberi label "perkiraan"; total resmi dari API. |
| FR-25 | S | UI mencegah kuantitas melebihi stok yang **terlihat**. | Hanya bantuan UX; server tetap memvalidasi. |
| FR-26 | C | Keranjang bertahan saat halaman di-refresh. | Setelah refresh, keranjang dipulihkan; harga/stok tetap divalidasi ulang oleh server. |

### 5.5 Checkout & Mutasi Stok (inti The 30%)
| ID | Pri | Kebutuhan | Kriteria penerimaan |
|---|:---:|---|---|
| FR-30 | M | Kasir dapat **checkout** keranjang berisi 1 sampai 50 baris item. | Sukses → 201 dengan invoice dan total. |
| FR-31 | M | REST API **menghitung total** dari harga database. | Harga/total dari klien diabaikan sepenuhnya. |
| FR-32 | M | REST API **memutasi stok** semua item dalam transaksi yang sama dengan pencatatan penjualan. | Stok, penjualan, detail, dan mutasi konsisten. |
| FR-33 | M | Checkout bersifat **all-or-nothing**. | Satu item gagal → tidak ada perubahan apa pun di database. |
| FR-34 | M | Saat checkout ditolak, API mengembalikan **semua** item bermasalah beserta alasannya. | Daftar `details[]` berisi produk, jumlah diminta, jumlah tersedia, alasan. |
| FR-35 | M | Setiap penjualan sukses mendapat **nomor invoice unik**. | Format `INV-YYYYMMDD-NNNNNN`; tidak ada duplikat. |
| FR-36 | M | Admin dapat **mensimulasikan pesanan online** yang memakai logika checkout yang sama (kanal `online`). | Berebut stok dengan POS tetap konsisten. |
| FR-37 | M | Klien mencegah **klik ganda** pada tombol Bayar. | Tombol nonaktif selama request berjalan. |

### 5.6 Riwayat Penjualan
| ID | Pri | Kebutuhan | Kriteria penerimaan |
|---|:---:|---|---|
| FR-40 | M | Kasir melihat riwayat **miliknya**; admin melihat **semua**. | Kasir tidak dapat melihat penjualan kasir lain (403/404). |
| FR-41 | M | Detail penjualan menampilkan invoice, kanal, item, harga satuan **saat transaksi**, subtotal, total. | Harga memakai snapshot, bukan harga produk terkini. |
| FR-42 | S | Riwayat dapat difilter berdasarkan rentang tanggal dan kanal. | Filter tervalidasi di server. |

### 5.7 Aplikasi Klien (Kasir & Admin)
| ID | Pri | Kebutuhan |
|---|:---:|---|
| FR-50 | M | Halaman login dan **route guard** berdasarkan login dan role. |
| FR-51 | M | Halaman **POS**: pencarian produk, daftar produk, panel keranjang, tombol Bayar. |
| FR-52 | M | Halaman **riwayat penjualan** dan detail. |
| FR-53 | M | Halaman **admin**: produk, stok masuk, mutasi stok, simulasi pesanan online. |
| FR-54 | M | **Penanganan error** ramah (bahasa Indonesia) untuk 401, 403, 409, 422, 429, 503, dan kegagalan jaringan. |

---

## 6. Aturan Bisnis

| ID | Aturan |
|---|---|
| **BR-01** | Stok produk **tidak boleh negatif** dalam kondisi apa pun (kode, tes, maupun SQL manual). |
| **BR-02** | Checkout **all-or-nothing**: semua item berhasil atau tidak ada yang berubah. |
| **BR-03** | **Harga ditentukan server** dari database; harga dari klien diabaikan. |
| **BR-04** | Total = Σ (kuantitas × harga satuan) seluruh item, dihitung server dengan aritmetika desimal. |
| **BR-05** | Harga satuan **disalin (snapshot)** ke `sale_items` saat transaksi; perubahan harga kemudian tidak mengubah riwayat. |
| **BR-06** | Setiap perubahan stok **wajib** tercatat di `stock_movements` dalam transaksi yang sama. |
| **BR-07** | Produk nonaktif tidak dapat dijual. Produk nonaktif tetap dapat di-restock oleh admin. |
| **BR-08** | Kuantitas per baris: bilangan bulat 1 s.d. `MAX_QTY_PER_LINE` (10.000). Baris per transaksi: 1 s.d. `MAX_CART_LINES` (50). |
| **BR-09** | Produk yang sama muncul lebih dari sekali di keranjang **dijumlahkan** sebelum validasi stok. |
| **BR-10** | Penjualan yang sudah selesai **tidak dapat diubah atau dihapus** (immutable). |
| **BR-11** | SKU produk bersifat unik. |
| **BR-12** | **Stok hanya boleh berubah** melalui: checkout/pesanan online, stok masuk, penyesuaian stok. Tidak ada jalur lain (termasuk update produk biasa). |
| **BR-13** | Hanya admin yang boleh mengelola produk, stok masuk, penyesuaian, dan simulasi pesanan online. |
| **BR-14** | Kasir hanya boleh melihat penjualan miliknya. |
| **BR-15** | Stok tidak boleh melebihi batas aman integer (`MAX_STOCK` = 2.000.000.000) setelah stok masuk. |
| **BR-16** | Penyesuaian stok wajib menyertakan alasan (≥ 5 karakter) dan tidak boleh menghasilkan stok negatif. |
| **BR-17** | Pesanan online memakai logika, validasi, dan aturan yang **identik** dengan POS; yang berbeda hanya nilai `channel`. |

**Invarian sistem (harus selalu benar, diperiksa setelah tes beban):**
1. `products.stock ≥ 0` untuk semua produk.
2. `products.stock = Σ stock_movements.quantity_change` untuk setiap produk.
3. `sales.total_amount = Σ sale_items.subtotal` untuk setiap penjualan.
4. Setiap penjualan memiliki ≥ 1 `sale_items` dan setiap `sale_items` punya satu mutasi `sale` yang bersesuaian.

---

## 7. Kebutuhan Keamanan & Otorisasi (bagian dari The 30%)

| ID | Kebutuhan |
|---|---|
| **SEC-01** | Seluruh endpoint selain login **wajib terautentikasi**. |
| **SEC-02** | Otorisasi diperiksa **di server** pada setiap endpoint (role **dan** kepemilikan data). UI yang menyembunyikan tombol bukan kontrol keamanan. |
| **SEC-03** | Password disimpan sebagai **hash** (bcrypt/argon2); tidak pernah dicatat di log atau dikembalikan di respons. |
| **SEC-04** | Login dibatasi laju (*rate limit*): maksimal 5 percobaan per menit per kombinasi email+IP. Melebihi → 429. |
| **SEC-05** | **Mass assignment dicegah**: model memakai daftar `$fillable` eksplisit; field seperti `stock`, `role`, `id` tidak bisa diisi dari input. |
| **SEC-06** | Cegah **IDOR**: kasir tidak dapat mengakses penjualan kasir lain dengan menebak ID. |
| **SEC-07** | Semua input **divalidasi di server** (tipe, rentang, panjang). Validasi frontend hanya untuk UX. |
| **SEC-08** | Query memakai **parameter binding**; dilarang menyusun SQL dengan penggabungan string. |
| **SEC-09** | Token memiliki **masa berlaku** (default 8 jam) dan dicabut saat logout. |
| **SEC-10** | **CORS** hanya mengizinkan origin klien yang sah. |
| **SEC-11** | Pesan error tidak membocorkan detail internal (stack trace, SQL, path). |
| **SEC-12** | Rahasia (kredensial DB, APP_KEY) hanya di `.env`, tidak masuk Git. |
| **SEC-13** | Keluaran di UI di-*escape*; tidak memakai `v-html` untuk data pengguna (cegah XSS). |
| **SEC-14** | Aksi sensitif (stok masuk, penyesuaian, ubah harga, nonaktifkan produk, pesanan online) tercatat dengan **siapa dan kapan** (minimal lewat `created_by` di mutasi dan log aplikasi). |

---

## 8. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Integritas | Integritas data dijamin oleh **transaksi ACID dan constraint database**, bukan hanya kode aplikasi. |
| NFR-02 | Ketepatan | Nilai uang memakai `DECIMAL`, **bukan float**, di database maupun perhitungan PHP. |
| NFR-03 | Konsistensi API | Format sukses dan error JSON **seragam** (lihat `RULES.md`). |
| NFR-04 | Performa | Checkout normal ≤ 10 item: p95 < 1 detik tanpa kontensi (mesin lokal). |
| NFR-05 | Performa query | Query kritis (pencarian produk, riwayat penjualan, mutasi stok) memakai **indeks**; dibuktikan dengan `EXPLAIN` (tanpa full table scan pada tabel besar). |
| NFR-06 | Keandalan | Di bawah beban tinggi tidak ada **error 500**, server tidak hang, tidak ada koneksi bocor. |
| NFR-07 | Ketahanan | Deadlock di-retry otomatis (maks. 3x); lock timeout menghasilkan 503 yang jelas. |
| NFR-08 | Keterbacaan | Kode mengikuti Clean Code dan konvensi di `RULES.md`; linter lolos. |
| NFR-09 | Dokumentasi | Kode dan README terdokumentasi; empat dokumen Markdown konsisten dengan kode. |
| NFR-10 | Keterlacakan | Setiap perubahan stok dapat ditelusuri ke penyebabnya (penjualan/restock/penyesuaian) dan pelakunya. |
| NFR-11 | Kegunaan | UI kasir dapat dioperasikan cepat: pencarian responsif, total terlihat jelas, status loading jelas. |
| NFR-12 | Kompatibilitas | Berjalan di browser modern terbaru (Chrome/Edge/Firefox) dan responsif di layar ≥ 360 px. |
| NFR-13 | Dapat diulang | Seluruh tes (termasuk konkurensi) dapat dijalankan ulang dengan perintah terdokumentasi. |

---

## 9. Skenario Pengguna Normal (Happy Path)

> Happy path **wajib berjalan**, tetapi bukan fokus penilaian. Fokus penilaian ada di bagian 10.

**HP-01 — Kasir checkout 3 barang**
- *Given* kasir login; produk A (stok 10), B (stok 5), C (stok 8) aktif
- *When* kasir menambah A×2, B×1, C×3 lalu menekan Bayar
- *Then* respons 201 dengan invoice dan total sesuai harga database; stok menjadi A=8, B=4, C=5; 3 baris `sale_items` dan 3 mutasi `sale` tercatat

**HP-02 — Admin restock**
- *Given* produk A stok 8
- *When* admin menambah stok masuk 20 dengan catatan "Pasokan Desember"
- *Then* stok A = 28 dan mutasi `restock` (+20, stock_after 28) tercatat

**HP-03 — Admin menambah produk**
- *Given* SKU "ATK-001" belum ada
- *When* admin menambah produk dengan stok awal 15
- *Then* produk dibuat; mutasi `initial` (+15, stock_after 15) tercatat

**HP-04 — Kasir melihat riwayat**
- *Given* kasir telah membuat 4 penjualan
- *When* kasir membuka riwayat
- *Then* hanya 4 penjualan miliknya yang tampil, terbaru di atas

**HP-05 — Admin menyimulasikan pesanan online**
- *Given* produk D stok 3
- *When* admin membuat pesanan online D×1
- *Then* penjualan dengan `channel = online` tercatat; stok D = 2

---

## 10. Skenario Edge Case (Wajib Lolos)

> Presentasi final **bukan** demo happy path, melainkan bagaimana sistem menangani Edge Case dan beban ekstrem.

### EC-01 — Rollback multi-item ★ inti penilaian
- *Given* keranjang berisi 5 jenis barang (P1…P5); stok P4 = 1 sedangkan diminta 2; P1,P2,P3,P5 stok cukup
- *When* kasir menekan Bayar
- *Then*
  - HTTP **409**, kode `CHECKOUT_REJECTED`, `details` memuat P4 (diminta 2, tersedia 1)
  - Stok **kelima** barang tidak berubah (termasuk P1–P3 yang valid)
  - **Tidak ada** baris baru di `sales`, `sale_items`, `stock_movements`
  - Keranjang di UI tetap utuh dan P4 ditandai bermasalah

### EC-02 — Berebut stok terakhir antar kanal (POS vs online) ★ skenario slide 7
- *Given* P4 tersisa 1 unit; checkout POS (P1…P5, termasuk P4×1) dan pesanan online (P4×1) dikirim bersamaan
- *When* keduanya diproses
- *Then* **tepat satu** berhasil; jika online menang, checkout POS gagal total seperti EC-01; stok P4 = 0 dan **tidak pernah negatif**

### EC-03 — Konkurensi tinggi pada satu produk
- *Given* stok P = 5; 20 checkout paralel masing-masing membeli 1 unit
- *When* semua dikirim bersamaan
- *Then* tepat **5** sukses (201), **15** ditolak (409), stok akhir **0**, tepat 5 penjualan dan 5 mutasi `sale`; invarian 1-4 terpenuhi

### EC-04 — Keranjang tumpang tindih dengan urutan berbeda (potensi deadlock)
- *Given* checkout A berisi [P1, P2] dan B berisi [P2, P1], dikirim bersamaan berulang ≥ 200 kali, stok mencukupi
- *When* diproses paralel
- *Then* **tidak ada error 500**; setiap respons adalah 201, 409, atau 503 yang terdefinisi; stok akhir = stok awal − Σ penjualan sukses

### EC-05 — Kegagalan di tengah proses (fault injection)
- *Given* pada lingkungan tes, exception sengaja dilempar **setelah** stok item ke-3 dikurangi
- *When* checkout 5 item diproses
- *Then* seluruh perubahan di-rollback; stok semua barang kembali seperti semula; tidak ada baris penjualan/mutasi

### EC-06 — Manipulasi harga dari klien
- *Given* request berisi `price` atau `total` yang diubah (mis. Rp1)
- *When* checkout diproses
- *Then* nilai dari klien diabaikan; total dihitung dari harga database

### EC-07 — Produk duplikat di keranjang
- *Given* P (stok 3) muncul dua baris: 2 dan 2
- *When* checkout diproses
- *Then* dijumlahkan menjadi 4 → ditolak 409 (diminta 4, tersedia 3). Tidak boleh lolos karena tiap baris dicek terpisah

### EC-08 — Input kuantitas tidak valid
- *Given* kuantitas `0`, `-1`, `1.5`, `"abc"`, `null`, atau `10001`
- *When* checkout dikirim
- *Then* HTTP **422** `VALIDATION_ERROR` dengan detail per field; tidak ada perubahan data

### EC-09 — Produk nonaktif
- *Given* produk X berstatus nonaktif
- *When* X ada dalam keranjang saat checkout
- *Then* 409 `CHECKOUT_REJECTED` dengan alasan `PRODUCT_INACTIVE`; tidak ada perubahan data

### EC-10 — Produk tidak ada
- *Given* `product_id` tidak ada di database
- *When* checkout dikirim
- *Then* 409 `CHECKOUT_REJECTED` dengan alasan `PRODUCT_NOT_FOUND`; tidak ada perubahan data

### EC-11 — Request dikirim dua kali berturut-turut (klik ganda / retry jaringan)
- *Given* stok mencukupi untuk dua kali pembelian
- *When* request yang sama dikirim dua kali
- *Then* dua penjualan terpisah tercatat (setiap request independen); stok berkurang dua kali. UI mencegah ini lewat FR-37. *(Idempotency key termasuk bonus di luar cakupan; perilaku ini didokumentasikan secara sadar.)*

### EC-12 — Keranjang kosong atau terlalu besar
- *Given* `items` kosong, atau berisi 51 baris
- *When* checkout dikirim
- *Then* 422 `VALIDATION_ERROR`

### EC-13 — Stok masuk bersamaan dengan checkout
- *Given* stok P = 1; admin menambah stok +10 sementara kasir membeli 2 pada saat yang sama
- *When* keduanya diproses
- *Then* hasil konsisten dalam salah satu urutan serial yang sah (checkout gagal lalu stok 11, atau checkout sukses lalu stok 9); invarian terpenuhi; tidak ada pembaruan hilang (*lost update*)

### EC-14 — Akses tidak sah
- *Given* (a) tanpa token, (b) token kedaluwarsa/dicabut, (c) kasir memanggil endpoint admin, (d) kasir membuka penjualan kasir lain
- *When* request dikirim
- *Then* (a,b) 401; (c) 403; (d) 403/404; tidak ada efek samping

### EC-15 — Mass assignment
- *Given* admin memanggil `PUT /products/{id}` dengan `stock: 9999`
- *When* diproses
- *Then* 422 (field `stock` dilarang); stok tidak berubah. Menyisipkan field `role` atau `id` pada request apa pun tidak berpengaruh (tidak ada endpoint yang mengubah pengguna, dan `role` tidak ada di `$fillable`)

### EC-16 — Penyesuaian stok menghasilkan negatif
- *Given* stok P = 3
- *When* admin menyesuaikan −5
- *Then* 409 `STOCK_WOULD_BE_NEGATIVE`; stok tetap 3

### EC-17 — Harga berubah saat item sudah di keranjang
- *Given* harga P Rp5.000 di keranjang; admin mengubah menjadi Rp6.000 sebelum Bayar
- *When* checkout diproses
- *Then* server memakai Rp6.000 dan total resmi di respons berbeda dari perkiraan UI; UI menampilkan total resmi dan tidak menyesatkan kasir

### EC-18 — Kuantitas sangat besar
- *Given* kuantitas 9.999 sedangkan stok 5
- *When* checkout diproses
- *Then* 409 (stok tidak cukup), tanpa overflow atau error 500

### EC-19 — Kegagalan jaringan di klien
- *Given* koneksi terputus saat Bayar
- *When* request gagal tanpa respons
- *Then* UI menampilkan pesan jelas, keranjang **tidak dikosongkan**, dan menganjurkan kasir memeriksa riwayat sebelum mengulang (mencegah penjualan ganda)

---

## 11. Spesifikasi Validasi Input

**Konstanta:** `MAX_CART_LINES=50`, `MAX_QTY_PER_LINE=10000`, `MAX_PAGE_SIZE=100`, `MAX_STOCK=2000000000`, `MAX_PRICE=9999999999.99`.

| Endpoint | Field | Aturan |
|---|---|---|
| `POST /auth/login` | `email` | wajib, format email, maks 150 |
| | `password` | wajib, string, maks 255 |
| `POST /products` | `sku` | wajib, 3–50 karakter, pola `A-Z a-z 0-9 - _`, **unik** |
| | `name` | wajib, 2–150 karakter |
| | `price` | wajib, numerik, 0 s.d. `MAX_PRICE`, maks 2 desimal |
| | `initial_stock` | opsional, integer 0 s.d. `MAX_STOCK`, default 0 |
| `PUT /products/{id}` | `sku`, `name`, `price` | aturan sama; unik mengabaikan diri sendiri |
| | `stock` | **dilarang** (422) |
| `POST /products/{id}/stock-in` | `quantity` | wajib, integer 1 s.d. 1.000.000; hasil ≤ `MAX_STOCK` |
| | `note` | opsional, maks 255 |
| `POST /products/{id}/stock-adjustments` | `delta` | wajib, integer ≠ 0, −1.000.000 s.d. 1.000.000 |
| | `note` | wajib, 5–255 karakter |
| `POST /sales`, `POST /online-orders` | `items` | wajib, array, 1–`MAX_CART_LINES` |
| | `items.*.product_id` | wajib, integer ≥ 1 |
| | `items.*.quantity` | wajib, integer 1–`MAX_QTY_PER_LINE` |
| | field lain (`price`, `total`, dll.) | **diabaikan** |
| `GET /products` | `search` | opsional, maks 100 |
| | `page`, `per_page` | integer ≥ 1; `per_page` ≤ `MAX_PAGE_SIZE` (default 20) |
| | `only_active`, `low_stock` | boolean |
| `GET /sales` | `date_from`, `date_to` | format `Y-m-d`, `date_from` ≤ `date_to` |
| | `channel` | `pos` atau `online` |

---

## 12. Matriks Keterlacakan (Requirement → Test)

| Test | Jenis | Mencakup | Ringkasan |
|---|---|---|---|
| TC-01 | Feature | HP-01, FR-30–35 | Checkout 3 barang sukses, total dan stok benar |
| TC-02 | Feature | EC-01, FR-33, BR-02 | Rollback multi-item: stok & tabel tidak berubah |
| TC-03 | Concurrency | EC-03, BR-01 | 20 paralel, stok 5 → 5 sukses |
| TC-04 | Concurrency | EC-04, NFR-07 | Deadlock: keranjang urutan berlawanan, tanpa 500 |
| TC-05 | Feature | EC-05, BR-02 | Fault injection → rollback penuh |
| TC-06 | Feature | EC-06, BR-03 | Harga klien diabaikan |
| TC-07 | Feature | EC-07, BR-09 | Duplikat baris digabung |
| TC-08 | Feature | EC-08, EC-12, SEC-07 | Validasi input (422) |
| TC-09 | Feature | EC-09, EC-10, BR-07 | Produk nonaktif/tidak ada |
| TC-10 | Concurrency | EC-02, BR-17 | POS vs online berebut stok terakhir |
| TC-11 | Concurrency | EC-13 | Stok masuk vs checkout |
| TC-12 | Feature | HP-02, HP-03, BR-06 | Restock dan produk baru mencatat mutasi |
| TC-13 | Feature | EC-16, BR-16 | Penyesuaian tidak boleh negatif |
| TC-14 | Security | EC-14, SEC-01, SEC-02 | 401/403 pada endpoint |
| TC-15 | Security | EC-14, SEC-06, BR-14 | IDOR penjualan kasir lain |
| TC-16 | Security | EC-15, SEC-05, BR-12 | Mass assignment stok/role |
| TC-17 | Security | SEC-04 | Rate limit login → 429 |
| TC-18 | Database | BR-01, R-ACID | SQL manual `stock = -1` ditolak CHECK |
| TC-19 | Invariant | Invarian 1–4 | Dijalankan setelah setiap tes konkurensi |
| TC-20 | Feature | EC-17, BR-05 | Harga berubah; snapshot dan total benar |
| TC-21 | Feature | EC-18 | Kuantitas besar → 409 tanpa 500 |
| TC-22 | Feature | EC-11 | Dua request identik → dua penjualan |
| TC-23 | Resilience | NFR-06 | Beban campuran ≥ 200 request: nol 500 |
| TC-24 | Query | NFR-05 | `EXPLAIN` pada query kritis memakai indeks |
| TC-25 | UI/Manual | FR-37, FR-54, EC-19 | Klik ganda, 409 UX, jaringan putus |

---

## 13. Kriteria Penerimaan & Deliverables

### 13.1 Deliverables (sesuai slide 12)
- [ ] **Repositori Kode (Klien & REST API):** bersih, terdokumentasi, **lolos tes The 30% Hard Problem**
- [ ] **Dokumen Konteks (Markdown):** `REQUIREMENTS.md`, `ARCHITECTURE.md`, `RULES.md`, `TASKS.md` **di root repository**
- [ ] **Presentasi Final:** mendemonstrasikan aplikasi **BUKAN** di "Happy Path", melainkan bagaimana sistem menangani **Edge Case / Beban Ekstrem**

### 13.2 Kriteria penerimaan proyek
- [ ] Semua FR berprioritas **M** berjalan end-to-end (Klien → API → DB)
- [ ] TC-01 s.d. TC-25 lolos (atau alasan pengecualian terdokumentasi)
- [ ] EC-01 s.d. EC-19 terbukti dengan tes/skrip yang dapat dijalankan ulang
- [ ] Setelah beban tinggi: **tidak ada stok negatif** dan invarian 1–4 terpenuhi
- [ ] Tidak ada error 500 pada seluruh skenario di atas
- [ ] Keempat dokumen Markdown **konsisten dengan kode aktual**
- [ ] Riwayat commit menunjukkan pengerjaan individu yang bertahap

### 13.3 Kriteria demo presentasi
- [ ] Menjelaskan masalahnya (checkout 5 barang, barang ke-4 habis dibeli online)
- [ ] Menunjukkan versi naif gagal (bukti data berantakan)
- [ ] Menunjukkan versi final menolak seluruh transaksi dan stok utuh
- [ ] Menjalankan beban paralel dan menunjukkan hasil serta invarian
- [ ] Menjelaskan keputusan arsitektur (transaksi, lock berurutan, constraint)

---

## 14. Di Luar Cakupan (Out of Scope)

- Pembayaran digital / payment gateway, kembalian, metode pembayaran
- Retur, void, refund
- Diskon, promo, poin/keanggotaan koperasi
- Laporan keuangan lanjutan, pajak
- Cetak struk fisik, barcode scanner perangkat keras
- Integrasi nyata dengan sistem online eksternal (hanya simulasi)
- *Idempotency key* (bonus; EC-11 mendokumentasikan perilaku saat ini)
- Manajemen pengguna (CRUD akun); akun admin dan kasir dibuat lewat seeder/perintah artisan
- Multi-cabang / multi-gudang
- Aplikasi mobile native

---

## 15. Pertanyaan Terbuka & Risiko

| ID | Pertanyaan / Risiko | Rencana |
|---|---|---|
| Q-01 | Apakah dosen mengharapkan pesanan online berupa sistem terpisah nyata atau cukup simulasi? | Asumsi A-03 (simulasi). Konfirmasi ke dosen bila memungkinkan. |
| Q-02 | Apakah klien harus web (Vue/React) atau boleh mobile? | Web (Vue). Slide 3 mengizinkan Vue/React/Mobile. |
| Q-03 | Batas ukuran presentasi/durasi demo? | Tanyakan; rencana demo di `TASKS.md` dapat dipersingkat. |
| Q-04 | Server pengembangan satu-thread membuat tes konkurensi **lolos palsu**. | Lihat `ARCHITECTURE.md` bagian 13 dan `RULES.md` R-TEST. |

---

## 16. Glosarium

| Istilah | Arti |
|---|---|
| **ACID** | *Atomicity, Consistency, Isolation, Durability*: jaminan transaksi database. |
| **Atomicity** | Transaksi berhasil seluruhnya atau tidak sama sekali. |
| **All-or-Nothing** | Penerapan atomicity pada checkout: semua item sukses atau tidak ada yang berubah. |
| **Rollback** | Pembatalan seluruh perubahan dalam transaksi yang gagal. |
| **Race condition** | Hasil bergantung pada urutan/waktu eksekusi proses paralel. |
| **TOCTOU** | *Time-of-check to time-of-use*: stok dicek, lalu berubah sebelum dipakai. |
| **Pessimistic lock** | Mengunci baris lebih dulu (`SELECT … FOR UPDATE`) sebelum memutuskan. |
| **Deadlock** | Dua transaksi saling menunggu lock satu sama lain. |
| **Lost update** | Pembaruan satu proses tertimpa proses lain. |
| **Invarian** | Kondisi yang harus selalu benar di seluruh sistem. |
| **Mutasi stok** | Catatan setiap perubahan stok (jenis, jumlah, stok sesudahnya). |
| **Snapshot harga** | Salinan harga saat transaksi, agar riwayat tidak berubah. |
| **IDOR** | Mengakses data milik orang lain dengan menebak ID. |
| **Mass assignment** | Mengisi field sensitif lewat input massal yang tidak difilter. |
| **Fault injection** | Sengaja menyuntikkan kegagalan untuk menguji ketahanan. |
| **Happy path** | Alur normal tanpa kegagalan. |
| **Demo-quality trap** | Aplikasi tampak sempurna saat demo tetapi rapuh di dunia nyata. |

---

## Lampiran A — Pemetaan Instruksi Dosen → Dokumen (Tanpa Terkecuali)

| Slide | Instruksi di brief | Dipenuhi di |
|---|---|---|
| 1 | Level Basic: Rekayasa Perangkat Lunak; tema membangun sistem terukur dengan sinergi AI | Header dokumen; §2 |
| 2 | Paradigma 70/30; hindari Demo-Quality Trap | REQ §2; ARCH §6; RULES §1 |
| 2 | 70%: CRUD dasar, setup framework, UI cepat, endpoint standar | REQ §2; TASKS Fase 1–4 (label 70%) |
| 2 | 30%: transaksi ACID, security & otorisasi, race condition, arsitektur, edge case | REQ §6, §7, §10; ARCH §6, §11; RULES §2, §3 |
| 2 | Area evaluasi utama = 30% | REQ §2, §13; TASKS Fase 5 |
| 3 | Struktur 3-Tier wajib | ARCH §3 |
| 3 | Klien: UI/UX, validasi frontend, manajemen state | REQ §5.4, §5.7; ARCH §10 |
| 3 | Logika bisnis (MVC REST API): controller routing, model struktur, aturan bisnis, keamanan | ARCH §3, §5, §11; RULES §6–7 |
| 3 | Relational DB: integritas data, transaksi ACID, query optimal | ARCH §4, §6, §12; REQ NFR-05 |
| 4 | Empat dokumen Markdown sebagai konteks AI | Keempat file ini |
| 4 | REQUIREMENTS: aturan bisnis, spesifikasi fungsional, skenario | Dokumen ini |
| 4 | ARCHITECTURE: 3-Tier, ERD, aliran data | ARCH §3, §4, §8 |
| 4 | RULES: Clean Code, ACID, penamaan, konvensi spesifik | RULES §2, §5, §6, §7 |
| 4 | TASKS: Kanban step-by-step untuk memandu AI | TASKS (papan + kartu tugas) |
| 7 | Bisnis: POS koperasi kampus, stok riil, keranjang | REQ §1, §5.3–5.5 |
| 7 | Fitur wajib: Klien Kasir, REST API total & mutasi stok, DB inventaris | REQ §1, §5; ARCH §3, §4, §9 |
| 7 | Fokus: transaksi multi-item & rollback | REQ §1, EC-01; ARCH §6 |
| 7 | Tantangan: checkout 5 barang, barang ke-4 habis via online | EC-01, EC-02; FR-36 |
| 7 | Solusi: All-or-Nothing; satu gagal → rollback seluruh keranjang | BR-02; FR-33; ARCH §6 |
| 10 | Konflik stok gabungan; rollback multi-item; inventaris negatif | REQ §1; BR-01; TC-18 |
| 11 | Workflow: Rancang Konteks → Generate → Review & Solve → Integrasi & Validasi | TASKS §2 |
| 11 | Siklus per fitur, bukan di akhir proyek; fail fast, fix faster | TASKS §2 |
| 12 | Repositori kode bersih, terdokumentasi, lolos tes 30% | REQ §13; RULES §13–14; TASKS Fase 7 |
| 12 | Empat Markdown di root repository | REQ §13.1; TASKS T-01 |
| 12 | Presentasi: bukan happy path, tunjukkan edge case/beban ekstrem | REQ §13.3; TASKS §6 |
| 12 | Kerja individu; tema diundi; tulis REQUIREMENTS.md pertama | REQ header, §3.3; TASKS T-00 |
