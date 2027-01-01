# Rencana Implementasi — Sistem Pembayaran Dual-Mode QRIS & Payment Gateway Modular (Midtrans)

> **Tanggal:** 29 Desember 2026  
> **Status:** ✅ Selesai Dieksekusi & Terverifikasi (Fase A–F) — 109/109 tests, Pint passed, `npm run build` 603ms, MySQL `migrate:fresh --seed` sukses  
> **Stack Terverifikasi:** PHP 8.5.10, Laravel 13.46.0, Tailwind CSS v4, Vite 8, Laravel Sanctum 4.5, PHPUnit 12  
> **Baseline Terverifikasi:** **84/84 tests, 858 assertions lulus** (`php -d extension=pdo_sqlite vendor/bin/phpunit`)  
> **Cakupan:** Backend Laravel (`backend/`), UI Web Blade + JS (POS, Pengaturan, Riwayat Transaksi, Dashboard, App Shell), Webhook Midtrans, REST API v1, & Sinkronisasi `docs/erd.md` + `docs/api-v1.md` + `docs/laravel-plan-checklist.md`. *(Flutter dikerjakan pada fase terpisah setelah backend ini tuntas.)*

---

## Goal Description

Mengimplementasikan arsitektur metode pembayaran **Tunai (`cash`)** dan **QRIS (`qris`)** yang *production-ready* sekaligus anti-gagal untuk demo Tech League 2026 (deadline *code freeze* **6 Januari 2027, 23.59 WIB**) dan uji coba lapangan bersama **1–2 mitra UMKM sungguhan**:

1. **Menghapus Metode `Transfer` Secara Penuh:** Seluruh sistem (enum, validasi, seeder, UI POS, REST API v1, dan dokumentasi) difokuskan hanya pada **Tunai** dan **QRIS**, dengan migrasi defensif mengonversi baris lama `transfer` → `qris` agar database lokal eksisting tetap sehat.
2. **Mendukung 2 Mode QRIS per Restoran (Multi-Tenant):**
   - **QRIS Warung (Lokal / Konfirmasi Kasir):** Zero-friction untuk 1–2 mitra UMKM tanpa perlu daftar Midtrans/Mayar. Mendukung 3 opsi fleksibel: **(a)** tempel payload teks QRIS statis untuk konversi otomatis lokal ke **QRIS Dinamis EMVCo bernominal pas** (Tag `54` + CRC-16, gratis 0% potongan), **(b)** unggah gambar QRIS statis (JPG/PNG/WebP maks. 2 MB), atau **(c)** tanpa unggah apa pun (scan standee fisik di meja warung → kasir konfirmasi masuk).
   - **QRIS Otomatis (Midtrans Core API v2):** Arsitektur modular berbasis `PaymentGatewayInterface` + `PaymentGatewayManager` (siap menambah driver **Mayar** nanti), mendukung kredensial *hybrid* multi-tenant (kredensial terenkripsi per restoran atau *Sandbox* bawaan `.env`, plus **Simulator Sandbox Lokal** anti-gagal saat `.env` kosong).
3. **Siklus Transaksi Asinkron yang Aman & Idempoten:** Status `SaleStatus::Pending` memastikan **stok bahan baku** dan **Buku Arus Kas (`cash_transactions`)** **baru dipotong/dicatat tepat saat pembayaran benar-benar `Paid`**, terlindungi `DB::transaction` + `lockForUpdate()` + `stock_deducted_at` + `UNIQUE(cash_transactions.sale_id)`.

---

## User Review Required

> [!IMPORTANT]
> **1. Desain Skema Database — Tetap 18 Tabel Domain (Kolom di `restaurants` & `sales`) vs 2 Tabel Baru**  
> Pada ringkasan diskusi awal sempat disebut opsi 2 tabel terpisah (`restaurant_payment_settings` & `payment_transactions`). Setelah audit mendalam terhadap [erd.md](erd.md), [prd.md](prd.md), dan seluruh test eksisting, rencana ini merekomendasikan **penambahan kolom langsung pada tabel `restaurants` (6 kolom) dan `sales` (9 kolom)** dengan alasan:
> - Mempertahankan klaim arsitektur **"18 Tabel Domain Efisien"** pada PRD & Proposal Teknis Tech League 2026 tanpa perlu merombak narasi/diagram jumlah tabel.
> - Menghindari tambahan `JOIN`/eager-loading di POS, Dashboard, Riwayat Transaksi, dan Analitik AI (seluruh service analitik sudah eksplisit memfilter `status = SaleStatus::Paid`).
> - Riwayat percobaan ulang QRIS (`Buat Ulang QRIS` / `regenerateQris`) tetap terlacak aman di `sales.payment_metadata.attempt_history`, dan webhook Midtrans tetap mencocokkan *late webhook* dari referensi lama via fallback nomor invoice dasar.
> - *Jika Anda tetap lebih memilih 2 tabel terpisah (`restaurant_payment_settings` & `payment_transactions`), beri tahu saya sebelum implementasi dimulai.*

> [!IMPORTANT]
> **2. Penambahan 1 Paket NPM (`uqr`) & Symlink `storage:link`**  
> - **NPM (`backend/package.json`):** Memasang **`uqr`** (`npm install uqr`) — library pure ESM, 0 dependency, ~4 KB, kompatibel native Vite 8, terverifikasi melalui Context7 (`/unjs/uqr`) untuk merender QRIS EMVCo/Midtrans menjadi `<svg>` tajam secara offline.
> - **Composer (`backend/composer.json`):** **0 paket baru** — integrasi Midtrans Core API v2 memakai Laravel `Http` client bawaan agar ringan, mendukung kredensial dinamis per restoran, dan mudah diuji dengan `Http::fake()`.
> - **Storage Symlink:** Menjalankan `php artisan storage:link` di `backend/` (saat ini `backend/public/storage` belum ada) agar gambar QRIS statis milik mitra UMKM dapat ditampilkan.

> [!WARNING]
> **3. Keamanan `APP_KEY`, Channel QRIS Midtrans & Izin Tertulis Mitra UMKM**  
> - Kredensial gateway per restoran dienkripsi memakai cast Laravel 13 `encrypted:array` (terverifikasi Context7 `/laravel/docs` v13). **Jangan mengubah `APP_KEY`** setelah restoran menyimpan kredensial di server hosting.
> - Pastikan channel **QRIS (GoPay)** aktif di Dashboard Midtrans Sandbox tim (`Settings → Payment Channels`), atau ubah `MIDTRANS_QRIS_ACQUIRER` jika menggunakan `airpay shopee`.
> - Sesuai **Guidebook Tech League 2026 Hal. 13 Butir 9**, dokumentasi uji coba bersama 1–2 mitra UMKM sungguhan wajib menyertakan **bukti persetujuan tertulis** dari pemilik usaha.

---

## Keputusan Domain Final (Hasil `/grill-me`)

