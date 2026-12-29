# Rencana Implementasi — PAK-AI Fase 6 (REST API v1 & Sanctum) + Fase 7 (Cleanup & Verifikasi Akhir)

> **Tanggal:** 29 Desember 2026  
> **Status:** ✅ Selesai Dieksekusi & Terverifikasi (84/84 tests, 858 assertions lulus; Pint passed; `npm run build` 450ms exit 0)  
> **Acuan Utama:** [laravel-plan-checklist.md](laravel-plan-checklist.md), [erd.md](erd.md), [GEMINI.md](../GEMINI.md), dan [AGENTS.md](../backend/AGENTS.md)  
> **Baseline Terverifikasi:** **70 tests, 527 assertions lulus** via `php -d extension=pdo_sqlite vendor/bin/phpunit` (termasuk 2 file unit test warisan `CuanJujur` yang akan dihapus pada Fase 7).

---

## Goal Description

Menyelesaikan dua fase terakhir pada [laravel-plan-checklist.md](laravel-plan-checklist.md) agar backend Laravel 13 siap melayani **Website Blade** maupun **Mobile App Flutter** secara paralel:

1. **Fase 6 — REST API v1 (`/api/v1`) + Laravel Sanctum:** Membangun lapisan REST API v1 dengan paritas penuh terhadap seluruh aksi interaktif Web (tanpa ekspor CSV) dengan memanggil ulang Domain & Agentic AI Services yang sudah teruji dari Fase 2 & Fase 5.
2. **Dokumentasi Kontrak API & Sinkronisasi Checklist:** Membuat `docs/api-v1.md` sebagai acuan integrasi Flutter Mobile dan memperbarui status akhir [laravel-plan-checklist.md](laravel-plan-checklist.md).
3. **Fase 7 — Cleanup Warisan & Verifikasi Akhir:** Menghapus seluruh kode/test/view warisan `CuanJujur` dan `coming-soon.blade.php`, menjalankan `deslop`, serta membuktikan kelulusan penuh via `pak-ai-verify`.

---

## Keputusan Arsitektur (Hasil `/grill-me`) & Catatan Teknis

> [!IMPORTANT]
> **Penyesuaian Khusus UUID pada Laravel Sanctum:** Model [User.php](../backend/app/Models/User.php) memakai `HasUuids` (`uuid` primary key). Saat migrasi `personal_access_tokens` dipublikasikan oleh `laravel/sanctum`, kolom polimorfik wajib diubah dari `$table->morphs('tokenable')` menjadi `$table->uuidMorphs('tokenable')` agar pembuatan token tidak gagal di MySQL/SQLite.

> [!NOTE]
> **Temuan Lingkungan Lokal PHPUnit:** PHP CLI default di Laragon (`php-8.5.10`) belum mengaktifkan ekstensi `pdo_sqlite` secara default di `php.ini`, sehingga `php artisan test` memunculkan `could not find driver` saat berjalan di SQLite `:memory:`. Ekstensi `pdo_sqlite` tersedia dan verifikasi otomatis dijalankan via `php -d extension=pdo_sqlite vendor/bin/phpunit` tanpa mengubah konfigurasi global sistem.

> [!NOTE]
> **Hasil Audit Referensi Warisan:** Pemindaian codebase memastikan tidak ada controller, view, maupun route aktif yang mereferensikan `CuanJujur` atau `coming-soon.blade.php` (hanya 2 unit test warisannya sendiri: `BusinessCalculatorTest.php` dan `MarginCalculatorTest.php`).

