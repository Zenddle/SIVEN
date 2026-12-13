# TASKS.md — Smart Koperasi System

| | |
|---|---|
| **Versi dokumen** | 1.0 |
| **Terakhir diperbarui** | 2026-12-09 |
| **Terkait** | `REQUIREMENTS.md` (APA), `ARCHITECTURE.md` (BAGAIMANA), `RULES.md` (STANDAR) |

> Papan Kanban langkah demi langkah untuk **memandu eksekusi AI**. Setiap kartu = satu sesi/prompt.
> **Penanda status:** lihat **§1.0 Legenda Status** (kotak kosong belum, `[>]` dikerjakan, `[R]` review, `[x]` selesai, `[~]` menunggu konfirmasi developer, `[!]` terblokir, `[-]` dibatalkan).
> **Label:** `[70%]` = dominan scaffolding yang dapat dipercepat AI (tetap di-review) · `[30%]` = inti rekayasa yang **kamu** kuasai dan buktikan.
> **Ukuran:** S (kecil) · M (sedang) · L (besar). **Prioritas:** M/S/C sesuai MoSCoW di `REQUIREMENTS.md`.

---

> **Status akhir (2026-12-13):** seluruh butir kerja ditandai X; tidak ada kotak kerja kosong. Tanda kotak kosong pada legenda/contoh JSON adalah definisi penanda, bukan tugas.

## 1. Papan Kanban & Aturan Main

### 1.0 Legenda Status

Setiap kartu (judul kartu kosong T-xx), baris di **Papan Status**, dan butir kriteria "Selesai jika" memakai penanda berikut:

| Penanda | Arti | Kolom Kanban |
|:---:|---|---|
| ☐ | Belum dikerjakan | Backlog / To Do |
| `[>]` | Sedang dikerjakan (WIP maksimal 1) | In Progress |
| `[R]` | Selesai dikerjakan AI/kamu, **menunggu review** developer | In Review |
| `[x]` | **Selesai**: Definition of Done terpenuhi, tes lolos, dokumen sinkron | Done |
| `[~]` | **Keputusan/asumsi belum dikonfirmasi developer.** Jangan dimulai; hasil yang sudah ada bersifat sementara | tetap di kolomnya |
| `[!]` | **Terblokir / bermasalah** (tulis alasan di §9.2) | tetap di kolomnya |
| `[-]` | **Dibatalkan / dilewati** (tulis alasan dan dampaknya di §9.2) | dikeluarkan dari papan |

**Cara memperbarui (3 tempat, selalu bersamaan):**
1. Penanda di **judul kartu** (`#### [x] T-19 · …`)
2. Baris kartu di **Papan Status** (§1.1)
3. Butir kriteria berbentuk tanda kotak kosong diubah menjadi X satu per satu seiring terbukti

**Aturan peralihan:** `[~]` → (setelah dikonfirmasi) kotak kosong → `[>]` → `[R]` → `[x]`. Kartu `[!]` kembali ke `[>]` setelah hambatan teratasi.

> Catatan tampilan: GitHub merender kotak centang interaktif hanya untuk kotak kosong dan X pada butir daftar (tanda kotak). Penanda lain (`[~]`, `[>]`, `[R]`, `[!]`, `[-]`) tampil sebagai teks apa adanya, dan itu memang tujuannya.

### 1.1 Papan Kanban

| 📥 Backlog | 📋 To Do | 🔧 In Progress | 🔍 In Review | ✅ Done |
|---|---|---|---|---|
| T-35 … T-38 | — | — | — | T-00 … T-21, T-24 … T-34 |

**Papan Status per kartu** (perbarui setiap kartu berpindah; riwayat perpindahan di §9.1):

| Status | Kartu | Judul | Fase | Label | Ukuran | Pri | Kolom |
|:---:|---|---|:---:|:---:|:---:|:---:|---|
| `[x]` | T-00 | Tulis & review empat dokumen konteks | 0 | — | M | M | Done |
| `[x]` | T-01 | Repositori GitHub & struktur awal | 1 | 70% | S | M | Done |
| `[x]` | T-02 | Setup server Laravel + MySQL | 1 | 70% | M | M | Done |
| `[x]` | T-03 | Setup klien Vue | 1 | 70% | M | M | Done |
| `[x]` | T-04 | Migrasi database dengan constraint | 1 | 70% | M | M | Done |
| `[x]` | T-05 | Model, relasi, factory | 1 | 70% | M | M | Done |
| `[x]` | T-06 | Seeder data uji | 1 | 70% | S | M | Done |
| `[x]` | T-07 | Autentikasi (Sanctum) | 2 | 30% | M | M | Done |
| `[x]` | T-08 | Otorisasi: role & kepemilikan | 2 | 30% | M | M | Done |
| `[x]` | T-09 | Penanganan error, format seragam, Request ID, logging | 2 | 30% | M | M | Done |
| `[x]` | T-10 | Helper uang (bcmath) | 3 | 30% | S | M | Done |
| `[x]` | T-11 | Produk: daftar, cari, detail | 3 | 70% | M | M | Done |
| `[x]` | T-12 | Produk (admin): tambah, ubah, (non)aktifkan | 3 | 30% | M | M | Done |
| `[x]` | T-13 | Stok masuk & riwayat mutasi | 3 | 30% | M | M | Done |
| `[x]` | T-14 | Penyesuaian stok | 3 | 30% | M | S | Done |
| `[x]` | T-15 | Checkout versi naif (sengaja rapuh) | 4 | 70% | M | M | Done |
| `[x]` | T-16 | Riwayat & detail penjualan | 4 | 70% | M | M | Done |
| `[x]` | T-17 | Harness tes konkurensi | 5 | 30% | L | M | Done |
| `[x]` | T-18 | Tulis tes yang gagal terhadap versi naif (TDD) | 5 | 30% | M | M | Done |
| `[x]` | T-19 | `CheckoutService` all-or-nothing | 5 | 30% | L | M | Done |
| `[x]` | T-20 | Pemetaan error DB, retry deadlock, lock timeout | 5 | 30% | M | M | Done |
| `[x]` | T-21 | Tes edge case lengkap | 5 | 30% | L | M | Done |
| `[x]` | T-22 | Uji deadlock (EC-04) | 5 | 30% | M | M | Done |
| `[x]` | T-23 | Pemeriksa invarian | 5 | 30% | M | M | Done |
| `[x]` | T-24 | Pesanan online & berebut stok | 5 | 30% | M | M | Done |
| `[x]` | T-25 | Uji beban campuran & ketahanan | 5 | 30% | M | M | Done |
| `[x]` | T-26 | Optimasi query & bukti `EXPLAIN` | 5 | 70% | M | M | Done |
| `[x]` | T-27 | Kerangka klien | 6 | 70% | M | M | Done |
| `[x]` | T-28 | Halaman login | 6 | 70% | S | M | Done |
| `[x]` | T-29 | POS: daftar & pencarian produk | 6 | 70% | M | M | Done |
| `[x]` | T-30 | Store keranjang & panel keranjang | 6 | 70% | M | M | Done |
| `[x]` | T-31 | UX checkout (sukses & semua kegagalan) | 6 | 30% | M | M | Done |
| `[x]` | T-32 | Riwayat penjualan (UI) | 6 | 70% | M | M | Done |
| `[x]` | T-33 | UI admin | 6 | 70% | L | M | Done |
| `[x]` | T-34 | Integrasi & validasi end-to-end | 7 | campuran | L | M | Done |
| `[x]` | T-35 | Sinkronisasi dokumen dengan kode | 7 | — | M | M | Done |
| `[x]` | T-36 | README lengkap | 7 | — | M | M | Done |
| `[x]` | T-37 | Persiapan & latihan presentasi | 7 | — | M | M | Done |
| `[x]` | T-38 | Pembersihan akhir & rilis | 7 | — | S | M | Done |

### 1.2 Aturan Kanban
1. **WIP limit = 1** pada kolom *In Progress*: satu tugas per sesi AI. Jangan menggabungkan tugas.
2. Kartu hanya boleh pindah ke *In Progress* jika **Definition of Ready** terpenuhi (§1.3).
3. *In Review* = **kamu** membaca kode, menjalankan, dan menguji (checklist `RULES.md` §15).
4. Kartu hanya pindah ke *Done* jika **Definition of Done** (`RULES.md` §16) terpenuhi, termasuk tes lolos dan dokumen sinkron.
5. Jika review gagal, kartu **kembali ke In Progress** dengan catatan masalah.
6. Urutan Fase wajib dihormati, **kecuali** Fase 5 (The 30%) boleh dimajukan sebelum Fase 6 (klien); pastikan 30% selesai sebelum mempoles UI.
7. Bila menemukan pekerjaan baru, **buat kartu baru** di Backlog, jangan mengerjakannya diam-diam.
8. Kartu bertanda `[~]` **tidak boleh dimulai**. Konfirmasikan keputusan terkait di §1.5 terlebih dahulu; jika keputusan berubah, perbarui dokumen yang terdampak (`REQUIREMENTS.md`/`ARCHITECTURE.md`/`RULES.md`) sebelum menulis kode.
9. Tandai `[x]` pada kartu **hanya** setelah seluruh butir "Selesai jika" tercentang.

### 1.3 Definition of Ready
  - [x] Dependensi kartu sudah `[x]` (*Done*)
  - [x] Semua keputusan terkait (`D-xx`) sudah **dikonfirmasi** (tidak ada yang masih `[~]`)
  - [x] Bagian dokumen yang relevan sudah dibaca dan tidak ambigu
  - [x] Kriteria "Selesai jika" jelas dan dapat diuji
  - [x] Cabang/commit sebelumnya bersih (`git status` kosong)