1. **Hanya 2 Metode Bayar (`cash`, `qris`):** Hapus `Transfer` dari seluruh lapisan; layar Kasir menampilkan 2 tombol bersih (`Tunai` dan `QRIS` + badge dinamis mode aktif, mis. `QRIS • Warung` atau `QRIS • Midtrans Sandbox`).
2. **Mode Default per Tipe Akun:**
   - Akun demo (`Ayam Geprek Mas Beni`): default **QRIS Otomatis (`Midtrans Sandbox`)** agar juri langsung melihat Payment Gateway saat *smoke test*.
   - Restoran baru hasil Register (1–2 mitra UMKM): default **QRIS Warung (`Lokal`)** agar langsung siap pakai tanpa konfigurasi API Key.
3. **Deteksi Lunas 3 Lapis (Midtrans):**
   - Webhook resmi `POST /api/v1/webhooks/midtrans` dengan verifikasi signature `SHA-512` (`hash_equals`).
   - Polling status otomatis tiap 3 detik + tombol *"Cek Status Sekarang"* ke `GET /v2/{order_id}/status` (jalan di Laragon lokal maupun hosting).
   - Khusus mode Sandbox: tautan ke simulator resmi `https://simulator.sandbox.midtrans.com/qris/index` **+** tombol *"Simulasikan Bayar Lunas (Sandbox)"* (serta fallback Simulator Lokal jika API Key `.env` belum diisi) agar *live demo* 10 menit 100% anti-gagal. Diblokir (`403`/`422`) di mode Live/Warung.
4. **Integritas Stok & Arus Kas:** Stok bahan baku & `cash_transactions` **baru dipotong/dicatat saat `Pending → Paid`**. Selama `Pending`, kasir dapat klik **"Ganti ke Tunai"**, **"Buat Ulang QRIS"** (jika kedaluwarsa), atau **"Batalkan"**, baik dari modal POS maupun dari **Riwayat Transaksi**.
5. **Void & Estimasi MDR 0,7%:**
   - Void transaksi QRIS yang sudah `Paid` = **void pembukuan internal** (nota & kas menjadi `void`, stok pulih, pengembalian dana ke pembeli dilakukan manual/tunai; `payment_status` tetap `settled` sebagai jejak audit).
   - Cancel/Void transaksi `Pending` = status `void`, `payment_status = cancelled`, **tanpa** menyentuh buku kas dan **tanpa** memulihkan stok (karena stok belum pernah dipotong).
   - Estimasi biaya MDR 0,7% (Midtrans) dicatat sebagai informasi metadata `sales.estimated_mdr_fee` tanpa mengubah `grand_total`, HPP, maupun rumus Arus Kas.
6. **Sinkronisasi REST API v1 & Docs:** Seluruh aksi pembayaran dan pengaturan QRIS diparalelkan ke `/api/v1/*` serta didokumentasikan di `docs/erd.md` dan `docs/api-v1.md` untuk kelancaran fase Flutter.

---

## Arsitektur Sistem & State Machine

### Diagram Arsitektur Layer Pembayaran

```mermaid
flowchart TD
    UI["Web Blade POS / Settings / Transactions & REST API v1"] --> PosCtrl["Controllers (Web & Api/V1)"]
    WebhookExt["Midtrans HTTP Notification"] --> WebhookCtrl["Api/V1/PaymentWebhookController"]

    PosCtrl --> CheckoutSvc["PosCheckoutService (Cart, HPP, Checkout, Void)"]
    PosCtrl --> PaySvc["PosPaymentService (Prepare, Settle, Poll, Switch Cash, Simulate)"]
    WebhookCtrl --> PaySvc

    CheckoutSvc --> PaySvc
    PaySvc --> QrisLocal["QrisPayloadService (EMVCo TLV + CRC-16)"]
    PaySvc --> GwMgr["PaymentGatewayManager (Hybrid Multi-Tenant Credentials)"]
    GwMgr --> GwContract["PaymentGatewayInterface"]
    GwContract --> MidtransGw["MidtransQrisGateway (Core API v2 + Sandbox Fallback)"]
    GwContract -.-> MayarGw["Future: MayarQrisGateway (API v2)"]

    PaySvc --> DbLock["DB::transaction + lockForUpdate (Idempotent Settle)"]
    DbLock --> InvSvc["InventoryService::deductForSale"]
    DbLock --> CashTx["CashTransaction::firstOrCreate"]
```

### State Machine Transaksi (`sales.status` / `sales.payment_status`)

```mermaid
stateDiagram-v2
    [*] --> PaidCash: "Checkout Tunai (potong stok & catat kas instan)"
    [*] --> PendingQris: "Checkout QRIS (stok & kas belum dicatat)"

    PendingQris --> PaidQris: "Konfirmasi Warung / Webhook / Polling / Simulasi Sandbox"
    PendingQris --> PaidCash: "Ganti ke Tunai (cancel QR, mdr=0, potong stok & catat kas)"
    PendingQris --> ExpiredQris: "Lewat 15 menit / Midtrans expire"
    ExpiredQris --> PendingQris: "Buat Ulang QRIS (reference baru -R1)"
    PendingQris --> VoidCancelled: "Batalkan Pesanan (tanpa pulihkan stok / kas)"
    ExpiredQris --> VoidCancelled: "Batalkan Pesanan (tanpa pulihkan stok / kas)"

    PaidCash --> VoidInternal: "Void Nota (kas void & stok dipulihkan)"
    PaidQris --> VoidInternal: "Void Internal QRIS (kas void, stok pulih, refund manual)"
```

---

## Temuan Riset & Verifikasi Dokumentasi Terbaru (Context7 & Spec Audit)

Seluruh poin kritis berikut telah diverifikasi terhadap **Laravel 13.x docs (`/laravel/docs` via Context7)**, **`unjs/uqr` (`/unjs/uqr` via Context7)**, **Midtrans Core API v2 spec**, dan audit langsung kode `backend/`:

1. **Laravel 13 Idioms (Context7 `/laravel/docs` v13):**
   - Gunakan `#[Hidden(['payment_gateway_credentials'])]` (`Illuminate\Database\Eloquent\Attributes\Hidden`) bersama `#[Fillable([...])]` pada `Restaurant.php`, serta cast `'payment_gateway_credentials' => 'encrypted:array'` pada kolom bertipe `TEXT`.
   - Gunakan `Http::withBasicAuth($serverKey, '')->timeout(...)->retry(2, 250, fn ($e) => $e instanceof ConnectionException, throw: false)` untuk request idempoten (`GET status`), dan tanpa auto-retry duplikat untuk `POST /v2/charge`.
   - Isolasi pengujian eksternal dengan `Http::preventStrayRequests()` + `Http::fake([...])`.
2. **`uqr` SVG QR Renderer (Context7 `/unjs/uqr`):**
   - `renderSVG(qrString, { ecc: 'M', border: 3, pixelSize: 8, whiteColor: '#FFFFFF', blackColor: '#0F172A' })` menghasilkan `<svg xmlns="http://www.w3.org/2000/svg" viewBox="...">` dengan quiet-zone 3 modul yang optimal untuk pemindai kamera e-wallet/m-banking Indonesia. Parse SVG memakai `DOMParser('image/svg+xml')` (hindari `innerHTML` mentah).
