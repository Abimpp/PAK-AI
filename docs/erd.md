# PAK-AI — Entity Relationship Diagram (ERD)

> **Status:** Final Production Schema (*Single Source of Truth* — **18 Tabel Domain**) untuk platform **PAK-AI** (Backend Laravel 13 Web + REST API v1 & Mobile Flutter).
>
> **Optimasi Arsitektur (Tech League 2026):** Dirampingkan dari rancangan awal 19–20 tabel menjadi **18 tabel domain efisien** tanpa menghilangkan 1 pun fitur pada [docs/prd.md](prd.md):
> - Menghapus `restaurant_users` karena MVP memakai *Single Unified Role (`Owner`)* yang sudah direpresentasikan langsung oleh `restaurants.owner_id`.
> - Menggabungkan `ingredient_alternatives` ke dalam `ai_recommendations` (`type = 'ingredient'`, detail opsi & hasil Simulasi Skor 0–100 disimpan di `recommendation_data`) agar seluruh **3 Gerbang *Human-in-the-Loop*** memakai 1 mesin *approval* terpadu.
> - Menambahkan **`agent_execution_logs`** untuk transparansi *Task Decomposition & Tool Calling* serta kolom penunjang **5 Rumus Bisnis** (`waste_rate`, `quality_score`, `packaging_cost`, `batch_portions`, `labor_cost`, `overhead_cost`, `fixed_cost_monthly`, `target_margin`, `opening_cash_balance`).
> - Di luar 18 tabel domain ini, Laravel secara otomatis mengelola tabel sistem (`migrations`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, serta `personal_access_tokens` saat Sanctum diaktifkan).

---

## 1. Diagram ERD (Mermaid — 18 Tabel Domain)

