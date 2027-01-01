# SERBAI — Laporan Progress Pengembangan Website Laravel 13

> **Tanggal Audit:** 28 Desember 2026  
> **Cakupan:** Khusus Framework **Laravel 13** (`backend/`) untuk Aplikasi **Website** (Blade + Tailwind CSS v4 + Vite 8 + Chart.js + Agentic AI Engine)  
> **Commit Terakhir Diverifikasi:** `631f000` (`feat(ai-chat): build AI business chatbot workspace with embedded analytics widgets and function calling`)  
> **Acuan Arsitektur:** [docs/erd.md](erd.md) • [docs/prd.md](prd.md) • [docs/figma-prompt-website.md](figma-prompt-website.md) • [docs/alur-pengerjaan-aplikasi.md](alur-pengerjaan-aplikasi.md) • [docs/laravel-plan-checklist.md](laravel-plan-checklist.md)

---

## 1. Ringkasan Eksekutif

Pengembangan **Website SERBAI berbasis Laravel 13** telah menyelesaikan **100% seluruh layar antarmuka Website** (Pilar 1 Operasional, Pilar 2 Agentic AI & Chatbot, Promo Manager, Pengaturan Restoran, serta Autentikasi Login/Register) dan lulus seluruh pengujian otomatis.

| Dimensi Evaluasi (Khusus Laravel Website) | Status | Progres | Bukti Verifikasi Aktual |
| :--- | :---: | :---: | :--- |
| **Fondasi Laravel & Database (18 Tabel UUID)** | Selesai | **100%** | 8 migrasi (18 tabel domain UUID), 18 Models, 13 Enums, 8 Factories, `SerbaiSeeder` (**Beni — Ayam Geprek Mas Beni**). |
| **Core Domain Services (Pilar 1)** | Selesai | **100%** | 6 service bisnis (`HppCalculatorService`, `InventoryService`, `PosCheckoutService`, `CashflowService`, `PromotionService`, `DashboardAnalyticsService`). |
| **Agentic AI Engine (Pilar 2)** | Selesai | **100%** | 7 service AI (`GeminiClientService` 3-model fallback, `AgentToolRegistry` 10 tools, `AgentOrchestratorService`, `BundleAnalyzerService`, `IngredientSimulationService`, `SalesStrategyService`, `DeterministicFallbackEngine`). |
| **Design System Tailwind v4 & App Shell** | Selesai | **100%** | Token SERBAI `@theme`, WCAG 2.1 AA, font `Plus Jakarta Sans` + `tabular-nums`, unified adaptive `<x-sidebar />` (3 breakpoint), 7 komponen Blade reusable. |
| **Layar Website Pilar 1 (6 Layar + Pengaturan + Auth)** | Selesai | **100%** | `/dashboard`, `/pos`, `/transactions`, `/cashflow`, `/products`, `/ingredients`, `/settings`, `/login`, `/register`. |
| **Layar Website Pilar 2 (4 Layar AI + Promo)** | Selesai | **100%** | `/ai/bundling`, `/ai/ingredients`, `/ai/strategy`, `/ai/chat`, `/promotions`. |
| **Kualitas Kode, Build & Pengujian Website** | Lulus | **100%** | **57 route web**, **62/62 PHPUnit lulus (466 assertions)**, **Laravel Pint `passed`**, **Vite 8 build `352ms` (0 warning)**, **0 kebocoran privasi**. |
| **Lanjutan Backend di Luar Website UI** | Belum | **0%** | **Tahap 6:** REST API v1 + Laravel Sanctum (`routes/api.php` belum dibuat) & **Tahap 7:** Pembersihan kode arsip `CuanJujur/` dan `coming-soon.blade.php`. |