3. **Midtrans Core API v2 — 5 Jebakan Kritis yang Sudah Dimodelkan:**
   - **URL Simulator Resmi Core API v2:** Gunakan `https://simulator.sandbox.midtrans.com/qris/index` (bukan `/openapi/qris/index` yang khusus BI-SNAP).
   - **HTTP `200` dengan Error JSON `status_code`:** Midtrans sering membalas HTTP `200` dengan body `status_code: "401"|"406"|"407"|"412"|"500"`. Seluruh method `MidtransQrisGateway` wajib memeriksa **HTTP status DAN JSON `status_code`**.
   - **Batas Panjang `order_id`:** Maksimal **50 karakter** (`payment_reference` dibatasi `<= 50` char, termasuk sufiks `-R{n}`). Tangkap ketiga artefak QR dari respons: `qr_string`, `actions[generate-qr-code]`, dan `actions[generate-qr-code-v2]`.
   - **Guard `X-Override-Notification` untuk Laragon:** Header override webhook **hanya** dikirim jika `MIDTRANS_WEBHOOK_OVERRIDE_URL` terisi, atau `auto_webhook_override = true` DAN host `APP_URL` berskema `https`, bukan `localhost`/`127.0.0.1`/`::1`/`*.test`/`*.local`/`*.localhost`/`*.internal`, serta bukan IP privat/reserved (`FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE`).
   - **Urutan Charge Sebelum Insert DB:** Validasi keranjang/promo/HPP + generate `invoice_number` di memori → panggil `createQrisCharge()` **sebelum** `Sale::create(...)` sehingga kegagalan Midtrans **tidak meninggalkan *orphan `Void` invoice*** dan tidak menahan DB lock saat HTTP call (jika insert DB gagal pasca-charge, panggil best-effort `cancelTransaction()`).
4. **Kompatibilitas Codebase & Test Eksisting (Hasil Audit Langsung):**
   - `DashboardController::formatRecentSales()` saat ini membuang key `'id'` → wajib meneruskan `'id'`, `'payment_method'`, dan `'payment_status'` agar tautan `/transactions?sale={id}` tidak memicu `Undefined array key "id"`.
   - `PosScreenTest` meng-assert string SSR `'Proses Pembayaran &amp; Simpan Transaksi'` → pertahankan teks SSR default untuk `Tunai`, ubah dinamis ke `'Buat QRIS & Proses Pembayaran'` via JS saat radio `QRIS` dipilih.
   - `SerbaiSchemaAndSeederTest` & `CoreDomainServicesTest` meng-assert eksak **26 `Sale` (25 `Paid`, 1 `Void`)** dan **31 `CashTransaction`** → `SerbaiSeeder` wajib mempertahankan jumlah eksak tersebut.
   - `Api\V1\AuthController` merender `RestaurantResource` segera pasca `Restaurant::create()` tanpa `refresh()` → `Restaurant.php` wajib mendefinisikan `$attributes` default (`qris_mode`, `payment_gateway_provider`, `payment_gateway_environment`).
   - SQLite (PHPUnit) menolak `dropColumn()` bila index/unique masih terpasang → `down()` migrasi `sales` wajib menjalankan `dropUnique` & `dropIndex` **sebelum** `dropColumn()`.

---

## Proposed Changes

### Fase A — Database, Enum, Konfigurasi, Model & Seeder

#### [NEW] `backend/database/migrations/2026_12_30_000001_add_payment_settings_to_restaurants_table.php`
- Tambah 6 kolom pada `restaurants`:
  - `qris_mode` (`string(20)`, default `'local'`)
  - `qris_static_payload` (`text`, nullable)
  - `qris_image_path` (`string(255)`, nullable)
  - `payment_gateway_provider` (`string(30)`, default `'midtrans'`)
  - `payment_gateway_environment` (`string(20)`, default `'sandbox'`)
  - `payment_gateway_credentials` (`text`, nullable — diisi terenkripsi via `encrypted:array`)
- `down()`: drop 6 kolom tersebut.

#### [NEW] `backend/database/migrations/2026_12_30_000002_add_payment_lifecycle_columns_to_sales_table.php`
- Tambah 9 kolom + index pada `sales`:
  - `payment_provider` (`string(30)`, nullable)
  - `payment_reference` (`string(64)`, nullable, `unique`)
  - `gateway_transaction_id` (`string(100)`, nullable, `index`)
  - `payment_status` (`string(30)`, default `'settled'`)
  - `payment_expires_at` (`timestamp`, nullable)
  - `paid_at` (`timestamp`, nullable)
  - `stock_deducted_at` (`timestamp`, nullable)
  - `estimated_mdr_fee` (`decimal(12, 2)`, default `0`)
  - `payment_metadata` (`json`, nullable)
  - Index gabungan: `$table->index(['restaurant_id', 'payment_status'], 'sales_rest_pay_status_idx')`
- Backfill portabel (SQLite + MySQL) pada `up()`:
  1. Konversi `payment_method = 'transfer'` → `'qris'`.
  2. Backfill `payment_provider` (`'cash'` untuk tunai, `'qris_local'` untuk QRIS lama).
  3. Untuk `status = 'paid'`: set `payment_status = 'settled'`, `paid_at = transaction_date`, `stock_deducted_at = transaction_date`, dan `estimated_mdr_fee = 0` untuk `cash`/`qris_local`.
  4. Untuk `status = 'void'`: cek eksistensi `cash_transactions` untuk membedakan void pasca-lunas (`settled` + `stock_deducted_at`) vs pembatalan sebelum lunas (`cancelled`).
- `down()` (aman untuk SQLite): jalankan `dropUnique(['payment_reference'])`, `dropIndex(['gateway_transaction_id'])`, dan `dropIndex('sales_rest_pay_status_idx')` **sebelum** `dropColumn(...)`.

#### [MODIFY] [PaymentMethod.php](../backend/app/Enums/PaymentMethod.php)
- Hapus `case Transfer = 'transfer';` beserta labelnya; tersisa `Cash` (`'Tunai'`) dan `Qris` (`'QRIS'`).

#### [MODIFY] [SaleStatus.php](../backend/app/Enums/SaleStatus.php)
- Tambahkan `case Pending = 'pending';` dengan label `'Menunggu Bayar'`.

#### [NEW] Enums di `backend/app/Enums/`
- `QrisMode.php`: `Local = 'local'` (`'QRIS Warung (Lokal)'`), `Gateway = 'gateway'` (`'QRIS Otomatis (Payment Gateway)'`).
- `PaymentGatewayProvider.php`: `Midtrans = 'midtrans'` (`'Midtrans'`).
- `PaymentGatewayEnvironment.php`: `Sandbox = 'sandbox'` (`'Sandbox (Uji Coba)'`), `Production = 'production'` (`'Live (Produksi)'`).
- `PaymentStatus.php`: `Pending` (`'Menunggu Pembayaran'`), `Settled` (`'Lunas'`), `Expired` (`'Kedaluwarsa'`), `Cancelled` (`'Dibatalkan'`), `Failed` (`'Gagal'`).

