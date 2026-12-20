# PAK-AI — Plan Checklist Pengembangan Laravel 13 (Web & REST API)

> **Acuan Utama:** [docs/erd.md](erd.md) (19 tabel target *Single Source of Truth*), [docs/figma-prompt-website.md](figma-prompt-website.md) (10 layar Website), [GEMINI.md](../GEMINI.md), dan [backend/AGENTS.md](../backend/AGENTS.md).
>
> **Target Stack:** Laravel 13 (PHP 8.5), Blade + Tailwind CSS v4 + Vite 8, REST API v1 (konsumsi Flutter Mobile), Gemini API, PHPUnit, Laravel Pint.

---

## Ringkasan Aturan Domain & Batasan Scope

- **Multi-UMKM (`restaurant_id`):** Semua data operasional wajib ter-scope per restoran.
- **Single Unified Role (`Owner`):** Peran Owner dan Kasir digabung menjadi 1 role `Owner` (tidak ada UI/filter staf kasir; `sales.cashier_id` diisi ID Owner aktif).
- **Approval AI (Maksimal 5 Pending):** Rekomendasi AI (`ai_recommendations`) dibatasi maksimal **5 slot `pending`** per restoran dan **tidak pernah aktif otomatis** tanpa persetujuan eksplisit Owner.
- **Bahasa & Persona Contoh:** 100% UI Bahasa Indonesia + format Rupiah (`Rp 22.000`). Data contoh/seeder hanya menggunakan persona **Beni** — **Ayam Geprek Mas Beni**.
- **Ditunda Sementara (Jangan Dibuat Dulu):** Halaman **Login**, **Register**, dan **Landing Page** sampai diminta secara eksplisit.

---

## Fase 0 — Audit, Konfigurasi & Pondasi Proyek (`backend/`)

- [ ] Audit kode prototipe awal (`cj_*` migrations, `CuanJujurController`, `routes/cuanjujur.php`, `resources/views/cuanjujur/`) dan tentukan aset yang dipertahankan/direfaktor (`MarginCalculator`, `BusinessCalculator`, pola pemanggilan Gemini API).
- [ ] Buat file konfigurasi `config/pakai.php` (pengaturan `gemini_api_key`, `gemini_model`, batas maksimal pending AI = `5`, rasio ambang lonjakan harga bahan, dsb.) dan pastikan `.env.example` sinkron.
- [ ] Konfigurasi `config/app.php` untuk locale Bahasa Indonesia (`id`), fallback, dan timezone `Asia/Jakarta`.
- [ ] Buat helper/formatter standar untuk mata uang Rupiah (`Rp 22.000`) dan format tanggal Indonesia agar konsisten di Blade & API.
- [ ] Siapkan mekanisme `ActiveRestaurantContext` (service + middleware) yang sementara mengarah ke restoran aktif milik Owner **Beni** (**Ayam Geprek Mas Beni**) agar seluruh Web & API dapat dipakai langsung tanpa layar Login/Register, namun siap disambungkan ke `Auth::user()` nanti.
- [ ] Bersihkan atau arsipkan rute/view prototipe lama (`cuanjujur`) setelah migrasi penuh ke skema PAK-AI siap dijalankan.

---

## Fase 1 — Database (19 Tabel ERD), Enum, Model Eloquent & Seeder

### 1.1 Migrasi Database (UUID & Multi-Tenant sesuai `docs/erd.md`)
- [ ] Perbarui migrasi `users` agar menggunakan primary key `uuid` (serta kompatibel dengan tabel `sessions`).
- [ ] Migrasi domain **Tenant & Akun**: `restaurants`, `restaurant_users`.
- [ ] Migrasi domain **Menu, Resep & Inventori**: `categories`, `products` (dengan `softDeletes`), `ingredients` (dengan `softDeletes`), `recipes`, `ingredient_price_histories`.
- [ ] Migrasi domain **Target Laba & Asisten AI**: `profit_targets`, `chat_sessions`, `chat_messages`, `ai_recommendations` (tambahkan kolom `status: pending, approved, rejected`), `ingredient_alternatives`.
- [ ] Migrasi domain **Promo & Strategi Harga**: `promotions`, `promotion_details`.
- [ ] Migrasi domain **POS & Arus Kas**: `sales`, `sale_details` (wajib simpan `unit_cost` snapshot HPP), `cash_transactions` (`sale_id` nullable & unique + kolom `status: posted, void`), `purchase_details`.
- [ ] Pastikan seluruh tabel memiliki `timestamps()`, foreign key yang tepat, serta indeks komposit pada `restaurant_id` dan kolom filter tanggal/status.

