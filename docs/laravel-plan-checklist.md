# SERBAI — Plan Checklist Pengembangan Laravel 13 (Web & REST API)

> **Terakhir Disinkronkan:** 29 Desember 2026 (Fase 6 REST API v1 + Fase 7 Cleanup & Verifikasi selesai)  
> **Acuan Utama:** [docs/erd.md](erd.md) (18 tabel *Single Source of Truth*), [docs/figma-prompt-website.md](figma-prompt-website.md) (10 layar Website), [docs/report-progress-laravel-website.md](report-progress-laravel-website.md), [GEMINI.md](../GEMINI.md), dan [backend/AGENTS.md](../backend/AGENTS.md).
>
> **Target Stack:** Laravel 13 (PHP 8.5), Blade + Tailwind CSS v4 + Vite 8 + Chart.js, REST API v1 + Sanctum (konsumsi Flutter Mobile), Gemini API (3-model fallback + Agentic Tool Calling), PHPUnit, Laravel Pint.

---

## Ringkasan Aturan Domain & Status Arsitektur Terbaru

- **Multi-UMKM (`restaurant_id`):** Semua data operasional wajib ter-scope per restoran dengan guard `403` lintas tenant.
- **Single Unified Role (`Owner`):** Peran Owner dan Kasir digabung menjadi 1 role `Owner` via `restaurants.owner_id` (tanpa tabel `restaurant_users` terpisah; `sales.cashier_id` diisi ID Owner aktif).
- **Approval AI (Maksimal 5 Pending & *Human-in-the-Loop*):** Rekomendasi promo AI (`ai_recommendations`) dibatasi maksimal **5 slot `pending`** per restoran, tidak pernah aktif otomatis tanpa persetujuan eksplisit Owner, dan seluruh langkah penalaran dicatat di `agent_execution_logs`.
- **Bahasa & Persona Contoh:** 100% UI Bahasa Indonesia + format Rupiah (`Rp 22.000`) + `tabular-nums`. Data contoh/seeder hanya menggunakan persona **Beni** — **Ayam Geprek Mas Beni**.
- **Modifikasi Arsitektur vs Rencana Awal (`20 Des 2026`):**
  1. Skema dikunci menjadi **18 tabel UUID** (menghapus `restaurant_users` & `ingredient_alternatives`, menambah `agent_execution_logs`).
  2. Modul AI ditingkatkan dari sekadar *prompt guard* menjadi **Agentic AI Engine** (6 service, 10 *tools*, 3-model Gemini fallback, tanpa fallback palsu).
  3. **Login & Register + Onboarding Restoran** sudah diimplementasikan penuh (bukan lagi ditunda) dengan UI split-screen WCAG 2.1 AA.
  4. Sidebar menggunakan **1 komponen adaptif terpadu (`<x-sidebar />`)** di seluruh layar (`drawer` mobile, `72px icon-rail` tablet, `256px full` desktop).

---

## Fase 0 — Audit, Konfigurasi & Pondasi Proyek (`backend/`) — ✅ SELESAI

- [x] Audit kode prototipe awal (`CuanJujur`) dan adaptasi rumus bisnis (`MarginCalculator`, `BusinessCalculator`, pola pemanggilan Gemini API) ke arsitektur SERBAI.
- [x] Buat file konfigurasi `config/serbai.php` (pengaturan `gemini_api_key`, 3-model *fallback chain*, batas maksimal pending AI = `5`, rasio ambang lonjakan harga `15%`, default margin `30%`, pembulatan Rp 500) dan pastikan `.env.example` bersih tanpa secret.
- [x] Konfigurasi `config/app.php` untuk locale Bahasa Indonesia (`id`) dan timezone `Asia/Jakarta`.
- [x] Buat helper `App\Support\Format` (`rupiah`, tanggal Indonesia, dan `quantity` untuk `kg`/`L`/`gr`/`ml`/`pcs`).
- [x] Bangun `App\Support\ActiveRestaurantContext` yang terhubung langsung ke user Owner terautentikasi (`Auth::user()`).
- [x] *(Selesai di Tahap 7 Cleanup)* Hapus arsip referensi lama `app/Services/CuanJujur/`, `config/cuanjujur.php`, unit test warisannya, serta view placeholder `resources/views/coming-soon.blade.php`.

---