**Keputusan yang Sudah Disepakati:**
- **Cakupan:** Fase 6 (REST API v1 + Sanctum + Feature Tests) sekaligus Fase 7 (cleanup arsip `CuanJujur` & `coming-soon.blade.php`, `deslop`, dan `pak-ai-verify`).
- **Paritas Endpoint:** Penuh terhadap seluruh aksi interaktif Web (termasuk upload foto produk, toggle aktif, hapus sesi chat, apply rekomendasi bahan/harga/strategi, queue bundle dari chat, dan edit profil/password) **tanpa** ekspor CSV.
- **Token Sanctum:** Multi-device per `device_name`, token persisten sampai `logout` (`currentAccessToken()->delete()`).
- **Envelope JSON Konsisten:** `{ "message": "...", "data": ..., "meta": ... }` (+ `"links"` untuk paginasi), angka mentah (`int`/`float`), tanggal **ISO-8601 (`Asia/Jakarta`)**, dan `image_url` berupa **URL absolut** siap pakai oleh Flutter `Image.network`.
- **POS Catalog Agregat:** `GET /api/v1/pos/catalog` mengembalikan kategori, produk aktif, promo aktif, dan metode bayar dalam 1 request.
- **Upload Foto Multipart:** Mendukung `PUT`/`PATCH` JSON murni serta `POST /api/v1/products/{product}` dengan `_method=PUT` untuk multipart file `photo`.
- **Pagination Selektif:** Paginasi (`per_page` default `15`, maks `100`) pada `/sales`, `/cash-transactions`, dan `/ai/execution-logs`; list penuh untuk master data.
- **Rate Limiting & CORS:** `10/mnt` untuk auth, `20/mnt` untuk aksi Gemini AI, `120/mnt` untuk operasional umum, plus `config/cors.php`.
- **Dokumentasi:** Buat kontrak `docs/api-v1.md` untuk acuan Flutter dan perbarui [laravel-plan-checklist.md](laravel-plan-checklist.md).

---

## Arsitektur & Peta Layer API v1

```mermaid
flowchart LR
    Flutter["Flutter Mobile App (Bearer Token Sanctum)"]
    Routes["routes/api.php (/api/v1 + Rate Limiters)"]
    Requests["Form Requests (Api/V1 + Shared)"]
    Controllers["API v1 Controllers (App/Http/Controllers/Api/V1)"]
    Services["Existing Domain & AI Services (Fase 2 & Fase 5)"]
    Resources["Eloquent API Resources (App/Http/Resources/Api/V1)"]

    Flutter -->|"JSON / Multipart"| Routes
    Routes --> Requests
    Requests --> Controllers
    Controllers --> Services
    Services --> Resources
    Resources -->|"message, data, meta, links"| Flutter
```

---

## Proposed Changes

### 1. Infrastruktur Sanctum, Routing API v1, Rate Limiter & CORS

#### [MODIFY] [composer.json](../backend/composer.json)
- Pasang `laravel/sanctum` menggunakan `composer require laravel/sanctum --no-interaction`.

#### [NEW] `backend/database/migrations/*_create_personal_access_tokens_table.php`
- Publikasikan migrasi Sanctum (`php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"`), lalu ubah `$table->morphs('tokenable');` menjadi `$table->uuidMorphs('tokenable');`.

#### [MODIFY] [User.php](../backend/app/Models/User.php)
- Tambahkan trait `Laravel\Sanctum\HasApiTokens` pada model `User`.

#### [MODIFY] [app.php](../backend/bootstrap/app.php)
- Daftarkan `api: __DIR__.'/../routes/api.php'` di dalam `->withRouting(...)`.
- Pertahankan `$exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson())` agar seluruh error (`401`, `403`, `404`, `422`, `429`) konsisten berbentuk JSON.

#### [MODIFY] [AppServiceProvider.php](../backend/app/Providers/AppServiceProvider.php)
- Daftarkan 3 named rate limiters di `boot()`:
  ```php
  RateLimiter::for('api-auth', function (Request $request): Limit {
      $email = Str::lower((string) $request->input('email', ''));

      return Limit::perMinute(10)->by($email.'|'.$request->ip());
  });

  RateLimiter::for('api-ai', function (Request $request): Limit {
      return Limit::perMinute(20)->by((string) ($request->user()?->id ?: $request->ip()));
  });

  RateLimiter::for('api-general', function (Request $request): Limit {
      return Limit::perMinute(120)->by((string) ($request->user()?->id ?: $request->ip()));
  });
  ```