### 1.2 PHP Backed Enums (TitleCase Keys)
- [ ] Buat enum di `app/Enums/`:
  - `RestaurantRole` (`Owner`, `Cashier`)
  - `ChatSender` (`User`, `Ai`)
  - `AiRecommendationType` (`Ingredient`, `SalesStrategy`, `Bundling`)
  - `ApprovalStatus` (`Pending`, `Approved`, `Rejected`)
  - `PromotionType` (`Bundling`, `Discount`, `Decoy`)
  - `PromotionSource` (`Manual`, `Ai`)
  - `PromotionStatus` (`Pending`, `Approved`, `Rejected`, `Ended`)
  - `PromotionItemRole` (`Item`, `Target`, `Decoy`)
  - `PaymentMethod` (`Cash`, `Qris`, `Transfer`)
  - `SaleStatus` (`Paid`, `Void`)
  - `CashTransactionType` (`In`, `Out`)
  - `CashTransactionStatus` (`Posted`, `Void`)

### 1.3 Model Eloquent, Factory & Seeder Realistis
- [ ] Buat 19 Model Eloquent dengan `HasUuids`, method `casts()`, relasi antar tabel lengkap, dan local scope `forRestaurant(string $restaurantId)`.
- [ ] Buat Model Factories untuk seluruh model utama (untuk kebutuhan PHPUnit).
- [ ] Buat `PakAiSeeder` berisi data demo lengkap & realistis untuk **Beni** (**Ayam Geprek Mas Beni**):
  - 3 kategori (`Ayam Geprek`, `Minuman`, `Lauk & Tambahan`) & ±9 produk menu + resep BOM lengkap.
  - Bahan baku utama (`Ayam Potong Segar`, `Cabai Rawit Merah`, `Minyak Goreng`, `Tepung Bumbu Crispy`, `Keju Mozzarella`, dll.) + riwayat harga 3 bulan (termasuk lonjakan harga & stok menipis/kritis).
  - Data transaksi penjualan (`sales` + `sale_details`) dan buku arus kas (`cash_transactions` + `purchase_details`) 30 hari terakhir agar grafik Dashboard langsung hidup.
  - Target profit bulanan (`profit_targets`), 3 promo (`Aktif` & `Terjadwal`), 4/5 rekomendasi bundling AI `pending`, rekomendasi alternatif bahan baku, dan 4 sesi riwayat AI Chatbot.
- [ ] Verifikasi `php artisan migrate:fresh --seed` berjalan bersih tanpa error.

---

## Fase 2 — Core Domain Services (Business Logic Layer)

- [ ] **`HppCalculatorService`**: Menghitung estimasi HPP per produk dari `recipes` × `ingredients.current_price`, estimasi laba per porsi, dan persentase margin (reusable oleh Web, API, POS, dan AI).
- [ ] **`InventoryService`**:
  - Update stok & harga bahan baku + otomatis mencatat `ingredient_price_histories` setiap harga berubah.
  - Hitung persentase tren kenaikan harga & daftar bahan stok kritis/menipis.
  - Potong stok bahan berdasarkan BOM resep saat transaksi POS selesai, dan kembalikan stok jika transaksi di-void.
- [ ] **`PosCheckoutService`**:
  - Validasi stok/produk aktif & keranjang multi-item dalam `DB::transaction`.
  - Hitung subtotal, diskon promo (`promotions`), grand total, dan kembalian (`change_amount`).
  - Generate `invoice_number` unik (`INV-YYYYMMDD-XXXX`).
  - Simpan `sales`, `sale_details` (wajib snapshot `unit_cost` saat terjual), dan otomatis buat `cash_transactions` (`type = in`, `sale_id = sale.id`).
  - Implementasi `voidSale()` yang mengubah status `sales` → `void`, `cash_transactions` → `void`, dan memulihkan stok bahan.
- [ ] **`CashflowService`**:
  - Catat kas masuk/keluar manual (`sale_id = null`).
  - Dukung rincian belanja bahan baku (`purchase_details`) yang otomatis menambah stok bahan dan memperbarui `current_price` + histori harga.
  - Hitung total kas masuk, kas keluar, saldo bersih, dan deret waktu 30 hari untuk grafik.