## Fase 1 — Database (18 Tabel UUID ERD), Enum, Model Eloquent & Seeder — ✅ SELESAI

### 1.1 Migrasi Database (UUID & Multi-Tenant sesuai `docs/erd.md`)
- [x] Migrasi `users` dengan primary key `uuid` + tabel `sessions`, `cache`, `jobs`.
- [x] Migrasi domain **Tenant & Akun**: `restaurants` (terhubung langsung ke `owner_id` + `opening_cash_balance`).
- [x] Migrasi domain **Menu, Resep & Inventori**: `categories`, `products` (`softDeletes`), `ingredients` (`softDeletes`, `waste_rate`, `quality_score`), `recipes`, `ingredient_price_histories`.
- [x] Migrasi domain **Target Laba & Agentic AI**: `profit_targets`, `chat_sessions`, `chat_messages` (`metadata` JSON), `ai_recommendations` (`status`, `cost_snapshot`, `recommendation_data` JSON), `agent_execution_logs`.
- [x] Migrasi domain **Promo & Strategi Harga**: `promotions`, `promotion_details`.
- [x] Migrasi domain **POS & Arus Kas**: `sales`, `sale_details` (`unit_cost` snapshot HPP + `promotion_id`), `cash_transactions` (`sale_id` nullable & unique + `status: posted, void`), `purchase_details`.
- [x] Indeks komposit pada `restaurant_id` dan kolom filter tanggal/status.

### 1.2 PHP Backed Enums (13 Enums)
- [x] `AgentExecutionStatus`, `AiRecommendationType`, `CashCategory`, `CashTransactionStatus`, `CashTransactionType`, `ChatSender`, `PaymentMethod`, `PromotionItemRole`, `PromotionSource`, `PromotionStatus`, `PromotionType`, `RecommendationStatus`, `SaleStatus`.

### 1.3 Model Eloquent, Factory & Seeder Realistis
- [x] 18 Model Eloquent dengan `HasUuids`, `casts()`, relasi lengkap, dan local scope `forRestaurant()`.
- [x] 8 Model Factories utama untuk PHPUnit.
- [x] `SerbaiSeeder` lengkap untuk **Beni — Ayam Geprek Mas Beni** (3 kategori, produk + resep BOM, bahan baku + histori harga 3 bulan & lonjakan, transaksi POS & arus kas 30 hari, target profit, 3 promo, 4/5 slot bundling AI `pending`, alternatif bahan, harga saran, 2 sesi AI Chatbot + widget metadata).
- [x] Verifikasi migrasi & seeder lulus di `SerbaiSchemaAndSeederTest`.

---

## Fase 2 — Core Domain Services (Business Logic Layer) — ✅ SELESAI

- [x] **`HppCalculatorService`**: HPP efektif (`waste_rate`), biaya batch (`kemasan + TK + overhead`), laba per porsi, margin %, markup %, Harga Saran (pembulatan Rp 500), dan BEP bulanan.
- [x] **`InventoryService`**: Konversi satuan pintar, update stok & harga + otomatis rekam `ingredient_price_histories`, deteksi stok kritis & lonjakan `>15%`, koreksi stok fisik (*stock opname*), potong stok BOM (*non-blocking*), dan pulihkan stok saat *void*.
- [x] **`PosCheckoutService`**: Validasi keranjang multi-item + promo bundling dalam `DB::transaction`, `INV-YYYYMMDD-XXXX`, simpan *snapshot* `unit_cost`, auto-buat `cash_transactions` (`type = in`, `sale_id` terisi), potong stok bahan, serta `voidSale()`.
- [x] **`CashflowService`**: Catat kas masuk/keluar manual (`sale_id = null`), proses rincian belanja bahan (`purchase_details`) auto-restock + update harga/histori, hitung arus kas + margin kas kotor/bersih, `voidCash()`, dan deret waktu 30 hari.
- [x] **`PromotionService`**: CRUD promo (`manual` & `ai`), kelola `promotion_details` (`item`, `target`, `decoy`), validasi rentang tanggal, dan toggle status aktif/berakhir.
- [x] **`DashboardAnalyticsService`**: Agregasi 4 KPI (memisahkan Estimasi Laba Kotor HPP vs Arus Kas), tren periode, ranking *Best Seller* & *Worst Seller*, peringatan bahan baku, dan transaksi terbaru.

