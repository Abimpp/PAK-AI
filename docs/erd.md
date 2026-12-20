# PAK-AI — Entity Relationship Diagram (ERD)

> **Status:** Target Database Schema (*Single Source of Truth*) untuk platform **PAK-AI** (Backend Laravel 13 & Mobile Flutter).
>
> **Catatan Codebase:** Migrasi awal di `backend/database/migrations/` saat ini masih menggunakan skema prototipe `cj_*` (integer ID, single-tenant). Saat membangun fitur baru atau melakukan migrasi ke skema penuh multi-UMKM, jadikan dokumen ini sebagai acuan utama.

---

## 1. Diagram ERD (Mermaid)

```mermaid
erDiagram
    USERS ||--o{ RESTAURANTS : "memiliki"
    USERS ||--o{ RESTAURANT_USERS : "bertugas"
    USERS ||--o{ CHAT_SESSIONS : "memulai"
    USERS ||--o{ AI_RECOMMENDATIONS : "meminta"
    USERS ||--o{ SALES : "kasir"
    USERS ||--o{ CASH_TRANSACTIONS : "mencatat"
    USERS |o--o{ PROMOTIONS : "menyetujui"

    RESTAURANTS ||--o{ RESTAURANT_USERS : "mempekerjakan"
    RESTAURANTS ||--o{ CHAT_SESSIONS : "mempunyai"
    RESTAURANTS ||--o{ PROFIT_TARGETS : "menetapkan"
    RESTAURANTS ||--o{ AI_RECOMMENDATIONS : "menerima"
    RESTAURANTS ||--o{ CATEGORIES : "mempunyai"
    RESTAURANTS ||--o{ PRODUCTS : "menjual"
    RESTAURANTS ||--o{ INGREDIENTS : "mengelola"
    RESTAURANTS ||--o{ PROMOTIONS : "menawarkan"
    RESTAURANTS ||--o{ CASH_TRANSACTIONS : "membukukan"
    RESTAURANTS ||--o{ SALES : "menginput"

    CHAT_SESSIONS ||--o{ CHAT_MESSAGES : "berisi"
    CHAT_SESSIONS |o--o{ AI_RECOMMENDATIONS : "memicu"

    PROFIT_TARGETS |o--o{ AI_RECOMMENDATIONS : "acuan"

    AI_RECOMMENDATIONS |o--o{ PROMOTIONS : "mengusulkan"
    AI_RECOMMENDATIONS ||--o{ INGREDIENT_ALTERNATIVES : "menyarankan"

    CATEGORIES ||--o{ PRODUCTS : "mengelompokkan"

    PRODUCTS ||--o{ RECIPES : "tersusun"
    PRODUCTS ||--o{ PROMOTION_DETAILS : "termasuk"
    PRODUCTS ||--o{ SALE_DETAILS : "terjual"

    INGREDIENTS ||--o{ RECIPES : "dipakai"
    INGREDIENTS ||--o{ INGREDIENT_ALTERNATIVES : "digantikan"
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
    }

    RESTAURANTS {
        uuid id PK
        uuid owner_id FK
        varchar name
        text address
        varchar phone
    }

    RESTAURANT_USERS {
        uuid id PK
        uuid restaurant_id FK
        uuid user_id FK
        enum role "owner, cashier"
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
        text message
        datetime created_at
    }

    PROFIT_TARGETS {
        uuid id PK
        uuid restaurant_id FK
        decimal target_amount
        date start_date
        date end_date
    }

    AI_RECOMMENDATIONS {
        uuid id PK
        uuid restaurant_id FK
        uuid user_id FK
        uuid session_id FK "nullable"
        uuid profit_target_id FK "nullable"
        enum type "ingredient, sales_strategy, bundling"
        varchar title
        text explanation
        json recommendation_data
        datetime created_at
    }

    CATEGORIES {
        uuid id PK
        uuid restaurant_id FK
        varchar name
    }

    PRODUCTS {
        uuid id PK
        uuid restaurant_id FK
        uuid category_id FK
        varchar name
        text description
        decimal selling_price
        boolean is_active
    }

    INGREDIENTS {
        uuid id PK
        uuid restaurant_id FK
        varchar name
        varchar unit
        decimal stock
        decimal minimum_stock
        decimal current_price
    }

    RECIPES {
        uuid id PK
        uuid product_id FK
        uuid ingredient_id FK
        decimal quantity
    }

    INGREDIENT_PRICE_HISTORIES {
        uuid id PK
        uuid ingredient_id FK
        decimal price
        datetime recorded_at
    }

    INGREDIENT_ALTERNATIVES {
        uuid id PK
        uuid recommendation_id FK
        uuid ingredient_id FK
        varchar alternative_name
        decimal estimated_price
        varchar unit
        text reason
        enum status "pending, approved, rejected"
    }

    PROMOTIONS {
        uuid id PK
        uuid restaurant_id FK
        uuid recommendation_id FK "nullable"
        uuid approved_by FK "nullable"
        varchar name
        enum type "bundling, discount, decoy"
        enum source "manual, ai"
        decimal promo_price
        enum status "pending, approved, rejected, ended"
        datetime start_date
        datetime end_date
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
        enum payment_method "cash, qris, transfer"
        decimal paid_amount
        decimal change_amount
        enum status "paid, void"
        datetime transaction_date
    }

    SALE_DETAILS {
        uuid id PK
        uuid sale_id FK
        uuid product_id FK
        uuid promotion_id FK "nullable"
        int quantity
        decimal unit_price
        decimal unit_cost "HPP saat terjual"
        decimal subtotal
    }

    CASH_TRANSACTIONS {
        uuid id PK
        uuid restaurant_id FK
        uuid user_id FK
        uuid sale_id FK,UK "nullable, unique"
        enum type "in, out"
        varchar category
        text description
        decimal amount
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

## 2. Kelompok Domain (19 Tabel)

| Domain | Tabel | Fungsi Utama |
| :--- | :--- | :--- |
| **Tenant & Akun** | `users`, `restaurants`, `restaurant_users` | Manajemen pemilik UMKM dan ruang lingkup restoran (`restaurant_id`). |
| **Menu, Resep & Inventori** | `categories`, `products`, `ingredients`, `recipes`, `ingredient_price_histories` | Katalog menu, BOM resep untuk hitung HPP, stok & batas minimum, serta histori fluktuasi harga bahan. |
| **POS & Arus Kas** | `sales`, `sale_details`, `cash_transactions`, `purchase_details` | Transaksi kasir multi-item, snapshot HPP saat terjual (`unit_cost`), buku kas masuk/keluar, dan rincian belanja bahan baku. |
| **Promo & Strategi Harga** | `promotions`, `promotion_details` | Promo manual maupun usulan AI (`bundling`, `discount`, `decoy`) beserta peran item (`item`, `target`, `decoy`). |
| **Asisten AI & Target Laba** | `profit_targets`, `chat_sessions`, `chat_messages`, `ai_recommendations`, `ingredient_alternatives` | Target laba, riwayat chatbot AI, pusat rekomendasi AI, dan alternatif bahan baku dengan approval owner. |

---

## 3. Aturan Domain & Catatan Implementasi

Saat mengimplementasikan migrasi Laravel, model Eloquent, API, atau fitur Flutter dari ERD ini, perhatikan ketentuan berikut (mengacu pada `GEMINI.md`):

1. **Multi-Tenant (`restaurant_id`):** Seluruh query operasional (menu, kategori, bahan baku, penjualan, kas, target laba, promo, chat, rekomendasi AI) wajib di-scope berdasarkan `restaurant_id`.
2. **Single Unified Role (`Owner`) di MVP:**
   - Meskipun tabel `restaurant_users` (`owner, cashier`) dan kolom `sales.cashier_id` disiapkan di ERD sebagai *future-proofing*, cakupan saat ini menggabungkan peran Owner dan Kasir menjadi satu role **`Owner`**.
   - Jangan membuat UI manajemen staf/kasir atau filter kasir kecuali diminta secara eksplisit; isi `sales.cashier_id` dengan ID `Owner` yang aktif.
3. **Alur Approval AI (Maksimal 5 Pending):**
   - Promo (`promotions` dengan `source = 'ai'`) dan alternatif bahan (`ingredient_alternatives`) **tidak pernah aktif otomatis** — wajib melalui persetujuan Owner (`status: pending -> approved / rejected`).
   - Rekomendasi AI pending dibatasi **maksimal 5 item** per restoran. Saat implementasi migrasi, pertimbangkan menambahkan kolom `status` (`pending, approved, rejected`) pada `ai_recommendations` agar batas cap-5 mudah ditegakkan untuk semua tipe rekomendasi termasuk `sales_strategy`.
4. **Integritas Keuangan & Inventori:**
   - `sale_details.unit_cost` wajib menyimpan snapshot HPP pada saat transaksi terjadi agar laporan margin historis tidak berubah saat harga bahan baku diperbarui.
   - `cash_transactions.sale_id` bersifat `nullable` dan `unique`: terisi untuk kas masuk otomatis dari POS, dan `null` untuk pencatatan kas masuk/keluar manual (seperti belanja bahan yang dirinci di `purchase_details`).
   - Saat implementasi migrasi Laravel, pertimbangkan menambahkan `updated_at` (`timestamps()`), soft delete (`deleted_at`) untuk `products` dan `ingredients`, serta `status` (`posted, void`) pada `cash_transactions` untuk sinkronisasi saat transaksi `sales` di-void.
