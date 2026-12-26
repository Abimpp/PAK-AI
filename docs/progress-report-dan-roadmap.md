# PAK-AI — Laporan Progres Codebase & Alur Kerja Pengembangan

> **Tujuan Dokumen:** Memetakan kondisi kode aktual seluruh repositori (`backend/`, `frontend/`, `docs/`), menjelaskan fitur apa yang sudah jadi vs belum jadi, serta menyediakan alur kerja berurutan untuk menuntaskan **Laravel 13 (Web + REST API)** terlebih dahulu sebelum lanjut ke **Flutter Mobile**.
>
> **Acuan Utama:** [docs/erd.md](erd.md) • [docs/figma-prompt-website.md](figma-prompt-website.md) • [docs/laravel-plan-checklist.md](laravel-plan-checklist.md) • [GEMINI.md](../GEMINI.md)

---

## 1. Ringkasan Eksekutif & Kenapa Terasa Membingungkan

Setelah membaca seluruh file di repositori, penyebab utama kebingungan saat ingin melanjutkan development adalah adanya **kesenjangan (gap) antara prototipe kode lama dengan cetak biru final PAK-AI**:

1. **Perencanaan di `docs/` sudah sangat matang (~90% siap):** ERD 19 tabel multi-UMKM berbasis UUID (`docs/erd.md`), desain 10 layar Website (`docs/figma-prompt-website.md`), dan checklist teknis Laravel 8 fase (`docs/laravel-plan-checklist.md`) sudah tersedia lengkap.
2. **Kode aktual di `backend/` masih berupa prototipe awal bernama `CuanJujur`:**
   - Dibangun dengan **13 tabel prototipe `cj_*`** (integer ID, **single-tenant** tanpa `restaurant_id`).
   - Seluruh logika web menumpuk di 1 controller raksasa (`CuanJujurController.php`, 1.036 baris), 1 service AI (`Agent.php`, 1.246 baris), dan 1 tampilan monolitik (`resources/views/cuanjujur/index.blade.php`, 1.556 baris dengan CSS manual, belum Tailwind CSS v4).
   - **Belum ada REST API (`routes/api.php`)** untuk dikonsumsi Flutter.
3. **Kode di `frontend/` (Flutter) masih 0% fitur PAK-AI:** Baru inisialisasi template default Flutter (`Counter App` di `frontend/lib/main.dart`).

### Ringkasan Status per Layer

| Layer / Modul | Lokasi | Estimasi Progres (vs Target PAK-AI) | Status Saat Ini |
| :--- | :--- | :---: | :--- |
| **Dokumentasi & Desain** | `docs/`, `GEMINI.md` | **~90%** | ERD, prompt 10 layar web, dan checklist Laravel sudah lengkap. Tinggal kontrak JSON API & panduan layar Mobile. |
| **Database, Enum & Model** | `backend/database/`, `app/Models/` | **~15%** | Masih pakai 13 tabel prototipe `cj_*` (integer ID, single-tenant). Hanya ada 1 Model (`User`). 19 tabel UUID & 12 Enum belum dibuat. |
| **Business Logic & AI Engine** | `backend/app/Services/CuanJujur/` | **~45%** | Rumus HPP/margin/bundle & integrasi Gemini API (fallback model, SSE streaming, guardrails) sudah jalan, tapi perlu direfaktor ke skema PAK-AI & dilengkapi fitur stok, cap-5 AI, decoy product, dan multi-sesi chat. |
| **Website UI (Blade + Tailwind)** | `backend/resources/` | **~20%** | Masih 1 halaman tab monolitik `/cuanjujur` dengan inline CSS. `app.css` belum punya token warna PAK-AI, belum ada komponen Blade & 10 halaman target. |
| **REST API v1 (untuk Flutter)** | `backend/routes/api.php` | **0%** | Belum dibuat sama sekali (`routes/api.php` belum ada dan belum didaftarkan di `bootstrap/app.php`). |
| **Automated Tests (PHPUnit)** | `backend/tests/` | **~40%** | 57 test prototipe `CuanJujur` sudah ada (**56 lulus, 1 error minor** karena ekstensi PHP `gd` belum aktif). Test skema PAK-AI belum ada. |
| **Aplikasi Mobile (Flutter)** | `frontend/` | **~2%** | Baru setup proyek Flutter (`pubspec.yaml`). `lib/main.dart` masih counter app bawaan. |

---

## 2. Audit Detail: Fitur yang Sudah Ada vs Parsial vs Belum Dibuat

### A. Fondasi, Konfigurasi & Multi-Tenancy