- [ ] **`PromotionService`**: CRUD promo (`manual` & `ai`), kelola item `promotion_details` (`item`, `target`, `decoy`), validasi tanggal, dan toggle status aktif/berakhir.
- [ ] **`DashboardAnalyticsService`**: Agregasi KPI (`Total Penjualan`, `Total Kas Keluar`, `Estimasi Profit Bersih`, `Total Transaksi`, rata-rata nota, tren persentase vs periode sebelumnya), ranking Best Seller & Worst Seller, peringatan bahan baku, dan transaksi terbaru.

---

## Fase 3 — Design System Web (Tailwind CSS v4) & App Shell Blade

> *Gunakan skill `laravel-ui-anti-slop`, `impeccable`, dan `tailwindcss-development`.*

- [ ] Kunci design tokens PAK-AI di `backend/resources/css/app.css` menggunakan `@theme`:
  - Font `'Plus Jakarta Sans'` + kelas utilitas `tabular-nums` untuk semua angka Rupiah & KPI.
  - Warna Primary Emerald Teal (`#0F766E`, hover `#115E59`, tint `#F0FDFA`), Secondary Warm Amber (`#F59E0B`), AI Accent Indigo (`#6366F1`), Canvas (`#F8FAFC`), Border (`#E2E8F0`), Semantic Success/Danger/Warning.
- [ ] Pasang font `Plus Jakarta Sans` & library chart ringan (mis. Chart.js via npm) serta ikon Lucide (SVG component / Blade icon).
- [ ] Bangun Master Layout `<x-layouts.app>` di `resources/views/components/layouts/app.blade.php`:
  - Fixed Left Sidebar 256px (dan varian collapsed 72px untuk layar Kasir POS), responsif drawer di tablet/mobile.
  - Header brand `PAK-AI` + kartu restoran aktif (**Ayam Geprek Mas Beni**).
  - Menu navigasi: `Dashboard`, `Kasir (POS)`, `Riwayat & Arus Kas`, `Produk & Bahan`, `Asisten AI` (dengan badge jumlah pending `X`), `AI Chatbot`, `Promo & Bundling`.
  - Kartu profil Owner di bawah sidebar (`Beni` — `Pemilik (Owner)` + tombol pengaturan profil restoran).
  - Topbar 68px (judul halaman, pencarian cepat, notifikasi alert bahan/AI, tombol `+ Buka Kasir`).
- [ ] Ekstrak komponen Blade reusable di `resources/views/components/`:
  - `<x-kpi-card>`, `<x-card>`, `<x-status-badge>`, `<x-ai-badge>`, `<x-empty-state>`, `<x-modal>`, `<x-slide-over>`, `<x-alert-banner>`, `<x-currency>`.
- [ ] Verifikasi `npm run build` di `backend/` berjalan mulus tanpa warning/error.

---

## Fase 4 — Modul Website: Pilar 1 (POS, Riwayat, Arus Kas, Produk & Inventori)

### 4.1 Screen 1 — Dashboard Utama (`/dashboard`)
- [ ] Controller + View `dashboard/index.blade.php` dengan filter periode (`Hari Ini`, `7 Hari`, `Bulan Ini`, `Pilih Tanggal`).
- [ ] 4 KPI Cards (`Total Penjualan`, `Total Kas Keluar`, `Estimasi Profit Bersih`, `Total Transaksi`).
- [ ] Grafik dual-area `Arus Kas Masuk vs Kas Keluar (30 Hari)` dengan tooltip Rupiah.
- [ ] Kartu highlight AI `Rekomendasi AI Menunggu Persetujuan` (`X / 5 Slot Pending`) + 2 preview usulan + CTA ke Asisten AI.
- [ ] Kartu `Performa Menu Bulan Ini` (toggle `Best Seller` | `Worst Seller`), `Peringatan Bahan Baku`, dan `Transaksi Kasir Terbaru`.

### 4.2 Screen 2 — Kasir / POS (`/pos`)
- [ ] Layout split-screen 68%/32% dengan sidebar mode collapsed 72px.
- [ ] Katalog menu dengan pencarian cepat, filter kategori pill, dan filter `Promo Bundling`.
- [ ] Kartu menu dengan status terpilih (border Emerald + badge qty) serta dukungan item bundling aktif.
- [ ] Panel Keranjang Pesanan kanan (sticky, full-height): daftar multi-item + stepper qty, pemilih promo/diskon, ringkasan subtotal/diskon/grand total, pilihan metode bayar (`Tunai`, `QRIS`, `Transfer`), tombol cepat uang tunai (`Uang Pas`, `Rp 50.000`, `Rp 100.000`), kalkulasi kembalian real-time, dan submit checkout.
- [ ] Modal/halaman struk transaksi setelah pembayaran berhasil (siap cetak).