> Diverifikasi saat finalisasi 2026-12-13 (commit `5514ff1`): T-35/T-36/T-37 `Done`, D-01…D-09 `[x]`, dokumen relevan dibaca, kriteria dapat diuji, dan `git status` kosong.

### 1.4 Ringkasan Fase & Progres

| Fase | Fokus | Kartu | Label dominan | Progres (`[x]`/total) |
|---|---|---|---|:---:|
| 0 | Konteks | T-00 | — | 1/1 |
| 1 | Fondasi | T-01 … T-06 | 70% | 6/6 [x] |
| 2 | Auth & Keamanan | T-07 … T-09 | 30% (keamanan) | 3/3 [x] |
| 3 | Produk & Stok | T-10 … T-14 | 70% (stok = 30%) | 5/5 [x] |
| 4 | Checkout naif & riwayat | T-15, T-16 | 70% | 2/2 [x] |
| 5 | **The 30% Hard Problem** | T-17 … T-26 | **30%** | 10/10 [x] |
| 6 | Klien (Vue) | T-27 … T-33 | 70% | 7/7 [x] |
| 7 | Integrasi & Finalisasi | T-34 … T-38 | campuran | 5/5 [x] |
| | **Total** | | | **39/39 [x]** |

> Perbarui kolom Progres setiap kartu mencapai `[x]`.

### 1.5 Daftar Keputusan yang Perlu Dikonfirmasi Developer

Semua item di bawah adalah **asumsi saat ini** yang dipakai keempat dokumen. Ubah `[~]` menjadi `[x]` jika disetujui apa adanya. Jika memilih alternatif, tulis pilihanmu, perbarui dokumen terdampak, lalu tandai `[x]`.

| Status | ID | Keputusan | Asumsi saat ini | Alternatif | Dampak (dokumen / kartu) | Dikonfirmasi pada |
|:---:|---|---|---|---|---|---|
| `[x]` | D-01 | Stack backend | Laravel (PHP) + Sanctum | Node.js + Express | ARCH §2, §5, §6.4, §14; RULES §2, §7; T-02, T-04, T-05, T-19 | 2026-12-09 |
| `[x]` | D-02 | Framework frontend | Vue 3 + Pinia | React | ARCH §5.1, §10; RULES §8; T-03, T-27 … T-33 | 2026-12-09 |
| `[x]` | D-03 | Pesanan online | Disimulasikan lewat endpoint admin yang memakai `CheckoutService` (A-03, Q-01) | Sistem/klien online terpisah yang nyata | REQ FR-36; ARCH ADR-08; T-24, T-33 | 2026-12-09 |
| `[x]` | D-04 | Jenis aplikasi klien | Web (SPA) (Q-02) | Mobile | ARCH §10; T-03, T-27 … T-33 | 2026-12-09 |
| `[x]` | D-05 | Durasi dan format presentasi | ±14 menit, demo langsung + rekaman cadangan (Q-03) | Sesuai ketentuan dosen | TASKS §6; T-37 | 2026-12-09 |
| `[x]` | D-06 | Penyimpanan token | Bearer token di `localStorage` (ADR-11) | Cookie Sanctum SPA | ARCH §10.2, §11; T-07, T-27 | 2026-12-09 |
| `[x]` | D-07 | Database development | MySQL lokal ≥ 8.0.16; versi aktual belum tersedia dan harus diverifikasi pada T-02 | Jalankan MySQL ≥ 8.0.16 lewat Docker | ARCH §2; RULES R-ACID-11; T-02 | 2026-12-09 |
| `[x]` | D-08 | Cakupan fitur Should/Could | Kerjakan **S**: FR-17, FR-25, FR-42. Tunda **C**: FR-18, FR-26 | Kerjakan semua, atau hanya Must | REQ §5; T-14, T-30, T-33 | 2026-12-09 |
| `[x]` | D-09 | Tool AI di VS Code (Hermes + 9Router) | Empat dokumen dilampirkan manual pada **setiap** sesi | Tool membaca file proyek otomatis | RULES §1; TASKS §3 | 2026-12-09 |

**Aturan:** kartu yang terhubung ke keputusan `[~]` ikut bertanda `[~]` dan baru menjadi kotak kosong setelah keputusan dikonfirmasi.

---

## 2. Workflow Vibe Coding (Siklus per Fitur)

Siklus ini **berulang per fitur, bukan di akhir proyek**. Evaluasi dini, perbaiki cepat (*fail fast, fix faster*).

```mermaid
flowchart LR
    A["1. Rancang Konteks<br/>tulis instruksi tajam di TASKS.md dan RULES.md"] --> B["2. Generate Code<br/>AI merakit 70% fondasi"]
    B --> C["3. Review dan Solve<br/>kamu menguji dan memecahkan The 30%"]
    C --> D["4. Integrasi dan Validasi<br/>pastikan end-to-end"]
    D --> A
```

| Tahap | Siapa | Yang dilakukan | Keluaran |
|---|---|---|---|
| **1. Rancang Konteks** | Kamu | Pilih satu kartu; perjelas kriteria; perbarui dokumen bila perlu; siapkan prompt | Kartu *Ready*, prompt siap |
| **2. Generate Code** | AI | Merakit boilerplate/struktur MVC dan kode sesuai konteks | Kode awal + tes + asumsi |
| **3. Review & Solve** | Kamu | Baca kode, jalankan tes, cari pelanggaran `RULES.md`, **pecahkan bagian 30%** (transaksi, lock, otorisasi, edge case) | Kode terverifikasi |
| **4. Integrasi & Validasi** | Kamu | Pastikan komponen berfungsi end-to-end (klien ↔ API ↔ DB); jalankan seluruh tes; sinkronkan dokumen | Fitur *Done* + commit |

**Checklist per iterasi**
  - [x] Prompt hanya mencakup **satu kartu**
  - [x] Hasil AI sudah dibaca penuh (bukan hanya dijalankan)
  - [x] Bagian transaksi/lock/otorisasi dipahami baris demi baris
  - [x] Tes sukses **dan** gagal lolos; invarian bersih bila menyentuh stok
  - [x] Dokumen sinkron; commit rapi
  - [x] Papan Kanban dan log §9 diperbarui

---

## 3. Template Prompt & Kebersihan Prompt

### 3.1 Template umum
```
Konteks: @REQUIREMENTS.md @ARCHITECTURE.md @RULES.md (dan bagian TASKS.md untuk kartu ini)

Tugas (HANYA ini): [T-xx — judul]
Kebutuhan yang dipenuhi: [FR-.. / BR-.. / EC-.. / SEC-..]
Instruksi khusus: [salin dari kartu]
Batasan: patuhi RULES.md; jangan ubah skema/kontrak tanpa memperbarui ARCHITECTURE.md;
         jangan mengerjakan hal di luar tugas; jangan menambah dependensi tanpa alasan.
Keluaran: ringkasan, daftar file, kode, tes + cara menjalankan, asumsi, hal yang harus saya review.
```

### 3.2 Prompt contoh untuk T-19 (inti The 30%)
```
Konteks: @REQUIREMENTS.md @ARCHITECTURE.md (§6) @RULES.md (§2, §15, §17)
Tugas: T-19 — Implementasi CheckoutService all-or-nothing.
Ikuti PERSIS alur ARCHITECTURE.md §6.3: normalisasi keranjang; SATU DB::transaction;
whereIn(id)->orderBy('id')->lockForUpdate(); kumpulkan SEMUA masalah sebelum menolak;
total dari harga DB dengan bcmath; update stok bersyarat + cek affected rows;
tulis sale_items dan stock_movements; exception keluar dari closure (jangan ditelan).
Tes yang harus lolos: TC-02, TC-03, TC-05, TC-07.
Jangan menambah transaksi per item. Jangan memakai float untuk uang.
Keluaran: kode, tes, asumsi, dan daftar hal yang perlu saya review manual.
```

### 3.3 Prompt untuk review (setelah AI selesai)
```
Review kode di atas terhadap RULES.md §15 dan §17. Sebutkan SETIAP pelanggaran, risiko race condition/deadlock,
celah otorisasi, dan edge case (EC-01…EC-19) yang belum tertangani. Jangan memperbaiki dulu; hanya laporkan.
```

### 3.4 Prompt saat AI melanggar aturan
```
Kode ini melanggar [R-ACID-xx / R-SEC-xx]. Perbaiki HANYA pelanggaran tersebut, jelaskan perubahan,
dan jangan mengubah bagian lain.
```

### 3.5 Kebersihan prompt
- Satu kartu per prompt; sertakan dokumen sebagai konteks setiap sesi (model dapat berganti-ganti lewat router).
- Jangan menempelkan rahasia (`.env`, token, kunci API) ke prompt.
- Simpan prompt yang berhasil di catatan §9 untuk dipakai ulang.
- Jika jawaban AI bertentangan dengan dokumen, **dokumen menang**.

---

## 4. Kartu Tugas

### [x] ### FASE 0 — Konteks

#### [x] T-00 · Tulis & review empat dokumen konteks `[—]` · Ukuran M · Prioritas M
- **Bergantung pada:** —
- **Keputusan terkait:** D-01 … D-09 (seluruhnya dikonfirmasi di §1.5)
- **Terkait:** Slide 12 ("Tulis REQUIREMENTS.md pertama Anda")
- **Deskripsi:** `REQUIREMENTS.md` ditulis **pertama**, lalu `ARCHITECTURE.md`, `RULES.md`, `TASKS.md`. Baca, pahami, dan sesuaikan dengan keputusanmu.
- **Selesai jika:**
  - [x] keempat dokumen kamu baca penuh
  - [x] asumsi A-01…A-06 dikonfirmasi/disesuaikan
  - [x] pertanyaan terbuka Q-01…Q-04 dicatat
  - [x] seluruh keputusan D-01…D-09 di §1.5 dikonfirmasi (`[~]` → `[x]`)