#### [MODIFY] [serbai.php](../backend/config/serbai.php) & [.env.example](../backend/.env.example)
- Tambah blok `payment` di `config/serbai.php`:
  - `mdr_rate` (`0.007`), `qris_expiry_minutes` (`15`), `poll_interval_ms` (`3000`).
  - `midtrans`: `default_acquirer` (`'gopay'`), `sandbox_base_url` (`'https://api.sandbox.midtrans.com'`), `production_base_url` (`'https://api.midtrans.com'`), `sandbox_simulator_url` (`'https://simulator.sandbox.midtrans.com/qris/index'`), `sandbox_server_key`, `sandbox_client_key`, `production_server_key`, `production_client_key`, `webhook_override_url`, `auto_webhook_override` (`true`), `timeout_seconds` (`15`).
- Tambahkan placeholder variabel `SERBAI_QRIS_*` dan `MIDTRANS_*` (kosong, tanpa rahasia) ke `.env.example`.

#### [MODIFY] [Restaurant.php](../backend/app/Models/Restaurant.php) & [Sale.php](../backend/app/Models/Sale.php)
- `Restaurant.php`:
  - Tambahkan 6 kolom baru ke `#[Fillable([...])]` dan tambahkan `#[Hidden(['payment_gateway_credentials'])]`.
  - Definisikan `protected $attributes` default: `'qris_mode' => 'local'`, `'payment_gateway_provider' => 'midtrans'`, `'payment_gateway_environment' => 'sandbox'`.
  - Cast enum + `'payment_gateway_credentials' => 'encrypted:array'`.
  - Helper: `qrisImageUrl(): ?string` (mengembalikan `/storage/{path}`), `safeGatewayCredentials(): array` (menangkap `DecryptException` secara aman), `hasCustomGatewayCredentials(): bool`, `maskedServerKey(): ?string`, `activeQrisBadgeLabel(): string`.
- `Sale.php`:
  - Tambahkan 9 kolom baru ke `#[Fillable([...])]` dan `casts()` (`payment_status => PaymentStatus::class`, `payment_expires_at => 'datetime'`, `paid_at => 'datetime'`, `stock_deducted_at => 'datetime'`, `estimated_mdr_fee => 'decimal:2'`, `payment_metadata => 'array'`).
  - Helper: `isPending()`, `isPaid()`, `isVoid()`, `isQrisExpired()`, `canConfirmManualQris()`, `canSimulatePayment()`, `paymentProviderLabel()`.

#### [MODIFY] `backend/database/factories/RestaurantFactory.php`, `SaleFactory.php`, & [SerbaiSeeder.php](../backend/database/seeders/SerbaiSeeder.php)
- Tambahkan factory states (`withMidtransSandbox()`, `withLocalQrisPayload()`, `pendingQris()`).
- Di `SerbaiSeeder`:
  - Set `Ayam Geprek Mas Beni` ke `qris_mode = QrisMode::Gateway`, `payment_gateway_provider = PaymentGatewayProvider::Midtrans`, `payment_gateway_environment = PaymentGatewayEnvironment::Sandbox`.
  - Hapus `PaymentMethod::Transfer` dari `$methods` (`[PaymentMethod::Cash, PaymentMethod::Qris]`).
  - Isi kolom payment baru (`payment_provider`, `payment_status`, `paid_at`, `stock_deducted_at`, `estimated_mdr_fee`) dan **pertahankan eksak 26 `Sale` (25 Paid + 1 Void) & 31 `CashTransaction`**.

---

### Fase B — Modular Payment Services & POS Payment Lifecycle

#### [NEW] `backend/app/Services/Payment/QrisPayloadService.php`
- Implementasi murni PHP standar EMVCo QRIS:
  - `normalize(string $raw): string` — hilangkan `\r\n`, trim ujung tanpa merusak spasi Tag `59`/`60`, tolak karakter non-ASCII.
  - `parseTlv(string $payload): array` — parser TLV (`tag`, `length`, `value`).
  - `calculateCrc16(string $data): string` — CRC-16/CCITT-FALSE (`poly 0x1021`, `init 0xFFFF`, output 4 hex huruf besar).
  - `validateStaticPayload(string $raw): array` — validasi Tag `00=01`, keberadaan Merchant Account Info Tag `26`–`51`, Tag `53=360` (IDR), Tag `58=ID`, Tag `59` (Merchant Name), Tag `63` terakhir panjang `04` dengan CRC valid; ekstrak `merchant_name`, `merchant_city`, dan `nmid` (nested TLV Tag `51` subtag `02`, fallback Tag `26`–`45`).
  - `convertToDynamic(string $staticPayload, int|float $amount): string` — validasi nominal integer IDR `> 0` & `<= 13` digit; ubah Tag `01` menjadi `010212` (atau sisipkan `010212` tepat setelah Tag `00` bila QRIS statis tidak memiliki Tag `01`); sisipkan Tag `54` tepat setelah Tag `53`; pertahankan Tag `55`–`57` bila ada; hitung ulang Tag `63` (`6304XXXX`).
  - `generateDemoPayload(string $merchantName, int $amount, string $reference): string` — membangkitkan string EMVCo QRIS valid untuk mode Simulator Sandbox Lokal.

#### [NEW] Contracts, DTOs & Exceptions di `backend/app/Services/Payment/`
- `Contracts/PaymentGatewayInterface.php`:
  - `provider(): PaymentGatewayProvider`
  - `createQrisCharge(string $reference, int $amount, Restaurant $restaurant, GatewayCredentials $credentials, array $items, ?string $webhookOverrideUrl = null): PaymentChargeResult`
  - `checkStatus(string $reference, GatewayCredentials $credentials): PaymentStatusResult`
  - `cancelTransaction(string $reference, GatewayCredentials $credentials): bool`
  - `parseAndVerifyWebhook(array $payload, array $headers, GatewayCredentials $credentials): WebhookNotification`
  - `testConnection(GatewayCredentials $credentials): array`
- `Data/GatewayCredentials.php`, `PaymentChargeResult.php` (memuat `reference`, `gatewayTransactionId`, `qrString`, `qrImageUrl`, `qrImageV2Url`, `checkoutUrl`, `expiresAt`, `isSimulated`, `rawMeta`), `PaymentStatusResult.php`, `WebhookNotification.php`.
- `Exceptions/PaymentGatewayException.php`, `InvalidWebhookSignatureException.php`.