| Fitur / Komponen | Status | Kondisi Kode Aktual | Kekurangan terhadap Target PAK-AI |
| :--- | :---: | :--- | :--- |
| Konfigurasi App (`Asia/Jakarta`, `id`) | Belum | `config/app.php` masih `UTC` dan `en`. | Perlu diubah ke `Asia/Jakarta` & locale `id` + buat `config/pakai.php`. |
| Multi-UMKM (`restaurant_id`) | Belum | Semua tabel `cj_*` tidak punya `restaurant_id`. Semua user berbagi data yang sama. | Wajib tambah `restaurants`, `restaurant_users`, dan scoping `forRestaurant()` di semua query. |
| `ActiveRestaurantContext` (Tanpa Login Dulu) | Belum | `routes/web.php` saat ini me-redirect `/` ke `/login` (Auth prototipe `CuanJujur`). | Sesuai aturan scope, Login/Register ditunda sementara; siapkan middleware konteks restoran aktif default (**Beni — Ayam Geprek Mas Beni**). |
| Skema 19 Tabel UUID + 12 Enum + 19 Model | Belum | Hanya ada `User.php` (bigint ID) & 13 tabel `cj_*` memakai raw `DB::table()`. | Perlu migrasi penuh 19 tabel sesuai `docs/erd.md`, 12 PHP Backed Enums, 19 Model Eloquent, Factories, dan `PakAiSeeder`. |

### B. Pilar 1 — Digitalisasi Kasir (POS), Arus Kas, Produk & Inventori

| Fitur / Layar | Status | Yang Sudah Ada di Prototipe | Yang Belum Jadi / Perlu Dibangun |
| :--- | :---: | :--- | :--- |
| **Dashboard Utama** (`/dashboard`) | Parsial | KPI sederhana (menu aman, rata-rata margin, target laba, chart margin). | Filter periode (`Hari Ini/7 Hari/Bulan Ini/Custom`), 4 KPI finansial (Penjualan, Kas Keluar, Profit Bersih, Total Transaksi), grafik dual-area Arus Kas 30 hari, kartu highlight AI (`X/5 Slot Pending`), ranking `Best Seller / Worst Seller`, peringatan bahan baku, transaksi terbaru. |
| **Kasir / POS** (`/pos`) | Parsial | Form kasir mini (`storeSale`), multi-item, diskon, metode bayar (`cash/qris/transfer`), kembalian, snapshot `unit_cost`, otomatis masuk kas, dan `voidSale`. | Tampilan split-screen 68%/32% dengan sidebar collapsed, katalog kartu menu + foto + filter kategori & promo bundling, keranjang interaktif + stepper qty + tombol cepat uang tunai (`Uang Pas`, `Rp 50.000`, `Rp 100.000`), pemotongan stok bahan otomatis (dan restore stok saat void), modal struk cetak. |
| **Riwayat Transaksi** (`/transactions`) | Parsial | Tabel daftar 20 nota terakhir + tombol `Void`. | Tab terhubung dengan Buku Kas, pencarian invoice/menu, filter tanggal & status, ekspor CSV penjualan, slide-over drawer `Detail Transaksi` (rincian item, cetak ulang struk, link ke buku kas, konfirmasi void). |
| **Buku Arus Kas** (`/cashflow`) | Parsial | Input kas masuk/keluar manual, summary `cashSummary()`, update harga 1 bahan saat belanja, `voidCash`, ekspor CSV kas. | 3 kartu ringkasan modern, filter pill (`Semua/Masuk/Keluar`) + kategori + tanggal + cari, kolom `Sumber` (`Kasir Otomatis` vs `Input Manual`) dengan link ke invoice POS, modal input manual yang mendukung multi-item `purchase_details` (otomatis tambah stok & update histori harga). |
| **Produk, Kategori & Resep** (`/products`) | Parsial | CRUD menu, resep BOM, foto upload/URL, kalkulasi HPP & margin (`MarginCalculator` & `BusinessCalculator`). | Tabel `categories` & modal CRUD Kategori, status toggle `is_active`, soft deletes, tabel produk dengan badge warna margin, slide-over drawer `Kelola Resep` lengkap dengan indikator bahan naik harga & tautan ke Asisten AI. |
| **Bahan Baku & Riwayat Harga** (`/ingredients`) | Parsial | Tambah bahan + merek + `waste_rate` + `quality_score`, update harga, histori harga (`cj_price_history`) & grafik tren. | **Kolom `stock` dan `minimum_stock` belum ada sama sekali!** Belum ada progress bar stok vs minimum, banner peringatan stok kritis & lonjakan harga >15%, layout 65%/35% dengan panel grafik 3 bulan + CTA ke Alternatif Bahan Baku AI. |
| **Pengaturan Restoran** (`/settings`) | Belum | Belum ada. | Form edit profil restoran aktif (`name`, `address`, `phone`) & nama Owner. |