#### [NEW] `backend/config/cors.php`
- Publikasikan/buat konfigurasi CORS untuk `paths => ['api/*', 'sanctum/csrf-cookie']`, `allowed_methods => ['*']`, `allowed_origins` berbasis env `CORS_ALLOWED_ORIGINS` (default `['*']`), `allowed_headers => ['*']`, `supports_credentials => false` (menggunakan Bearer Token).

#### [NEW] `backend/routes/api.php`
- Seluruh route dibungkus dalam `Route::prefix('v1')->name('api.v1.')->group(...)`:

| Kelompok | Method & Path (`/api/v1/...`) | Middleware | Controller Action |
| :--- | :--- | :--- | :--- |
| **Auth** | `POST /auth/login` | `throttle:api-auth` | `AuthController@login` |
| **Auth** | `POST /auth/register` | `throttle:api-auth` | `AuthController@register` |
| **Auth** | `POST /auth/logout` | `auth:sanctum`, `throttle:api-general` | `AuthController@logout` |
| **Auth** | `GET /auth/me` | `auth:sanctum`, `throttle:api-general` | `AuthController@me` |
| **Auth** | `PUT /auth/profile` | `auth:sanctum`, `throttle:api-general` | `AuthController@updateProfile` |
| **Auth** | `PUT /auth/password` | `auth:sanctum`, `throttle:api-general` | `AuthController@updatePassword` |
| **Restoran** | `GET /restaurant`, `PUT /restaurant` | `auth:sanctum`, `throttle:api-general` | `RestaurantController@show`, `update` |
| **Dashboard** | `GET /dashboard` | `auth:sanctum`, `throttle:api-general` | `DashboardController@index` |
| **POS** | `GET /pos/catalog` | `auth:sanctum`, `throttle:api-general` | `PosCatalogController@index` |
| **Sales** | `GET /sales`, `POST /sales`, `GET /sales/{sale}`, `POST /sales/{sale}/void` | `auth:sanctum`, `throttle:api-general` | `SaleController@index`, `store`, `show`, `void` |
| **Cashflow** | `GET /cash-transactions`, `POST /cash-transactions`, `POST /cash-transactions/{cashTransaction}/void` | `auth:sanctum`, `throttle:api-general` | `CashTransactionController@index`, `store`, `void` |
| **Categories** | `GET /categories`, `POST /categories`, `PUT /categories/{category}`, `DELETE /categories/{category}` | `auth:sanctum`, `throttle:api-general` | `CategoryController@index`, `store`, `update`, `destroy` |
| **Products** | `GET /products`, `POST /products`, `GET /products/{product}`, `PUT\|PATCH /products/{product}`, `PATCH /products/{product}/toggle`, `PUT /products/{product}/recipes`, `DELETE /products/{product}` | `auth:sanctum`, `throttle:api-general` | `ProductController@index`, `store`, `show`, `update`, `toggleActive`, `updateRecipes`, `destroy` |
| **Ingredients** | `GET /ingredients`, `POST /ingredients`, `GET /ingredients/{ingredient}`, `PUT /ingredients/{ingredient}`, `DELETE /ingredients/{ingredient}`, `POST /ingredients/{ingredient}/stock-price`, `POST /ingredients/{ingredient}/adjust-stock` | `auth:sanctum`, `throttle:api-general` | `IngredientController@index`, `store`, `show`, `update`, `destroy`, `updateStockAndPrice`, `adjustStock` |
| **Promotions** | `GET /promotions`, `POST /promotions`, `GET /promotions/{promotion}`, `PUT /promotions/{promotion}`, `PATCH /promotions/{promotion}/toggle`, `DELETE /promotions/{promotion}` | `auth:sanctum`, `throttle:api-general` | `PromotionController@index`, `store`, `show`, `update`, `toggle`, `destroy` |
| **Profit Target** | `GET /profit-targets`, `POST /profit-targets` | `auth:sanctum`, `throttle:api-general` | `ProfitTargetController@index`, `store` |
| **Agentic AI** | `GET /ai/recommendations` | `auth:sanctum`, `throttle:api-general` | `AiRecommendationController@index` |
| **Agentic AI** | `POST /ai/bundling/generate` | `auth:sanctum`, `throttle:api-ai` | `AiRecommendationController@generateBundling` |
| **Agentic AI** | `POST /ai/recommendations/{recommendation}/approve` | `auth:sanctum`, `throttle:api-general` | `AiRecommendationController@approve` |
| **Agentic AI** | `POST /ai/recommendations/{recommendation}/reject` | `auth:sanctum`, `throttle:api-general` | `AiRecommendationController@reject` |
| **Agentic AI** | `POST /ai/ingredients/analyze` | `auth:sanctum`, `throttle:api-ai` | `AiRecommendationController@analyzeIngredients` |
| **Agentic AI** | `POST /ai/ingredients/{recommendation}/apply` | `auth:sanctum`, `throttle:api-general` | `AiRecommendationController@applyIngredient` |
| **Agentic AI** | `GET /ai/strategy`, `POST /ai/strategy/apply-bundle`, `POST /ai/strategy/apply-price/{product}` | `auth:sanctum`, `throttle:api-general` | `AiStrategyController@index`, `applyBundle`, `applyPrice` |
| **Agentic AI** | `GET /ai/execution-logs` | `auth:sanctum`, `throttle:api-general` | `AiExecutionLogController@index` |
| **AI Chat** | `GET /chat-sessions`, `POST /chat-sessions`, `DELETE /chat-sessions/{session}`, `GET /chat-sessions/{session}/messages` | `auth:sanctum`, `throttle:api-general` | `ChatSessionController@index`, `store`, `destroy`, `messages` |
| **AI Chat** | `POST /chat-sessions/{session}/messages`, `POST /chat/queue-bundle` | `auth:sanctum`, `throttle:api-ai` | `ChatSessionController@sendMessage`, `queueBundle` |