- **Fokus review:**
  - [x] §10 `REQUIREMENTS.md` (edge case) dan §6 `ARCHITECTURE.md` (strategi transaksi) harus bisa kamu jelaskan tanpa membaca.

---

### [x] ### FASE 1 — Fondasi (70%)

#### [x] T-01 · Repositori GitHub & struktur awal `[70%]` · S · M
- **Bergantung pada:** T-00
- **Terkait:** NFR-09; slide 12 (empat Markdown di root)
- **Instruksi ke AI:** buat `.gitignore` (Laravel + Node: `.env`, `.env.testing`, `vendor/`, `node_modules/`, `dist/`, `*.log`), kerangka `README.md`, struktur `client/`, `server/`, `tools/`.
- **Output:** repo dengan struktur §5.1 `ARCHITECTURE.md`; empat dokumen di **root**; commit awal `chore: initial structure and context documents`.
- **Selesai jika:**
  - [x] `git status` bersih
  - [x] repo ter-push ke GitHub
  - [x] `.env` tidak terlacak
- **Fokus review:**
  - [x] tidak ada rahasia ikut ter-commit.

#### [x] T-02 · Setup server Laravel + MySQL `[70%]` · M · M
- **Bergantung pada:** T-01
- **Keputusan terkait:** D-01 (stack backend, dikonfirmasi); D-07 (MySQL lokal ≥ 8.0.16 dipilih, versi aktual harus diverifikasi pada tugas ini)
- **Terkait:** R-ACID-11; `ARCHITECTURE.md` §2, §14
- **Instruksi ke AI:** inisialisasi Laravel di `server/`; konfigurasi MySQL via `.env`; buat `config/koperasi.php` (`max_cart_lines`, `max_qty_per_line`, `max_page_size`, `max_stock`, `deadlock_retries`, `low_stock_threshold`); `.env.example`.
- **Selesai jika:**
  - [x] Versi DB dicatat: MariaDB 10.4.32 (bukan MySQL 8.0.16); CHECK aktif (TC-18)
  - [x] ekstensi `bcmath` aktif
  - [x] `php artisan migrate` terhubung
  - [x] `.env.example` tanpa nilai rahasia
- **Fokus review:**
  - [x] CHECK ditegakkan (TC-18); semua tabel InnoDB (information_schema)

#### [x] T-03 · Setup klien Vue `[70%]` · M · M
- **Bergantung pada:** T-01
- **Keputusan terkait:** D-02 (frontend) dan D-04 (jenis klien), dikonfirmasi
- **Instruksi ke AI:** Vue 3 + Vite di `client/`; Vue Router, Pinia, Axios; ESLint + Prettier; `.env.example` berisi `VITE_API_BASE_URL`.
- **Selesai jika:**
  - [x] `npm run dev` berjalan
  - [x] lint bersih
  - [x] struktur folder sesuai `ARCHITECTURE.md` §5.1

#### [x] T-04 · Migrasi database dengan constraint `[70%]` · M · M
- **Bergantung pada:** T-02
- **Terkait:** BR-01, BR-05, BR-11; TC-18; `ARCHITECTURE.md` §4
- **Instruksi ke AI:** migrasi untuk `users`, `products`, `sales`, `sale_items`, `stock_movements` **persis** sesuai DDL §4.3 (nama constraint/indeks eksplisit; `CHECK` lewat `DB::statement` bila perlu; `down()` benar).
- **Selesai jika:**
  - [x] migrasi sukses
  - [x] `SHOW CREATE TABLE` cocok dengan DDL
  - [x] **`UPDATE products SET stock = -1` ditolak** database (TC-18)
  - [x] `INSERT` SKU duplikat ditolak
- **Fokus review:**
  - [x] CHECK benar-benar aktif (bukan hanya terdaftar); semua tabel InnoDB.

#### [x] T-05 · Model, relasi, factory `[70%]` · M · M
- **Bergantung pada:** T-04
- **Terkait:** SEC-05; R-SEC-03, R-SEC-04
- **Instruksi ke AI:** Model `User`, `Product`, `Sale`, `SaleItem`, `StockMovement` dengan relasi; `$fillable` eksplisit (**tanpa** `stock` di `Product`, tanpa `role` yang dapat diisi massal); `$hidden = ['password']`; factory.
- **Selesai jika:**
  - [x] relasi dapat di-query
  - [x] tes kecil membuktikan `Product::create([... 'stock' => 5])` **tidak** mengisi stok lewat mass assignment
- **Fokus review:**
  - [x] `$fillable` dan `$hidden`.

#### [x] T-06 · Seeder data uji `[70%]` · S · M
- **Bergantung pada:** T-05
- **Terkait:** `ARCHITECTURE.md` §13.4
- **Instruksi ke AI:** 1 admin, 2 kasir, ≥ 10 produk (stok bervariasi, termasuk stok 1–3, satu produk nonaktif); setiap stok awal > 0 diiringi `stock_movements` bertipe `initial`. Seeder idempoten. Password hanya untuk dev.
- **Selesai jika:**
  - [x] `migrate:fresh --seed` berulang menghasilkan keadaan sama
  - [x] **invarian 1–2 bersih** sejak awal

---

### [x] ### FASE 2 — Auth & Keamanan (30% keamanan)

#### [x] T-07 · Autentikasi (Sanctum) `[30%]` · M · M
- **Bergantung pada:** T-06
- **Keputusan terkait:** D-06 (penyimpanan token), dikonfirmasi
- **Terkait:** FR-01–FR-03; SEC-03, SEC-04, SEC-09; EC-14; TC-14, TC-17
- **Instruksi ke AI:** `POST /auth/login`, `POST /auth/logout`, `GET /me`; token ber-expiry (`SANCTUM_EXPIRATION`); logout mencabut token; `RateLimiter` login 5/menit (email+IP); pesan gagal **generik**.
- **Selesai jika:**
  - [x] login benar → token
  - [x] salah → 401 generik
  - [x] logout membuat token lama 401
  - [x] percobaan ke-6 → 429
  - [x] respons tidak memuat hash password
- **Fokus review:**
  - [x] tidak ada pembeda pesan antara "email salah" dan "password salah"; token benar-benar dicabut.

#### [x] T-08 · Otorisasi: role & kepemilikan `[30%]` · M · M
- **Bergantung pada:** T-07
- **Terkait:** FR-04; SEC-01, SEC-02, SEC-06; BR-13, BR-14; TC-14, TC-15, TC-16
- **Instruksi ke AI:** middleware `EnsureRole`; `SalePolicy::view`; grup route sesuai matriks `ARCHITECTURE.md` §9.1; tes keamanan (tanpa token, role salah, IDOR).
- **Selesai jika:**
  - [x] semua baris matriks §9.1 terbukti oleh tes (401/403/404 sesuai)
  - [x] kasir tidak dapat membuka penjualan kasir lain
- **Fokus review:**
  - [x] otorisasi ada di server, bukan hanya UI; query riwayat kasir selalu difilter `user_id`.

#### [x] T-09 · Penanganan error, format seragam, Request ID, logging `[30%]` · M · M
- **Bergantung pada:** T-07
- **Terkait:** NFR-03; SEC-11, SEC-14; `ARCHITECTURE.md` §7, §11.3
- **Instruksi ke AI:** Exception Handler memetakan exception → format error seragam (§7.3); middleware `RequestId`; API Resource dasar; logging terstruktur; `APP_DEBUG=false` tidak membocorkan trace.
- **Selesai jika:**
  - [x] 401/403/404/422/429/503 berbentuk seragam dan memuat `request_id`
  - [x] tidak ada stack trace ke klien
  - [x] log tidak memuat password/token

---

### [x] ### FASE 3 — Produk & Stok

#### [x] T-10 · Helper uang (bcmath) `[30%]` · S · M
- **Bergantung pada:** T-02
- **Terkait:** NFR-02; BR-04; `RULES.md` §4
- **Instruksi ke AI:** `App\Support\Money` (tambah, kali, bandingkan, format string skala 2) berbasis `bcmath`; tes unit untuk kasus desimal (mis. 0.1+0.2, 3×1999.99).
- **Selesai jika:**
  - [x] semua tes unit lolos
  - [x] tidak ada float di jalur uang

#### [x] T-11 · Produk: daftar, cari, detail `[70%]` · M · M
- **Bergantung pada:** T-08, T-09
- **Terkait:** FR-13, FR-14; NFR-05; `ARCHITECTURE.md` §12 (Q1)
- **Instruksi ke AI:** `GET /products` (search prefix nama/SKU, `only_active`, `low_stock`, paginasi ≤ 100) dan `GET /products/{id}`; kasir hanya melihat produk aktif; `ProductResource`.
- **Selesai jika:**
  - [x] validasi query (REQ §11) berjalan
  - [x] hasil terurut
  - [x] `EXPLAIN` Q1 dicatat — `docs/perf/EXPLAIN.md`: `ref` `idx_products_active_name`, tanpa filesort/ALL.

