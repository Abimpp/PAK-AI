# PAK-AI — Kontrak REST API v1 (Flutter Mobile Integration Guide)

> **Versi API:** `v1`  
> **Base URL (Lokal):** `http://localhost:8000/api/v1` (atau `http://10.0.2.2:8000/api/v1` untuk Android Emulator)  
> **Autentikasi:** Laravel Sanctum **Bearer Token** (multi-device per `device_name`, token persisten sampai `logout`)  
> **Zona Waktu & Format:** Tanggal dalam format **ISO-8601 (`Asia/Jakarta`)**, seluruh nilai uang & kuantitas dikirim sebagai angka mentah (`int`/`float`), dan `image_url` selalu berupa **URL absolut**.

---

## 1. Standar Header, Response Envelope & Error

### Request Headers
```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer <sanctum_plain_text_token>
```
Untuk endpoint upload foto produk (`POST /products` atau `POST /products/{product}` dengan `_method=PUT`), gunakan `Content-Type: multipart/form-data`.

### Success Response (Single / List Non-Paginasi)
```json
{
  "message": "OK",
  "data": {},
  "meta": {}
}
```
*(Key `meta` hanya disertakan bila endpoint memiliki metadata tambahan seperti `quota`, `alerts`, `summary`, atau `stock_warnings`.)*

### Success Response (Paginasi)
Digunakan pada `/sales`, `/cash-transactions`, dan `/ai/execution-logs` (`per_page` default `15`, maks `100`):
```json
{
  "message": "OK",
  "data": [],
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 3,
    "per_page": 15,
    "to": 15,
    "total": 42
  },
  "links": {
    "first": "http://localhost:8000/api/v1/sales?page=1",
    "last": "http://localhost:8000/api/v1/sales?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/v1/sales?page=2"
  }
}
```

### Error Status Codes
| Status | Arti |
| :--- | :--- |
| `401` | Token tidak dikirim, tidak valid, atau sudah di-logout. |
| `403` | Akses ditolak (lintas tenant `restaurant_id`). |
| `404` | Resource tidak ditemukan. |
| `422` | Validasi gagal atau aturan bisnis menolak aksi (pesan Bahasa Indonesia pada `errors`). |
| `429` | Rate limit terlampaui. |

---

## 2. Rate Limiting

| Grup Limiter | Batas | Key | Endpoint |
| :--- | :--- | :--- | :--- |
| `api-auth` | **10 req/menit** | `email\|ip` | `POST /auth/login`, `POST /auth/register` |
| `api-ai` | **20 req/menit** | `user_id\|ip` | `POST /ai/bundling/generate`, `POST /ai/ingredients/analyze`, `POST /chat-sessions/{session}/messages`, `POST /chat/queue-bundle` |
| `api-general` | **120 req/menit** | `user_id\|ip` | Seluruh endpoint terautentikasi lainnya |
| `api-webhook` | **120 req/menit** | `ip` | `POST /webhooks/midtrans` (publik stateless, diverifikasi SHA-512) |

---

## 3. Daftar Lengkap Endpoint (`/api/v1`)

### Auth, Akun & Restoran
| Method | Path | Keterangan |
| :--- | :--- | :--- |
| `POST` | `/auth/login` | Login Owner (`email`, `password`, `device_name?`) → `token`, `token_type`, `user`, `restaurant`. |
| `POST` | `/auth/register` | Daftar Owner + auto buat restoran (`name`, `email`, `password`, `password_confirmation`, `restaurant_name?`, `phone?`, `address?`, `device_name?`). |
| `POST` | `/auth/logout` | Cabut **token perangkat aktif saja** (`currentAccessToken`). |
| `GET` | `/auth/me` | Profil Owner & restoran aktif. |
| `PUT` | `/auth/profile` | Update `name` dan `email`. |
| `PUT` | `/auth/password` | Ganti kata sandi (`current_password`, `password`, `password_confirmation`). |
| `GET` | `/restaurant` | Profil restoran aktif (`opening_cash_balance`, `payment_settings` aman tanpa raw secret). |
| `PUT` | `/restaurant` | Update profil restoran & saldo awal kas. |
| `GET` | `/restaurant/payment-settings` | Ringkasan pengaturan QRIS restoran (`qris_mode`, `badge_label`, `server_key_masked`, `webhook_url`, dll.). |
| `PUT\|PATCH\|POST` | `/restaurant/payment-settings` | Simpan pengaturan QRIS lokal (payload EMVCo / multipart `qris_image` JPG/PNG/WebP maks. 2 MB) atau kredensial Midtrans terenkripsi (dukung `POST` + `_method=PUT` untuk multipart). |
| `POST` | `/restaurant/payment-settings/test-connection` | Uji koneksi Midtrans (mendukung draft `midtrans_server_key` sebelum disimpan). |
| `GET` | `/dashboard` | Ringkasan KPI, grafik 30 hari, highlight AI, best/worst seller, peringatan bahan, & transaksi terbaru. Query: `period=today\|7d\|month\|custom`, `start_date`, `end_date`. |