---

### 2. Base API Controller, Form Requests (`Api\V1`) & API Resources (`Api\V1`)

#### [NEW] `backend/app/Http/Controllers/Api/V1/ApiController.php`
- Base controller untuk seluruh controller API v1 yang menyediakan:
  - `ok(mixed $data, string $message = 'OK', array $meta = [], int $status = 200): JsonResponse`
  - `created(mixed $data, string $message = 'Data berhasil disimpan.', array $meta = []): JsonResponse`
  - `paginated(LengthAwarePaginator $paginator, string $resourceClass, string $message = 'OK', array $extraMeta = []): JsonResponse`
  - `resolveRestaurant(Request $request): Restaurant` (menggunakan `ActiveRestaurantContext`)
  - `ensureRestaurantOwns(Model $model, Restaurant $restaurant): void` (`abort_unless($model->restaurant_id === $restaurant->id, 403, 'Anda tidak memiliki akses ke data restoran lain.')`)
  - `resolvePerPage(Request $request, int $default = 15, int $max = 100): int`
  - `absoluteUrl(?string $path): ?string` (memastikan `image_url` selalu URL absolut untuk Flutter)

#### [NEW] `backend/app/Http/Requests/Api/V1/*`
Form Request classes dengan validasi ketat dan pesan Bahasa Indonesia:
- `AuthLoginRequest` (`email`, `password`, `device_name`)
- `AuthRegisterRequest` (`name`, `email`, `password` + `confirmed`, `restaurant_name`, `phone`, `address`, `device_name`)
- `UpdateProfileRequest` (`name`, `email` unique ignore user aktif)
- `UpdatePasswordRequest` (`current_password`, `password` + `confirmed`)
- `UpdateRestaurantRequest` (`name`, `phone`, `address`, `opening_cash_balance`)
- `StoreCategoryRequest`, `UpdateCategoryRequest`
- `UpdateProductRecipesRequest` (`recipes`, `recipes.*.ingredient_id`, `recipes.*.quantity`)
- `UpdateIngredientStockPriceRequest` (`stock_delta`, `new_price`, `input_unit`)
- `AdjustIngredientStockRequest` (`actual_stock`, `input_unit`)
- `VoidSaleRequest` (`reason`)
- `StoreProfitTargetRequest` (`target_amount`, `start_date`, `end_date`)
- `ApproveAiRecommendationRequest` (`title`, `promo_price`, `start_date`, `end_date`)
- `ApplyIngredientRecommendationRequest` (`product_ids`, `product_ids.*`)
- `ApplyStrategyBundleRequest` (`name`, `description`, `type`, `promo_price`, `items`)
- `ApplyStrategyPriceRequest` (`new_price`, `cost_snapshot`, `recommendation_id`)
- `StoreChatSessionRequest` (`title` opsional)
- `StoreChatMessageRequest` (`message` maks `1500` karakter)