---

## Fase 3 — Design System Web (Tailwind CSS v4), App Shell & Auth UI — ✅ SELESAI

- [x] Design tokens SERBAI di `backend/resources/css/app.css` via `@theme` (Light Mode 60-30-10 + **WCAG 2.1 AA**: Emerald `#0F766E`, AI Indigo `#4F46E5`, Warm Amber, Danger `#B91C1C`, Canvas `#F8FAFC`, Border input `#64748B`, `Plus Jakarta Sans` + `tabular-nums`, `@media print` 80mm receipt).
- [x] Bundling font `Plus Jakarta Sans` & `chart.js` di Vite 8 (`npm run build` 0 error/warning).
- [x] Master layout `<x-layouts.app>` & `<x-layouts.pos>` dengan **Unified Adaptive Sidebar (`<x-sidebar />`)** (drawer `<768px`, 72px icon-rail `768–1279px`, 256px full `≥1280px`), Topbar 68px, notifikasi operasional, dan badge pending AI (`AppShellComposer`).
- [x] Komponen Blade reusable: `<x-sidebar>`, `<x-icon>`, `<x-card>`, `<x-kpi-card>`, `<x-status-badge>`, `<x-empty-state>`, `<x-ai-tabs>`.
- [x] Halaman **Login (`/login`)** dan **Register + Onboarding Restoran (`/register`)** split-screen dengan toggle sandi dan throttling login.

---

## Fase 4 — Modul Website: Pilar 1 (POS, Riwayat, Arus Kas, Produk & Inventori) — ✅ SELESAI

- [x] **4.1 Screen 1 — Dashboard Utama (`/dashboard`):** Filter periode, 4 KPI, grafik dual-area Chart.js 30 hari, kartu highlight AI (`X/5 Slot Pending`), ranking *Best/Worst Seller*, peringatan bahan baku, transaksi terbaru (`DashboardScreenTest`).
- [x] **4.2 Screen 2 — Kasir / POS (`/pos`):** Split-screen 68%/32%, katalog + filter kategori & tab *Promo Bundling*, keranjang *sticky* multi-item + metode bayar (`Tunai`/`QRIS`/`Transfer`) + *quick cash* + kembalian live, peringatan stok *non-blocking*, modal `<dialog>` struk thermal siap cetak (`PosScreenTest`).
- [x] **4.3 Screen 3A — Riwayat Transaksi Penjualan (`/transactions`):** Filter pencarian/tanggal/status, *slide-over* detail nota, cetak ulang, aksi **Void** sinkron kas & stok, ekspor CSV UTF-8 BOM (`TransactionScreenTest`).
- [x] **4.4 Screen 3B — Buku Arus Kas (`/cashflow`):** 3 kartu ringkasan + Margin Kas Kotor/Bersih, kolom *Sumber* (`Kasir Otomatis` vs `Input Manual`), modal `<dialog>` Catat Kas Manual + repeater `purchase_details`, Void manual, ekspor CSV (`CashflowScreenTest`).
- [x] **4.5 Screen 4A — Produk, Kategori & Resep (`/products`):** Modal CRUD Kategori, CRUD Produk + upload foto + toggle aktif, kolom HPP/Margin/Markup/Harga Saran/BEP, *slide-over* Kelola Resep BOM kalkulasi live (`ProductScreenTest`).
- [x] **4.6 Screen 4B — Stok Bahan Baku & Riwayat Harga (`/ingredients`):** Banner peringatan & filter kritis, tabel stok + grafik Chart.js tren harga 3 bulan, modal konversi satuan pintar *Update Stok & Harga*, modal *Stock Opname* (`IngredientScreenTest`).
- [x] **4.7 Pengaturan Profil Restoran (`/settings`):** Edit profil restoran & saldo awal kas, profil Owner, dan ganti kata sandi (`SettingsScreenTest`).

---

## Fase 5 — Modul Agentic AI Engine, Chatbot & Promo (Pilar 2) — ✅ SELESAI

- [x] **5.1 Infrastruktur Agentic AI (`app/Services/Ai/`):**
  - `GeminiClientService` (3-model fallback chain + HTTP 400 retry), `AgentToolRegistry` (10 tools scoped `restaurant_id`), `BundleAnalyzerService`, `IngredientSimulationService`, `SalesStrategyService`, `AgentOrchestratorService` (guard keras maks. 5 pending + logging `agent_execution_logs`).