### 4.3 Screen 3A — Riwayat Transaksi Penjualan (`/transactions`)
- [ ] Tab navigasi terhubung antara `Riwayat Transaksi Penjualan` dan `Buku Arus Kas`.
- [ ] Filter pencarian invoice/menu, rentang tanggal, status (`Semua`, `Selesai`, `Dibatalkan`), dan tombol `Ekspor Laporan` (CSV).
- [ ] Tabel riwayat penjualan tanpa filter/kolom staf kasir.
- [ ] Slide-over drawer kanan `Detail Transaksi` (rincian `sale_details`, breakdown bayar/kembalian, tombol `Cetak Ulang Struk`, `Lihat di Buku Kas`, dan tombol `Batalkan Transaksi / Void` dengan konfirmasi).

### 4.4 Screen 3B — Buku Arus Kas (`/cashflow`)
- [ ] 3 kartu ringkasan (`Total Kas Masuk`, `Total Kas Keluar`, `Saldo Kas Bersih`).
- [ ] Filter pill (`Semua`, `Kas Masuk`, `Kas Keluar`), dropdown kategori, rentang tanggal, dan pencarian.
- [ ] Tabel `CASH_TRANSACTIONS` menampilkan kolom `Sumber` (`Kasir Otomatis` vs `Input Manual`) serta link invoice ke transaksi POS terkait.
- [ ] Modal `Catat Transaksi Kas Manual` (toggle `Kas Keluar` / `Kas Masuk`, kategori, nominal, tanggal, keterangan, serta bagian opsional rincian belanja bahan baku `purchase_details`).

### 4.5 Screen 4A — Produk, Kategori & Resep (`/products`)
- [ ] Sub-tab `Produk & Resep Menu` & `Stok Bahan Baku & Riwayat Harga`.
- [ ] CRUD Kategori (`Kelola Kategori` modal) dan CRUD Produk (nama, kategori, deskripsi, harga jual, upload foto, toggle `is_active`).
- [ ] Tabel produk menampilkan `Harga Jual`, `Estimasi HPP (Resep)`, dan badge warna `Margin (%)`.
- [ ] Slide-over drawer `Kelola Resep` (tambah/ubah/hapus bahan baku per porsi, strip ringkasan HPP & estimasi laba, indikator bahan naik harga, dan banner tautan ke Asisten AI).

### 4.6 Screen 4B — Stok Bahan Baku & Riwayat Harga (`/ingredients`)
- [ ] Banner peringatan dinamis untuk bahan di bawah stok minimum & lonjakan harga >15% + tombol `Filter Stok Kritis`.
- [ ] Layout 65%/35%: tabel `INGREDIENTS` (progress bar stok vs minimum, harga terkini, tren harga) + panel detail kanan `Riwayat Harga` dengan grafik garis 3 bulan (`INGREDIENT_PRICE_HISTORIES`) dan log histori.
- [ ] Modal `Tambah Bahan Baku` dan `Update Stok & Harga` (otomatis merekam histori harga).
- [ ] Kartu panggilan aksi Indigo di panel detail untuk menuju halaman `Alternatif Bahan Baku` AI.

### 4.7 Pengaturan Profil Restoran (`/settings`)
- [ ] Form edit profil restoran aktif (`name`, `address`, `phone`) dan nama tampilan Owner.

---

## Fase 5 — Modul Asisten AI, Chatbot & Promo (Pilar 2)

### 5.1 Infrastruktur Gemini AI & Approval Guardrail
- [ ] Buat `GeminiClientService` (HTTP client Laravel dengan timeout, retry ringan, structured JSON response parsing, dan error handling bahasa Indonesia yang ramah).
- [ ] Buat `AiRecommendationGuardService`:
  - Cek jumlah `ai_recommendations` berstatus `pending` per `restaurant_id` — tolak generate baru jika sudah mencapai **5 / 5**.
  - Alur `approveRecommendation()`: ubah status → `approved` dan secara eksplisit buat `promotions` + `promotion_details` (untuk tipe `bundling`/`sales_strategy`) atau perbarui resep/bahan (untuk `ingredient_alternatives`).
  - Alur `rejectRecommendation()`: ubah status → `rejected` sehingga membebaskan 1 slot kuota pending.

