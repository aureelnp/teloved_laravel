I’m# Dokumentasi Proyek & Daftar CRUD — TELOVED

Dokumentasi ini merangkum arsitektur proyek **TELOVED** (Platform Marketplace Preloved Berbasis Web), daftar **CRUD yang sudah diimplementasikan**, serta rancangan pembagian **9 CRUD terhubung database MySQL** untuk **3 anggota tim** (masing-masing **3 CRUD**) yang diselaraskan dengan alur bisnis dan kebutuhan pada dokumen `SRS_TELOVED.docx` (Versi 1.3).

---

## 1. Gambaran Umum Proyek Saat Ini

- **Nama Aplikasi**: TELOVED (`teloved_laravel`)
- **Framework & Tech Stack**: Laravel 13 (PHP 8.5), MySQL (`laravel_teloved`), Vite + Tailwind CSS v4, Blade + Modular Vanilla JS (`resources/js/`)
- **Pola Arsitektur**: RESTful API (`/api/*`) + Frontend Web Views (`/categories`, `/products`, `/users`)
- **Aktor Sistem (sesuai SRS)**:
  1. **Buyer** — Menjelajahi katalog, mengelola wishlist, melakukan checkout & pembayaran, memantau pesanan, memberi rating/review, dan chat dengan Seller.
  2. **Seller** — Mengajukan & mengelola produk preloved, memproses pesanan masuk, dan membalas chat Buyer.
  3. **Admin** — Memoderasi produk (termasuk verifikasi video & nomor seri produk elektronik), mengelola kategori, dan mengelola/memblokir pengguna.

---

## 2. List CRUD yang Sudah Dijalankan di Project Ini

Berdasarkan analisis pada `routes/api.php`, `routes/web.php`, `database/migrations/`, `app/Http/Controllers/`, dan `resources/views/`, saat ini sudah terdapat **3 modul CRUD** yang berjalan penuh dan terhubung dengan database MySQL:

| No | Nama CRUD | Tabel Database | Endpoint API | Halaman Frontend | Controller & Validasi | Status Saat Ini |
| :-: | :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | **CRUD Users** | `users` | `/api/users` (`GET, POST, PUT/PATCH, DELETE`) | `/users` (`users/index.blade.php`) | `UserController`, `StoreUserRequest`, `UpdateUserRequest` | Berjalan (Perlu penyesuaian kolom `role` & `status` akun sesuai SRS UC-01, UC-16) |
| 2 | **CRUD Categories** | `categories` | `/api/categories` (`GET, POST, PUT/PATCH, DELETE`) | `/categories` (`categories/index.blade.php`) | `CategoryController`, `StoreCategoryRequest`, `UpdateCategoryRequest` | Berjalan (Perlu penyesuaian flag `is_electronic` sesuai SRS UC-15) |
| 3 | **CRUD Products** | `products` | `/api/products` (`GET, POST, PUT/PATCH, DELETE`) | `/products` (`products/index.blade.php`) | `ProductController`, `StoreProductRequest`, `UpdateProductRequest` | Berjalan (Perlu penyesuaian atribut moderasi, kondisi, video, & nomor seri sesuai SRS UC-11, UC-12, UC-14) |

### Detail Skema Database yang Sudah Ada
1. **`users`**: `id`, `name`, `email` (unique), `email_verified_at`, `password` (hashed), `remember_token`, `timestamps`.
2. **`categories`**: `id`, `name` (unique), `slug` (unique), `description`, `is_active`, `timestamps`.
3. **`products`**: `id`, `user_id` (FK -> `users.id`), `category_id` (FK -> `categories.id`), `name`, `slug` (unique), `description`, `price` (decimal 12,2), `stock` (unsigned integer), `is_active`, `timestamps`.

> **Hasil Pengujian Existing**: Seluruh endpoint dan tampilan frontend dari 3 CRUD di atas sudah teruji melalui PHPUnit (`CategoryCrudTest`, `ProductCrudTest`, `UserCrudTest`, `ModelRelationshipTest`, `FrontendPagesTest`).

---

## 3. Analisis Gap & Keselarasan dengan Flow `SRS_TELOVED.docx`

Dalam dokumen `SRS_TELOVED.docx` terdapat **17 Use Case (UC-01 s.d. UC-17)** dengan alur proses bisnis **To-Be** sebagai berikut:

1. **Autentikasi & Profil (UC-01, UC-02, UC-03, UC-16)**: Pengguna mendaftar sebagai **Buyer** atau **Seller**, login sesuai role, memperbarui profil, dan Admin dapat memblokir/mengaktifkan akun.
2. **Katalog, Kategori & Moderasi Produk (UC-04, UC-11, UC-12, UC-14, UC-15)**:
   - Admin mengelola kategori (termasuk penanda kategori elektronik).
   - Seller mengajukan produk beserta **foto**, **video**, dan **nomor seri** (khusus elektronik) dengan status awal `Pending`.
   - Admin memoderasi produk (`Pending` → `Approved` / `Rejected` / `Inactive`).
   - Buyer menjelajahi produk berstatus `Approved` dengan pencarian, filter, dan pengurutan.
3. **Wishlist, Checkout & Pembayaran (UC-05, UC-06, UC-07, UC-08, UC-13)**:
   - Buyer menyimpan produk ke **Wishlist** (tanpa duplikasi).
   - Buyer melakukan **Checkout** (1 jenis produk dari 1 Seller) → sistem membuat **Pesanan** (`Pending`) + **Detail Pesanan** dan **mereservasi stok**.
   - Buyer melakukan **Pembayaran** (Transfer / QRIS / E-Wallet) → jika berhasil (`Paid`), Seller memproses pesanan (`Paid` → `Processing` → `Shipped` → `Delivered`), dan Buyer mengonfirmasi selesai (`Completed`). Jika gagal/kedaluwarsa/dibatalkan, stok dikembalikan.
4. **Trust & Komunikasi (UC-09, UC-10, UC-17)**:
   - Buyer memberikan **Rating (1–5) & Review** setelah pesanan `Completed` (1x per item pesanan).
   - Buyer & Seller berkomunikasi melalui fitur **Chat** (Percakapan & Pesan).
   - Dashboard ringkasan menyesuaikan role (Buyer, Seller, Admin).

---

## 4. Rancangan Pembagian 9 CRUD Terhubung Database (3 Anggota × 3 CRUD)

Untuk memenuhi target **9 CRUD terhubung database** yang terbagi rata untuk **3 anggota kelompok** (masing-masing **3 CRUD**), seluruh entitas inti dari SRS dikelompokkan menjadi 9 modul CRUD berikut (3 modul existing yang disempurnakan + 6 modul baru):

---

### Anggota 1: Harits (`607012500069`)
**Fokus Modul**: *Core Master Data, Role Pengguna, Kategori & Moderasi Produk*

| No | Nama CRUD | Tabel Database | Relasi Database | Alur & Aturan Bisnis (Sesuai SRS) |
| :-: | :--- | :--- | :--- | :--- |
| **1** | **CRUD Users & Manajemen Akun** *(Existing + Update)* | `users` | `hasMany(Product, Order, Wishlist, Review)` | - **UC-01, UC-02, UC-03, UC-16**<br>- Menambahkan kolom `role` (`buyer`, `seller`, `admin`) dan `status` (`active`, `blocked`).<br>- Validasi email unik, hash password, serta fitur Admin untuk memblokir/mengaktifkan kembali akun. |
| **2** | **CRUD Categories** *(Existing + Update)* | `categories` | `hasMany(Product)` | - **UC-15**<br>- Menambahkan kolom `is_electronic` (boolean) untuk menandai kategori elektronik.<br>- Validasi nama & slug unik; kategori yang masih memiliki produk tidak dapat dihapus permanen. |
| **3** | **CRUD Products & Moderasi** *(Existing + Update)* | `products` | `belongsTo(User, Category)`, `hasMany(ProductPhoto, Review)` | - **UC-04, UC-11, UC-12, UC-14**<br>- Menambahkan kolom `moderation_status` (`pending`, `approved`, `rejected`, `inactive`), `video_url`, `serial_number` (wajib jika kategori elektronik), dan `rejection_reason`.<br>- Harga minimal `0`, stok minimal `0`. Produk dengan riwayat transaksi dinonaktifkan (`inactive`), bukan dihapus permanen. |

---

### Anggota 2: Aurellia Novitri Putri Rianto (`607012500034`)
**Fokus Modul**: *Buyer Experience, Transaksi Pesanan & Pembayaran*