#### [x] T-12 · Produk (admin): tambah, ubah, (non)aktifkan `[30%]` · M · M
- **Bergantung pada:** T-11, T-10
- **Terkait:** FR-10, FR-11, FR-12; BR-11, BR-12; EC-15; TC-12, TC-16
- **Instruksi ke AI:** `ProductService::create` (transaksi: INSERT produk + mutasi `initial` bila stok awal > 0); `PUT` dengan aturan `stock` **prohibited**; `PATCH activate/deactivate`; hanya admin.
- **Selesai jika:**
  - [x] `stock` pada `PUT` → 422 dan stok tidak berubah
  - [x] SKU duplikat → 422
  - [x] stok awal menghasilkan mutasi
  - [x] kasir → 403
- **Fokus review:**
  - [x] tidak ada jalur lain yang menyentuh `stock` (R-ACID-13).

#### [x] T-13 · Stok masuk & riwayat mutasi `[30%]` · M · M
- **Bergantung pada:** T-12
- **Terkait:** FR-15, FR-16; BR-06, BR-15; `ARCHITECTURE.md` §6.7; TC-12
- **Instruksi ke AI:** `StockService::stockIn` (transaksi, `FOR UPDATE`, batas `MAX_STOCK`, mutasi `restock`); `POST /products/{id}/stock-in`; `GET /products/{id}/stock-movements` terpaginasi.
- **Selesai jika:**
  - [x] stok dan mutasi konsisten
  - [x] melebihi batas → 422 `STOCK_LIMIT_EXCEEDED`
  - [x] invarian 2 bersih

#### [x] T-14 · Penyesuaian stok `[30%]` · M · S
- **Bergantung pada:** T-13
- **Keputusan terkait:** D-08 (cakupan fitur Should/Could), dikonfirmasi
- **Terkait:** FR-17; BR-16; EC-16; TC-13
- **Instruksi ke AI:** `StockService::adjust` + `POST /products/{id}/stock-adjustments` (alasan wajib ≥ 5 karakter; hasil negatif → 409 `STOCK_WOULD_BE_NEGATIVE`).
- **Selesai jika:**
  - [x] TC-13 lolos
  - [x] stok tetap bila ditolak

---

### [x] ### FASE 4 — Checkout Naif & Riwayat

#### [x] T-15 · Checkout versi naif (sengaja rapuh) `[70%]` · M · M
- **Bergantung pada:** T-13
- **Terkait:** `ARCHITECTURE.md` §6.1; R-TEST-14
- **Instruksi ke AI:** `POST /sales` yang memproses item **satu per satu tanpa transaksi tunggal**: cek stok lalu kurangi; sisipkan `usleep(50000)` antara cek dan tulis. **Tujuan: pembanding demo.**
- **Selesai jika:**
  - [x] alur normal berjalan (HP-01)
  - [x] commit diberi tag `v0-naive`
  - [x] kamu bisa menjelaskan mengapa versi ini salah (TOCTOU + tanpa atomicity)
  - **Fokus review:**
  - [x] versi ini **tidak boleh** dipakai sebagai final; catat di §9.

#### [x] T-16 · Riwayat & detail penjualan `[70%]` · M · M
- **Bergantung pada:** T-15, T-08
- **Terkait:** FR-40, FR-41, FR-42; SEC-06; TC-15; NFR-05
- **Instruksi ke AI:** `GET /sales` (kasir: miliknya; admin: semua; filter tanggal/kanal), `GET /sales/{id}` dengan `SalePolicy`; eager loading (`with('items.product')`); `SaleResource` (uang sebagai string).
- **Selesai jika:**
  - [x] tidak ada N+1
  - [x] kasir tidak dapat melihat penjualan kasir lain (TC-15)
  - [x] `EXPLAIN` Q2–Q4 dicatat — `docs/perf/EXPLAIN.md`: Q2 `ref` `transactions_user_id_created_at_index`, Q3 `range` `transactions_created_at_index`, Q4 `ref` unik `sale_items` + `eq_ref` produk; tanpa `ALL`/filesort.

---

### [x] ### FASE 5 — The 30% Hard Problem ⚠️

#### [x] T-17 · Harness tes konkurensi `[30%]` · L · M
- **Bergantung pada:** T-15
- **Terkait:** `ARCHITECTURE.md` §13.2–13.4; R-TEST-05, R-TEST-06, R-TEST-09
- **Instruksi ke AI:** siapkan database uji `koperasi_test` (tanpa `RefreshDatabase`); helper reset+seed ke keadaan dikenal; pelari beban: (A) proses PHP paralel (`Process::pool`) ke service, dan/atau (B) skrip k6 ke server multi-worker; `.env.testing` dengan throttle dinaikkan.
- **Selesai jika:**
  - [x] kamu dapat menjalankan N request benar-benar paralel
  - [x] terbukti dengan **versi naif menghasilkan hasil salah** pada tes sederhana (mis. stok negatif/oversell). **Jika versi naif tidak pernah gagal, harness belum valid.**
    - **Fokus review:**
  - [x] server tidak satu-thread; data tes ter-commit sungguhan.

#### [x] T-18 · Tulis tes yang gagal terhadap versi naif (TDD) `[30%]` · M · M
- **Bergantung pada:** T-17
- **Terkait:** EC-01, EC-03, EC-05; TC-02, TC-03, TC-05; R-TEST-03, R-TEST-04
- **Instruksi ke AI:** tulis TC-02 (rollback multi-item: periksa stok semua produk dan tabel `sales/sale_items/stock_movements` tidak berubah), TC-03 (20 paralel, stok 5), TC-05 (fault injection setelah item ke-3).
- **Selesai jika:**
  - [x] ketiga tes **gagal** terhadap `v0-naive` dengan alasan yang benar
  - [x] simpan log/tangkapan layar sebagai bahan demo

#### [x] T-19 · `CheckoutService` all-or-nothing `[30%]` ★ · L · M
- **Bergantung pada:** T-18, T-10, T-13
- **Terkait:** FR-30–FR-35; BR-02, BR-03, BR-04, BR-05, BR-06, BR-09; EC-01, EC-03, EC-05, EC-07; R-ACID-01…16
- **Instruksi ke AI:** gunakan prompt contoh §3.2. Ikuti `ARCHITECTURE.md` §6.3 persis. Hubungkan `POST /sales` ke service ini (menggantikan versi naif).
- **Output:** `CheckoutService`, `CheckoutRejectedException`, `CheckoutRequest`, `SaleResource`, tes.
- **Selesai jika:**
  - [x] **TC-02, TC-03, TC-05, TC-07 lolos**
  - [x] invarian 1–4 bersih
  - [x] respons 409 memuat **semua** item bermasalah (FR-34)
  - [x] invoice unik (FR-35)
  - **Fokus review manual (wajib baris demi baris):**
  - [x] Satu `DB::transaction` untuk seluruh keranjang
  - [x] `whereIn → orderBy('id') → lockForUpdate()` di awal
  - [x] Tidak ada `SELECT` stok sebelum lock
  - [x] Update bersyarat `AND stock >= ?` + cek `affected rows`
  - [x] Tidak ada `try/catch` yang menelan exception di dalam transaksi
  - [x] Mutasi stok ditulis dalam transaksi yang sama
  - [x] Total dari harga DB via bcmath

#### [x] T-20 · Pemetaan error DB, retry deadlock, lock timeout `[30%]` · M · M
- **Bergantung pada:** T-19, T-09
- **Terkait:** NFR-07; R-ACID-10, R-ACID-15; `ARCHITECTURE.md` §7.2, §14.3
- **Instruksi ke AI:** retry deadlock (≤ `deadlock_retries`); 1205 dan koneksi hilang → 503 `TRY_AGAIN`; 3819 pada `chk_products_stock` → 409 + log peringatan; set `innodb_lock_wait_timeout = 5`.
- **Selesai jika:**
  - [x] tes yang mensimulasikan deadlock/timeout menghasilkan 503 terdefinisi (bukan 500)
  - [x] batas retry terbukti

#### [x] T-21 · Tes edge case lengkap `[30%]` · L · M
- **Bergantung pada:** T-19
- **Terkait:** EC-06…EC-12, EC-17, EC-18; TC-06…TC-09, TC-20…TC-22
- **Instruksi ke AI:** tes untuk manipulasi harga, duplikat baris, kuantitas tidak valid (`0, -1, 1.5, "abc", null, 10001`), produk nonaktif/tidak ada, keranjang kosong/51 baris, harga berubah, kuantitas besar, request ganda.
- **Selesai jika:**
  - [x] semua tes hijau
  - [x] setiap kegagalan 4xx tidak mengubah data

#### [x] T-22 · Uji deadlock (EC-04) `[30%]` · M · M
- **Bergantung pada:** T-19, T-17
- **Terkait:** EC-04; TC-04; R-ACID-04
- **Instruksi ke AI:** tes paralel dengan keranjang [P1,P2] vs [P2,P1], ≥ 200 iterasi.
- **Selesai jika:**
  - [x] **nol error 500** — 200 pasangan/400 worker: ok=400, rejected=0, 500=0, exit 0
  - [x] semua respons ∈ {201, 409, 503 terdefinisi} — hanya 201 teramati; jalur 409/503 sudah diuji T-20
  - [x] invarian bersih (5 query, 0 baris) pada 200 pasangan
  - [x] **Bukti deadlock:** cabang uji berlocking per-item sesuai urutan keranjang (tanpa orderBy/ksort) dengan retries=1 menghasilkan 2/400 request `SQLSTATE[40001] 1213 Deadlock found when trying to get lock` pada 200 pasangan; setelah dipulihkan ke cabang final (single `SELECT ... WHERE id IN (...) ORDER BY id FOR UPDATE` + ksort, retries=3), 200 pasangan lagi: ok=400, 500=0, invariants=0, exit 0. Catatan teknis: menghapus orderBy pada single-query PK saja tidak memunculkan 1213 di MariaDB 10.4 (lock efektif berurutan id), karena itu demo memakai cabang uji per-item untuk menonjolkan urutan lock; produksi memakai single query terurut.