### POS, Penjualan, Pembayaran QRIS & Arus Kas
| Method | Path | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/pos/catalog` | Agregat 1 request untuk kasir: `categories`, `products` aktif, `promotions` aktif, `payment_methods` (`cash`, `qris`), dan `qris_config`. |
| `GET` | `/sales` | Riwayat penjualan terpaginasi. Query: `q`, `status=all\|pending\|paid\|void`, `start_date`, `end_date`, `per_page`. |
| `POST` | `/sales` | Checkout multi-item & promo bundling (`201`). `cash` langsung `paid`; `qris` membuat tagihan `pending` (charge Midtrans sebelum insert DB). Mengembalikan `meta.stock_warnings` & `meta.restaurant`. |
| `GET` | `/sales/{sale}` | Detail nota transaksi beserta objek `payment` (`403` lintas tenant). |
| `GET` | `/sales/{sale}/payment-status` | Polling & sinkronisasi status pembayaran QRIS (otomatis *settle* idempoten bila `settlement`). |
| `POST` | `/sales/{sale}/confirm-payment` | Konfirmasi manual lunas untuk mode **QRIS Warung (Lokal)**. |
| `POST` | `/sales/{sale}/simulate-payment` | Simulasi bayar lunas khusus mode **Midtrans Sandbox** (`403` di Live/Warung). |
| `POST` | `/sales/{sale}/switch-cash` | Alihkan tagihan `pending` QRIS ke `Tunai` (`paid_amount`). |
| `POST` | `/sales/{sale}/cancel` | Batalkan tagihan `pending` (tanpa memulihkan stok / mencatat kas). |
| `POST` | `/sales/{sale}/regenerate-qris` | Buat ulang kode QRIS (`{inv}-R{n}` maks. 50 char) untuk tagihan `pending`/`expired`. |
| `POST` | `/sales/{sale}/void` | Batalkan transaksi (`reason?`); `pending` → cancel tanpa stok/kas, `paid` QRIS → void internal + pulihkan stok. |
| `POST` | `/webhooks/midtrans` | Endpoint webhook publik stateless (tanpa Sanctum/CSRF, rate limit `api-webhook`, wajib verifikasi signature `SHA-512` `hash_equals`). |
| `GET` | `/cash-transactions` | Buku arus kas terpaginasi + `meta.summary`. Query: `q`, `type=all\|in\|out`, `category`, `start_date`, `end_date`, `per_page`. |
| `POST` | `/cash-transactions` | Catat kas masuk/keluar manual (`sale_id = null`) + opsional `purchase_items` auto-restock & histori harga. |
| `POST` | `/cash-transactions/{cashTransaction}/void` | Void catatan kas manual (kas POS wajib void via `/sales/{sale}/void`). |

### Kategori, Produk, Resep & Bahan Baku
| Method | Path | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/categories` | List kategori beserta `products_count`. |
| `POST` | `/categories` | Tambah kategori (`name`). |
| `PUT` | `/categories/{category}` | Ubah nama kategori. |
| `DELETE` | `/categories/{category}` | Hapus kategori (tolak `422` bila masih memiliki produk). |
| `GET` | `/products` | List produk + `hpp_metrics` & `recipes`. Query: `q`, `category_id`, `is_active`. |
| `POST` | `/products` | Tambah produk (dukung multipart `photo` maks. 2 MB). |
| `GET` | `/products/{product}` | Detail produk beserta HPP & resep. |
| `PUT\|PATCH` | `/products/{product}` | Update produk (JSON murni atau `POST` multipart dengan `_method=PUT`). |
| `PATCH` | `/products/{product}/toggle` | Toggle status aktif/nonaktif produk. |
| `PUT` | `/products/{product}/recipes` | Ganti komposisi BOM resep (`recipes: [{ingredient_id, quantity}]`), merge duplikat & hitung ulang HPP. |
| `DELETE` | `/products/{product}` | Soft delete produk. |
| `GET` | `/ingredients` | List bahan baku + `price_histories` & `meta.alerts`. Query: `q`, `filter=all\|alerts`. |
| `POST` | `/ingredients` | Tambah bahan dengan konversi satuan pintar (`input_unit` → `unit` dasar). |
| `GET` | `/ingredients/{ingredient}` | Detail bahan baku + riwayat harga & produk terdampak. |
| `PUT` | `/ingredients/{ingredient}` | Update profil bahan (nama, merek, batas minimum, susut, skor kualitas). |
| `DELETE` | `/ingredients/{ingredient}` | Soft delete bahan (tolak `422` bila masih dipakai di resep). |
| `POST` | `/ingredients/{ingredient}/stock-price` | Update stok (`stock_delta`) dan/atau harga terbaru (`new_price`) dengan `input_unit`. |
| `POST` | `/ingredients/{ingredient}/adjust-stock` | Koreksi stok fisik (*stock opname*) (`actual_stock`, `input_unit?`). |