**Kesimpulan Cepat:**
- **Progres Website Laravel (UI + Backend Web + Agentic AI):** **100% Selesai (Siap Uji Browser & Demo)**.
- **Progres Total Backend Laravel (termasuk REST API v1 untuk Mobile Flutter & Cleanup):** **~82% Selesai** (tinggal Tahap 6 REST API v1 + Sanctum dan Tahap 7 Gate Cleanup).

---

## 2. Audit Sinkronisasi dengan Dokumen Plan Lama (`docs/laravel-plan-checklist.md`)

Pemeriksaan terhadap file checklist lama [docs/laravel-plan-checklist.md](laravel-plan-checklist.md) (dibuat 20 Des 2026) menemukan beberapa perbedaan penting terhadap arsitektur terbaru yang telah diimplementasikan. File [docs/laravel-plan-checklist.md](laravel-plan-checklist.md) telah **diperbarui dan ditimpa** agar 100% sinkron dengan kondisi kode aktual.

### Daftar Modifikasi Arsitektur vs Rencana Awal

| Area | Rencana Awal (`20 Des 2026`) | Arsitektur Terbaru (Aktual di `backend/`) | Alasan Perubahan |
| :--- | :--- | :--- | :--- |
| **Jumlah & Struktur Tabel Database** | 19 tabel (memiliki `restaurant_users` dan `ingredient_alternatives`). | **18 tabel UUID** sesuai [docs/erd.md](erd.md): `restaurants.owner_id` langsung menunjuk `users.id`; data alternatif bahan & simulasi skor tersimpan terstruktur di `ai_recommendations.recommendation_data` + penambahan tabel **`agent_execution_logs`**. | Menegakkan aturan **Single Unified Role (`Owner`)** yang sederhana dan menyediakan audit transparansi *Tool Calling* Agentic AI. |
| **Arsitektur AI** | `GeminiClientService` + `AiRecommendationGuardService` (sekadar prompt + guard kuota). | **Full Agentic AI Orchestrator** (7 service di `app/Services/Ai/`): 10 *tools* terprogram di `AgentToolRegistry`, *3-model fallback chain* (`gemini-3.5-flash-lite` → `gemini-flash-lite-latest` → `gemini-flash-latest`), *Support & Lift* bundling, Simulasi Skor Bahan `0–100`, *stale-check* harga saran, serta `DeterministicFallbackEngine` (0-crash saat API *offline*). | Menutup seluruh temuan kritis P0/P1 dari [Laporan_Audit_AI_SERBAI_UMKM_Kuliner.md](Laporan_Audit_AI_SERBAI_UMKM_Kuliner.md) & memenuhi standar evaluasi Agentic AI kompetisi. |
| **Autentikasi (`/login`, `/register`)** | Ditunda sementara (`ActiveRestaurantContext` fallback ke Owner Beni tanpa auth). | **Sudah diimplementasikan penuh** dengan session auth Laravel, *throttling* login (`throttle:10,1`), halaman split-screen WCAG AA, pendaftaran akun + onboarding restoran otomatis, dan `ActiveRestaurantContext::resolveOrFail($user)` berbasis user login. | Memastikan isolasi multi-tenant (`restaurant_id`) dan pengalaman alur demo end-to-end nyata. |
| **Sidebar Navigasi & Layar Kasir** | Layout POS dipisah memakai sidebar *collapsed* khusus di `<x-layouts.pos>` yang berbeda dari Dashboard. | **Unified Adaptive Sidebar** (`<x-sidebar />`) identik di seluruh layar: `<768px` *mobile drawer*, `768–1279px` *72px icon-rail* dengan tooltip (model POS), dan `≥1280px` *256px full sidebar*. | Permintaan konsistensi desain lintas layar dan ergonomi responsif tablet/desktop. |
| **Aksesibilitas (WCAG 2.1 AA)** | Fokus estetika warna dasar (`#6366F1` untuk tombol AI, `#E2E8F0` untuk border). | Ditingkatkan menjadi **Hybrid Stitch AI + WCAG 2.1 AA**: tombol solid AI menggunakan `#4F46E5` (rasio kontras `6.29:1`), border input `#64748B` (`≥3:1`), dialog modal memakai elemen native `<dialog>`, *skip-link* `#main-content`, serta `aria-live="polite"` pada chatbot & filter. | Menjaga keterbacaan optimal di layar kasir terang dan kepatuhan aksesibilitas. |
| **Upload Foto Produk (Kompatibilitas Laragon)** | Validasi `image` (memerlukan ekstensi PHP `gd`). | Validasi `file|mimes:jpg,jpeg,png,webp` (tetap aman tanpa memaksa ekstensi `gd` aktif untuk test/upload dasar). | Menghindari hambatan environment lokal Windows/Laragon. |
| **Pengiriman Chat AI** | Direncanakan SSE streaming. | Menggunakan **AJAX `fetch` JSON (`Accept: application/json`) + graceful POST fallback** yang langsung mengembalikan balasan, *embedded rich widget* (`sales_ranking` / `ingredient_alerts`), serta `tool_traces` terstruktur. | Lebih stabil pada server PHP/Laragon/shared hosting tanpa kendala buffering SSE, tetap mendukung render *live* + indikator mengetik. |