### 5.2 Screen 5A — Rekomendasi Bundling Otomatis (`/ai/bundling`)
- [ ] Sub-navigasi modul AI (`Rekomendasi Bundling Otomatis`, `Alternatif Bahan Baku`, `Strategi Penjualan & Target Profit`).
- [ ] Banner kuota `X / 5 Menunggu Persetujuan` (visual meter 5 segmen), filter status (`Menunggu`, `Disetujui`, `Ditolak`), dan tombol `Generate Rekomendasi Baru` (disabled saat kuota penuh 5/5).
- [ ] Grid kartu usulan bundling: badge strategi, penjelasan berbasis data nyata Best/Worst Seller, breakdown item & harga normal vs bundling, estimasi margin, tombol `Setujui & Aktifkan`, `Edit` (modal penyesuaian sebelum approve), dan `Tolak`.

### 5.3 Screen 5B — Rekomendasi Alternatif Bahan Baku (`/ai/ingredients`)
- [ ] Analisis otomatis bahan dengan kenaikan harga signifikan atau stok kritis beserta menu terdampak.
- [ ] Tombol `Analisis Ulang Resep` (memanggil Gemini dengan konteks resep & harga bahan restoran aktif).
- [ ] Kartu perbandingan side-by-side `Bahan Saat Ini` vs `Alternatif Disarankan AI`, estimasi hemat per porsi/bulan, catatan dampak rasa/kualitas, serta aksi `Terapkan ke Resep` (dengan konfirmasi approval), `Tanya AI di Chatbot`, dan `Abaikan`.

### 5.4 Screen 5C — Strategi Penjualan, Target Profit & Decoy Product (`/ai/strategy`)
- [ ] Tracker `Target Profit Bulanan` (`profit_targets`) dengan progress bar, sisa target, proyeksi harian, dan modal `Ubah Target`.
- [ ] Generator & tampilan 3-tier **Decoy Product** (`Pilihan Dasar`, `Decoy Product`, `Target Utama AI`) lengkap dengan perbandingan margin + aksi `Terapkan sebagai Promo Bundling` (masuk ke antrean approval / draft promo).
- [ ] Kartu `Strategi Promo Jam Sepi (Happy Hour)` berdasarkan distribusi jam transaksi riil + kartu `Evaluasi Harga Menu (Menu Engineering)` dengan simulasi profit.

### 5.5 Screen 6 — AI Business Chatbot (`/ai/chat`)
- [ ] Layout 2-pane: sidebar kiri daftar sesi (`CHAT_SESSIONS` dikelompokkan `Hari Ini` / `Minggu Ini`, tombol `+ Percakapan Baru`, pencarian) + panel percakapan kanan (`CHAT_MESSAGES`).
- [ ] Context grounding: injeksi ringkasan data real-time restoran aktif (Best Seller, Worst Seller, omzet, kas, stok menipis, lonjakan harga, target profit) ke prompt Gemini.
- [ ] Dukungan balasan terstruktur (embedded widget kartu ranking Best Seller & Worst Seller di dalam bubble AI) + quick prompt chips.
- [ ] Tombol aksi langsung di bawah balasan AI: `Buat Promo Bundling dari Data Ini` dan `Masukkan ke Antrean Approval AI (X/5)`.

### 5.6 Screen 7 — Promo & Bundling Manager (`/promotions`)
- [ ] Strip ringkasan (`Aktif`, `Terjadwal`, `Berakhir`) + shortcut ke antrean approval AI (`X / 5`).
- [ ] Filter status (`Semua`, `Aktif`, `Terjadwal`, `Berakhir`) dan sumber (`Semua Sumber`, `Disetujui dari AI`, `Dibuat Manual`).
- [ ] Grid kartu promo + toggle aktif/nonaktif + badge sumber (`Disetujui dari AI` vs `Dibuat Manual`).
- [ ] Modal `Buat / Edit Promo Bundling` dengan baris produk dinamis (`promotion_details`), tipe promo (`bundling`, `discount`, `decoy`), dan kalkulator preview harga normal → harga promo secara live.

---