### Promo & Target Profit
| Method | Path | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/promotions` | List promo + `meta.counts` & `meta.ai_quota`. Query: `status=all\|active\|scheduled\|ended`, `source=all\|ai\|manual`. |
| `POST` | `/promotions` | Buat promo manual (langsung `approved`). |
| `GET` | `/promotions/{promotion}` | Detail promo beserta item. |
| `PUT` | `/promotions/{promotion}` | Perbarui promo & itemnya. |
| `PATCH` | `/promotions/{promotion}/toggle` | Toggle `approved` ↔ `ended`. |
| `DELETE` | `/promotions/{promotion}` | Hapus promo. |
| `GET` | `/profit-targets` | Target aktif terbaru (`active_target`) dan riwayat (`history`). |
| `POST` | `/profit-targets` | Buat (`201`) atau perbarui (`200`) target profit aktif (`target_amount`, `start_date`, `end_date`). |

### Agentic AI & AI Business Chatbot
| Method | Path | Keterangan |
| :--- | :--- | :--- |
| `GET` | `/ai/recommendations` | List rekomendasi + `meta.quota` & `meta.counts`. Query: `type=promo\|bundling\|sales_strategy\|ingredient\|price_adjustment\|all`, `status=pending\|approved\|rejected\|stale\|all`, `product_id`, `w_cost` (10–90 untuk `live_simulation`). |
| `POST` | `/ai/bundling/generate` | Generate 1 usulan bundling AI (rate limit `api-ai`, hard cap **5 slot pending**). |
| `POST` | `/ai/recommendations/{recommendation}/approve` | Setujui promo bundling/strategi (opsional overrides `title`, `promo_price`, `start_date`, `end_date`) → aktif di `promotions`. |
| `POST` | `/ai/recommendations/{recommendation}/reject` | Tolak rekomendasi dan bebaskan slot pending. |
| `POST` | `/ai/ingredients/analyze` | Analisis ulang alternatif bahan baku (rate limit `api-ai`, body opsional `w_cost` 10–90). |
| `POST` | `/ai/ingredients/{recommendation}/apply` | Terapkan alternatif bahan ke resep (`product_ids?`). |
| `GET` | `/ai/strategy` | Data Target Profit, 3-Tier Decoy, Happy Hour jam sepi, Harga Saran + `recent_logs`. |
| `POST` | `/ai/strategy/apply-bundle` | Setujui paket bundling/decoy strategi → langsung aktif di `promotions`. |
| `POST` | `/ai/strategy/apply-price/{product}` | Terapkan Harga Saran baru (dengan **stale-check HPP >5%** → `422`). |
| `GET` | `/ai/execution-logs` | Jejak eksekusi *tool calling* agen AI terpaginasi. Query: `workflow_type`, `status`, `per_page`. |
| `GET` | `/chat-sessions` | List sesi chatbot milik restoran beserta `messages_count`. |
| `POST` | `/chat-sessions` | Buat sesi percakapan baru (`title?`). |
| `DELETE` | `/chat-sessions/{session}` | Hapus sesi percakapan. |
| `GET` | `/chat-sessions/{session}/messages` | Seluruh pesan pada sesi + `meta.quota`. |
| `POST` | `/chat-sessions/{session}/messages` | Kirim pesan ke AI Chatbot (`message`, rate limit `api-ai`). |
| `POST` | `/chat/queue-bundle` | Antrekan usulan bundling AI dari layar chatbot (rate limit `api-ai`, hard cap `5/5`). |

---

## 4. Contoh Payload Request Penting

### Login (`POST /api/v1/auth/login`)
```json
{
  "email": "beni@gmail.com",
  "password": "password123",
  "device_name": "flutter-android-beni"
}
```

### Checkout POS (`POST /api/v1/sales`)
```json
{
  "items": [
    { "product_id": "<uuid-ayam-geprek>", "quantity": 2 }
  ],
  "promotions": [
    { "promotion_id": "<uuid-paket-hemat>", "quantity": 1 }
  ],
  "payment_method": "cash",
  "discount": 2000,
  "paid_amount": 100000,
  "note": "Level pedas 2"
}
```

### Update Produk dengan Foto (`POST /api/v1/products/{product}`)
Gunakan `multipart/form-data`:
```text
_method=PUT
name=Ayam Geprek Sambal Matah
category_id=<uuid-kategori>
selling_price=24000
packaging_cost=1500
batch_portions=1
target_margin_percent=35
photo=@geprek.jpg
```

### Setujui Rekomendasi Bundling (`POST /api/v1/ai/recommendations/{id}/approve`)
```json
{
  "title": "Paket Hemat Malam Mas Beni",
  "promo_price": 23500,
  "start_date": "2026-12-29",
  "end_date": "2027-01-29"
}
```