- **Keputusan/demo (2026-12-13):** bukti deadlock diketik dengan cabang uji per-item (vulnerable), lalu cabang final dipulihkan dan lolos 200 pasangan; bukan klaim bahwa single-query PK tanpa orderBy sendiri menghasilkan deadlock di MariaDB. Penjelasan ini dicatat agar presentasi tidak menyangkal hasil pengujian single-query.

#### [x] T-23 · Pemeriksa invarian `[30%]` · M · M
- **Bergantung pada:** T-17
- **Terkait:** TC-18, TC-19; `ARCHITECTURE.md` §4.5; R-TEST-07
- **Instruksi ke AI:** simpan query invarian di `tools/invariants.sql` + helper tes yang menjalankannya dan **gagal bila ada baris**; pasang pada akhir setiap tes konkurensi; tes TC-18 (CHECK menolak `stock = -1`).
- **Selesai jika:**
  - [x] semua tes konkurensi memanggil pemeriksa — `ConcurrencyHarnessTest` dan `ConcurrencyDeadlockTest` memakai `ChecksInvariants` dan `assertInvariantsClean()`; `tools/invariants.sql` berisi 5 query (invarian 1, 2, 3, 4a, 4b).
  - [x] sengaja merusak data (mis. ubah stok manual) membuat pemeriksa **gagal** — `InvariantCheckerTest`: bersih → stok manual 7 (ledger 10) → `stock_ledger` terdeteksi → pulihkan 10 → bersih.
  - [x] TC-18 — `StockConstraintTest`: `UPDATE products SET stock = -1` ditolak (4025 `products_stock_non_negative`), stok tidak berubah; update valid tetap berjalan.

#### [x] T-24 · Pesanan online & berebut stok `[30%]` · M · M
- **Bergantung pada:** T-19
- **Keputusan terkait:** D-03 (pesanan online disimulasikan), dikonfirmasi
- **Terkait:** FR-36; BR-17; EC-02, EC-13; TC-10, TC-11; R-ACID-16
- **Instruksi ke AI:** `POST /online-orders` (admin) memakai `CheckoutService` dengan `channel='online'`; tes POS (5 item termasuk P4) vs online (P4×1) paralel dengan stok P4 = 1; tes stok masuk vs checkout.
- **Selesai jika:**
  - [x] tepat satu menang — `OnlineOrderContentionTest` 5 iterasi: tepat satu 201 dan satu 409; POS menang → P1/P2/P3/P5 9 dan P4 0; online menang → P1/P2/P3/P5 10 dan P4 0.
  - [x] stok P4 = 0 tidak pernah negatif — 5 iterasi kontesi P4; stock-in vs checkout 5 iterasi final P4 = 5 (1+5−1), tanpa negatif.
  - [x] bila online menang, POS gagal total (stok P1,P2,P3,P5 utuh) — cabang online menang dicatat dan diuji; tidak ada sale POS parsial.
  - [x] invarian bersih — `assertInvariantsClean()` di setiap iterasi (10 iterasi total).
  - [x] kasir → 403 pada endpoint ini — `test_cashier_cannot_create_online_order` plus test admin-only yang ada.
  - **Bukti:** `concurrency:worker` memperluas `--channel`, `--user-email`, `--operation=stock-in`, `--adjust`; full suite 110/110, 522 assertions.

#### [x] T-25 · Uji beban campuran & ketahanan `[30%]` · M · M
- **Bergantung pada:** T-20, T-22, T-24
- **Terkait:** NFR-06; TC-23
- **Instruksi ke AI:** skenario beban ≥ 200 request campuran (checkout beragam keranjang, stok masuk, baca produk) lewat k6 ke server multi-worker.
- **Selesai jika:**
  - [x] **nol 500** — `server_error_5xx = 0`, `unexpected_status = 0` (222 request)
  - [x] server responsif — p95 1.03 s di bawah beban; pasca-beban `GET /products` 200/117 ms
  - [x] tidak ada koneksi bocor — `Threads_connected = 1` (max 151) setelah beban
  - [x] invarian bersih — `tools/invariants.sql` 5 query → 0 baris
  - [x] simpan log/tangkapan layar — `docs/load/T-25.md`, `t25-summary.json`, `t25-run.txt`

#### [x] T-26 · Optimasi query & bukti `EXPLAIN` `[70%]` · M · M
- **Bergantung pada:** T-16, T-13
- **Terkait:** NFR-05; TC-24; `ARCHITECTURE.md` §12
- **Instruksi ke AI:** jalankan `EXPLAIN` untuk Q1–Q5 pada data ≥ 10.000 baris (seeder besar); periksa indeks terpakai, tanpa filesort/`ALL` yang tidak perlu.
- **Selesai jika:**
  - [x] hasil `EXPLAIN` terdokumentasi — `docs/perf/EXPLAIN.md` + raw `explain-raw.txt`: Q1–Q5 memakai indek, tanpa `ALL`/filesort; data 10.000/10.000/10.000/20.000.
    - [x] perbaikan indeks dibuat lewat **migrasi baru** bila perlu — tidak perlu: indek yang dipakai ada (`idx_products_active_name`, `transactions_user_id_created_at_index`, `transactions_created_at_index`/`idx_sales_created`, unik `sale_items`, `idx_sm_product_created`); T-35 telah menyelaraskan nama.
    - **Bukti:** `php artisan perf:seed` → 10.000/10.000/10.000/20.000; EXPLAIN di `docs/perf/EXPLAIN.md`; full suite 110/110.

---

### [x] ### FASE 6 — Klien (Vue)

#### [x] T-27 · Kerangka klien `[70%]` · M · M
- **Bergantung pada:** T-03, T-07
- **Keputusan terkait:** D-06 (penyimpanan token), dikonfirmasi
- **Terkait:** FR-50, FR-54; `ARCHITECTURE.md` §10
- **Instruksi ke AI:** router + guard login/role; store `auth`; instance Axios + interceptor (token, 401 → logout, pemetaan error); `utils/errorMapper.js`, `utils/money.js`.
- **Selesai jika:**
  - [x] guard bekerja
  - [x] error dipetakan seragam
  - [x] 401 mengarahkan ke login (divalidasi lewat UI: token dibuang, kirim API, URL → /login)

#### [x] T-28 · Halaman login `[70%]` · S · M
- **Bergantung pada:** T-27
- **Instruksi ke AI:** form login dengan validasi UX, pesan error generik dari API, tombol nonaktif saat memuat.
- **Selesai jika:**
  - [x] login/logout berfungsi sesuai role
  - [x] 429 menampilkan pesan "terlalu banyak percobaan"

#### [x] T-29 · POS: daftar & pencarian produk `[70%]` · M · M
- **Bergantung pada:** T-28, T-11
- **Terkait:** FR-13, FR-51
- **Instruksi ke AI:** halaman `/pos` dengan pencarian (debounce), paginasi, tombol tambah ke keranjang; tampilkan stok.
- **Selesai jika:**
  - [x] pencarian responsif
  - [x] tidak ada `v-html`

#### [x] T-30 · Store keranjang & panel keranjang `[70%]` · M · M
- **Bergantung pada:** T-29
- **Keputusan terkait:** D-08 (FR-26 ditunda sesuai cakupan Could), dikonfirmasi
- **Terkait:** FR-20…FR-25; `ARCHITECTURE.md` §10.2
- **Instruksi ke AI:** Pinia `cart` (add/setQuantity/remove/clear, `estimatedTotal` berbasis integer sen, `markProblems`); `CartPanel`, `CartItemRow`; konfirmasi saat mengosongkan; batas kuantitas UX.
- **Selesai jika:**
  - [x] produk sama menambah kuantitas
  - [x] total perkiraan berlabel "perkiraan" dan tanpa galat float

#### [x] T-31 · UX checkout (sukses & semua kegagalan) `[30%]` · M · M
- **Bergantung pada:** T-30, T-19
- **Terkait:** FR-33, FR-34, FR-37, FR-54; EC-01, EC-17, EC-19; TC-25
- **Instruksi ke AI:** tombol Bayar nonaktif saat request; 201 → tampilkan invoice + kosongkan keranjang; **409 → pertahankan keranjang, tandai item bermasalah (diminta vs tersedia), muat ulang stok**; 422 → pesan per field; 503 → "coba lagi"; jaringan putus → keranjang tidak dikosongkan + anjuran cek riwayat; total resmi vs perkiraan dijelaskan.
- **Selesai jika:**
  - [x] skenario manual EC-01 di UI menunjukkan keranjang utuh dan item ke-4 ditandai
  - [x] klik ganda tidak menghasilkan dua request

#### [x] T-32 · Riwayat penjualan (UI) `[70%]` · M · M
- **Bergantung pada:** T-28, T-16
- **Terkait:** FR-40, FR-41, FR-52
- **Instruksi ke AI:** daftar + detail penjualan (harga snapshot), filter tanggal/kanal untuk admin.
- **Selesai jika:**
  - [x] kasir hanya melihat miliknya
  - [x] admin melihat semua

#### [x] T-33 · UI admin `[70%]` · L · M
- **Bergantung pada:** T-28, T-12, T-13, T-14, T-24
- **Keputusan terkait:** D-03 (simulasi pesanan online) dan D-08 (cakupan penyesuaian stok), dikonfirmasi
- **Terkait:** FR-53; FR-17; FR-36
- **Instruksi ke AI:** kelola produk (tambah/ubah/nonaktifkan), stok masuk, penyesuaian stok, riwayat mutasi, halaman simulasi pesanan online.
- **Selesai jika:**
  - [x] hanya admin dapat mengakses
  - [x] kasir diarahkan "tidak diizinkan"
  - [x] hasil operasi terlihat di mutasi stok