---

## 3. Inventaris Lengkap Komponen Website Laravel (`backend/`)

### 3.1 Stack & Versi Terpasang
- **PHP:** `^8.3` (berjalan di PHP 8.5 Laragon)
- **Framework:** `laravel/framework ^13.17`
- **Build & UI:** `tailwindcss ^4.0.0`, `vite ^8.0.0`, `laravel-vite-plugin ^3.1`, `chart.js ^4.6.4`, font `Plus Jakarta Sans` (Bunny Fonts self-bundled via Vite)
- **QA Tools:** `phpunit/phpunit ^12.5.12`, `laravel/pint ^1.27`

### 3.2 Database & Model (18 Tabel Domain UUID)
- **Migrasi (8 berkas):** `users` (UUID + `sessions`), `cache`, `jobs`, `restaurants`, `catalog_and_inventory` (`categories`, `products`, `ingredients`, `recipes`, `ingredient_price_histories`), `ai_and_profit_target` (`profit_targets`, `chat_sessions`, `chat_messages`, `ai_recommendations`, `agent_execution_logs`), `promotions` (`promotions`, `promotion_details`), `pos_and_cashflow` (`sales`, `sale_details`, `cash_transactions`, `purchase_details`).
- **Models (18 berkas):** `User`, `Restaurant`, `Category`, `Product`, `Ingredient`, `Recipe`, `IngredientPriceHistory`, `ProfitTarget`, `ChatSession`, `ChatMessage`, `AiRecommendation`, `AgentExecutionLog`, `Promotion`, `PromotionDetail`, `Sale`, `SaleDetail`, `CashTransaction`, `PurchaseDetail`.
- **Enums (13 berkas):** `AgentExecutionStatus`, `AiRecommendationType`, `CashCategory`, `CashTransactionStatus`, `CashTransactionType`, `ChatSender`, `PaymentMethod`, `PromotionItemRole`, `PromotionSource`, `PromotionStatus`, `PromotionType`, `RecommendationStatus`, `SaleStatus`.
- **Support Helpers (2 berkas):** `ActiveRestaurantContext`, `Format` (format `Rp`, tanggal Indonesia, dan `Format::quantity()` untuk `kg`/`L`/`gr`/`ml`/`pcs`).