### C. Pilar 2 — Asisten AI, Chatbot & Promo Bundling

| Fitur / Layar | Status | Yang Sudah Ada di Prototipe | Yang Belum Jadi / Perlu Dibangun |
| :--- | :---: | :--- | :--- |
| **Rekomendasi Bundling Otomatis + Approval Max 5** (`/ai/bundling`) | Parsial | Ada perhitungan Support & Lift (`bundleRecommendationsFromSales`) dan tabel `cj_proposals` (tapi hanya untuk ubah harga / ganti bahan). | Sistem antrean `ai_recommendations` dengan **batas keras maksimal 5 slot `pending`** per restoran, visual meter 5 segmen, tombol `Generate Rekomendasi Baru` (disabled saat 5/5), approval Owner (`Setujui & Aktifkan`, `Edit`, `Tolak`) yang resmi membuat data di `promotions` + `promotion_details`. |
| **Alternatif Bahan Baku AI** (`/ai/ingredients`) | Parsial | Ada `cj_alternatives`, simulasi skor 0–100 (`simulateIngredients`), dan `suggestBrandAlternatives` lewat AI. | Deteksi otomatis bahan dengan lonjakan harga signifikan / stok kritis beserta daftar menu terdampak, tabel `ingredient_alternatives` berstatus approval (`pending/approved/rejected`), tampilan perbandingan side-by-side (HPP sebelum vs sesudah, estimasi hemat/bulan, catatan dampak rasa), tombol `Terapkan ke Resep` & `Tanya AI di Chatbot`. |
| **Strategi Penjualan, Target Profit & Decoy Product** (`/ai/strategy`) | Parsial | Baru ada simpan `target_profit` sederhana per bulan (`cj_profit_targets`). | Tracker `profit_targets` (`start_date`–`end_date`) dengan proyeksi target harian, generator & tampilan **3-tier Decoy Product** (`Pilihan Dasar`, `Decoy Product`, `Target Utama AI`), analisis jam sepi (`Happy Hour`) dari jam transaksi nyata, evaluasi harga menu (`Menu Engineering`). |
| **AI Business Chatbot** (`/ai/chat`) | Parsial | Chat AI + SSE streaming + tool calling + prompt-injection guardrails + 0-token shortcuts + log `cj_chat_logs`. | Penyimpanan multi-sesi permanen di DB (`chat_sessions` + `chat_messages`, bukan PHP `session` sementara), layout 2-pane (daftar sesi kiri + ruang chat kanan), injeksi konteks data nyata **Best Seller / Worst Seller / Kas / Stok Kritis**, embedded kartu ranking Best & Worst Seller di bubble AI, tombol aksi langsung ubah saran chat menjadi promo / antrean approval AI. |
| **Promo & Bundling Manager** (`/promotions`) | Parsial | `cj_bundles` hanya mendukung tepat 2 menu (`menu_a_id`, `menu_b_id`) tanpa periode tanggal & tanpa status. | Implementasi penuh `promotions` + `promotion_details` (bisa >2 item, tipe `bundling`/`discount`/`decoy`, peran `item`/`target`/`decoy`, sumber `manual` vs `ai`, status `Aktif/Terjadwal/Berakhir`, toggle on/off, terhubung langsung ke Kasir POS). |

### D. REST API v1 & Aplikasi Mobile Flutter

| Bagian | Status | Kondisi Aktual |
| :--- | :---: | :--- |
| **REST API v1** (`backend/routes/api.php`) | **Belum (0%)** | Belum ada routing API, Controller API, Form Request, maupun Eloquent API Resource. |
| **Flutter Mobile App** (`frontend/`) | **Belum (2%)** | Hanya kerangka default (`main.dart` counter app). Belum ada package `http`/`dio`, `go_router`, `intl`, `google_fonts`, `fl_chart`, theme PAK-AI, maupun layar fitur. |

---

## 3. Aset Berharga dari Prototipe Lama (Jangan Dibuang!)

Meski kode lama memakai skema `cj_*`, beberapa komponennya **sudah sangat bagus dan teruji** sehingga wajib dipertahankan / direfaktor ke arsitektur PAK-AI:

1. **`MarginCalculator` & `BusinessCalculator`:** Rumus HPP efektif (dengan `waste_rate`), margin, markup, harga minimum (pembulatan Rp 500), break-even, `cashSummary`, simulasi skor bahan, dan algoritma Support & Lift untuk rekomendasi bundling.
2. **Pola Integrasi Gemini di `Agent.php`:**
   - Fallback model otomatis (`gemini-3.5-flash-lite` → `gemini-flash-lite-latest` → `gemini-flash-latest`).
   - Penanganan error 400 `thinkingConfig` otomatis & pesan error Bahasa Indonesia untuk status `401/403/429/503`.
   - Guardrail anti prompt-injection, pemblokiran kebocoran API key, dan pola structured JSON verification (`askFromData`).
   - SSE Streaming (`streamChat`) untuk respons chat yang terasa instan.
3. **Konsep Audit Trail & Snapshot Keuangan:** `unit_cost` snapshot pada detail penjualan dan mekanisme `void` (tidak menghapus data transaksi kas/penjualan).
4. **Bonus Opsional (`RecipeImporter`):** Command `cuanjujur:import-recipes` dapat dipertahankan sebagai fitur tambahan referensi resep jika masih ingin dipakai.

### Catatan Temuan Teknis (Harus Dibereskan di Awal)

- **PHP `gd` Extension Belum Aktif:** Saat PHPUnit dijalankan pada lingkungan lokal (`PHP 8.5.0`), **56 dari 57 test lulus**, dan 1 test (`CuanJujurMenuTest::test_tambah_menu_dengan_upload_foto_dan_edit_hapus_foto`) gagal dengan pesan `GD extension is not installed`. Aktifkan `extension=gd` di `php.ini` Laragon agar seluruh test upload gambar berjalan mulus.
- **Konflik Sementara Route Auth:** `routes/web.php` saat ini memaksa redirect `/` → `/login` (tampilan CuanJujur). Sesuai kesepakatan di `GEMINI.md` dan `docs/laravel-plan-checklist.md`, halaman Login/Register/Landing Page ditunda dulu — maka pada Fase 0 nanti kita arahkan `/` langsung ke `/dashboard` menggunakan `ActiveRestaurantContext` (sementara kode Auth lama bisa disimpan/diarsipkan untuk tahap akhir).

---

## 4. Alur Kerja Pengembangan (Laravel Tuntas Dulu → Baru Lanjut Flutter)

Strategi paling aman dan minim kerja ulang adalah **Single Source of Truth di Laravel 13**: selesaikan seluruh **Database → Service Layer → Web Blade UI → REST API v1 → Test Hijau** di `backend/` terlebih dahulu. Setelah API v1 stabil dan teruji, baru bangun **Flutter Mobile** di `frontend/` yang langsung mengonsumsi API tersebut.

```mermaid
flowchart TD
    S0["Tahap 0: Setup Fondasi & Context<br/>config/pakai.php, locale id, ActiveRestaurantContext, aktifkan PHP gd"]
    S1["Tahap 1: Database 19 Tabel UUID + Enum + Model + Seeder<br/>Ayam Geprek Mas Beni (Beni)"]
    S2["Tahap 2: Core Domain Services (Pilar 1)<br/>HPP, Inventory, POS Checkout, Cashflow, Promo, Analytics"]
    S3["Tahap 3: Design System Tailwind v4 & Blade Shell<br/>@theme PAK-AI, Plus Jakarta Sans, Sidebar, Komponen Reusable"]
    S4["Tahap 4: 6 Layar Web Pilar 1<br/>Produk & Bahan -> Kasir POS -> Riwayat & Kas -> Dashboard -> Settings"]
    S5["Tahap 5: AI Services + 4 Layar Web Pilar 2<br/>GeminiClient, Cap-5 Guard, Bundling, Alternatif Bahan, Strategi, Chatbot, Promo"]
    S6["Tahap 6: REST API v1 untuk Flutter<br/>routes/api.php, FormRequest, API Resource, Kontrak JSON"]
    S7{"GATE LARAVEL SELESAI<br/>Pint + PHPUnit 100% Hijau + Vite Build + Privacy Check"}
    F1["Tahap 8: Fondasi Flutter<br/>Packages, Theme PAK-AI, GoRouter, API Client"]
    F2["Tahap 9: Flutter Pilar 1<br/>Dashboard, Kasir POS Mobile, Riwayat & Kas, Produk & Bahan"]
    F3["Tahap 10: Flutter Pilar 2<br/>Approval AI (Max 5), Alternatif Bahan, Strategi, AI Chatbot, Promo"]
    F4["Tahap 11: Verifikasi Akhir & Polish<br/>flutter analyze, flutter test, UAT End-to-End Web + Mobile"]

    S0 --> S1 --> S2 --> S3 --> S4 --> S5 --> S6 --> S7
    S7 --> F1 --> F2 --> F3 --> F4
```