#### [MODIFY] Reuse & Lengkapi Form Requests Eksisting
- Gunakan kembali [PosCheckoutRequest.php](../backend/app/Http/Requests/PosCheckoutRequest.php), [StoreCashTransactionRequest.php](../backend/app/Http/Requests/StoreCashTransactionRequest.php), [StoreProductRequest.php](../backend/app/Http/Requests/StoreProductRequest.php), [UpdateProductRequest.php](../backend/app/Http/Requests/UpdateProductRequest.php), [StoreIngredientRequest.php](../backend/app/Http/Requests/StoreIngredientRequest.php), [UpdateIngredientRequest.php](../backend/app/Http/Requests/UpdateIngredientRequest.php), dan [StorePromotionRequest.php](../backend/app/Http/Requests/StorePromotionRequest.php) agar aturan validasi Web dan Mobile tetap *single source of truth*.
- Lengkapi `messages()` Bahasa Indonesia pada [UpdateProductRequest.php](../backend/app/Http/Requests/UpdateProductRequest.php) dan [UpdateIngredientRequest.php](../backend/app/Http/Requests/UpdateIngredientRequest.php).

#### [NEW] `backend/app/Http/Resources/Api/V1/*` (14 Eloquent API Resources)
Seluruh nilai moneter/kuantitas dikirim sebagai angka numerik mentah (`int`/`float`) dan tanggal dalam format **ISO-8601 (`Asia/Jakarta`)**:
1. `UserResource` (`id`, `name`, `email`, `created_at`)
2. `RestaurantResource` (`id`, `owner_id`, `name`, `phone`, `address`, `opening_cash_balance`, `created_at`, `updated_at`)
3. `CategoryResource` (`id`, `name`, `products_count` whenCounted, `created_at`, `updated_at`)
4. `ProductResource` (`id`, `category_id`, `category_name`, `name`, `description`, `image_url` absolut, `selling_price`, `packaging_cost`, `batch_portions`, `labor_cost`, `overhead_cost`, `fixed_cost_monthly`, `target_margin`, `is_active`, `hpp_metrics`, `recipes`)
5. `IngredientResource` (`id`, `name`, `brand`, `unit`, `stock`, `minimum_stock`, `current_price`, `waste_rate`, `quality_score`, `is_low_stock`, `is_critical`, `change_ratio`, `is_price_spike`, `price_histories`, `affected_products`)
6. `SaleResource` (`id`, `invoice_number`, `status`, `status_label`, `payment_method`, `payment_method_label`, `total`, `discount`, `grand_total`, `paid_amount`, `change_amount`, `note`, `transaction_date`, `items_count`, `items`, `cash_transaction_status`)
7. `SaleDetailResource` (`id`, `product_id`, `product_name`, `promotion_id`, `promotion_name`, `quantity`, `unit_price`, `unit_cost`, `subtotal`)
8. `CashTransactionResource` (`id`, `sale_id`, `invoice_number`, `source` `'pos'|'manual'`, `type`, `type_label`, `category`, `category_label`, `description`, `amount`, `status`, `status_label`, `transaction_date`, `purchase_details`)
9. `PromotionResource` (`id`, `recommendation_id`, `name`, `description`, `type`, `type_label`, `source`, `status`, `display_state`, `normal_price`, `promo_price`, `savings`, `start_date`, `end_date`, `items`)
10. `ProfitTargetResource` (`id`, `target_amount`, `start_date`, `end_date`, `created_at`, `updated_at`)
11. `AiRecommendationResource` (`id`, `type`, `status`, `title`, `explanation`, `cost_snapshot`, `recommendation_data`, `live_simulation` opsional untuk `type=ingredient`, `execution_logs`, `created_at`)
12. `AgentExecutionLogResource` (`id`, `workflow_type`, `step_order`, `tool_name`, `input_payload`, `output_summary`, `status`, `latency_ms`, `session_id`, `recommendation_id`, `created_at`)
13. `ChatSessionResource` (`id`, `title`, `messages_count` whenCounted, `created_at`, `updated_at`)
14. `ChatMessageResource` (`id`, `session_id`, `sender`, `message`, `metadata`, `created_at`)