- [x] **5.2 Screen 5A — Rekomendasi Bundling Otomatis (`/ai/bundling`):** Meter kuota 5 segmen (`X/5`), tombol Generate terkunci di `5/5`, panel **Jejak Eksekusi Agen**, aksi `Setujui & Aktifkan`, modal `Edit`, dan `Tolak` (`AiBundlingAndEngineTest`).
- [x] **5.3 Screen 5B — Rekomendasi Alternatif Bahan Baku (`/ai/ingredients`):** Deteksi bahan naik/kritis, **Simulasi Skor 0–100** (bobot hemat vs kualitas), perbandingan *Before vs After*, **Jejak Eksekusi Agen**, modal `Terapkan ke Resep` (`AiIngredientScreenTest`).
- [x] **5.4 Screen 5C — Strategi Penjualan, Target Profit & Decoy (`/ai/strategy`):** Tracker `profit_targets`, 3-tier **Decoy Product**, *Happy Hour* jam sepi aktual, evaluasi **Harga Saran Menu** dengan *stale-check* HPP (`AiStrategyScreenTest`).
- [x] **5.5 Screen 6 — AI Business Chatbot (`/ai/chat`):** Layout 2-pane, riwayat sesi terkelompok + pencarian, AJAX *fetch* + indikator mengetik, *embedded widget* (`sales_ranking` & `ingredient_alerts`), rincian lipat **Jejak Tool AI**, *quick prompt chips*, tombol antrekan promo (`X/5`) (`AiChatScreenTest`).
- [x] **5.6 Screen 7 — Promo & Bundling Manager (`/promotions`):** Strip ringkasan status, filter status & sumber (`AI` vs `Manual`), grid kartu promo + toggle status, drawer buat/edit promo dengan pratinjau harga *live* (`PromotionScreenTest`).

---

## Fase 6 — REST API v1 & Laravel Sanctum untuk Flutter Mobile (`routes/api.php`) — ✅ SELESAI

- [x] Pasang `laravel/sanctum` (`v4.5.0`), publikasikan migrasi `personal_access_tokens` dengan `uuidMorphs('tokenable')`, tambahkan trait `HasApiTokens` di `User`, konfigurasi `config/cors.php` & 3 rate limiters (`api-auth` 10/mnt, `api-ai` 20/mnt, `api-general` 120/mnt), dan daftarkan `routes/api.php` (`/api/v1`) di `backend/bootstrap/app.php`.
- [x] Buat Form Request classes (`app/Http/Requests/Api/V1/...` + reuse & lengkapi pesan Bahasa Indonesia shared requests) dan 14 Eloquent API Resources (`app/Http/Resources/Api/V1/...`) dengan envelope `{ message, data, meta, links }`, angka mentah, ISO-8601 `Asia/Jakarta`, dan `image_url` absolut.
- [x] Implementasi **59 route `/api/v1`** (16 controller: `ApiController` + 15 controller fitur) yang memanggil ulang 12 Domain & AI Services dari Fase 2 & 5 (paritas penuh Web tanpa CSV):
  - [x] `POST /api/v1/auth/login`, `/register`, `/logout`, `GET /api/v1/auth/me`, `PUT /auth/profile`, `PUT /auth/password`
  - [x] `GET /api/v1/dashboard` & `GET|PUT /api/v1/restaurant`
  - [x] `GET /api/v1/pos/catalog` (agregat katalog POS 1 request)
  - [x] `GET|POST|PUT|DELETE /api/v1/categories`, `/products` (`PUT|PATCH` + multipart `POST _method=PUT`, `PATCH /toggle`, `PUT /products/{product}/recipes`)
  - [x] `GET|POST|PUT|DELETE /api/v1/ingredients`, `POST /ingredients/{ingredient}/stock-price`, `POST /ingredients/{ingredient}/adjust-stock`
  - [x] `GET|POST /api/v1/sales` (paginasi), `GET /sales/{sale}`, `POST /sales/{sale}/void`
  - [x] `GET|POST /api/v1/cash-transactions` (paginasi), `POST /cash-transactions/{cashTransaction}/void`
  - [x] `GET|POST|GET|PUT|PATCH|DELETE /api/v1/promotions` & `GET|POST /api/v1/profit-targets`
  - [x] `GET /api/v1/ai/recommendations` (simulasi live `w_cost`), `POST /ai/bundling/generate`, `POST /ai/ingredients/analyze`, `POST /ai/ingredients/{recommendation}/apply`, `GET /ai/strategy`, `POST /ai/strategy/apply-bundle`, `POST /ai/strategy/apply-price/{product}` (stale-check HPP >5%), `POST /ai/recommendations/{recommendation}/approve`, `POST /ai/recommendations/{recommendation}/reject`, `GET /api/v1/ai/execution-logs` (paginasi)
  - [x] `GET|POST /api/v1/chat-sessions`, `DELETE /chat-sessions/{session}`, `GET|POST /chat-sessions/{session}/messages`, `POST /chat/queue-bundle`