#### [NEW] `backend/app/Services/Payment/Gateways/MidtransQrisGateway.php`
- Driver Core API v2 memakai Laravel `Http::withBasicAuth($credentials->serverKey, '')`:
  - `createQrisCharge()`:
    - Jika `$credentials->source === 'local_simulator'` (khusus Sandbox tanpa key): hasilkan `PaymentChargeResult` dengan `isSimulated = true` dan `qrString` valid via `QrisPayloadService::generateDemoPayload()`.
    - Jika real key tersedia: `POST {baseUrl}/v2/charge` dengan `payment_type = "qris"`, `transaction_details.order_id` (`<= 50` char), `gross_amount` (integer), `qris.acquirer`, `custom_expiry` (`Y-m-d H:i:s +0700`, 15 menit), dan header `X-Override-Notification` jika URL publik valid.
    - Wajib cek HTTP status **dan** JSON `status_code` (`201` sukses; selain itu lempar `PaymentGatewayException` berbahasa Indonesia tanpa menyentuh DB).
    - Tangkap `qr_string`, `actions[generate-qr-code].url`, `actions[generate-qr-code-v2].url`, `transaction_id`, dan `expiry_time`.
  - `checkStatus()`: `GET {baseUrl}/v2/{reference}/status` dengan `retry(2, 250, fn ($e) => $e instanceof ConnectionException, throw: false)`; map `settlement`/`capture` → `Settled`, `pending` → `Pending`, `expire` → `Expired`, `cancel`/`deny` → `Cancelled`.
  - `cancelTransaction()`: `POST {baseUrl}/v2/{reference}/cancel` (best-effort, `412`/`404` dianggap aman).
  - `parseAndVerifyWebhook()`: verifikasi `hash_equals(hash('sha512', $orderId.$statusCode.$rawGrossAmount.$credentials->serverKey), strtolower($signatureKey))` menggunakan nilai `gross_amount` mentah dari payload; lempar `InvalidWebhookSignatureException` jika tidak cocok.
  - `testConnection()`: `GET {baseUrl}/v2/serbai-ping-check/status` (`status_code === '404'` berarti otentikasi valid; `'401'` berarti Server Key tidak valid).

#### [NEW] `backend/app/Services/Payment/PaymentGatewayManager.php`
- `driver(PaymentGatewayProvider $provider): PaymentGatewayInterface` (struktur `match` siap menambah `MayarQrisGateway`).
- `resolveCredentials(Restaurant $restaurant, ?PaymentGatewayEnvironment $overrideEnv = null, ?string $preferredSource = null): GatewayCredentials`:
  - Prioritas: (1) Kredensial kustom restoran (`custom`) → (2) `.env` `MIDTRANS_SANDBOX_*` (`system_sandbox`, hanya jika environment `sandbox`) → (3) Simulator Lokal (`local_simulator`, hanya jika environment `sandbox`).
  - Mode `production` tanpa Server Key restoran (atau `.env` production bila diizinkan) melempar `PaymentGatewayException`.
- `resolvePublicWebhookUrl(): ?string`:
  - Memastikan `MIDTRANS_WEBHOOK_OVERRIDE_URL` atau `APP_URL` berskema `https`, bukan `localhost`/`127.0.0.1`/`::1`/`*.test`/`*.local`/`*.localhost`/`*.internal`, dan lolos `FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE`.
- `resolveSummaryForUi(Restaurant $restaurant): array`.

#### [MODIFY] [PosCheckoutService.php](../backend/app/Services/Pos/PosCheckoutService.php) & [NEW] `backend/app/Services/Pos/PosPaymentService.php`
- `PosCheckoutService::checkout()`:
  - Fase 1 (sebelum insert DB): validasi keranjang, produk aktif, promo aktif, diskon, HPP, dan generate `invoice_number`.
  - Jika `Cash`: simpan `Sale` (`Paid`/`Settled`, `payment_provider = 'cash'`, `paid_at = $txDate`, `stock_deducted_at = $txDate`, `estimated_mdr_fee = 0`), simpan `SaleDetail`, catat `CashTransaction`, dan panggil `inventoryService->deductForSale($sale)`.
  - Jika `Qris`: tolak `grand_total <= 0` (`422`); panggil `PosPaymentService::prepareQrisCharge(...)` **sebelum** `DB::transaction` insert `Sale` (jika charge Midtrans gagal → langsung lempar `ValidationException`/`422`, **0 orphan `Void` invoice**). Lalu dalam transaksi singkat simpan `Sale` (`Pending`/`Pending`, `paid_amount = 0`, `change_amount = 0`, `stock_deducted_at = null`, `estimated_mdr_fee` 0,7% untuk Midtrans / `0` untuk Warung, `payment_metadata` menyimpan `environment`, `credential_source`, `qr_string`, `qr_image_url`, `qr_image_v2_url`, `is_simulated`, `attempt_history: []`) + `SaleDetail`. Jika DB gagal setelah charge berhasil → best-effort cancel ke Midtrans.
- `PosCheckoutService::voidSale()`:
  - Jika `$locked->status === SaleStatus::Pending`: panggil `PosPaymentService::cancelPendingLocked($locked, $reason)` (best-effort cancel QR di gateway, `status = Void`, `payment_status = Cancelled`, **tidak** pulihkan stok & **tidak** sentuh kas).
  - Jika `$locked->status === SaleStatus::Paid`: ubah `status = Void`, void `CashTransaction`, pulihkan stok **hanya jika** `$locked->stock_deducted_at !== null`, dan jika QRIS simpan `payment_metadata['internal_void_refund_note']` (pertahankan `payment_status = Settled`).