### 3.3 Lapisan Service Bisnis & Agentic AI (13 Service Aktif)
1. **Pilar 1 — Core Domain Services (6):**
   - `App\Services\Catalog\HppCalculatorService` — HPP efektif (`waste_rate`), biaya batch (`kemasan + TK + overhead`), margin %, markup %, Harga Saran (pembulatan Rp 500), dan BEP bulanan.
   - `App\Services\Catalog\InventoryService` — konversi satuan pintar, update stok & harga + histori harga otomatis, deteksi stok kritis & lonjakan `>15%`, *stock opname*, potong stok BOM (*non-blocking*), dan pemulihan stok saat *void*.
   - `App\Services\Pos\PosCheckoutService` — checkout multi-item + promo bundling proporsional, invoice `INV-YYYYMMDD-XXXX`, *snapshot* `unit_cost`, auto-catat kas masuk (`sale_id` terisi), dan `voidSale()`.
   - `App\Services\Finance\CashflowService` — kalkulasi arus kas & margin kas kotor/bersih, entri kas manual (`sale_id = null`), pembelian bahan multi-item (`purchase_details`) auto-restock, `voidCash()`, dan deret 30 hari.
   - `App\Services\Promotion\PromotionService` — CRUD promo `ai`/`manual` + `promotion_details` (`item`/`target`/`decoy`) + toggle aktif/berakhir.
   - `App\Services\Finance\DashboardAnalyticsService` — KPI terpisah (Laba Kotor HPP vs Arus Kas), *Best/Worst Seller*, peringatan bahan, dan transaksi terbaru.
2. **Pilar 2 — Agentic AI Engine (7):**
   - `App\Services\Ai\GeminiClientService` — HTTP client Gemini API dengan 3-model *fallback chain* & *auto-retry* HTTP 400 `thinkingConfig`.
   - `App\Services\Ai\AgentToolRegistry` — 10 *tools* analitik & pengajuan ter-scope `restaurant_id` (termasuk `query_sales_performance`, `query_cashflow_and_target`, `detect_ingredient_anomalies`, `analyze_bundle_pairs`, `simulate_delivery_price`, `propose_bundling_promo`, `render_analytics_widget`).
   - `App\Services\Ai\BundleAnalyzerService` — algoritma *Market Basket Support & Lift* + *Cold-Start Margin Pairing*.
   - `App\Services\Ai\IngredientSimulationService` — simulasi skor alternatif bahan `0–100` (bobot hemat vs kualitas) & dampak HPP menu terdampak.
   - `App\Services\Ai\SalesStrategyService` — kalkulator *Target Profit*, *3-Tier Decoy Pricing*, *Happy Hour* jam sepi aktual, dan evaluasi *Harga Saran* dengan *stale-check* HPP.
   - `App\Services\Ai\DeterministicFallbackEngine` — mesin narasi & kalkulasi deterministik saat API Gemini tidak tersedia (*0-crash guarantee*).
   - `App\Services\Ai\AgentOrchestratorService` — orkestrator alur bundling (`cap-5 pending`), alternatif bahan + *apply-to-recipe*, dan loop percakapan chatbot multi-langkah hingga 5 iterasi + pencatatan `agent_execution_logs`.

### 3.4 Daftar Lengkap Layar Website (13 Halaman Blade, 14 Controller, 57 Route, 10 Modul JS)