---

### 3. Implementasi API v1 Controllers (`backend/app/Http/Controllers/Api/V1/`)

Seluruh controller tipis (hanya koordinasi HTTP, validasi, otorisasi tenant, pemanggilan Service eksisting dari Fase 2 & Fase 5, dan serialisasi Resource — **0 duplikasi logika bisnis**). Total **16 file controller** (1 base `ApiController` + 15 controller fitur):

1. `ApiController` — helper envelope, paginasi, tenant guard, dan `absoluteUrl()`.
2. `AuthController` — `login` (multi-device per `device_name`, kembalikan `token`, `token_type: 'Bearer'`, `user`, `restaurant`), `register` (`DB::transaction` User + Restaurant + token), `logout` (cabut `currentAccessToken()` saja), `me`, `updateProfile`, `updatePassword`.
3. `RestaurantController` — `show`, `update` (termasuk `opening_cash_balance`).
4. `DashboardController` — `index` (filter `period=today|7d|month|custom` + `start_date`/`end_date` via `DashboardAnalyticsService::build()`).
5. `PosCatalogController` — `index` (agregat 1 request: `categories`, `products` aktif dengan `image_url` absolut, `promotions` aktif yang seluruh itemnya aktif beserta harga hemat & komposisi, dan `payment_methods`).
6. `SaleController` — `index` (paginasi + filter `q`, `status`, `start_date`, `end_date`), `store` (`PosCheckoutService::checkout` → `201` + `meta.stock_warnings` & data `restaurant`), `show` (guard `403`), `void` (`PosCheckoutService::voidSale` + guard `403`).
7. `CashTransactionController` — `index` (paginasi + filter `q`, `type`, `category`, `start_date`, `end_date` + `meta.summary`), `store` (`CashflowService::recordManual` → `201` dengan `purchase_items` auto-restock), `void` (`CashflowService::voidManual` + guard `403`, tolak void kas POS → `422`).
8. `CategoryController` — `index` (`withCount('products')`), `store` (`201`), `update` (`403` guard), `destroy` (`403` guard + tolak `422` bila masih dipakai produk).
9. `ProductController` — `index` (filter `q`, `category_id`, `is_active` + `HppCalculatorService::calculateForCollection`), `store` (multipart `photo` → `Storage::disk('public')`, guard kategori milik restoran), `show`, `update` (JSON / multipart `POST _method=PUT`, guard `403` & kategori milik restoran), `toggleActive`, `updateRecipes` (merge duplikat ingredient + guard semua `ingredient_id` milik restoran), `destroy` (soft delete).
10. `IngredientController` — `index` (filter `q`, `filter=all|alerts` + `meta.alerts`), `store` (konversi satuan + catat histori awal), `show`, `update`, `updateStockAndPrice`, `adjustStock`, `destroy` (tolak `422` bila masih dipakai di resep).
11. `PromotionController` — `index` (filter `status`, `source` + `meta.counts` & `meta.ai_quota`), `store` (`PromotionService::create` → `201`), `show`, `update` (`PromotionService::update`), `toggle` (`PromotionService::toggleStatus`), `destroy`.
12. `ProfitTargetController` — `index` (target aktif terbaru + riwayat), `store` (upsert target aktif / buat baru).
13. `AiRecommendationController` — `index` (filter `type`, `status`, `product_id`, `w_cost` 10–90 untuk simulasi live `ingredient` + `meta.quota`), `generateBundling` (`AgentOrchestratorService::generateBundlingRecommendation` → `201`), `approve` (guard `403` + pastikan tipe promo + overrides opsional), `reject` (guard `403`), `analyzeIngredients` (`w_cost` 10–90 → `201`), `applyIngredient` (guard `403` + pastikan `type === Ingredient`).
14. `AiStrategyController` — `index` (`SalesStrategyService::build` + `recent_logs` + `meta.quota`), `applyBundle` (`PromotionService::create` dengan `PromotionSource::Ai` + `AgentExecutionLog`), `applyPrice` (guard `403` + **stale-check HPP >5%** → `422`; bila lolos update `selling_price`, tandai `AiRecommendation` sebagai `Approved` bila ada `recommendation_id`, dan catat `AgentExecutionLog`).
15. `AiExecutionLogController` — `index` (paginasi + filter opsional `workflow_type`, `status`).
16. `ChatSessionController` — `index`, `store` (`201`), `destroy` (`403` guard), `messages` (`403` guard), `sendMessage` (`AgentOrchestratorService::runChatTurn` + `ai_message`, `session`, `meta.quota`), `queueBundle` (`generateBundlingRecommendation` → `201`).

