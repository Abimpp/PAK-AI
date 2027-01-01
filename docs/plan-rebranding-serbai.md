# Rencana Implementasi — Rebranding PAK-AI ke SERBAI (Sistem Informasi Restoran Berbasis AI)

> **Tanggal:** 1 Januari 2027  
> **Identitas Lama:** `PAK-AI`  
> **Identitas Baru:** **`SERBAI` (Sistem Informasi Restoran Berbasis AI)**  
> **Status:** Menunggu Persetujuan (*Plan Only — Belum Dieksekusi*)  
> **Cakupan:** Backend Laravel 13 (`backend/`), Database MySQL lokal (`serbai`), Identitas Dasar Flutter (`frontend/`), Rules & Skills Agent (`GEMINI.md`, `.agents/skills/`), Dokumentasi (`docs/`), Diagram (`gambar/`), Proposal Tech League (`.md`, `.py`, `.docx`), dan Laporan Audit (`.md`, `.docx`).

---

## Goal Description

Mengubah seluruh identitas aplikasi dari `PAK-AI` menjadi **`SERBAI` (`Sistem Informasi Restoran Berbasis AI`)** secara konsisten di seluruh repositori tanpa merusak fungsionalitas aplikasi, integrasi Midtrans/QRIS, *test suite*, maupun kata alami bahasa Indonesia (`pakai`, `dipakai`, `terpakai`, `siap pakai`, serta 8 berkas dataset `backend/archive/dataset-*.csv`).

Route web dan API yang ada saat ini (`/dashboard`, `/pos`, `/ai/*`, `/api/v1/*`) sudah netral tanpa unsur `pak-ai`, sehingga tetap dipertahankan. Satu-satunya endpoint yang diperbarui adalah path *ping check* internal Midtrans (`/v2/pakai-ping-check/status` → `/v2/serbai-ping-check/status`).

```mermaid
flowchart TD
    F1["Fase 1: Config, Env & Seeder Inti (backend/)"] --> F2["Fase 2: Controllers, Requests, Resources, Composer & Services"]
    F2 --> F3["Fase 3: CSS, JS & Blade UI + Vite Build"]
    F3 --> F4["Fase 4: Test Suite & Database MySQL (serbai)"]
    F4 --> F5["Fase 5: Identitas Dasar Flutter (frontend/)"]
    F5 --> F6["Fase 6: Rules, Skills Agent & Dokumentasi Markdown"]
    F6 --> F7["Fase 7: Diagram (render_diagrams.mjs) & Dokumen Word (.docx)"]
    F7 --> F8["Fase 8: Verifikasi Penuh & Audit Grep Akhir"]
```

---

## Ringkasan Keputusan Hasil Wawancara (`/grill-me`)

Seluruh keputusan di bawah merupakan kesepakatan dari sesi wawancara `/grill-me` (Ronde 1 & 2):

| Aspek | Keputusan Final |
| :--- | :--- |
| **Format Brand & UI** | Selalu kapital **`SERBAI`**; kepanjangan **"Sistem Informasi Restoran Berbasis AI"** ditampilkan sebagai subtitle/badge di halaman Login (`/login`) & Register (`/register`) serta di dokumentasi/proposal. Palet warna (`#0F766E`, `#F59E0B`, `#6366F1`), tipografi (`Plus Jakarta Sans`), dan ikon (toko + *sparkles*) **tetap dipertahankan**. |
| **Konvensi Penamaan Teknis** | Seragam tanpa strip: `serbai` / `SERBAI` / `Serbai` (`config/serbai.php`, `config('serbai.*')`, `SERBAI_*`, `SerbaiSeeder`, `SerbaiSchemaAndSeederTest`, `.serbai-*`, `serbai-verify`). |
| **Route Web & API** | Tetap netral seperti sekarang (`/dashboard`, `/pos`, `/ai/*`, `/api/v1/*`); hanya endpoint ping internal Midtrans yang diubah ke `/v2/serbai-ping-check/status`. |
| **Database MySQL Lokal** | Ubah `DB_DATABASE=serbai` di `backend/.env`, buat database MySQL baru `serbai`, lalu jalankan `php artisan migrate:fresh --seed`. Database lama `pak-ai` **dibiarkan tetap ada** sebagai cadangan (tidak di-*DROP*). |
| **Flutter (`frontend/`)** | Package Dart `serbai`, display name **`SERBAI`**, Android `applicationId`/`namespace` & iOS/macOS bundle ID **`id.serbai.app`**. |
| **Cakupan Non-Kode & `.docx`** | Semua diubah: `GEMINI.md`, `README.md`, `.agents/skills/*`, `docs/*.md`, `docs/proposal-tech-league/*`, `gambar/source/*.html` + re-render `gambar/*.svg` & `*.png`, timpa langsung `SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx`, serta *rename* & perbarui `Laporan_Audit_AI_SERBAI_UMKM_Kuliner.md` dan `.docx`. |
| **Git & Workspace** | Tidak melakukan `git commit` otomatis (biarkan di *working tree* agar mudah direview); folder lokal `d:\laragon\www\PAK-AI` dan repo GitHub `Abimpp/PAK-AI.git` tidak diubah selama sesi aktif, melainkan disertakan panduan manualnya di akhir dokumen. |