| Layar | URL & Route | Controller | View & JS | Fitur Kunci Terverifikasi |
| :--- | :--- | :--- | :--- | :--- |
| **Auth — Login & Register** | `/login`, `/register` | `AuthController` | `auth/login.blade.php`, `auth/register.blade.php`, `app.js` | Split-screen SERBAI, toggle lihat sandi, throttle login, register + onboarding restoran otomatis. |
| **Screen 1 — Dashboard** | `/dashboard` | `DashboardController` | `dashboard/index.blade.php`, `app.js` | Filter periode, 4 KPI (Laba Kotor HPP & Kas), Chart.js dual-area 30 hari, sorotan antrean AI (`X/5`), *Best/Worst Seller*, alert bahan, transaksi terbaru. |
| **Screen 2 — Kasir (POS)** | `/pos` | `PosController` (`PosCheckoutRequest`) | `pos/index.blade.php`, `pos.js` | Split-screen katalog & keranjang *sticky*, kategori + tab *Promo Bundling*, metode bayar (`Tunai`/`QRIS`/`Transfer`), *quick cash*, struk cetak thermal 80mm (`<dialog>` + `@media print`), peringatan stok *non-blocking*. |
| **Screen 3A — Riwayat Transaksi** | `/transactions` | `TransactionController` | `transactions/index.blade.php`, `transactions.js` | Pencarian, filter tanggal/status, *slide-over* detail nota, cetak ulang, alur **Void** (sinkron kas + pulihkan stok BOM), ekspor CSV UTF-8 BOM. |
| **Screen 3B — Buku Arus Kas** | `/cashflow` | `CashflowController` (`StoreCashTransactionRequest`) | `cashflow/index.blade.php`, `cashflow.js` | 3 kartu ringkasan + Margin Kas Kotor/Bersih, kolom *Sumber* (`Kasir Otomatis` vs `Input Manual`), modal `<dialog>` catat kas manual + baris dinamis belanja bahan (`purchase_details`), Void manual, ekspor CSV. |
| **Screen 4A — Produk & Resep** | `/products` | `ProductController`, `CategoryController` (`Store/UpdateProductRequest`) | `products/index.blade.php`, `products.js` | Tabel HPP/Margin/Markup/Harga Saran/BEP, upload foto, toggle aktif, modal CRUD Kategori, *slide-over* resep BOM dengan kalkulator HPP *live* & badge bahan naik harga. |
| **Screen 4B — Bahan Baku & Harga** | `/ingredients` | `IngredientController` (`Store/UpdateIngredientRequest`) | `ingredients/index.blade.php`, `ingredients.js` | Banner kritis & lonjakan `>15%`, split 65/35 + grafik Chart.js tren harga 3 bulan, modal konversi satuan pintar (*Update Stok & Harga*), modal *Stock Opname*. |
| **Screen 5A — AI Bundling (Cap 5)** | `/ai/bundling` | `AiBundlingController` | `ai/bundling.blade.php`, `ai-bundling.js` | Meter kuota 5 segmen (`X/5`), tombol *Generate* terkunci di `5/5`, panel **Jejak Eksekusi Agen**, aksi `Setujui & Aktifkan`, modal `Edit & Setujui`, `Tolak`. |
| **Screen 5B — AI Alternatif Bahan** | `/ai/ingredients` | `AiIngredientController` | `ai/ingredients.blade.php`, `ai-ingredients.js` | Slider bobot hemat vs kualitas (`0–100`), analisis ulang bahan bermasalah, kartu *Before vs After*, **Jejak Eksekusi Agen**, modal konfirmasi `Terapkan ke Resep` (auto-buat bahan baru jika belum ada). |
| **Screen 5C — AI Strategi & Target** | `/ai/strategy` | `AiStrategyController` | `ai/strategy.blade.php` | Tracker `profit_targets` + proyeksi harian, kartu 3-tier *Decoy Product*, strategi *Happy Hour* jam sepi, evaluasi *Harga Saran* dengan *stale-check* HPP sebelum *apply*. |
| **Screen 6 — AI Business Chatbot** | `/ai/chat` | `AiChatController` | `ai/chat.blade.php`, `ai-chat.js` | Workspace 2-pane, riwayat sesi terkelompok + pencarian, AJAX *fetch* + indikator mengetik, *embedded widget* (`sales_ranking` & `ingredient_alerts`), rincian lipat **Jejak Tool AI**, *quick prompt chips*, tombol antrekan promo (`X/5`). |
| **Screen 7 — Promo & Bundling** | `/promotions` | `PromotionController` (`StorePromotionRequest`) | `promotions/index.blade.php`, `promotions.js` | Strip ringkasan status, pintasan antrean AI, filter status & sumber (`AI` vs `Manual`), grid kartu promo + toggle status, drawer buat/edit promo dengan pratinjau harga *live*. |
| **Pengaturan Restoran & Profil** | `/settings` | `SettingsController` | `settings/index.blade.php` | Ubah profil restoran & saldo kas awal, ubah profil Owner, ganti kata sandi. |