- `PosPaymentService`:
  - `settleSale(Sale $sale, string $source, array $extraMeta = []): array` — `DB::transaction` + `Sale::whereKey($sale->id)->lockForUpdate()->firstOrFail()`; guard idempoten `if ($locked->status === SaleStatus::Paid || $locked->stock_deducted_at !== null)`; update `status = Paid`, `payment_status = Settled`, `paid_amount = grand_total`, `paid_at = now()`, `stock_deducted_at = now()`; `CashTransaction::firstOrCreate(['sale_id' => $locked->id], [...])`; panggil `inventoryService->deductForSale($locked)` tepat 1 kali; simpan `stock_warnings` ke metadata.
  - `confirmLocalQris(Sale $sale)`: validasi mode lokal & status pending → `settleSale($sale, 'manual_local_qris')`.
  - `syncGatewayStatus(Sale $sale)`: untuk QRIS Midtrans non-simulator yang masih pending, panggil `driver->checkStatus()` → settle jika `Settled`, update `Expired`/`Cancelled` bila sesuai.
  - `simulateSandboxPayment(Sale $sale)`: guard ketat `$sale->canSimulatePayment()` (hanya `Pending` + `gateway` + `environment === sandbox`); blokir `403`/`422` pada Live/Warung → `settleSale($sale, 'sandbox_simulator')`.
  - `switchPendingToCash(Sale $sale, float $paidAmount)`: validasi `paidAmount >= grand_total`; cek status gateway dulu bila non-simulator (jika ternyata sudah `Settled`, langsung settle sebagai QRIS untuk cegah *double charge*!); selain itu cancel QR di gateway, ubah `payment_method = Cash`, `payment_provider = 'cash'`, `estimated_mdr_fee = 0`, `paid_amount`, `change_amount`, simpan `switched_from_qris_reference` di metadata → `settleSale($sale, 'switched_to_cash')` (deskripsi kas masuk memakai `(Tunai)`).
  - `cancelPending(Sale $sale, ?string $reason = null)` & `regenerateQris(Sale $sale)` (hanya saat `Pending`/`Expired`; simpan referensi lama ke `payment_metadata['attempt_history']`, buat referensi baru `{invoice_number}-R{n}` `<= 50` char, charge baru ke gateway atau regenerasi EMVCo).
  - `handleWebhook(PaymentGatewayProvider $provider, array $payload, array $headers): array`:
    1. Abaikan probe Midtrans `str_starts_with($orderId, 'payment_notif_test_')` → `200 OK`.
    2. Cari `Sale::where('payment_reference', $orderId)->first()`; jika tidak ditemukan, cek fallback nomor invoice dasar (`preg_replace('/-R\d+$/', '', $orderId)`) dan verifikasi `$orderId` ada di `payment_metadata['attempt_history']` atau `switched_from_qris_reference`. Jika tetap tidak ditemukan → `200 OK` (ignored).
    3. Resolve kredensial memakai `environment` & `credential_source` yang tersimpan pada `$sale->payment_metadata` (jangan fallback `production` ke `sandbox`).
    4. Verifikasi signature via `parseAndVerifyWebhook()` → `403` jika tidak valid; validasi kecocokan `gross_amount`.
    5. Jika `Settled` datang terlambat saat `$sale` sudah `Void` **atau** sudah **Ganti ke Tunai** (`payment_method === Cash`) **atau** merupakan referensi lama di `attempt_history`: catat `payment_metadata['late_gateway_settlement']` + `Log::warning(...)` dan balas `200 OK` **tanpa** potong stok/catat kas dobel.
    6. Jika `$sale` masih `Pending` dan status `Settled` → panggil `settleSale($sale, 'midtrans_webhook')`; jika `Expired`/`Cancelled`/`Failed` → perbarui `payment_status` & `status` sesuai state machine.

---

### Fase C — Routes, Controllers, Requests, Resources & Analytics/Shell Sync

#### [MODIFY] [web.php](../backend/routes/web.php)
- Tambah route terautentikasi (masing-masing memvalidasi kepemilikan `restaurant_id` → `403` lintas tenant):
  - `GET /pos/sales/{sale}/payment-status` → `PosController@paymentStatus` (`pos.sales.payment-status`)
  - `POST /pos/sales/{sale}/confirm` → `PosController@confirmPayment` (`pos.sales.confirm`)
  - `POST /pos/sales/{sale}/simulate-paid` → `PosController@simulatePaid` (`pos.sales.simulate-paid`)
  - `POST /pos/sales/{sale}/switch-cash` → `PosController@switchToCash` (`pos.sales.switch-cash`)
  - `POST /pos/sales/{sale}/cancel` → `PosController@cancelPending` (`pos.sales.cancel`)
  - `POST /pos/sales/{sale}/regenerate-qris` → `PosController@regenerateQris` (`pos.sales.regenerate-qris`)
  - `PUT /settings/payment` → `SettingsController@updatePayment` (`settings.payment.update`)
  - `POST /settings/payment/test-connection` → `SettingsController@testPaymentGateway` (`settings.payment.test`)
  - `POST /settings/payment/validate-qris` → `SettingsController@validateQrisPayload` (`settings.payment.validate-qris`)

#### [MODIFY] [api.php](../backend/routes/api.php) & [AppServiceProvider.php](../backend/app/Providers/AppServiceProvider.php)
- Daftarkan named rate limiter `api-webhook` (`Limit::perMinute(120)->by($request->ip())`) di `AppServiceProvider::boot()`.
- Route webhook publik stateless (tanpa `auth:sanctum`, tanpa CSRF):
  - `POST /api/v1/webhooks/midtrans` (`throttle:api-webhook`) → `Api\V1\PaymentWebhookController@midtrans` (`api.v1.webhooks.midtrans`).
- Route terautentikasi (`auth:sanctum`, `throttle:api-general`):
  - `GET /api/v1/restaurant/payment-settings` → `RestaurantController@paymentSettings`
  - `MATCH [PUT, PATCH, POST] /api/v1/restaurant/payment-settings` → `RestaurantController@updatePaymentSettings` (dukung multipart `_method=PUT`)
  - `POST /api/v1/restaurant/payment-settings/test-connection` → `RestaurantController@testPaymentGateway`
  - `GET /api/v1/sales/{sale}/payment-status` → `SaleController@paymentStatus`
  - `POST /api/v1/sales/{sale}/confirm-payment` → `SaleController@confirmPayment`
  - `POST /api/v1/sales/{sale}/simulate-payment` → `SaleController@simulatePayment`
  - `POST /api/v1/sales/{sale}/switch-cash` → `SaleController@switchToCash`
  - `POST /api/v1/sales/{sale}/cancel` → `SaleController@cancel`
  - `POST /api/v1/sales/{sale}/regenerate-qris` → `SaleController@regenerateQris`

#### [NEW] Requests & Webhook Controller
- `app/Http/Requests/UpdatePaymentSettingsRequest.php` (shared Web & API): validasi `qris_mode`, `qris_static_payload` (via `QrisPayloadService`), `qris_image` (`image`, `mimes:jpg,jpeg,png,webp`, `max:2048` — menolak `.svg` untuk cegah Stored XSS), `remove_qris_image`, `payment_gateway_provider`, `payment_gateway_environment`, `midtrans_server_key`, `midtrans_client_key`, `clear_gateway_credentials`; preserve `server_key` lama jika input kosong; wajibkan `server_key` saat `gateway + production`.
- `app/Http/Requests/SwitchSaleToCashRequest.php`: validasi `paid_amount` numerik `>= 0`.
- `app/Http/Controllers/Api/V1/PaymentWebhookController.php`: tangkap `InvalidWebhookSignatureException` → HTTP `403`, lainnya kembalikan `200 OK` JSON.

#### [MODIFY] Controllers, Resources & Composers
- `PosController.php`: kirim `qrisConfig` ke `pos.index`; bedakan pesan respons `checkout()` untuk `Cash` vs `QRIS Pending`; tambahkan 6 endpoint JSON aksi pembayaran.
- `SettingsController.php`: kirim konfigurasi pembayaran + webhook URL + masked key ke `settings.index`; handle upload/replace/hapus gambar QRIS (`Storage::disk('public')`, hapus file lama); `testPaymentGateway()` mendukung pengujian draft `server_key` sebelum disimpan (tidak pernah meng-echo key).
- `TransactionController.php` & `Api\V1\SaleController.php`: dukung filter status `pending`, sertakan payload detail pembayaran QRIS (untuk membuka ulang modal QRIS dari Riwayat Transaksi), bedakan flash/JSON message Void (`Pending` vs `Paid Cash` vs `Paid QRIS`), dan tambahkan kolom `Provider Pembayaran` & `Estimasi MDR (Rp)` pada ekspor CSV.
- `DashboardAnalyticsService.php` & [DashboardController.php](../backend/app/Http/Controllers/DashboardController.php): teruskan `'id'`, `'payment_method'`, `'payment_status'`, dan `'payment_provider'` di `formatRecentSales()`.
- `AppShellComposer.php`: tambahkan notifikasi `warning` pada lonceng header apabila ada transaksi `Pending` (`Menunggu Bayar`), menautkan langsung ke `/transactions?status=pending`.
- `Api\V1\RestaurantResource.php`, `Api\V1\SaleResource.php`, & `Api\V1\PosCatalogController.php`: ekspos `payment_settings` aman (URL gambar absolut via `ApiController::absoluteUrl()`, `server_key_masked`, tanpa raw secret), objek `payment` pada `SaleResource`, serta `payment_methods` (2 item) & `qris_config` pada `PosCatalogController`.