---

### BAGIAN A — Tuntaskan Laravel 13 Terlebih Dahulu (`backend/`)

> Gunakan [docs/laravel-plan-checklist.md](laravel-plan-checklist.md) sebagai daftar centang harian saat mengeksekusi Tahap 0 sampai Tahap 7 di bawah ini.

#### Tahap 0 — Rapikan Pondasi & Konfigurasi (Estimasi: 0,5 Hari)
- Aktifkan `extension=gd` di `php.ini` Laragon agar seluruh pengujian upload gambar berjalan normal.
- Ubah `config/app.php` ke `timezone => 'Asia/Jakarta'` dan `locale => 'id'` (`faker_locale => 'id_ID'`).
- Buat `config/pakai.php` (kunci Gemini, fallback model, batas maksimal pending AI = `5`, ambang lonjakan harga = `15%`) dan sinkronkan `.env.example`.
- Buat helper pemformatan standar Rupiah (`Rp 22.000`) dan tanggal Indonesia.
- Buat `ActiveRestaurantContext` (service + middleware) yang otomatis menyediakan restoran aktif (**Ayam Geprek Mas Beni**, Owner **Beni**) tanpa perlu layar Login/Register dulu.

**Definisi Selesai:** Konfigurasi terbaca benar dan mekanisme context restoran siap dipakai di Web maupun API.

#### Tahap 1 — Database 19 Tabel ERD, Enum, Model & Seeder (Estimasi: 1–1,5 Hari)
- Rancang migrasi penuh 19 tabel sesuai [docs/erd.md](erd.md) menggunakan **UUID** & **`restaurant_id`**:
  1. Tenant & Akun: `users` (UUID), `restaurants`, `restaurant_users`.
  2. Menu & Inventori: `categories`, `products` (soft delete), `ingredients` (kolom `stock`, `minimum_stock`, `current_price`, soft delete), `recipes`, `ingredient_price_histories`.
  3. Target & AI: `profit_targets`, `chat_sessions`, `chat_messages`, `ai_recommendations` (tambah kolom `status`), `ingredient_alternatives`.
  4. Promo: `promotions`, `promotion_details`.
  5. POS & Kas: `sales`, `sale_details` (wajib simpan `unit_cost` & `promotion_id`), `cash_transactions` (`sale_id` nullable unique + `status: posted/void`), `purchase_details`.
- Buat **12 PHP Backed Enums** di `app/Enums/` dengan key TitleCase.
- Buat **19 Model Eloquent** (`HasUuids`, `casts()`, relasi lengkap, scope `forRestaurant()`).
- Buat Model Factories & **`PakAiSeeder`** dengan data realistis **Beni — Ayam Geprek Mas Beni** (3 kategori, 9 menu + resep BOM, bahan baku dengan stok kritis & histori harga 3 bulan, transaksi POS & arus kas 30 hari, target profit, promo, 4/5 usulan AI pending, dan 4 sesi chatbot).

**Definisi Selesai:** `php artisan migrate:fresh --seed` sukses bersih tanpa error; seluruh relasi dapat di-query lewat Eloquent.

#### Tahap 2 — Core Domain Services untuk Pilar 1 (Estimasi: 1,5–2 Hari)
Pecah dan refaktor logika bisnis (mewarisi rumus dari `MarginCalculator` & `BusinessCalculator`) menjadi service yang bersih dan dipakai bersama oleh Web & API:
1. **`HppCalculatorService`**: Hitung HPP menu dari `recipes` × `ingredients.current_price`, laba per porsi, margin %, markup %, dan harga minimum.
2. **`InventoryService`**: Update stok & harga (+ catat `ingredient_price_histories` otomatis), deteksi stok kritis & lonjakan harga >15%, potong stok otomatis saat POS checkout, dan pulihkan stok saat `void`.
3. **`PosCheckoutService`**: Checkout multi-item dalam `DB::transaction`, hitung diskon promo, generate `INV-YYYYMMDD-XXXX`, simpan `sales` + `sale_details` (snapshot `unit_cost`), buat `cash_transactions` otomatis (`type = in`, `sale_id` terisi), dan `voidSale()`.
4. **`CashflowService`**: Catat kas masuk/keluar manual (`sale_id = null`), proses `purchase_details` belanja bahan (otomatis tambah stok + update harga/histori), hitung summary & data grafik 30 hari.
5. **`PromotionService`**: CRUD promo (`manual` & `ai`), validasi periode tanggal, kelola `promotion_details` (`item`, `target`, `decoy`), toggle status.
6. **`DashboardAnalyticsService`**: Agregasi 4 KPI utama, perbandingan tren periode sebelumnya, ranking Best Seller & Worst Seller, daftar alert bahan baku, transaksi terbaru.