```mermaid
erDiagram
    USERS ||--o{ RESTAURANTS : "memiliki"
    USERS ||--o{ CHAT_SESSIONS : "memulai"
    USERS ||--o{ AI_RECOMMENDATIONS : "meminta"
    USERS ||--o{ AGENT_EXECUTION_LOGS : "memicu"
    USERS ||--o{ SALES : "kasir_owner"
    USERS ||--o{ CASH_TRANSACTIONS : "mencatat"
    USERS |o--o{ PROMOTIONS : "menyetujui"

    RESTAURANTS ||--o{ CHAT_SESSIONS : "mempunyai"
    RESTAURANTS ||--o{ PROFIT_TARGETS : "menetapkan"
    RESTAURANTS ||--o{ AI_RECOMMENDATIONS : "menerima"
    RESTAURANTS ||--o{ AGENT_EXECUTION_LOGS : "merekam"
    RESTAURANTS ||--o{ CATEGORIES : "mempunyai"
    RESTAURANTS ||--o{ PRODUCTS : "menjual"
    RESTAURANTS ||--o{ INGREDIENTS : "mengelola"
    RESTAURANTS ||--o{ PROMOTIONS : "menawarkan"
    RESTAURANTS ||--o{ CASH_TRANSACTIONS : "membukukan"
    RESTAURANTS ||--o{ SALES : "menginput"

    CHAT_SESSIONS ||--o{ CHAT_MESSAGES : "berisi"
    CHAT_SESSIONS |o--o{ AI_RECOMMENDATIONS : "memicu"
    CHAT_SESSIONS |o--o{ AGENT_EXECUTION_LOGS : "jejak_tool"

    PROFIT_TARGETS |o--o{ AI_RECOMMENDATIONS : "acuan"

    AI_RECOMMENDATIONS |o--o{ PROMOTIONS : "mengusulkan"
    AI_RECOMMENDATIONS |o--o{ AGENT_EXECUTION_LOGS : "jejak_eksekusi"

    CATEGORIES |o--o{ PRODUCTS : "mengelompokkan"

    PRODUCTS ||--o{ RECIPES : "tersusun"
    PRODUCTS ||--o{ PROMOTION_DETAILS : "termasuk"
    PRODUCTS ||--o{ SALE_DETAILS : "terjual"

    INGREDIENTS ||--o{ RECIPES : "dipakai"
    INGREDIENTS ||--o{ INGREDIENT_PRICE_HISTORIES : "riwayat_harga"
    INGREDIENTS ||--o{ PURCHASE_DETAILS : "dibeli"

    PROMOTIONS ||--o{ PROMOTION_DETAILS : "berisi"
    PROMOTIONS |o--o{ SALE_DETAILS : "diterapkan"

    SALES ||--o{ SALE_DETAILS : "berisi"
    SALES ||--o| CASH_TRANSACTIONS : "kas_masuk"

    CASH_TRANSACTIONS ||--o{ PURCHASE_DETAILS : "rincian_belanja"

    USERS {
        uuid id PK
        varchar name
        varchar email UK
        varchar password
        datetime created_at
        datetime updated_at
    }

    RESTAURANTS {
        uuid id PK
        uuid owner_id FK
        varchar name
        text address
        varchar phone
        decimal opening_cash_balance "saldo awal kas"
        varchar qris_mode "local, gateway"
        text qris_static_payload "nullable: EMVCo statis warung"
        varchar qris_image_path "nullable: storage/qris/*"
        varchar payment_gateway_provider "default: midtrans"
        varchar payment_gateway_environment "sandbox, production"
        text payment_gateway_credentials "nullable: encrypted json"
        datetime created_at
        datetime updated_at
    }

    CATEGORIES {
        uuid id PK
        uuid restaurant_id FK
        varchar name
        datetime created_at
        datetime updated_at
    }

    PRODUCTS {
        uuid id PK
        uuid restaurant_id FK
        uuid category_id FK "nullable"
        varchar name
        text description "nullable"
        varchar image_url "nullable"
        decimal selling_price
        decimal packaging_cost
        int batch_portions "default 1"
        decimal labor_cost
        decimal overhead_cost
        decimal fixed_cost_monthly
        decimal target_margin "default 0.30"
        boolean is_active
        datetime deleted_at "soft delete"
    }

    INGREDIENTS {
        uuid id PK
        uuid restaurant_id FK
        varchar name
        varchar brand "nullable"
        varchar unit "gram, ml, pcs"
        decimal stock
        decimal minimum_stock
        decimal current_price
        decimal waste_rate "0.0000 - 0.9500"
        decimal quality_score "1.00 - 10.00"
        datetime deleted_at "soft delete"
    }

    RECIPES {
        uuid id PK
        uuid product_id FK
        uuid ingredient_id FK
        decimal quantity "per batch"
    }

    INGREDIENT_PRICE_HISTORIES {
        uuid id PK
        uuid ingredient_id FK
        decimal old_price "nullable"
        decimal price
        datetime recorded_at
    }

    PROFIT_TARGETS {
        uuid id PK
        uuid restaurant_id FK
        decimal target_amount
        date start_date
        date end_date
    }

    CHAT_SESSIONS {
        uuid id PK
        uuid restaurant_id FK
        uuid user_id FK
        varchar title
        datetime created_at
    }

    CHAT_MESSAGES {
        uuid id PK
        uuid session_id FK
        enum sender "user, ai"
        longtext message
        json metadata "nullable: widget/chart"
        datetime created_at
    }

    AI_RECOMMENDATIONS {
        uuid id PK
        uuid restaurant_id FK
        uuid user_id FK
        uuid session_id FK "nullable"
        uuid profit_target_id FK "nullable"
        enum type "bundling, ingredient, sales_strategy, price_adjustment"
        enum status "pending, approved, rejected, stale"
        varchar title
        text explanation
        decimal cost_snapshot "nullable: validasi stale"
        json recommendation_data "item bundle / simulasi skor 0-100 / harga saran"
        datetime created_at
    }

    AGENT_EXECUTION_LOGS {
        uuid id PK
        uuid restaurant_id FK
        uuid user_id FK "nullable"
        uuid session_id FK "nullable"
        uuid recommendation_id FK "nullable"
        varchar workflow_type "bundling, ingredient, strategy, chatbot"
        smallint step_order
        varchar tool_name
        json input_payload "nullable"
        json output_summary "nullable"
        enum status "success, fallback, error"
        int latency_ms
        datetime created_at
    }

    PROMOTIONS {
        uuid id PK
        uuid restaurant_id FK
        uuid recommendation_id FK "nullable"
        uuid approved_by FK "nullable"
        varchar name
        text description "nullable"
        enum type "bundling, discount, decoy"
        enum source "manual, ai"
        decimal promo_price
        enum status "pending, approved, rejected, ended"
        datetime start_date "nullable"
        datetime end_date "nullable"
    }

    PROMOTION_DETAILS {
        uuid id PK
        uuid promotion_id FK
        uuid product_id FK
        int quantity
        enum item_role "item, target, decoy"
    }

    SALES {
        uuid id PK
        uuid restaurant_id FK
        uuid cashier_id FK
        varchar invoice_number UK
        decimal total
        decimal discount
        decimal grand_total
        enum payment_method "cash, qris"
        varchar payment_provider "nullable: cash, qris_local, midtrans"
        varchar payment_reference UK "nullable: max 50 char Midtrans"
        varchar gateway_transaction_id "nullable, indexed"
        decimal paid_amount
        decimal change_amount
        enum status "pending, paid, void"
        varchar payment_status "pending, settled, expired, cancelled, failed"
        datetime payment_expires_at "nullable"
        datetime paid_at "nullable"
        datetime stock_deducted_at "nullable: guard idempoten"
        decimal estimated_mdr_fee "info metadata 0.7%"
        json payment_metadata "nullable: qr_string, attempt_history, late_webhook"
        text note "nullable"
        datetime transaction_date
    }

    SALE_DETAILS {
        uuid id PK
        uuid sale_id FK
        uuid product_id FK
        uuid promotion_id FK "nullable"
        int quantity
        decimal unit_price
        decimal unit_cost "snapshot HPP saat terjual"
        decimal subtotal
    }

    CASH_TRANSACTIONS {
        uuid id PK
        uuid restaurant_id FK
        uuid user_id FK
        uuid sale_id FK,UK "nullable, unique"
        enum type "in, out"
        varchar category "penjualan, modal, pinjaman, belanja_bahan, gaji, operasional, cicilan, prive, lainnya"
        text description "nullable"
        decimal amount
        enum status "posted, void"
        datetime transaction_date
    }

    PURCHASE_DETAILS {
        uuid id PK
        uuid cash_transaction_id FK
        uuid ingredient_id FK
        decimal quantity
        decimal unit_price
    }
```