---

### Fase D — UI Web Laravel (Blade + Tailwind CSS v4 + Vanilla JS + `uqr`)

Mengikuti aturan `laravel-ui-anti-slop` (Light Mode bersih, Emerald `#0F766E` untuk aksi utama/lunas, Amber `#F59E0B`/`#B45309` untuk `Pending`/`Sandbox`, tanpa warna Indigo AI pada POS/Settings/Transactions, `tabular-nums`, 100% Bahasa Indonesia):

#### [MODIFY] [package.json](../backend/package.json) & [icon.blade.php](../backend/resources/views/components/icon.blade.php)
- Jalankan `npm install uqr` di `backend/`.
- Tambah ikon SVG `qr-code` dan `refresh` di `components/icon.blade.php`.

#### [NEW] `backend/resources/views/partials/qris-payment-dialog.blade.php` & `backend/resources/js/qris-modal.js`
- 1 modal `<dialog>` bersama untuk **Kasir POS** dan **Riwayat Transaksi** (DRY):
  - Render `<svg>` QR via `uqr` `renderSVG(qrString, { ecc: 'M', border: 3, pixelSize: 8, whiteColor: '#FFFFFF', blackColor: '#0F172A' })` menggunakan `DOMParser` (`image/svg+xml`).
  - Fallback ke `<img>` (`qr_image_v2_url` → `qr_image_url` → gambar QRIS statis warung), atau kartu konfirmasi manual zero-setup jika warung belum mengunggah gambar/payload.
  - Hitung mundur 15 menit (Midtrans), polling otomatis tiap 3 detik dengan `AbortController` + guard anti-overlap + pause saat `document.hidden` + cleanup timer pada event `close` & `cancel`.
  - Tombol kontekstual:
    - Mode Warung: **"Konfirmasi Pembayaran Masuk (Lunas)"**
    - Mode Midtrans: **"Cek Status Sekarang"**, plus khusus Sandbox: tautan ke `https://simulator.sandbox.midtrans.com/qris/index` & tombol **"Simulasikan Bayar Lunas (Sandbox)"**
    - Jika Kedaluwarsa: **"Buat Ulang QRIS"**
    - Selalu tersedia saat Pending: panel inline **"Ganti ke Tunai"** (dengan input nominal + tombol uang cepat), **"Batalkan Pesanan"**, dan **"Tutup (Tetap Menunggu Bayar)"**.

#### [MODIFY] [settings/index.blade.php](../backend/resources/views/settings/index.blade.php), [NEW] `backend/resources/js/settings.js`, & [app.js](../backend/resources/js/app.js)
- Tambahkan kartu **"Pengaturan Pembayaran QRIS"** (pilihan radio `QRIS Warung (Lokal)` vs `QRIS Otomatis (Midtrans)`):
  - Panel QRIS Warung: input payload QRIS statis + tombol *"Validasi & Pratinjau EMVCo"* (tampilkan Nama Merchant, Kota, NMID & preview QR), upload/preview/hapus gambar QRIS statis (JPG/PNG/WebP maks. 2 MB).
  - Panel Midtrans: pilih `Sandbox` vs `Live (Produksi)`, input `Server Key` & `Client Key` (tampilkan status masked key tersimpan & opsi hapus kunci), kotak salin **Webhook Notification URL**, dan tombol **"Uji Koneksi Midtrans"**.
- Daftarkan `initSettingsPage()` pada `resources/js/app.js`.

#### [MODIFY] [pos/index.blade.php](../backend/resources/views/pos/index.blade.php) & [pos.js](../backend/resources/js/pos.js)
- Ubah pemilih metode bayar menjadi `grid-cols-2` (`Tunai` dan `QRIS` dengan badge mode aktif; hapus `Transfer`).
- Pertahankan teks SSR tombol submit `'Proses Pembayaran & Simpan Transaksi'` (lulus `PosScreenTest`), dan ubah dinamis lewat JS menjadi `'Buat QRIS & Proses Pembayaran'` saat `QRIS` dipilih (disertai info ringkas mode QRIS & estimasi MDR 0,7% bila Midtrans).
- Saat checkout QRIS menghasilkan status `pending`, langsung buka `qris-modal.js`; begitu lunas (via konfirmasi, polling, webhook, simulasi, atau ganti ke tunai), otomatis tutup modal QRIS dan buka `#pos-receipt-dialog` lengkap dengan `stock_warnings`.

#### [MODIFY] [transactions/index.blade.php](../backend/resources/views/transactions/index.blade.php), [transactions.js](../backend/resources/js/transactions.js), & [dashboard/index.blade.php](../backend/resources/views/dashboard/index.blade.php)
- Di `transactions`: tambahkan filter status `Menunggu Bayar (pending)`, badge `warning`, sub-label provider pembayaran; pada *slide-over drawer*:
  - Saat `Pending`: sembunyikan tombol *"Lihat di Buku Kas"* & *"Cetak Ulang Struk"*, tampilkan *"Tampilkan QRIS & Lanjutkan"*, *"Ganti ke Tunai"*, dan *"Batalkan Nota"*.
  - Saat `Paid QRIS`: tampilkan provider, referensi pembayaran, waktu lunas, estimasi MDR 0,7%, peringatan `late_gateway_settlement` bila ada, dan catatan bahwa Void bersifat pembukuan internal (pengembalian dana ke pembeli manual).
- Di `dashboard/index.blade.php`: tampilkan badge `warning` untuk status `pending` pada daftar transaksi terbaru dan tautkan nomor invoice ke `/transactions?sale={id}`.

---

### Fase E — Sinkronisasi Dokumentasi (`docs/`)

- **[MODIFY] [erd.md](erd.md):** Perbarui kolom entitas `RESTAURANTS` & `SALES` (tetap 18 tabel domain), hapus `transfer` dari enum `payment_method`, tambah status `pending`, dan dokumentasikan invarian *idempotent settlement* & Void internal QRIS pada Bagian 3.
- **[MODIFY] [api-v1.md](api-v1.md):** Hapus `transfer`, tambahkan kontrak `GET/PUT /api/v1/restaurant/payment-settings`, `POST .../test-connection`, seluruh endpoint aksi pembayaran `/api/v1/sales/{sale}/*`, `POST /api/v1/webhooks/midtrans`, serta rate limiter `api-webhook`.
- **[MODIFY] [laravel-plan-checklist.md](laravel-plan-checklist.md):** Tambahkan bagian catatan fase pembaruan Dual-Mode QRIS & Midtrans.