**Definisi Selesai:** Unit & Feature Test untuk seluruh kalkulasi, stok, checkout, void, dan isolasi multi-tenant lulus 100%.

#### Tahap 3 — Design System Tailwind CSS v4 & Master Shell Blade (Estimasi: 1 Hari)
- Kunci token warna & tipografi PAK-AI di `backend/resources/css/app.css` (`@theme`, `Plus Jakarta Sans`, `tabular-nums`, Emerald `#0F766E`, Amber `#F59E0B`, Indigo `#6366F1`, Canvas `#F8FAFC`).
- Pasang `chart.js` (via npm) dan siapkan komponen ikon Lucide SVG.
- Bangun `<x-layouts.app>` (Sidebar 256px + varian collapsed 72px untuk POS, Topbar 68px, profil **Beni** & **Ayam Geprek Mas Beni**, badge pending AI).
- Buat komponen Blade reusable (`kpi-card`, `card`, `status-badge`, `ai-badge`, `empty-state`, `modal`, `slide-over`, `alert-banner`, `currency`).

**Definisi Selesai:** `npm run build` berjalan mulus dan halaman kerangka shell tampil rapi di desktop & tablet.

#### Tahap 4 — 6 Layar Website Pilar 1 (Estimasi: 3–4 Hari)
Kerjakan sesuai urutan ketergantungan data agar setiap layar langsung bisa dites dengan data nyata:
1. **Screen 4A & 4B — Produk, Kategori, Resep (`/products`) & Bahan Baku + Riwayat Harga (`/ingredients`)**: Pondasi master data menu, resep BOM, stok, dan histori harga.
2. **Screen 2 — Kasir / POS (`/pos`)**: Split-screen 68%/32%, keranjang multi-item, promo bundling, metode bayar, hitung kembalian live, modal struk.
3. **Screen 3A & 3B — Riwayat Transaksi (`/transactions`) & Buku Arus Kas (`/cashflow`)**: Tab terhubung, slide-over detail transaksi + void, modal catat kas manual + `purchase_details`, ekspor CSV.
4. **Screen 1 — Dashboard Utama (`/dashboard`)**: Filter periode, 4 KPI, grafik dual-area 30 hari, kartu highlight AI, Best/Worst Seller, peringatan bahan baku, transaksi terbaru.
5. **Pengaturan Profil Restoran (`/settings`)**: Edit nama restoran, alamat, telepon, nama Owner.

**Definisi Selesai:** Alur bisnis lengkap berjalan mulus di browser: tambah bahan & menu → transaksi di POS → stok berkurang & kas tercatat → bisa di-void → grafik Dashboard & laporan terbarui otomatis.

#### Tahap 5 — AI Engine Refaktor & 4 Layar Website Pilar 2 (Estimasi: 3–4 Hari)
- Bangun **`GeminiClientService`** (memindahkan logika fallback model, retry `thinkingConfig`, SSE streaming, dan error handling Bahasa Indonesia dari `Agent.php`).
- Bangun **`AiRecommendationGuardService`**:
  - Penegakan keras **maksimal 5 rekomendasi `pending`** per restoran.
  - Alur `approve` (resmi membuat `promotions` + `promotion_details` atau update resep untuk alternatif bahan) dan `reject` (membebaskan 1 slot kuota).
- Bangun layar web Pilar 2:
  1. **Screen 5A — Rekomendasi Bundling Otomatis (`/ai/bundling`)**: Meter kuota `X/5`, generate via Gemini + data Best/Worst Seller, tombol `Setujui & Aktifkan`, `Edit`, `Tolak`.
  2. **Screen 5B — Alternatif Bahan Baku (`/ai/ingredients`)**: Analisis bahan naik harga/stok kritis, kartu perbandingan sebelum vs sesudah, tombol `Terapkan ke Resep`.
  3. **Screen 5C — Strategi Penjualan & Target Profit (`/ai/strategy`)**: Tracker target profit, generator 3-tier **Decoy Product**, promo jam sepi (Happy Hour), evaluasi harga menu.
  4. **Screen 6 — AI Business Chatbot (`/ai/chat`)**: Layout 2-pane (`chat_sessions` & `chat_messages`), grounded pada data real-time restoran, embedded kartu ranking Best/Worst Seller, tombol aksi langsung buat promo / masuk antrean approval AI.
  5. **Screen 7 — Promo & Bundling Manager (`/promotions`)**: Daftar promo Aktif/Terjadwal/Berakhir, filter sumber (`AI` vs `Manual`), modal buat/edit promo dengan live price calculator.