| No | Nama CRUD | Tabel Database | Relasi Database | Alur & Aturan Bisnis (Sesuai SRS) |
| :-: | :--- | :--- | :--- | :--- |
| **4** | **CRUD Wishlist** *(Baru)* | `wishlists` | `belongsTo(User)`, `belongsTo(Product)` | - **UC-05**<br>- Buyer dapat menambah produk ke wishlist, melihat daftar wishlist pribadi, dan menghapusnya.<br>- Validasi unique constraint `(user_id, product_id)` agar tidak terjadi duplikasi produk yang sama. |
| **5** | **CRUD Orders & Order Details** *(Baru)* | `orders`, `order_details` | `belongsTo(User as buyer)`, `belongsTo(User as seller)`, `hasMany(OrderDetail)`, `hasOne(Payment)` | - **UC-06, UC-08, UC-13**<br>- Checkout menyimpan header pesanan (`orders`: alamat, total, status `pending`, `expired_at`) dan item (`order_details`: `product_id`, `quantity`, `price`) dalam **1 database transaction** sekaligus mengurangi stok produk (reservasi stok).<br>- Pembatalan saat `pending` mengembalikan stok. Seller memperbarui status berurutan: `paid` → `processing` → `shipped` → `delivered`, lalu Buyer konfirmasi `completed`. |
| **6** | **CRUD Payments** *(Baru)* | `payments` | `belongsTo(Order)` | - **UC-07**<br>- Mencatat transaksi pembayaran per pesanan (`method`: `transfer`, `qris`, `e_wallet`, `payment_status`: `pending`, `paid`, `failed`, `amount`, `paid_at`).<br>- Satu pesanan maksimal memiliki 1 record pembayaran aktif. Memvalidasi apakah pesanan belum kedaluwarsa sebelum mengubah status pesanan menjadi `paid`. |

---

### Anggota 3: Al Farezi Basir (`607012500036`)
**Fokus Modul**: *Media Produk, Kepercayaan (Review) & Komunikasi (Chat)*

| No | Nama CRUD | Tabel Database | Relasi Database | Alur & Aturan Bisnis (Sesuai SRS) |
| :-: | :--- | :--- | :--- | :--- |
| **7** | **CRUD Product Photos** *(Baru)* | `product_photos` | `belongsTo(Product)` | - **UC-11, UC-12, UC-14**<br>- Mengelola galeri multi-foto untuk setiap produk preloved (`product_id`, `photo_path`, `is_primary`, `sort_order`).<br>- Memudahkan Seller mengunggah/mengganti foto produk dan Admin memeriksa detail visual saat moderasi. |
| **8** | **CRUD Reviews & Ratings** *(Baru)* | `reviews` | `belongsTo(User)`, `belongsTo(Product)`, `belongsTo(Order)` | - **UC-09**<br>- Buyer memberikan `rating` (integer 1–5) dan `comment` terhadap produk.<br>- Validasi ketat: hanya dapat dibuat jika status pesanan `completed`, dan dicegah agar tidak ada ulasan ganda untuk `(user_id, order_id, product_id)`. |
| **9** | **CRUD Chats (Conversations & Messages)** *(Baru)* | `conversations`, `messages` | `conversations` (`buyer_id`, `seller_id`, `product_id`), `messages` (`conversation_id`, `sender_id`, `body`, `read_at`) | - **UC-10**<br>- Buyer memulai percakapan dengan Seller dari halaman produk (`conversations`), lalu mengirim/membaca pesan (`messages`).<br>- Validasi kepemilikan: hanya `buyer_id` dan `seller_id` yang terlibat yang dapat membaca atau membalas pesan pada percakapan tersebut. |

---

## 5. Ringkasan Peta Relasi Database (9 Modul CRUD)

```text
users (1) ──< products (N) ──< product_photos (N)
  │               │
  │               ├──< wishlists (N) >── users (1)
  │               ├──< reviews (N) >──── orders (1)
  │               └──< order_details (N) >── orders (1) ── payments (1)
  │
  └──< conversations (N) ──< messages (N)
```

---

## 6. Catatan Implementasi Lanjutan (Roadmap Pengembangan)

1. **Tahap 1 — Penyesuaian Migrasi Existing (Anggota 1)**:
   - Buat migration baru untuk menambahkan `role` & `status` pada `users`, `is_electronic` pada `categories`, serta `moderation_status`, `video_url`, `serial_number`, dan `rejection_reason` pada `products`.
2. **Tahap 2 — Pembuatan 6 Modul CRUD Baru (Anggota 2 & 3)**:
   - Buat Migration, Model (beserta relasi Eloquent), FormRequest (validasi server), Controller (`ApiResponse` trait), Route API, View Blade/JS, dan Feature Test untuk masing-masing modul.
3. **Tahap 3 — Integrasi Flow End-to-End**:
   - Hubungkan alur **Checkout → Reservasi Stok → Pembayaran → Update Status Pesanan → Rating & Review**, serta **Moderasi Produk** oleh Admin sebelum tampil di katalog Buyer.

> **Catatan Opsional**: Apabila tim membutuhkan **9 tabel/CRUD baru di luar 3 CRUD yang sudah berjalan**, maka modul gabungan di atas dapat dipecah menjadi entitas terpisah per tabel: `order_details`, `order_status_histories` (riwayat perubahan status pesanan sesuai UC-13), dan pemisahan `conversations` serta `messages` menjadi CRUD masing-masing.