---

## User Review Required

> [!WARNING]
> **File Word Terkunci (`~$ftDev_NamaTim_NamaKetua_Proposal_Draft.docx`)**  
> Saat pemindaian repositori, terdeteksi file *lock* Microsoft Word di [docs/proposal-tech-league/](file:///d:/laragon/www/PAK-AI/docs/proposal-tech-league). Pastikan file `SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx` **sudah ditutup di Microsoft Word** sebelum eksekusi dimulai agar `build_proposal_docx.py` dapat menimpa file tersebut tanpa error `PermissionError`.

> [!IMPORTANT]
> **Proteksi Kata Alami Bahasa Indonesia & Dataset CSV**  
> Kata alami bahasa Indonesia seperti `pakai`, `dipakai`, `terpakai`, `siap pakai`, dan `memakai` (termasuk di **8 berkas** `backend/archive/dataset-*.csv`, komentar kode, teks UI `"langsung siap pakai untuk transaksi harian"`, dan `gambar/source/03-erd-18-tabel.mmd`) **wajib dilewati**. Eksekusi tidak boleh memakai *blind global find-and-replace* pada substring `pakai` tanpa konteks token/batas kata yang ketat.

> [!NOTE]
> **Folder Workspace & Remote GitHub**  
> Folder `d:\laragon\www\PAK-AI` dan remote `origin` (`https://github.com/Abimpp/PAK-AI.git`) tidak di-*rename* secara otomatis karena dapat memutus sesi workspace/IDE yang sedang aktif. Panduan langkah manualnya tersedia pada bagian **Panduan Manual Pasca-Eksekusi**.

---

## Proposed Changes

Perubahan dikelompokkan per komponen dan diurutkan berdasarkan dependensi agar tidak ada referensi yang patah di tengah proses.

---

### Fase 1 — Konfigurasi, Environment & Seeder Inti (`backend/`)

#### [DELETE] [pakai.php](file:///d:/laragon/www/PAK-AI/backend/config/pakai.php) → [NEW] `backend/config/serbai.php`
- Ganti nama berkas konfigurasi dan seluruh nama variabel `env()` di dalamnya:

```diff
- 'max_pending_promo_recommendations' => (int) env('PAKAI_MAX_PENDING_PROMOS', 5),
- 'price_spike_threshold' => (float) env('PAKAI_PRICE_SPIKE_THRESHOLD', 0.15),
+ 'max_pending_promo_recommendations' => (int) env('SERBAI_MAX_PENDING_PROMOS', 5),
+ 'price_spike_threshold' => (float) env('SERBAI_PRICE_SPIKE_THRESHOLD', 0.15),

- 'default_target_margin' => (float) env('PAKAI_DEFAULT_TARGET_MARGIN', 0.30),
+ 'default_target_margin' => (float) env('SERBAI_DEFAULT_TARGET_MARGIN', 0.30),

- 'mdr_rate' => (float) env('PAKAI_QRIS_MDR_RATE', 0.007),
- 'qris_expiry_minutes' => (int) env('PAKAI_QRIS_EXPIRY_MINUTES', 15),
- 'poll_interval_ms' => (int) env('PAKAI_QRIS_POLL_INTERVAL_MS', 3000),
+ 'mdr_rate' => (float) env('SERBAI_QRIS_MDR_RATE', 0.007),
+ 'qris_expiry_minutes' => (int) env('SERBAI_QRIS_EXPIRY_MINUTES', 15),
+ 'poll_interval_ms' => (int) env('SERBAI_QRIS_POLL_INTERVAL_MS', 3000),
```

#### [MODIFY] [app.php](file:///d:/laragon/www/PAK-AI/backend/config/app.php)
- Ubah nilai fallback nama aplikasi: `'name' => env('APP_NAME', 'SERBAI'),`.

#### [MODIFY] [.env.example](file:///d:/laragon/www/PAK-AI/backend/.env.example)
- Ubah `APP_NAME=PAK-AI` → `APP_NAME=SERBAI`.
- Ubah `PAKAI_MAX_PENDING_PROMOS`, `PAKAI_PRICE_SPIKE_THRESHOLD`, `PAKAI_QRIS_MDR_RATE`, `PAKAI_QRIS_EXPIRY_MINUTES`, `PAKAI_QRIS_POLL_INTERVAL_MS` → prefix `SERBAI_*`.

#### [MODIFY] `backend/.env` *(lokal, tidak di-commit)*
- Ubah `APP_NAME=PAK-AI` → `APP_NAME=SERBAI`.
- Ubah `DB_DATABASE=pak-ai` → `DB_DATABASE=serbai`.
- Ubah setiap kunci `PAKAI_*` (jika ada) → `SERBAI_*`.

#### [DELETE] [PakAiSeeder.php](file:///d:/laragon/www/PAK-AI/backend/database/seeders/PakAiSeeder.php) → [NEW] `backend/database/seeders/SerbaiSeeder.php`
- Ubah nama class menjadi `SerbaiSeeder` dan sesuaikan seluruh komentar/teks yang menyebut `PAK-AI`.

#### [MODIFY] [DatabaseSeeder.php](file:///d:/laragon/www/PAK-AI/backend/database/seeders/DatabaseSeeder.php)
- Ubah pemanggilan seeder: `$this->call(SerbaiSeeder::class);`.

---

### Fase 2 — Controllers, Requests, Resources, Composers & Services (`backend/app/`)

Ganti seluruh referensi `config('pakai.*')` → `config('serbai.*')` serta teks *brand*, *system prompt* AI, dan konstanta sandbox QRIS/Midtrans.

#### Controllers (Web & API v1)
- [MODIFY] [AiBundlingController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/AiBundlingController.php)
- [MODIFY] [AiChatController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/AiChatController.php)
- [MODIFY] [AiIngredientController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/AiIngredientController.php)
- [MODIFY] [AiStrategyController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/AiStrategyController.php)
- [MODIFY] [IngredientController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/IngredientController.php)
- [MODIFY] [PromotionController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/PromotionController.php)
- [MODIFY] [AiRecommendationController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/Api/V1/AiRecommendationController.php)
- [MODIFY] [AiStrategyController.php (API V1)](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/Api/V1/AiStrategyController.php)
- [MODIFY] [ChatSessionController.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/Api/V1/ChatSessionController.php)
- [MODIFY] [PromotionController.php (API V1)](file:///d:/laragon/www/PAK-AI/backend/app/Http/Controllers/Api/V1/PromotionController.php)

#### Request, Resource & View Composer
- [MODIFY] [UpdatePaymentSettingsRequest.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Requests/UpdatePaymentSettingsRequest.php)
- [MODIFY] [IngredientResource.php](file:///d:/laragon/www/PAK-AI/backend/app/Http/Resources/Api/V1/IngredientResource.php)
- [MODIFY] [AppShellComposer.php](file:///d:/laragon/www/PAK-AI/backend/app/View/Composers/AppShellComposer.php)

#### Services — AI
- [MODIFY] [AgentOrchestratorService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Ai/AgentOrchestratorService.php): ubah `config('pakai.*')` → `config('serbai.*')` dan 5 string *system prompt*/guardrail (`PAK-AI` → `SERBAI`). **Pertahankan** komentar bahasa Indonesia `dipakai` di baris 282.
- [MODIFY] [AgentToolRegistry.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Ai/AgentToolRegistry.php): ubah `config('pakai.*')` → `config('serbai.*')` dan catatan tool `simulate_delivery_price` (`PAK-AI gratis Rp 0` → `SERBAI gratis Rp 0`).
- [MODIFY] [BundleAnalyzerService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Ai/BundleAnalyzerService.php): ubah `config('pakai.business.price_rounding_step', 500)` → `config('serbai.business.price_rounding_step', 500)`. **Pertahankan** komentar `terpakai` di baris 179.
- [MODIFY] [GeminiClientService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Ai/GeminiClientService.php): ubah seluruh `config('pakai.gemini.*')` → `config('serbai.gemini.*')`.
- [MODIFY] [SalesStrategyService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Ai/SalesStrategyService.php): ubah seluruh `config('pakai.*')` → `config('serbai.*')`.

#### Services — Catalog, Finance, POS & Payment/QRIS
- [MODIFY] [HppCalculatorService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Catalog/HppCalculatorService.php)
- [MODIFY] [InventoryService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Catalog/InventoryService.php)
- [MODIFY] [DashboardAnalyticsService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Finance/DashboardAnalyticsService.php)
- [MODIFY] [PosPaymentService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Pos/PosPaymentService.php): seluruh `config('pakai.payment.*')` → `config('serbai.payment.*')`.
- [MODIFY] [PaymentGatewayManager.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Payment/PaymentGatewayManager.php): seluruh `config('pakai.payment.*')` → `config('serbai.payment.*')`.
- [MODIFY] [MidtransQrisGateway.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Payment/Gateways/MidtransQrisGateway.php): `config('serbai.payment.*')` dan endpoint ping:
  ```diff
  - ->get(rtrim($credentials->baseUrl, '/').'/v2/pakai-ping-check/status');
  + ->get(rtrim($credentials->baseUrl, '/').'/v2/serbai-ping-check/status');
  ```
- [MODIFY] [QrisPayloadService.php](file:///d:/laragon/www/PAK-AI/backend/app/Services/Payment/QrisPayloadService.php):
  ```diff
  - $cleanName = preg_replace('/[^\x20-\x7E]/', '', trim($merchantName)) ?: 'PAK-AI DEMO';
  + $cleanName = preg_replace('/[^\x20-\x7E]/', '', trim($merchantName)) ?: 'SERBAI DEMO';
  - $merchantAccount = $this->encodeTlv('00', 'ID.CO.PAKAI.SANDBOX')
  + $merchantAccount = $this->encodeTlv('00', 'ID.CO.SERBAI.SANDBOX')
  ```

---

### Fase 3 — CSS, JavaScript & Blade UI (`backend/resources/`)

#### Stylesheet & JavaScript
- [MODIFY] [app.css](file:///d:/laragon/www/PAK-AI/backend/resources/css/app.css):
  - Komentar `/* PAK-AI Semantic Palette ... */` → `/* SERBAI Semantic Palette ... */`.
  - Rename class kustom: `.pakai-scroll` → `.serbai-scroll`, `.pakai-popover-shadow` → `.serbai-popover-shadow`, `.pakai-card` → `.serbai-card`, `.pakai-ai-card` → `.serbai-ai-card`, `.pakai-pill` → `.serbai-pill`.
- [MODIFY] [ai-chat.js](file:///d:/laragon/www/PAK-AI/backend/resources/js/ai-chat.js): `Asisten AI PAK-AI` → `Asisten AI SERBAI`.
- [MODIFY] [ingredients.js](file:///d:/laragon/www/PAK-AI/backend/resources/js/ingredients.js): `pakai-pill` → `serbai-pill`.
- [MODIFY] [transactions.js](file:///d:/laragon/www/PAK-AI/backend/resources/js/transactions.js): `pakai-pill` → `serbai-pill`.

#### Blade Layouts & Komponen
- [MODIFY] [app.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/components/layouts/app.blade.php): `<title>{{ $title }} · SERBAI</title>`, `serbai-popover-shadow`.
- [MODIFY] [pos.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/components/layouts/pos.blade.php): `<title>{{ $title }} · SERBAI</title>`.
- [MODIFY] [sidebar.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/components/sidebar.blade.php): komentar, `aria-label="Dashboard SERBAI"`, teks brand `SERBAI`, `serbai-scroll`.
- [MODIFY] [card.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/components/card.blade.php): `serbai-card`.
- [MODIFY] [kpi-card.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/components/kpi-card.blade.php): `serbai-card`.
- [MODIFY] [status-badge.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/components/status-badge.blade.php): `serbai-pill`.

#### Blade Auth (Menampilkan Kepanjangan Resmi)
- [MODIFY] [login.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/auth/login.blade.php):
  - `<title>Masuk · SERBAI</title>`, `aria-label="Keunggulan platform SERBAI"`, brand `SERBAI`.
  - Badge/subtitle panel kiri menampilkan **`Sistem Informasi Restoran Berbasis AI`** (menggantikan `"Kasir POS & Asisten AI Bisnis UMKM"`).
  - Subjudul form: `"Masuk ke SERBAI untuk melanjutkan operasional kasir dan memantau performa usaha Anda."`
- [MODIFY] [register.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/auth/register.blade.php):
  - `<title>Daftar Akun · SERBAI</title>`, `aria-label="Fitur utama pendaftaran SERBAI"`, brand `SERBAI`.
  - Badge/subtitle panel kiri menampilkan **`Sistem Informasi Restoran Berbasis AI`**.
  - Footer: `Platform SERBAI • Sistem Informasi Restoran Berbasis AI untuk UMKM kuliner Indonesia.`
  - Heading: `Daftar Akun SERBAI`, tautan bawah: `Sudah punya akun SERBAI?`
  - **Pertahankan** frasa `"langsung siap pakai untuk transaksi harian"` di baris 41.

#### Blade Feature Views (Teks UI & Class `.serbai-*`)
- [MODIFY] [bundling.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/ai/bundling.blade.php): `page-title="Asisten Cerdas SERBAI"`, `serbai-ai-card`, `serbai-card`.
- [MODIFY] [ingredients.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/ai/ingredients.blade.php): `page-title="Asisten Cerdas SERBAI"`, `serbai-ai-card`, `serbai-card`.
- [MODIFY] [strategy.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/ai/strategy.blade.php): `page-title="Asisten Cerdas SERBAI"`, `serbai-ai-card`.
- [MODIFY] [chat.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/ai/chat.blade.php): `Asisten AI SERBAI`.
- [MODIFY] [dashboard/index.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/dashboard/index.blade.php): `serbai-popover-shadow`, `serbai-ai-card`.
- [MODIFY] [cashflow/index.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/cashflow/index.blade.php): `serbai-card`, `serbai-popover-shadow`, `serbai-scroll`.
- [MODIFY] [ingredients/index.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/ingredients/index.blade.php): `serbai-pill`, `serbai-scroll`.
- [MODIFY] [qris-payment-dialog.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/partials/qris-payment-dialog.blade.php): `serbai-scroll`.
- [MODIFY] [pos/index.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/pos/index.blade.php): `serbai-scroll`.
- [MODIFY] [products/index.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/products/index.blade.php): `serbai-scroll`.
- [MODIFY] [promotions/index.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/promotions/index.blade.php): `serbai-card`, `serbai-scroll`.
- [MODIFY] [transactions/index.blade.php](file:///d:/laragon/www/PAK-AI/backend/resources/views/transactions/index.blade.php): `serbai-popover-shadow`, `serbai-pill`, `serbai-scroll`.

---

### Fase 4 — Test Suite (`backend/tests/`) & Database MySQL Lokal

#### [DELETE] [PakAiSchemaAndSeederTest.php](file:///d:/laragon/www/PAK-AI/backend/tests/Feature/PakAiSchemaAndSeederTest.php) → [NEW] `backend/tests/Feature/SerbaiSchemaAndSeederTest.php`
- Rename class menjadi `SerbaiSchemaAndSeederTest` dan gunakan `SerbaiSeeder`.

#### [MODIFY] 21 File Feature Test Lainnya
Perbarui seluruh referensi `PakAiSeeder` → `SerbaiSeeder`, `config('pakai.*')` → `config('serbai.*')`, string `PAK-AI` → `SERBAI`, dan email dummy `pakai.test` → `serbai.test`:
- `AiBundlingAndEngineTest.php`
- `AiChatScreenTest.php` (termasuk input pesan `'Halo SERBAI, cek kondisi toko.'`)
- `AiIngredientScreenTest.php`
- `AiStrategyScreenTest.php`
- `AuthTest.php` (`assertSee('Masuk ke SERBAI')`, `assertSee('Daftar Akun SERBAI')`)
- `CashflowScreenTest.php`
- `CoreDomainServicesTest.php`
- `DashboardScreenTest.php`
- `IngredientScreenTest.php`
- `PaymentSettingsTest.php`
- `PosScreenTest.php`
- `ProductScreenTest.php`
- `PromotionScreenTest.php`
- `QrisPaymentFlowTest.php` (termasuk `pakai-ping-check` → `serbai-ping-check` dan `ID.CO.SERBAI.SANDBOX` jika di-*assert*)
- `SettingsScreenTest.php`
- `TransactionScreenTest.php`
- `Api/V1/AgenticAiAndChatApiTest.php`
- `Api/V1/AuthAndRestaurantApiTest.php` (`beni.baru@serbai.test`)
- `Api/V1/CatalogAndInventoryApiTest.php`
- `Api/V1/PosAndCashflowApiTest.php`
- `Api/V1/PromotionAndProfitTargetApiTest.php`

#### Database MySQL Lokal (`serbai`)
- Buat database MySQL baru:
  ```sql
  CREATE DATABASE IF NOT EXISTS serbai CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  ```
- Jalankan `php artisan config:clear` lalu `php artisan migrate:fresh --seed` dari direktori `backend/`.
- Database lama `pak-ai` **tidak dihapus** (cadangan aman).

---

### Fase 5 — Identitas Dasar Flutter (`frontend/`)

- [MODIFY] [pubspec.yaml](file:///d:/laragon/www/PAK-AI/frontend/pubspec.yaml): `name: serbai`, `description: "SERBAI — Sistem Informasi Restoran Berbasis AI (Mobile App)."`
- [MODIFY] [widget_test.dart](file:///d:/laragon/www/PAK-AI/frontend/test/widget_test.dart): `import 'package:serbai/main.dart';`
- [MODIFY] [README.md](file:///d:/laragon/www/PAK-AI/frontend/README.md): ubah judul/deskripsi ke `SERBAI`.
- **Android:**
  - [MODIFY] [build.gradle.kts](file:///d:/laragon/www/PAK-AI/frontend/android/app/build.gradle.kts): `namespace = "id.serbai.app"`, `applicationId = "id.serbai.app"`.
  - [MODIFY] [AndroidManifest.xml](file:///d:/laragon/www/PAK-AI/frontend/android/app/src/main/AndroidManifest.xml): `android:label="SERBAI"`.
  - [DELETE] [MainActivity.kt](file:///d:/laragon/www/PAK-AI/frontend/android/app/src/main/kotlin/com/example/frontend/MainActivity.kt) → [NEW] `frontend/android/app/src/main/kotlin/id/serbai/app/MainActivity.kt` (`package id.serbai.app`), lalu hapus direktori kosong `com/example/frontend`.
- **iOS:**
  - [MODIFY] [Info.plist](file:///d:/laragon/www/PAK-AI/frontend/ios/Runner/Info.plist): `CFBundleDisplayName` = `SERBAI`, `CFBundleName` = `serbai`.
  - [MODIFY] [project.pbxproj](file:///d:/laragon/www/PAK-AI/frontend/ios/Runner.xcodeproj/project.pbxproj): `PRODUCT_BUNDLE_IDENTIFIER = id.serbai.app` (dan `id.serbai.app.RunnerTests` untuk target test).
- **Web:**
  - [MODIFY] [index.html](file:///d:/laragon/www/PAK-AI/frontend/web/index.html): `<title>SERBAI</title>`, `apple-mobile-web-app-title` = `SERBAI`, meta description.
  - [MODIFY] [manifest.json](file:///d:/laragon/www/PAK-AI/frontend/web/manifest.json): `"name": "SERBAI — Sistem Informasi Restoran Berbasis AI"`, `"short_name": "SERBAI"`.
- **Desktop (Windows, macOS, Linux — agar bebas `frontend` / `com.example.frontend`):**
  - [MODIFY] `frontend/windows/CMakeLists.txt`, `frontend/windows/runner/main.cpp`, `frontend/windows/runner/Runner.rc`.
  - [MODIFY] `frontend/macos/Runner/Configs/AppInfo.xcconfig`, `frontend/macos/Runner.xcodeproj/project.pbxproj`, `frontend/macos/Runner.xcodeproj/xcshareddata/xcschemes/Runner.xcscheme`.
  - [MODIFY] `frontend/linux/CMakeLists.txt`, `frontend/linux/runner/my_application.cc`.

---

### Fase 6 — Aturan Proyek, Skills Agent & Dokumentasi Markdown

- [MODIFY] [GEMINI.md](file:///d:/laragon/www/PAK-AI/GEMINI.md): ganti seluruh `PAK-AI` → `SERBAI`, cantumkan kepanjangan **Sistem Informasi Restoran Berbasis AI**, dan ubah referensi skill `pak-ai-verify` → `serbai-verify`.
- [MODIFY] [README.md](file:///d:/laragon/www/PAK-AI/README.md): ubah judul ke `# SERBAI — Sistem Informasi Restoran Berbasis AI` dan isi relevan.
- [DELETE] [.agents/skills/pak-ai-verify/SKILL.md](file:///d:/laragon/www/PAK-AI/.agents/skills/pak-ai-verify/SKILL.md) → [NEW] `.agents/skills/serbai-verify/SKILL.md`:
  - Ubah `name: serbai-verify`, ganti seluruh `PAK-AI` → `SERBAI`.
  - Ubah path absolut `d:\laragon\www\PAK-AI\...` menjadi path relatif terhadap root repositori (`backend`, `frontend`) agar tetap berjalan setelah folder proyek di-*rename* ke `SERBAI`.
- [MODIFY] [.agents/skills/flutter-ui-anti-slop/SKILL.md](file:///d:/laragon/www/PAK-AI/.agents/skills/flutter-ui-anti-slop/SKILL.md) & [.agents/skills/laravel-ui-anti-slop/SKILL.md](file:///d:/laragon/www/PAK-AI/.agents/skills/laravel-ui-anti-slop/SKILL.md): ganti `PAK-AI` → `SERBAI` dan `pak-ai-verify` → `serbai-verify`.
- [MODIFY] Seluruh dokumen Markdown di `docs/`:
  - `docs/prd.md`, `docs/erd.md`, `docs/api-v1.md`, `docs/alur-pengerjaan-aplikasi.md`, `docs/figma-prompt-website.md`, `docs/stitch-prompt-flutter.md`, `docs/laravel-plan-checklist.md`, `docs/laravel-plan-fase-6-7-rest-api.md`, `docs/laravel-plan-qris-payment-gateway.md`, `docs/report-progress-laravel-website.md`, `docs/plan-proposal-tech-league.md`.
  - `docs/proposal-tech-league/proposal-teknis.md` & `docs/proposal-tech-league/panduan-penyelesaian.md`.
- [DELETE] [Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.md](file:///d:/laragon/www/PAK-AI/docs/Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.md) → [NEW] `docs/Laporan_Audit_AI_SERBAI_UMKM_Kuliner.md`: perbarui `PAK-AI` → `SERBAI` dan `pakai/*` → `serbai/*` tanpa mengubah kata alami `dipakai`/`pakai`.

---

### Fase 7 — Diagram (`gambar/`) & Dokumen Word (`.docx`)

- [MODIFY] [01-arsitektur-sistem.html](file:///d:/laragon/www/PAK-AI/gambar/source/01-arsitektur-sistem.html), [02-user-agent-workflow.html](file:///d:/laragon/www/PAK-AI/gambar/source/02-user-agent-workflow.html), [03-erd-18-tabel.html](file:///d:/laragon/www/PAK-AI/gambar/source/03-erd-18-tabel.html): ganti `PAK-AI` → `SERBAI` (**pertahankan** kata `dipakai` di [03-erd-18-tabel.mmd](file:///d:/laragon/www/PAK-AI/gambar/source/03-erd-18-tabel.mmd)).
- Re-render seluruh SVG & PNG beresolusi tinggi dengan perintah:
  ```powershell
  node docs/proposal-tech-league/scripts/render_diagrams.mjs
  ```
- [MODIFY] [build_proposal_docx.py](file:///d:/laragon/www/PAK-AI/docs/proposal-tech-league/scripts/build_proposal_docx.py): perbarui seluruh referensi `PAK-AI` → `SERBAI`.
- Bangun & timpa dokumen proposal Word:
  ```powershell
  python docs/proposal-tech-league/scripts/build_proposal_docx.py
  ```
  (Output: `docs/proposal-tech-league/SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx`).
- [DELETE] [Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.docx](file:///d:/laragon/www/PAK-AI/Laporan_Audit_AI_PAK-AI_UMKM_Kuliner.docx) → [NEW] `Laporan_Audit_AI_SERBAI_UMKM_Kuliner.docx`:
  - Jalankan skrip `python-docx` yang mengganti `PAK-AI` → `SERBAI` dan `pakai/*` → `serbai/*` di seluruh paragraf, sel tabel, *header*, dan *footer* sambil mempertahankan *formatting run* (ditemukan 5 paragraf dan 20 sel tabel mengandung `pak` — seluruh kata alami bahasa Indonesia tetap dijaga).

---

## Verification Plan

### Automated Tests & Checks

```powershell
# 1. Backend Laravel — Clear config, style check, test suite & Vite build
Push-Location backend
php artisan config:clear
.\vendor\bin\pint --test
php artisan test
npm run build
Pop-Location

# 2. Verifikasi database MySQL 'serbai' terisi hasil migrate:fresh --seed
Push-Location backend
php artisan tinker --execute="echo 'Users: '.App\Models\User::count().', Restaurants: '.App\Models\Restaurant::count();"
Pop-Location

# 3. Flutter — Dependencies, static analysis & widget test
Push-Location frontend
flutter pub get
flutter analyze
flutter test
Pop-Location

# 4. Audit Grep Akhir (target: 0 sisa brand PAK-AI / pakai.* / pakai- / PAKAI_ / PakAi)
git grep -inE "pak[-_]?ai|pakai\.|pakai-|PAKAI_|PakAi" -- ':!*.lock' ':!docs/plan-rebranding-serbai.md'
```

### Validasi Keamanan Kata Bahasa Indonesia
- Periksa `git diff` pada file Blade (`register.blade.php`), service AI (`AgentOrchestratorService.php`, `BundleAnalyzerService.php`), diagram (`03-erd-18-tabel.mmd`), serta pastikan `backend/archive/dataset-*.csv` **0 perubahan** di `git status`.

### Manual Verification
1. Buka `/login`, `/register`, `/dashboard`, `/ai/bundling`, dan `/ai/chat` di browser — pastikan logo teks **`SERBAI`**, badge/subtitle **"Sistem Informasi Restoran Berbasis AI"** di halaman auth, *tab title* (`· SERBAI`), dan styling `.serbai-*` tampil normal tanpa error di console browser.
2. Buka [SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx](file:///d:/laragon/www/PAK-AI/docs/proposal-tech-league/SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx), `Laporan_Audit_AI_SERBAI_UMKM_Kuliner.docx`, dan file PNG di `gambar/` untuk memastikan teks dan diagram sudah ter-update bersih.
3. Tinjau `git status` dan `git diff --stat` (perubahan dibiarkan di *working tree* tanpa `git commit`).

---

## Panduan Manual Pasca-Eksekusi (Rename Folder & GitHub Repo)

Setelah seluruh eksekusi dan verifikasi selesai:

1. **Tutup editor/IDE** dan hentikan server lokal yang sedang berjalan (`php artisan serve`, `npm run dev`, dll.).
2. **Rename folder lokal** dari `d:\laragon\www\PAK-AI` menjadi `d:\laragon\www\SERBAI`.
3. **Buka kembali workspace** dari `d:\laragon\www\SERBAI`, lalu jalankan `flutter pub get` di `frontend/` agar file *ephemeral/generated* (`Generated.xcconfig`, `.widget_preview/`) otomatis memperbarui path ke `D:\laragon\www\SERBAI\frontend`.
4. *(Opsional)* **Rename repositori di GitHub:** buka *Settings → Repository name* dari `PAK-AI` menjadi `SERBAI`, lalu perbarui remote lokal:
   ```powershell
   git remote set-url origin https://github.com/Abimpp/SERBAI.git
   ```