**Definisi Selesai:** Seluruh fitur AI berjalan dengan data nyata (serta aman saat API Gemini limit/offline), batas 5 pending tidak bisa ditembus, dan promo yang disetujui langsung muncul di Kasir POS.

#### Tahap 6 — REST API v1 untuk Konsumsi Flutter (Estimasi: 1,5–2 Hari)
- Daftarkan `routes/api.php` di `backend/bootstrap/app.php` dengan prefix `/api/v1`.
- Buat Form Requests (`app/Http/Requests/Api/V1/...`) & Eloquent API Resources (`app/Http/Resources/...`).
- Expose endpoint v1 dengan memanggil langsung **Services dari Tahap 2 & Tahap 5** (tanpa menduplikasi logika bisnis):
  - `GET /api/v1/dashboard` & `GET|PUT /api/v1/restaurant`
  - `GET|POST|PUT|DELETE /api/v1/categories`
  - `GET|POST|PUT|DELETE /api/v1/products` & `PUT /api/v1/products/{product}/recipes`
  - `GET|POST|PUT|DELETE /api/v1/ingredients`, `POST .../stock-price`, `GET .../price-histories`
  - `GET|POST /api/v1/sales`, `GET /api/v1/sales/{sale}`, `POST /api/v1/sales/{sale}/void`
  - `GET|POST /api/v1/cash-transactions`
  - `GET|POST|PUT|PATCH /api/v1/promotions`
  - `GET|POST /api/v1/profit-targets`
  - `GET|POST /api/v1/ai/recommendations` (`generate`, `approve`, `reject`)
  - `GET|POST /api/v1/ai/ingredient-alternatives` (`apply`)
  - `GET|POST /api/v1/ai/sales-strategy`
  - `GET|POST /api/v1/chat-sessions` & `GET|POST /api/v1/chat-sessions/{session}/messages`
- Tulis dokumentasi ringkas kontrak API (`docs/api-v1-contract.md`) sebagai pegangan implementasi Flutter.

**Definisi Selesai:** Seluruh endpoint API v1 lulus Feature Test (termasuk `Http::fake()` untuk endpoint AI) dan mengembalikan struktur JSON konsisten.

#### Tahap 7 — Gate Verifikasi Akhir Laravel (Wajib Lulus Sebelum Pindah ke Flutter)
- Arsipkan/bersihkan rute, controller, dan view prototipe lama `cuanjujur` agar tidak membingungkan.
- Jalankan pembersihan kode (`deslop`) dan verifikasi penuh:
  - `vendor/bin/pint --format agent` (format kode bersih)
  - `php artisan test` (seluruh Unit & Feature test 100% lulus, termasuk multi-tenant isolation & cap-5 AI)
  - `npm run build` (build aset produksi bersih tanpa warning)
  - Pemeriksaan privasi (pastikan tidak ada nama pribadi/username OS; hanya persona **Beni / Ayam Geprek Mas Beni**).

---

### BAGIAN B — Lanjut Membangun Aplikasi Mobile Flutter (`frontend/`)

Mulai bagian ini **hanya setelah Tahap 7 (Gate Laravel) selesai**, karena semua endpoint API v1 sudah stabil dan siap pakai.

#### Tahap 8 — Fondasi Arsitektur & Design System Flutter (Estimasi: 1 Hari)
- Tambahkan package di `frontend/pubspec.yaml`: `http` (atau `dio`), `go_router`, `intl`, `google_fonts`, `fl_chart`, dan state management ringan (`provider` atau `flutter_riverpod`).
- Susun struktur folder berlapis (UI / Logic / Data):
  - `lib/core/` (`theme/app_theme.dart`, `constants/api_config.dart`, `utils/currency_formatter.dart`, `network/api_client.dart`)
  - `lib/data/` (`models/`, `repositories/`)
  - `lib/features/` (`dashboard/`, `pos/`, `cashflow/`, `products/`, `ingredients/`, `ai_assistant/`, `chatbot/`, `promotions/`, `settings/`)