- [x] Feature Tests API v1 (`AuthAndRestaurantApiTest`, `CatalogAndInventoryApiTest`, `PosAndCashflowApiTest`, `PromotionAndProfitTargetApiTest`, `AgenticAiAndChatApiTest`): Sanctum auth multi-device, isolasi multi-tenant `403`, multipart upload foto, checkout/void, cap-5 AI, stale-check HPP, dan `Http::fake()` Gemini tool calling.
- [x] Dokumentasi kontrak API lengkap untuk Flutter di [docs/api-v1.md](api-v1.md).

---

## Fase 7 — Gate Verifikasi Akhir Laravel & Cleanup — ✅ SELESAI

- [x] **Unit & Feature Tests Website + API v1:** **84/84 test lulus (858 assertions)** via `php -d extension=pdo_sqlite vendor/bin/phpunit` mencakup HPP/margin, checkout multi-item + void, arus kas manual + restock, isolasi multi-tenant, cap-5 AI, `Http::fake()` Gemini Function Calling, dan seluruh endpoint `/api/v1`.
- [x] **Build, Formatting & Privasi:** `npm run build` (`450ms`, exit `0`, termasuk bundle `katex`), `.\vendor\bin\pint --test` (`passed`), dan 0 kebocoran identitas pribadi.
- [x] Hapus arsip kode warisan `backend/app/Services/CuanJujur/`, `backend/config/cuanjujur.php`, `tests/Unit/BusinessCalculatorTest.php`, `tests/Unit/MarginCalculatorTest.php`, dan `resources/views/coming-soon.blade.php` (0 referensi tersisa).
- [x] Audit `deslop` dan seluruh rangkaian `SERBAI-verify` selesai setelah Fase 6 (REST API v1).

---

## Backlog Opsional (Di Luar Scope MVP Saat Ini)

- [ ] **Public Landing Page** pemasaran SERBAI.
- [ ] Manajemen multi-staf / pemisahan akun **Kasir** bila kelak dibutuhkan pasca-kompetisi.

---

## Pembaruan Pasca-Fase 7 — Dual-Mode QRIS & Midtrans Payment Gateway (30 Desember 2026)

- [x] Penghapusan penuh metode `Transfer` (hanya `Tunai` & `QRIS` di enum, seeder, POS, REST API v1, dan docs).
- [x] Tetap **18 tabel domain** via penambahan kolom pengaturan QRIS terenkripsi di `restaurants` & lifecycle pembayaran asinkron di `sales`.
- [x] `QrisPayloadService` (EMVCo TLV + ekstraksi NMID + konversi statis → dinamis Tag `54` + CRC-16/CCITT-FALSE `0x1021`).
- [x] `PaymentGatewayInterface`, `MidtransQrisGateway` (Core API v2 + SHA-512 webhook + Simulator Sandbox Lokal fallback), `PaymentGatewayManager`, `PaymentSettingsService`.
- [x] `PosPaymentService` & `PosCheckoutService`: charge-before-insert, *idempotent settlement* (`Pending → Paid`), switch ke Tunai, regenerate `-R{n}`, void internal QRIS, serta audit *late webhook*.
- [x] UI Web (`uqr` SVG QR modal bersama di POS & Riwayat Transaksi, Pengaturan QRIS Warung/Midtrans, badge pending Dashboard & lonceng header).
- [x] Sinkronisasi `docs/erd.md`, `docs/api-v1.md`, dan test suite unit/feature pembayaran.