---

### 4. PHPUnit Feature Tests API v1 (`backend/tests/Feature/Api/V1/`)

Mengikuti konvensi [testing-best-practices](../backend/.agents/skills/testing-best-practices/SKILL.md) (uji `401` unauthenticated, `403` cross-tenant, `422` validation & domain guards, serta happy path + verifikasi state DB):

- **[NEW] `AuthAndRestaurantApiTest.php`**: register (auto buat restoran + token), login multi-device, `me`, update profil/password (`current_password` salah → `422`), logout hanya mencabut token aktif (token device lain tetap valid), `401` tanpa token, `GET|PUT /restaurant`, `GET /dashboard` (semua filter periode).
- **[NEW] `CatalogAndInventoryApiTest.php`**: CRUD kategori (tolak hapus kategori berisi produk), CRUD produk + upload foto multipart via `POST` & `POST _method=PUT` (`Storage::fake('public')`, verifikasi `image_url` absolut), toggle produk, update resep BOM + kalkulasi ulang HPP, CRUD bahan baku + konversi satuan `stock-price` & `adjust-stock` + tolak hapus bahan terpakai, serta isolasi multi-tenant `403`.
- **[NEW] `PosAndCashflowApiTest.php`**: `GET /pos/catalog`, checkout multi-item + promo bundling (`201`, cek `sale_details.unit_cost` snapshot, auto `cash_transactions`, potongan stok & `stock_warnings`), underpaid cash → `422`, pagination `/sales`, detail `/sales/{sale}`, `POST /sales/{sale}/void` (sinkron kas & pulihkan stok), manual cashflow + `purchase_items` auto-restock & histori harga, void kas manual (tolak void kas POS → `422`), serta `403` lintas tenant.
- **[NEW] `PromotionAndProfitTargetApiTest.php`**: CRUD promo + toggle status + filter `status`/`source`, CRUD target profit, isolasi lintas tenant `403`.
- **[NEW] `AgenticAiAndChatApiTest.php`**: `GET /ai/recommendations` (termasuk `w_cost` simulasi live), `POST /ai/bundling/generate` dengan `Http::fake()` Gemini → cap keras `5/5` (percobaan ke-6 → `422`), error eksplisit `422` bila Gemini gagal/unconfigured, `approve` (dengan overrides → aktif di `promotions`) & `reject` (slot kembali tersedia), `ingredients/analyze` + `apply` ke resep, `GET /ai/strategy` + `apply-bundle` + `apply-price` (stale-check HPP >5% → `422`), pagination `GET /ai/execution-logs`, sesi chatbot + `sendMessage` (`Http::fake()` tool calling) + `queue-bundle`, serta isolasi lintas tenant `403`.