---

### Fase F — Pengujian Otomatis (PHPUnit 12)

Seluruh test menggunakan `Http::preventStrayRequests()`, `Http::fake()`, dan `Storage::fake('public')`:

1. **[NEW] `backend/tests/Unit/QrisPayloadServiceTest.php`:** Validasi CRC-16 `0x1021`, konversi statis (`010211` & tanpa Tag `01`) → dinamis `010212` + Tag `54` (menjaga spasi Tag `59` & Tag `55`–`57`), ekstraksi NMID Tag `51`/`26`–`45`, penolakan CRC/mata uang/nominal invalid/non-ASCII, serta validitas `generateDemoPayload()`.
2. **[NEW] `backend/tests/Feature/QrisPaymentFlowTest.php`:**
   - Default mode akun demo (`gateway`/`sandbox`) vs Register Web & API (`local`).
   - Penolakan `payment_method = transfer` (`422`).
   - 3 varian QRIS Warung (EMVCo dinamis, gambar statis, zero-setup) + konfirmasi manual.
   - Integritas stok & arus kas: `Pending` **tidak** memotong stok & **tidak** membuat `CashTransaction`; settlement memotong stok tepat 1x & mencatat kas tepat 1x (idempoten bila dipanggil 2x); estimasi MDR 0,7% tidak mengubah `grand_total`/kas.
   - Midtrans Core API charge `201` + guard `X-Override-Notification` (tidak terkirim untuk `https://SERBAI.test`, terkirim untuk HTTPS publik).
   - Kegagalan charge (HTTP `200` JSON `status_code: "406"` / `"401"`) → `422` & **0 *orphan `Void` invoice***.
   - Polling status `settlement`, `regenerate-qris` (`{inv}-R1` `<= 50` char), tombol simulasi Sandbox vs blokir `403`/`422` di Live/Warung.
   - `switch-cash` (`mdr = 0`, cancel QR, kas masuk `(Tunai)`), `cancel`/`void` pada `Pending` tidak menambah *phantom stock*, void pada `Paid QRIS` memulihkan stok + kas `void` + metadata refund manual, dan isolasi lintas tenant (`403`).
3. **[NEW] `backend/tests/Feature/MidtransWebhookTest.php`:**
   - Signature SHA-512 valid (`gross_amount` `"59000.00"`) → `200` + settle 1x; pengiriman duplikat 2x tetap idempoten.
   - Signature palsu → `403`.
   - Probe `payment_notif_test_*` & unknown `order_id` → `200` ignored.
   - Multi-tenant webhook memakai `environment` & `credential_source` milik `$sale` (termasuk setelah rotasi key / fallback `attempt_history`).
   - *Late settlement* pasca `Void` maupun pasca **Ganti ke Tunai** → `200` + catat `late_gateway_settlement` tanpa memotong stok atau mencatat kas dobel.
   - Event `expire` & `cancel`.
4. **[NEW] `backend/tests/Feature/PaymentSettingsTest.php`:** Upload/ganti/hapus gambar QRIS (file lama terhapus, `.svg` ditolak), validasi payload EMVCo, enkripsi DB & hidden di JSON, preserve `server_key` saat update parsial & hapus via `clear_gateway_credentials`, tolak `gateway + production` tanpa key (`422`), dan `test-connection` (`404` valid, `401` invalid, fallback simulator lokal).
5. **[MODIFY] Test Eksisting:** Perbarui `PosScreenTest`, `TransactionScreenTest`, `SettingsScreenTest`, `DashboardScreenTest`, `Api/V1/PosAndCashflowApiTest`, dan `Api/V1/AuthAndRestaurantApiTest` agar mencakup status `pending`, penghapusan `transfer`, dan endpoint pembayaran baru.

---

## Verification Plan

### Automated Tests (`SERBAI-verify`)
Jalankan seluruh perintah berikut di `d:\laragon\www\SERBAI\backend` setelah implementasi selesai:

```powershell
# 1. Code formatting (Laravel Pint)
vendor/bin/pint --dirty --format agent

# 2. Full PHPUnit suite (SQLite :memory:)
php -d extension=pdo_sqlite vendor/bin/phpunit

# 3. Vite 8 + Tailwind CSS v4 production asset build
npm run build

# 4. Verifikasi migrasi & seeder ulang pada MySQL Laragon
php artisan migrate:fresh --seed

# 5. Verifikasi symlink storage & privasi (0 nama/email pribadi developer)
Test-Path public\storage
```

### Manual Verification
1. **Smoke Test Akun Demo (`Ayam Geprek Mas Beni` — Default Midtrans Sandbox):**
   - Buka `/pos`, pastikan hanya tampil tombol **Tunai** & **QRIS (`Midtrans Sandbox`)**.
   - Checkout QRIS → verifikasi modal menampilkan QRIS SVG, hitung mundur 15 menit, dan stok/Buku Arus Kas **belum berubah** selama masih `Pending`.
   - Klik **"Simulasikan Bayar Lunas (Sandbox)"** (atau bayar lewat `https://simulator.sandbox.midtrans.com/qris/index` bila key Sandbox diisi) → verifikasi otomatis berubah Lunas, struk muncul, stok terpotong 1x, dan Buku Arus Kas bertambah 1 baris.
   - Uji skenario **Ganti ke Tunai**, **Batalkan Pending**, dan melanjutkan transaksi `Pending` dari `/transactions`.
2. **Smoke Test Mitra UMKM Baru (Register → Default QRIS Warung):**
   - Daftar restoran baru via `/register` → buka `/settings`, uji tempel payload QRIS statis (preview EMVCo muncul) dan upload gambar QRIS statis (file `.svg` ditolak).
   - Checkout QRIS di `/pos` → verifikasi QRIS dinamis bernominal pas tampil, klik **"Konfirmasi Pembayaran Masuk (Lunas)"** → verifikasi nota & Buku Arus Kas lunas.

---

## Checklist Deploy Hosting & Final Tech League 2026

1. **Kunci `APP_KEY`:** Jangan mengubah `APP_KEY` setelah restoran menyimpan kredensial Midtrans terenkripsi.
2. **Storage Symlink:** Jalankan `php artisan storage:link` di server hosting.
3. **Environment `.env`:** Atur `APP_URL=https://domain-anda` dan isi `MIDTRANS_SANDBOX_SERVER_KEY` + `MIDTRANS_SANDBOX_CLIENT_KEY` untuk *smoke test* juri Preliminary. Pada Tahap Final, rotasi API Key di `.env` atau menu Pengaturan diperbolehkan oleh Guidebook Hal. 21 Butir 2 tanpa mengubah kode.
4. **Midtrans Dashboard:** Isi *Payment Notification URL* ke `https://domain-anda/api/v1/webhooks/midtrans` sebagai cadangan header `X-Override-Notification`.