- Kunci Theme PAK-AI (Emerald `#0F766E`, Amber `#F59E0B`, Indigo `#6366F1`, Canvas `#F8FAFC`, `Plus Jakarta Sans` + `FontFeature.tabularFigures()`).
- Pasang Bottom Navigation Bar utama (5 tab ergonomis: `Dashboard`, `Kasir`, `Arus Kas`, `Produk`, `Asisten AI`).

#### Tahap 9 — Layar Mobile Pilar 1 (Estimasi: 3–4 Hari)
1. **Dashboard Mobile:** Filter periode, grid KPI 2×2, grafik arus kas 30 hari (`fl_chart`), kartu pending AI (`X/5`), ringkasan Best/Worst Seller & alert stok bahan.
2. **Kasir POS Mobile:** Grid produk 2 kolom, filter kategori & promo bundling, floating cart bar di bawah yang membuka **Bottom Sheet Keranjang & Pembayaran** (stepper qty, pilih metode bayar, quick cash, hitung kembalian, tampilan struk).
3. **Riwayat Penjualan & Buku Arus Kas:** Tab switcher `Penjualan` / `Arus Kas`, detail nota + aksi void, form bottom sheet `Catat Kas Manual` (+ rincian belanja bahan).
4. **Produk, Resep & Bahan Baku:** Tab `Produk & Resep` + `Bahan Baku`, modal kelola resep & HPP, alert stok kritis, grafik riwayat harga bahan, serta halaman pengaturan profil restoran.

#### Tahap 10 — Layar Mobile Pilar 2: Asisten AI, Chatbot & Promo (Estimasi: 3 Hari)
1. **Asisten AI (3 Sub-Tab):**
   - `Bundling Otomatis`: Meter kuota `X/5`, tombol generate, kartu usulan + tombol `Setujui`, `Edit`, `Tolak`.
   - `Alternatif Bahan`: Perbandingan sebelum vs sesudah + aksi `Terapkan ke Resep`.
   - `Strategi & Target Profit`: Progress target profit, kartu 3-tier Decoy Product, rekomendasi jam sepi.
2. **AI Chatbot:** Daftar sesi (drawer/halaman daftar), ruang chat dengan quick prompt chips, kartu mini ranking Best/Worst Seller, tombol ubah saran jadi promo.
3. **Promo & Bundling Manager:** Daftar promo aktif/terjadwal/berakhir, toggle status, form tambah/edit promo.

#### Tahap 11 — Verifikasi Akhir Mobile & Integrasi End-to-End (Estimasi: 1 Hari)
- Jalankan `flutter analyze` (0 error/warning) dan `flutter test` (unit test model/repository + widget test layar utama).
- Uji skenario sinkronisasi real-time: buat transaksi di Flutter POS → cek otomatis muncul di Dashboard & Buku Kas Website Laravel; approve bundling AI di Web → cek langsung muncul di Kasir Flutter.

---

### BAGIAN C — Backlog Ditunda (Jangan Dikerjakan Sebelum Diminta)

Sesuai ruang lingkup proyek saat ini, tunda fitur berikut hingga seluruh fitur inti di atas selesai:
- Halaman & endpoint **Login** dan **Register** (Web session + Laravel Sanctum token untuk Flutter).
- **Public Landing Page** pemasaran PAK-AI.
- Pemisahan akun & UI manajemen **Staf Kasir** (tabel `restaurant_users` sudah disiapkan di ERD untuk pengembangan masa depan).

---

## 5. Mulai dari Mana Hari Ini? (3 Aksi Pertama)

Agar langsung ada kemajuan nyata tanpa bingung lagi, lakukan 3 langkah ini berurutan sekarang juga:

1. **Bereskd` di PHP Laragon, buat `config/pakai.php`, ubah locale ke `id` / `Asia/Jakarta`, dan buat `ActiveRestaurantContext`.
2. **Kerjakan Tahap 1 sampai `migrate:fresh --seed` berhasil:** Buat 19 migrasi UUID sesuai [docs/erd.md](erd.md), 12 Enum, 19 Model Eloquent, dan `PakAiSeeder` (**Beni — Ayam Geprek Mas Beni**). Ini adalah titik balik terpenting agar keluar dari struktur prototipe `cj_*`.
3. **Lanjutkan Tahap 2 (Core Services) sambil mencentang [docs/laravel-plan-checklist.md](laravel-plan-checklist.md):** Setelah Services selesai dan lulus PHPUnit, membangun Web Blade (Tahap 3–5) dan REST API v1 (Tahap 6) akan terasa jauh lebih ringan dan terarah.