---

## 4. Hasil Verifikasi Otomatis Terakhir

Seluruh pengujian dijalankan pada `backend/` setelah commit `631f000`:

1. **Asset Build (`npm run build`):** Lulus dalam `352ms` — menghasilkan `app.css` (`105.99 kB`), `app.js` (`244.05 kB`), dan font bundle `Plus Jakarta Sans` tanpa error/warning.
2. **Code Style (`.\vendor\bin\pint --test`):** `passed` (sesuai standar Laravel Pint).
3. **Automated Test Suite (`php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit`):**
   - **Total:** **62 tests, 466 assertions — 100% PASSED (`8.05s`)**
   - Mencakup 14 Feature test suites (skema & seeder, core services, auth, dashboard, POS, transaksi, arus kas, bahan baku, produk/resep, promo, pengaturan, AI bundling & engine, AI alternatif bahan, AI strategi, AI chatbot) + 3 Unit test suites.
4. **Domain & Privacy Guardrails:**
   - Single Unified Role (`Owner`): Terjaga di seluruh UI & controller.
   - Multi-tenant isolation (`restaurant_id` + `403`): Teruji di setiap feature test.
   - Hard Cap `5/5` pending AI promo & *Human-in-the-Loop*: Teruji menolak slot ke-6 di `AiBundlingAndEngineTest` & `AiChatScreenTest`.
   - Privacy check: `0` kemunculan nama pribadi/username pengembang di kode sumber, view, seeder, maupun test.

---

## 5. Sisa Pekerjaan Khusus Framework Laravel (`backend/`)

Website Laravel secara fungsional sudah **selesai**, namun masih terdapat **3 kelompok tugas teknis lanjutan** pada repositori `backend/` sebelum masuk ke Flutter Mobile & Live Deployment:

1. **Pembersihan Kode Warisan / Tidak Terpakai (Tahap 7 — Ringan, ~15 menit):**
   - Hapus berkas referensi prototipe lama `backend/app/Services/CuanJujur/` (`Agent.php`, `BusinessCalculator.php`, `MarginCalculator.php`), `backend/config/cuanjujur.php`, serta 2 unit test warisan (`tests/Unit/BusinessCalculatorTest.php`, `tests/Unit/MarginCalculatorTest.php`) yang rumusnya sudah dipindahkan ke `HppCalculatorService` & `CashflowService`.
   - Hapus view placeholder `backend/resources/views/coming-soon.blade.php` (sudah tidak dipakai oleh route mana pun).
   - Jalankan pass pembersihan kode `deslop` + verifikasi ulang `pint --test` & `phpunit`.
2. **REST API v1 & Laravel Sanctum untuk Aplikasi Mobile Flutter (Tahap 6 — Belum Dimulai):**
   - Pasang `laravel/sanctum`, migrasi `personal_access_tokens`, tambah `HasApiTokens` di `User`, dan daftarkan `routes/api.php` (`/api/v1`) di `bootstrap/app.php`.
   - Bungkus ulang 13 Service yang **sudah siap pakai** ke dalam API Controllers + `JsonResource` + Feature Tests Sanctum.
3. **Catatan Lingkungan Lokal & Produksi:**
   - Di Laragon Windows lokal, ekstensi `pdo_sqlite` tidak aktif secara default pada `php.ini`, sehingga PHPUnit dijalankan dengan flag `-d extension=pdo_sqlite -d extension=sqlite3` (atau aktifkan `pdo_sqlite`, `gd`, `intl` di `php.ini` Laragon).
   - Pastikan `GEMINI_API_KEY` terisi di `.env` lokal/server produksi (tetap kosong di `.env.example`) saat melakukan uji demo langsung ke Gemini API.