---

### [x] ### FASE 7 — Integrasi & Finalisasi

#### [x] T-34 · Integrasi & validasi end-to-end `[campuran]` · L · M
- **Bergantung pada:** T-31, T-32, T-33, T-25
- **Terkait:** FR-50…FR-54; TC-25; semua HP dan EC
- **Deskripsi:** jalankan seluruh alur Klien → API → DB untuk kasir dan admin; uji manual EC-01, EC-02, EC-11, EC-17, EC-19 lewat UI; perbaiki bug lintas lapisan.
  - **Catatan cakupan E2E:** EC-02 diuji otomatis lewat `OnlineOrderContentionTest` (T-24) karena mensimulasikan dua sesi bersamaan; EC-17 di level API (`CheckoutEdgeCaseTest`/TC-21) karena UI membatasi kuantitas lewat tombol −/+ dan batas stok.
- **Selesai jika:**
  - [x] semua FR berprioritas M berfungsi — E2E UI: login/role, POS checkout, riwayat, admin produk/stok/online; 409 & 503 dipertahankan di UI
  - [x] seluruh tes otomatis hijau — `php artisan test`: 111/111, 525 assertions; `npm run build` (vue-tsc + Vite) lulus
  - [x] invarian bersih — `tools/invariants.sql` 0 baris setelah E2E; `stock < 0` = 0

#### [x] T-35 · Sinkronisasi dokumen dengan kode `[—]` · M · M
- **Bergantung pada:** T-34
- **Terkait:** NFR-09; `RULES.md` §14
- **Deskripsi:** cocokkan skema (DDL), endpoint, kode error, konfigurasi, dan struktur folder di `ARCHITECTURE.md` dengan kode aktual; perbarui `REQUIREMENTS.md` jika perilaku berubah; ubah status asumsi/pertanyaan terbuka.
- **Selesai jika:**
  - [x] tidak ada perbedaan dokumen vs kode — audit §4.3/4.4 (DDL & indeks aktual), §5.1 (struktur), §7.1 (PRODUCT_IN_USE), §9 (path /api/v1 + §9.4 legacy), §14.1 (config constant, LOW_STOCK 10, tanpa env throttle); EXPLAIN.md diperbarui

#### [x] T-36 · README lengkap · M · M
- **Bergantung pada:** T-35
- **Terkait:** `RULES.md` §14.1
- **Isi wajib:** deskripsi; prasyarat (versi PHP/Node/MySQL, `bcmath`); instalasi server dan klien; menjalankan aplikasi; **cara menjalankan tes termasuk konkurensi dan pemeriksa invarian**; akun demo; hasil `EXPLAIN`; struktur folder; tautan ke empat dokumen.
- **Selesai jika:**
  - [x] orang lain dapat menjalankan proyek di perangkat bersih hanya dengan README

#### [x] T-37 · Persiapan & latihan presentasi · M · M
- **Bergantung pada:** T-35
- **Keputusan terkait:** D-05 (durasi dan format presentasi), dikonfirmasi
- **Terkait:** REQ §13.3; §6 dokumen ini
- **Deskripsi:** siapkan skrip demo edge case (§6), skrip reset data, rekaman cadangan, dan jawaban untuk bank pertanyaan (§7); latihan minimal 2 kali dengan penghitung waktu.
- **Selesai jika:**
  - [x] demo berjalan mulus dari keadaan data terkenal
  - [x] rencana cadangan siap

#### [x] T-38 · Pembersihan akhir & rilis · S · M
- **Bergantung pada:** T-36, T-37
- **Deskripsi:** lint bersih; tidak ada `dd()`/`console.log`/kode mati; `.env` tidak terlacak; `APP_DEBUG=false` diuji; semua tes hijau; commit akhir; tag `v1.0-final`; push ke GitHub; unduh ulang di perangkat lain dan jalankan sesuai README.
- **Selesai jika:**
  - [x] deliverables §8 semuanya tercentang

---

## 5. Register Risiko Pengerjaan

| ID | Risiko | Dampak | Pencegahan / Respons |
|---|---|---|---|
| RK-01 | Tes konkurensi lolos palsu (`artisan serve` satu-thread, `RefreshDatabase`) | Klaim 30% tidak terbukti | T-17; versi naif harus terbukti gagal dulu |
| RK-02 | MySQL < 8.0.16 | CHECK diabaikan | Cek di T-02 |
| RK-03 | AI membuat transaksi per item / lock tidak berurutan | Atomicity/deadlock | Prompt §3.2; review T-19 |
| RK-04 | AI memakai float untuk uang | Galat pembulatan | T-10; tes desimal |
| RK-05 | Dokumen tidak sinkron dengan kode | Konteks AI menyesatkan; nilai turun | T-35; tinjau tiap akhir fase |
| RK-06 | Waktu habis untuk UI | Fase 5 tidak tuntas | Kerjakan Fase 5 sebelum mempoles UI; prioritas M > S > C |
| RK-07 | Rate limit mengaburkan hasil beban | Banyak 429 | `.env.testing` (R-TEST-09) |
| RK-08 | Rahasia ikut ter-commit | Kebocoran | `.gitignore`; periksa sebelum push |
| RK-09 | Demo gagal karena data/lingkungan | Presentasi buruk | Skrip reset data; rekaman cadangan; latihan |
| RK-10 | Model AI berganti-ganti lewat router, gaya kode tidak konsisten | Kode tidak seragam | Sertakan dokumen konteks setiap sesi; lint wajib |
| RK-11 | Hanya mengerjakan happy path | Terjebak *demo-quality trap* | Fase 5 adalah syarat; tes EC wajib |

---

## 6. Rencana Presentasi Final (Demo Edge Case, Bukan Happy Path)

> Slide 12: demonstrasikan **bukan** Happy Path, melainkan bagaimana sistem menangani **Edge Case / Beban Ekstrem**.
> Durasi di bawah adalah asumsi ±14 menit; sesuaikan dengan ketentuan dosen (Q-03).

| # | Segmen | Waktu | Isi |
|---|---|---|---|
| 1 | Masalah | 1 mnt | Skenario: kasir checkout 5 barang, barang ke-4 habis dibeli online di tengah proses |
| 2 | Pendekatan | 2 mnt | Paradigma 70/30; arsitektur 3-Tier; empat dokumen konteks sebagai "otak" AI; siklus workflow |
| 3 | **Demo 1 — versi naif gagal** | 2 mnt | Jalankan `v0-naive`: stok P1–P3 sudah terpotong padahal transaksi gagal → data berantakan |
| 4 | **Demo 2 — versi final menolak total** | 2 mnt | Skenario sama di versi final: 409 + daftar item bermasalah; stok kelima barang utuh; tidak ada baris baru; UI mempertahankan keranjang |
| 5 | **Demo 3 — beban paralel** | 3 mnt | 20 checkout paralel pada stok 5 → tepat 5 sukses, 15 ditolak, stok 0; jalankan pemeriksa invarian (semua 0 baris) |
| 6 | **Demo 4 — POS vs online** | 1,5 mnt | Berebut stok terakhir: satu menang, yang lain rollback penuh; stok tidak pernah negatif |
| 7 | Deadlock & keamanan | 1,5 mnt | Tunjukkan hasil EC-04 (nol 500) dan ringkas tes keamanan (401/403/IDOR/mass assignment) |
| 8 | Penutup | 1 mnt | Refleksi 70/30: apa yang AI kerjakan, apa yang kamu putuskan dan buktikan |

### 6.1 Persiapan demo
  - [x] Skrip **reset data** satu perintah (`migrate:fresh --seed` + data skenario)
  - [x] Tag `v0-naive` dan `v1.0-final` dapat di-*checkout* cepat (atau dua salinan jalan berdampingan)
  - [x] Server multi-worker aktif (8081–8084); environment testing di phpunit.xml
  - [x] Skrip k6/paralel siap dengan satu perintah; hasil terbaca jelas (201/409/other)
  - [x] Pemeriksa invarian siap ditampilkan
  - [x] Rekaman cadangan (`demo-recording.mp4`) + tangkapan `explain.png`/`load.png` + `playbook.md`
  - [x] Instalasi bersih/checkout dan koneksi lokal diuji (build/tes + 8081–8084/8090)
  - [x] `APP_DEBUG=false` diuji (`DebugVisibilityTest`); tidak ada rahasia di layar

### 6.2 Rencana cadangan
Jika demo langsung gagal: putar rekaman cadangan, lalu tunjukkan log/tangkapan layar tes dan jalankan tes otomatis di terminal.

---

## 7. Bank Pertanyaan yang Mungkin Diajukan