## Fase 6 — REST API v1 untuk Aplikasi Mobile Flutter (`routes/api.php`)

- [ ] Daftarkan `api: __DIR__.'/../routes/api.php'` di `backend/bootstrap/app.php` dengan prefix `/api/v1`.
- [ ] Buat Form Request classes (`app/Http/Requests/Api/V1/...`) dengan pesan validasi Bahasa Indonesia.
- [ ] Buat Eloquent API Resources (`app/Http/Resources/...`) dengan struktur JSON konsisten.
- [ ] Implementasi endpoint API v1 (seluruhnya menggunakan ulang Services dari Fase 2 & 5):
  - [ ] `GET /api/v1/dashboard` & `GET|PUT /api/v1/restaurant`
  - [ ] `GET|POST|PUT|DELETE /api/v1/categories`
  - [ ] `GET|POST|PUT|DELETE /api/v1/products` & `PUT /api/v1/products/{product}/recipes`
  - [ ] `GET|POST|PUT|DELETE /api/v1/ingredients` & `POST /api/v1/ingredients/{ingredient}/stock-price` & `GET /api/v1/ingredients/{ingredient}/price-histories`
  - [ ] `GET|POST /api/v1/sales`, `GET /api/v1/sales/{sale}`, `POST /api/v1/sales/{sale}/void`
  - [ ] `GET|POST /api/v1/cash-transactions` (termasuk summary & `purchase_details`)
  - [ ] `GET|POST|PUT|PATCH /api/v1/promotions`
  - [ ] `GET|POST /api/v1/profit-targets`
  - [ ] `GET /api/v1/ai/recommendations`, `POST /api/v1/ai/recommendations/generate`, `POST /api/v1/ai/recommendations/{recommendation}/approve`, `POST /api/v1/ai/recommendations/{recommendation}/reject`
  - [ ] `GET|POST /api/v1/ai/ingredient-alternatives`, `POST /api/v1/ai/ingredient-alternatives/{alternative}/apply`
  - [ ] `GET|POST /api/v1/ai/sales-strategy`
  - [ ] `GET|POST /api/v1/chat-sessions`, `GET|POST /api/v1/chat-sessions/{session}/messages`
- [ ] Dokumentasikan ringkasan endpoint & payload JSON di `docs/` bila diperlukan untuk sinkronisasi tim Flutter.

---

## Fase 7 — Pengujian Otomatis (PHPUnit), Deslop & Verifikasi Akhir

- [ ] **Unit Tests:**
  - Perhitungan HPP, margin, markup, dan simulasi harga di `HppCalculatorService`.
  - Perhitungan kembalian & diskon multi-item POS.
- [ ] **Feature Tests (Web & API):**
  - Isolasi multi-tenant: request restoran A tidak pernah mengakses/mengubah data restoran B.
  - Checkout POS multi-item: total akurat, snapshot `unit_cost` tersimpan walau harga bahan naik belakangan, kas masuk otomatis (`sale_id` terisi), stok berkurang, dan `void` membalikkan stok + status kas.
  - Arus kas manual (`sale_id = null`) dan pembelian bahan (`purchase_details`).
  - Guardrail AI: batas maksimal **5 pending** ditegakkan keras (permintaan ke-6 ditolak), rekomendasi tidak auto-aktif sebelum `approve`, `approve` menghasilkan promo resmi di `promotions`, `reject` membebaskan slot.
  - Endpoint AI Chatbot & Generator diuji dengan `Http::fake()` (tanpa menembak API Gemini asli saat test).
- [ ] Jalankan pembersihan kode dengan skill `deslop`.
- [ ] Jalankan verifikasi penuh (`pak-ai-verify`):
  - `.\vendor\bin\pint --test` (atau `.\vendor\bin\pint --format agent`)
  - `php artisan test` (semua test lulus)
  - `npm run build` (build Tailwind CSS v4 & Vite bersih)
  - Pemeriksaan privasi (tidak ada nama pribadi/username OS, hanya **Beni** / **Ayam Geprek Mas Beni**)

---

## Backlog Ditunda (Jangan Dikerjakan Sebelum Diminta)

- [ ] Halaman & endpoint **Login** dan **Register** (Web session + Sanctum API token untuk Flutter).
- [ ] **Public Landing Page** pemasaran PAK-AI.
- [ ] Manajemen multi-staf / pemisahan akun **Kasir** (skema `restaurant_users` sudah tersedia di database).