---

### 5. Dokumentasi Kontrak API & Fase 7 Cleanup Warisan

#### [NEW] `docs/api-v1.md`
- Panduan kontrak REST API v1 lengkap untuk integrasi Flutter: autentikasi Bearer Token, format envelope & error, tabel seluruh endpoint, query parameters, contoh payload request/response penting (Login, POS Catalog, POS Checkout, Product Multipart, AI Bundling Approve, AI Chat), dan daftar rate limits.

#### [DELETE] Arsip Kode Warisan `CuanJujur` & Placeholder View
- `backend/app/Services/CuanJujur/Agent.php`
- `backend/app/Services/CuanJujur/BusinessCalculator.php`
- `backend/app/Services/CuanJujur/MarginCalculator.php` (serta direktori kosong `backend/app/Services/CuanJujur/`)
- `backend/config/cuanjujur.php`
- `backend/tests/Unit/BusinessCalculatorTest.php`
- `backend/tests/Unit/MarginCalculatorTest.php`
- `backend/resources/views/coming-soon.blade.php`

#### [MODIFY] [laravel-plan-checklist.md](laravel-plan-checklist.md)
- Tandai seluruh item Fase 0 (cleanup), Fase 6 (REST API v1 & Sanctum), dan Fase 7 (verifikasi akhir) sebagai selesai setelah semua gate verifikasi lulus.
- Perbarui catatan arsitektur Fase 5 agar akurat (menghapus penyebutan `DeterministicFallbackEngine` yang sudah tidak digunakan) dan catat jumlah test terbaru.

---

## Verification Plan

### Automated Tests & Quality Gates (`pak-ai-verify`)

1. **Verifikasi Daftar Route API v1:**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\backend; php artisan route:list --path=api/v1; Pop-Location
   ```
   *Ekspektasi:* Seluruh endpoint `/api/v1/*` terdaftar dengan middleware `auth:sanctum` & `throttle:*` yang sesuai.

2. **Formatting Code (Laravel Pint):**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\backend; .\vendor\bin\pint --format agent; .\vendor\bin\pint --test; Pop-Location
   ```
   *Ekspektasi:* `PASS` (0 style issues).

3. **Full PHPUnit Test Suite (Web + Unit + API v1):**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\backend; php -d extension=pdo_sqlite vendor/bin/phpunit; Pop-Location
   ```
   *Ekspektasi:* 100% test lulus (0 failures, 0 errors), termasuk seluruh test Web lama & 5 suite baru API v1, sementara `BusinessCalculatorTest` & `MarginCalculatorTest` warisan sudah tidak ada.

4. **Frontend Web Asset Build (sanity check tidak ada regresi):**
   ```powershell
   Push-Location d:\laragon\www\PAK-AI\backend; npm run build; Pop-Location
   ```
   *Ekspektasi:* Build Vite selesai dengan 0 error.

5. **Deslop & Privacy Guardrail Check:**
   - Review diff seluruh file baru/terubah untuk menghapus komentar/boilerplate yang tidak perlu (`deslop`).
   - Pindai workspace terhadap kebocoran identitas pribadi pengembang serta pastikan referensi `CuanJujur`/`coming-soon` tersisa `0`.

6. **Migrasi Database Lokal (Opsional bila MySQL Laragon aktif):**
   - Jalankan `php artisan migrate --force` hanya jika koneksi database lokal aktif merespons; bila tidak aktif, catat perintahnya pada ringkasan akhir.

### Manual Verification
- Verifikasi cepat lewat HTTP client (atau Flutter nantinya) bahwa `POST /api/v1/auth/login` dengan akun seeder **Beni** mengembalikan Bearer Token dan dapat memanggil `GET /api/v1/dashboard` serta `GET /api/v1/pos/catalog`.