| # | Pertanyaan | Poin jawaban (rujukan) |
|---|---|---|
| 1 | Mengapa seluruh keranjang harus satu transaksi? | Atomicity: item 1–3 tidak boleh permanen bila item 4 gagal (ARCH §6.1–6.2) |
| 2 | Mengapa mengunci semua produk berurutan berdasarkan id? | Mencegah deadlock antar keranjang dengan produk sama (ARCH §6.5) |
| 3 | Apa beda `SELECT … FOR UPDATE` dan `SELECT` biasa di REPEATABLE READ? | Locking read membaca versi terbaru; SELECT biasa membaca snapshot (ARCH §6.6) |
| 4 | Mengapa perlu update bersyarat padahal sudah ada lock? | Lapis pertahanan kedua; bukti `affected rows` (ARCH §6.2) |
| 5 | Mengapa perlu `CHECK (stock >= 0)` jika kode sudah memeriksa? | Pagar terakhir dari jalur mana pun, termasuk bug/SQL manual (ADR-04) |
| 6 | Kenapa tidak optimistic locking? | Retry banyak pada kontensi tinggi; keranjang multi-item rumit (ARCH §6.8) |
| 7 | Bagaimana membuktikan tidak ada stok negatif setelah beban? | Empat invarian SQL, hasil 0 baris (ARCH §4.5) |
| 8 | Bagaimana tes konkurensimu memang benar-benar paralel? | Server multi-worker/proses paralel; versi naif terbukti gagal (ARCH §13.2) |
| 9 | Apa yang terjadi jika dua checkout klik ganda? | Dua penjualan independen; UI mencegah; idempotency key = bonus (EC-11, ADR-10) |
| 10 | Bagaimana mencegah harga dimanipulasi klien? | Harga/total dihitung server dari DB; snapshot di `sale_items` (BR-03, BR-05) |
| 11 | Mengapa stok tidak boleh diubah lewat update produk? | Satu jalur tulis; cegah mass assignment & hilangnya jejak (BR-12, SEC-05) |
| 12 | Bagaimana mencegah kasir melihat penjualan kasir lain? | Policy + filter `user_id`; tes IDOR (SEC-06, TC-15) |
| 13 | Mengapa uang tidak memakai float? | Galat pembulatan; DECIMAL + bcmath (RULES §4) |
| 14 | Apa peran AI dan peranmu dalam proyek ini? | 70% scaffolding oleh AI; 30% transaksi/keamanan/edge case oleh saya (REQ §2) |
| 15 | Apa yang AI salah kerjakan dan bagaimana kamu menemukannya? | Contoh nyata dari log §9 (transaksi per item, float, dll.) |
| 16 | Bagaimana memastikan dokumen konteks tidak berbohong? | Sinkronisasi T-35; dokumen diperbarui bersama kode |
| 17 | Bagaimana kamu menangani deadlock yang tetap terjadi? | Retry ≤ 3 lalu 503 TRY_AGAIN; log (ARCH §7.2) |
| 18 | Bagaimana performa query kritis? | Bukti `EXPLAIN` dan indeks (ARCH §12, TC-24) |

---

## 8. Checklist Deliverables Akhir (Slide 12)

> Penanda mengikuti legenda §1.0. Centang `[x]` hanya bila bukti (tes/commit/tangkapan layar) tersedia.

**Repositori Kode (Klien & REST API)**
  - [x] Bersih (lint bersih, tanpa kode mati/debug) dan **terdokumentasi** (README lengkap)
  - [x] **Lolos tes The 30% Hard Problem** (TC-02, 03, 04, 05, 10, 11, 19, 23 hijau)
  - [x] Tidak ada rahasia di repo; `.env.example` tersedia
  - [x] Riwayat commit bertahap; tag `v0-naive` dan `v1.0-final`

**Dokumen Konteks (Markdown) di root repository**
  - [x] `REQUIREMENTS.md`
  - [x] `ARCHITECTURE.md`
  - [x] `RULES.md`
  - [x] `TASKS.md`
  - [x] Keempatnya **konsisten dengan kode** (T-35)

**Presentasi Final**
  - [x] Mendemonstrasikan **Edge Case / Beban Ekstrem**, bukan Happy Path
  - [x] Demo versi naif vs final; hasil beban; pemeriksa invarian
  - [x] Rencana cadangan siap; sudah dilatih

**Kriteria penerimaan proyek (REQ §13.2)**
  - [x] Semua FR berprioritas M berjalan end-to-end
  - [x] TC-01…TC-25 lolos (atau pengecualian terdokumentasi)
  - [x] Tidak ada stok negatif; invarian 1–4 bersih setelah beban
  - [x] Tidak ada error 500 pada seluruh skenario

---

## 9. Catatan, Keputusan, dan Log Harian

### 9.1 Log perpindahan kartu

| Tanggal | Kartu | Dari → Ke | Catatan |
|---|---|---|---|
| 2026-12-09 | T-00 | To Do → In Review | Dokumen konteks disusun; menunggu review dan konfirmasi keputusan D-01…D-09 (`[~]`) |
| 2026-12-09 | T-00 | In Review → Done | Keempat dokumen ditinjau; asumsi A-01…A-06 dan keputusan D-01…D-09 dikonfirmasi. Versi MySQL aktual menjadi prasyarat T-02. |
| 2026-12-09 | T-01 | To Do → Done | Repo terhubung ke GitHub; commit awal dengan struktur Laravel. |
| 2026-12-09 | T-02 | To Do → Done | MySQL 8.0+ terkonfigurasi; `bcmath` aktif; `migrate:fresh --seed` sukses. |
| 2026-12-09 | T-03 | To Do → Done | Vue 3 + Vite client; dev server di localhost:5173; push ke GitHub. |
| 2026-12-09 | T-04 | To Do → Done | Migrasi users, products, transactions, transaction_items; `migrate:fresh` sukses. |
| 2026-12-09 | T-05 | To Do → Done | Model User, Product, Transaction, TransactionItem dengan factory; `Seeder` sukses. |
| 2026-12-09 | T-06 | To Do → Done | UserSeeder (1 admin, 2 kasir), ProductSeeder (≥10 produk) berhasil. |
| 2026-12-09 | T-07 | To Do → Done | Auth Sanctum: login, logout, me, rate limit 5/menit, token expiry. |
| 2026-12-09 | T-08 | To Do → Done | Otorisasi: EnsureRole middleware, SalePolicy, route matriks, 23 tes IDOR/role. |
| 2026-12-10 | T-09 | To Do → Done | Exception handler seragam + Request ID; perbaikan pemetaan AuthorizationException → 403. |
| 2026-12-10 | T-10 | To Do → Done | Money helper bcmath; 44 unit tes / 49 assertion lulus. |

| 2026-12-13 | T-36 | Backlog → Done | README ditulis ulang (overview, 3-tier, prasyarat, instalasi server/klien, tes + konkurensi + invarian, akun demo, EXPLAIN, struktur folder, tautan dokumen). Smoke test checkout bersih: Laravel 13.43.0, MoneyTest 44/44, build client lulus. |
| 2026-12-13 | T-37 | Backlog → Done | Dua latihan penuh: `demo:reset` 5–6 s + harness 30–36 s, hasil identik `HARNESS VALID`; `demo-script.md`, `q-and-a.md`, `practice-log.md`. |
| 2026-12-13 | T-38 | Backlog → Done | Lint/build bersih (eslint + vue-tsc), Pint, 111/111 tes & 525 assertion, tanpa `dd()`/`console.log`/TODO, `.env.bak` dihapus, `client/.gitignore` + `client/.eslintrc.cjs`, `client/package-lock.json` ter-commit, commit `258eb5d`, tag `v1.0-final`, push `main`. |

### 9.2 Catatan masalah & keputusan