---

## 2. Kelompok Domain (18 Tabel Efisien)

| Domain | Tabel | Jumlah | Fungsi Utama |
| :--- | :--- | :---: | :--- |
| **Tenant & Akun** | `users`, `restaurants` | **2** | Akun *Owner* (UUID) dan profil restoran (`owner_id`, `opening_cash_balance`). |
| **Menu, Resep & Inventori** | `categories`, `products`, `ingredients`, `recipes`, `ingredient_price_histories` | **5** | Katalog menu + biaya HPP/batch/TK/overhead/BEP, BOM resep, stok + susut + skor kualitas, dan histori harga bahan. |
| **POS & Arus Kas** | `sales`, `sale_details`, `cash_transactions`, `purchase_details` | **4** | Transaksi kasir multi-item, *snapshot* HPP (`unit_cost`), buku kas masuk/keluar berstatus audit (`posted/void`), dan rincian belanja bahan. |
| **Promo & Strategi Harga** | `promotions`, `promotion_details` | **2** | Promo manual maupun hasil *approval* AI (`bundling`, `discount`, `decoy`) beserta peran item (`item`, `target`, `decoy`). |
| **Target Laba & Agen AI** | `profit_targets`, `chat_sessions`, `chat_messages`, `ai_recommendations`, `agent_execution_logs` | **5** | Target laba, riwayat chatbot multi-sesi + *rich widget*, pusat 3 gerbang *approval* AI (cap-5 promo, alternatif bahan skor 0–100, harga saran), dan jejak *tool calling* Tech League. |

---

## 3. Aturan Domain & Invarian Skema

1. **Multi-Tenant (`restaurant_id`):** Seluruh query operasional wajib memakai *local scope* `forRestaurant($restaurantId)` melalui trait `BelongsToRestaurant`.
2. **Single Unified Role (`Owner`):** `restaurants.owner_id` dan `sales.cashier_id` keduanya menunjuk ke `users.id` milik *Owner* aktif.
3. **3 Gerbang *Human-in-the-Loop* Terpadu di `ai_recommendations`:**
   - **Promo Bundling / Decoy (`type = bundling | sales_strategy`):** Batas keras maksimal **5 slot `pending`** per restoran; saat `approved`, otomatis membuat `promotions` + `promotion_details`.
   - **Alternatif Bahan Baku (`type = ingredient`):** Menyimpan hasil **Simulasi Skor 0–100** pada `recommendation_data`; saat `approved`, memperbarui `recipes` pada produk terdampak.
   - **Penyesuaian Harga Saran (`type = price_adjustment`):** Menyimpan `cost_snapshot`; jika HPP berubah sebelum disetujui, status otomatis menjadi `stale`.
4. **Integritas Keuangan, Inventori & Pembayaran QRIS:**
   - `sale_details.unit_cost` wajib menyimpan *snapshot* HPP efektif saat transaksi terjadi.
   - `cash_transactions.sale_id` bersifat `nullable` dan `unique` (`null` untuk kas manual); saat `sales` yang sudah `paid` di-*void*, `cash_transactions.status` ikut menjadi `void` dan stok dipulihkan (hanya bila `stock_deducted_at != null`).
   - **Metode Pembayaran & *Idempotent Settlement*:** Sistem hanya mendukung `cash` dan `qris` (metode `transfer` dihapus penuh). Transaksi `qris` dimulai dengan status `pending` **tanpa** memotong stok atau mencatat kas. Stok & `cash_transactions` baru dicatat tepat 1× saat berpindah `pending → paid` (`DB::transaction` + `lockForUpdate()` + `stock_deducted_at`).
   - **Void Internal QRIS & MDR:** Void pada transaksi QRIS yang sudah `paid` hanya membatalkan pembukuan internal (pengembalian dana ke pembeli manual/tunai; `payment_status` tetap `settled`). Estimasi MDR `0,7%` (Midtrans) disimpan di `estimated_mdr_fee` sebagai metadata informasional tanpa mengubah `grand_total`, HPP, atau Buku Arus Kas.