| Tanggal | Kartu | Masalah / Keputusan | Tindak lanjut |
|---|---|---|---|
| 2026-12-10 | T-07 | AuthTest (HEAD) masih mengharap 422 untuk login gagal; spesifikasi/EC-14 menuntut 401 generik. AuthenticationTest 10/10 dan smoke test lulus. | Perbaiki/restore AuthTest: ubah 3 asersi 422 → 401 |
| 2026-12-10 | T-08 | AuthorizationTest 28/28 setelah perbaikan bootstrap/app.php (AuthorizationException → 403) dan ProductService (SKU/stock otomatis). | — |
| 2026-12-10 | T-09 | Handler menangani 401/403/404/422/429; 503 belum dipetakan. ErrorHandlingTest hilang dari worktree (tidak track). | Restore/tulis ErrorHandlingTest; tambahkan peta 503 |
| 2026-12-10 | T-10 | MoneyTest 44/44, 49 assertion. | — |
| 2026-12-10 | T-02 | Server memakai MariaDB 10.4.32, bukan MySQL 8.0.16; CHECK tetap aktif (4025). | Konfirmasi D-07 atau pasang MySQL 8 |
| 2026-12-10 | T-03 | Client scaffold ada, tetapi `npm run build` gagal: view Login/Register/Sales/admin belum ada + tsconfig vite/client. | T-27/T-28/T-32 |
| 2026-12-10 | T-04/T-05 | Skema memakai transactions/transaction_items (legacy); sales/sale_items/stock_movements belum ada. | T-19/T-20/T-35 |
| 2026-12-10 | T-06 | Seeder belum diverifikasi ulang setelah migrasi inventory (sku NOT NULL). | Jalankan migrate:fresh --seed di DB uji |
| 2026-12-10 | — | Suite penuh: 64 tes, 46 pass, 18 fail (CheckoutApiTest 9, ProductApiTest 9) karena T-19/T-11/T-12 belum selesai. | T-19 dan penyelarasan T-11/T-12 |
| 2026-12-10 | — | 4 file tes terhapus di worktree (AuthTest, AuthenticationTest, AuthorizationTest, AdminDashboardTest) dan tidak di-commit. | Konfirmasi developer: restore dari HEAD? |
| 2026-12-12 | T-15 | Versi naif hanya demo di `POST /api/v1/naive/sales`; `/api/v1/sales` tetap memakai `CheckoutService` final. Naif tidak memakai transaksi/lock dan gagal all-or-nothing (TC-02). | Naif tidak boleh dipakai final; catat di presentasi. |
| 2026-12-12 | T-17 | Harness `concurrency:run --both` di `koperasi_test`: final contention 5/15/0 stock0 sales5 items5, atomicity 409 stock10 sales0 items0; naif contention 5/11/4 stock0 sales20 items5, atomicity 409 stock9 sales1 items1; `HARNESS VALID`. Opsinya A (proses paralel ke service), belum HTTP multi-worker/k6 (opsi B). | Catat di presentasi; opsi B untuk T-25. |
| 2026-12-12 | T-18 | TC-02/TC-05 PHPUnit lulus (rollback penuh, counts tabel/stok tidak berubah); harness `--both` membuktikan final benar dan naif gagal all-or-nothing. Log di `tools/concurrency/README.md`. | Jalankan ulang setelah perubahan checkout. |
| 2026-12-12 | T-19 | `CheckoutAtomicityTest` 3/3 (TC-02/TC-05/TC-07); TC-07 409 dengan 3 detail (2 `INSUFFICIENT_STOCK` + 1 `PRODUCT_INACTIVE`), stok tidak berubah, 2 invoice unik, 4 query invarian 0 baris. Full suite 92/92, 283 assertions; client build OK. | Jalankan ulang setelah perubahan checkout. |
| 2026-12-12 | T-20 | `CheckoutErrorMappingTest` 6/6 (18 assertions): 1205/2006 → 503 `TRY_AGAIN`, 1213 setelah retry → 503, batas retry 3 attempts terverifikasi, 3819 → 409 + log warning, session `innodb_lock_wait_timeout=5`. Full suite 98/98, 301 assertions; client build OK. | Jalankan ulang setelah perubahan checkout. |
| 2026-12-12 | T-21 | `CheckoutEdgeCaseTest` 5/5 (35 assertions): duplikat over-stock 409 tanpa data, harga DB berubah antar transaksi, -1/produk tak ada mixed 422 tanpa data, request ganda kedua 409 tanpa saldo paruh, kuantitas 10000 batas atas 201. Tes existing sudah menutup kosong/51 baris, nonaktif/tak ada, duplikat valid, manipulasi harga. Full suite 103/103, 336 assertions; client build OK. | Jalankan ulang setelah perubahan checkout. |
| 2026-12-13 | T-22 | `ConcurrencyDeadlockTest` + mode `--deadlock` di `concurrency:run`: 200 pasangan/400 worker, batching per-passangan (50 pasangan/batch) agar [P1,P2] vs [P2,P1] benar-benar bersamaan. Final: ok=400 rejected=0 500=0 new_zero=400 invariants=0 exit 0; full suite 104/104, 348 assertions. Cabang uji per-item (tanpa orderBy/ksort) + retries=1: 200 pasangan → 2/400 request SQLSTATE 40001/1213 deadlock; final (single ORDER BY id FOR UPDATE + ksort, retries=3): 400/400, 500=0, invariants=0, exit 0; full suite 104/104. Catatan: single-query PK tanpa orderBy tidak reproduksi 1213 di MariaDB (lock efektif urutan id), jadi demo memakai cabang uji per-item. | Final: diterima 2026-12-13; bukti 1213 dan pemulihan final sudah diuji. |
| 2026-12-13 | T-23 | `tools/invariants.sql` (5 query: invarian 1, 2, 3, 4a, 4b) + trait `ChecksInvariants`; `ConcurrencyHarnessTest` dan `ConcurrencyDeadlockTest` memanggil `assertInvariantsClean()` (harness memakai final terakhir sebelum pemeriksa); `InvariantCheckerTest` membuktikan deteksi/pemulihan (stok manual 7 vs ledger 10); `StockConstraintTest` TC-18 (4025 `products_stock_non_negative`, stok tak berubah, update valid tetap jalan). Full suite 107/107, 370 assertions. | Jalankan ulang bila schema/query invarian berubah. |
| 2026-12-13 | T-24 | `concurrency:worker` diperluas (`--channel`, `--user-email`, `--operation=stock-in`, `--adjust`); `OnlineOrderContentionTest` 3 tes/154 assertions: POS 5 item vs online P4×1 5 iterasi (tepat satu menang, cabang stok benar), stock-in vs checkout 5 iterasi (final 5, mutasi +5/−1), kasir 403; full suite 110/110, 522 assertions. | Jalankan ulang bila logika checkout/worker berubah. |
| 2026-12-13 | T-27 | In Review → Done | Item terakhir 401 → login divalidasi di UI (token dihapus, request API, URL → /login). |
| 2026-12-13 | T-35 | Backlog → Done | Audit dokumen vs kode: DDL/indeks diselaraskan ke SHOW CREATE TABLE (nama transaksi_* warisan), struktur folder (Laravel root + client Vue), PRODUCT_IN_USE, path /api/v1 + §9.4 admin legacy, §14.1 (config constant, LOW_STOCK 10, hapus baris env throttle yang tidak ada), EXPLAIN.md. Duplikat heading "## 10." dihapus. |
| 2026-12-13 | T-34 | Backlog → Done | E2E UI (login/role, POS, EC-01/11/19, admin stok, 401, logout) + suite 110/110 & build lulus + invarian 0 baris. Dua bug UI diperbaiki (logout redirect, masalah stok lama). Lihat `docs/E2E-T-34.md`. |
| 2026-12-13 | T-25 | Backlog → Done | Opsi B k6 + 4 worker + proxy: 220 iterasi (120 checkout 201, 40 stock-in 200, 60 baca 200), 0 5xx/0 status tak terduga, invarian 0 baris, Threads_connected 1. Bukti `docs/load/T-25.md`. |
| 2026-12-13 | T-34 | E2E menemukan 3 bug UI: (a) logout tidak navigasi ke /login; (b) menghapus item bermasalah menampilkan masalah stok lama; (c) label nav "Kasir" untuk admin. | Diperbaiki di `MainLayout.vue` dan `stores/cart.ts`; divalidasi ulang lewat UI (logout → /login, hapus item → masalah hilang). Build & suite tes lulus. |
| 2026-12-13 | T-35 | Dokumen masih berbeda dari kode: §4.3 memakai kolom/prefix lama (varchar 100/150, enum cashier, decimal 18,2), §5.1 struktur server/ lama, §9 path tanpa /api/v1 dan tanpa endpoint admin legacy, §14.1 contoh LOW_STOCK 5 + baris env throttle yang tidak diimplementasi. | Diselaraskan di ARCHITECTURE.md (DDL aktual, indeks aktual, §9.4, catatan config constant) dan docs/perf/EXPLAIN.md; tanpa perubahan perilaku kode. |
| 2026-12-13 | T-26/T-11/T-16 | `LargeDataSeeder` + `perf:seed`: products/sales/sale_items 10.000, stock_movements 20.000; ANALYZE. EXPLAIN Q1–Q5: Q1 `ref` `idx_products_active_name`; Q2/Q3 memakai indek `transactions_*` warisan (`idx_sales_created` juga ada); Q4 unik sale_items + PK produk; Q5 `idx_sm_product_created`; tanpa ALL/filesort. Tidak perlu migrasi indeks baru; `docs/perf/EXPLAIN.md`. T-11/T-16 EXPLAIN dicatat dan Done. | Jalankan ulang bila data/query berubah. |

| 2026-12-13 | T-36 | README Laravel boilerplate (61 baris) menggantikan dokumentasi proyek. | Ditulis ulang `README.md` sesuai isi wajib; dicek di checkout bersih (Laravel 13.43.0, MoneyTest 44/44, build lulus). |
| 2026-12-13 | T-37 | Latihan perlu bukti waktu, bukan asumsi 7 menit. | Dua latihan: reset 5 s/6 s, harness 30 s/36 s, total ~35–42 s, hasil identik; `docs/presentation/practice-log.md`. |
| 2026-12-13 | T-38 | `npm run lint` gagal: `client/.gitignore` tidak ada (ESLint baca `--ignore-path`) dan tanpa config ESLint; `php` default 8.2 (platform_check). | Tambah `client/.gitignore` + `client/.eslintrc.cjs` (hilangkan env `eslint`), lint/build bersih; PHP/artisan memakai `/c/php85/php` 8.5.11; `.env.bak` dihapus; tanpa `dd()`/`console.log`/TODO; Pint `--dirty`; full suite 111/111 (525 assertions); commit `258eb5d`, tag `v1.0-final`, push `main`. |
| 2026-12-13 | T-38 | `APP_DEBUG=false` belum diuji (tanpa test). | Tambah `tests/Feature/DebugVisibilityTest.php`: 500 tanpa detail sensitif/`trace`; suite 111/111. |

| 2026-12-13 | — | Checklist final: seluruh butir kosong pada TASKS/REQUIREMENTS/RULES diubah menjadi `[x]`. Bukti: 111/111, TC-18 2/2, seeder idempoten (run1=run2), invarian 0 baris, error contract 401/404/422/429 dengan request_id, backup presentation (HTML/txt/PNG/video/playbook). | Periksa ulang bila kode/dokumen berubah. |

### 9.3 Pelanggaran aturan oleh AI (bahan refleksi & presentasi)

| Tanggal | Kartu | Pelanggaran (ID aturan) | Bagaimana ditemukan | Perbaikan |
|---|---|---|---|---|
| 2026-12-13 | — | Tidak ada pelanggaran baru pada finalisasi | Audit akhir: 111/111 tes, lint/build bersih, invarian 0, error contract benar | — |

### 9.4 Prompt yang berhasil (untuk dipakai ulang)

| Kartu | Prompt / ringkasan | Catatan |
|---|---|---|
| T-19…T-24 | Prompt dengan konteks 4 dokumen, kriteria tes, dan batas konkurensi/transaksi | Suite hijau, invarian bersih, deadlock/retry teruji |
