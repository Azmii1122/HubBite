# HUBBITE TECHNICAL BLUEPRINT

Dokumen ini disusun berdasarkan analisis menyeluruh dan faktual terhadap seluruh codebase aplikasi **HubBite** yang ada saat ini. Seluruh nama file, class, method, route, tabel, kolom, relasi, aturan validasi, dan pesan error ditulis secara **exact** sesuai implementasi aktual di dalam kode.

---

## 1. Arsitektur & Lingkungan Operasi

### 1.1 Stack Teknologi & Arsitektur Aplikasi

| Layer / Komponen | Implementasi Aktual di Codebase | Lokasi Konfigurasi / Bukti Kode |
| :--- | :--- | :--- |
| **Arsitektur** | Monolithic Full-Stack MVC (Server-Side Rendered Blade + Client-Side Interactivity via Alpine.js & Fetch API) + JSON API endpoints (`routes/api.php`) | `bootstrap/app.php`, `routes/web.php`, `routes/api.php` |
| **Backend Framework** | Laravel Framework `^13.17` | `composer.json` |
| **Frontend Templating & UI** | Laravel Blade (`resources/views/**/*.blade.php`), Tailwind CSS (`^3.1.0` + `@tailwindcss/forms ^0.5.2`, serta `@tailwindcss/vite ^4.0.0` di `package.json`), Alpine.js (`^3.4.2`) | `package.json`, `tailwind.config.js`, `resources/css/app.css`, `resources/js/app.js` |
| **Asset Bundler** | Vite (`^8.0.0`) dengan `laravel-vite-plugin` (`^3.1`) | `vite.config.js`, `package.json` |
| **Database** | Konfigurasi aktif runtime (`config/database.php` via `.env`): `mysql` (`charset: utf8mb4`, `collation: utf8mb4_unicode_ci`, `strict: true`). Fallback default di `.env.example` & `config/database.php`: `sqlite`. | `config/database.php`, `.env.example` |
| **ORM / Query Builder** | Eloquent ORM (`Illuminate\Database\Eloquent\Model`) dan Laravel Query Builder (`Illuminate\Support\Facades\DB` untuk transaksi & query agregasi analitik) | `app/Models/*.php`, `app/Http/Controllers/Seller/DashboardController.php`, `AnalyticsController.php` |
| **Mekanisme Autentikasi** | **Web:** Session-based guard `web` (driver `session` dengan `SESSION_DRIVER=database`, provider `eloquent` model `App\Models\User`), scaffolded menggunakan Laravel Breeze (`^2.4`).<br>**API:** `laravel/sanctum` (`^4.0`) terpasang dengan middleware `auth:sanctum` pada `GET /api/user` dan tabel `personal_access_tokens` (catatan: model `App\Models\User` belum memasang trait `HasApiTokens`). | `config/auth.php`, `routes/auth.php`, `routes/api.php`, `app/Models/User.php` |
| **Otorisasi / Role Control** | Custom middleware alias `admin` (`App\Http\Middleware\AdminMiddleware`) dan `role` (`App\Http\Middleware\RoleMiddleware`) yang didaftarkan di `bootstrap/app.php`, serta pengecekan kepemilikan (`store_id` / `user_id`) langsung di Controller & `authorize()` pada FormRequest. | `bootstrap/app.php`, `app/Http/Middleware/*.php`, `app/Http/Requests/**/*.php` |
| **Session, Cache, Queue** | Driver aktif: `session.driver = database`, `cache.default = database`, `queue.default = database`. | `.env.example`, runtime config |
| **File Storage & Upload** | Konfigurasi `filesystems.default = local` (`storage/app/private`), disk `public` (`storage/app/public`), dan `s3` (tidak digunakan di kode). Upload foto menu pada `Seller\MenuController::store()` dan `update()` **tidak** menggunakan Storage facade, melainkan dipindahkan langsung ke folder publik `public_path('uploads/menus')` via `$request->file('image')->move(...)`. | `config/filesystems.php`, `app/Http/Controllers/Seller/MenuController.php` |
| **Integrasi Pihak Ketiga / Eksternal** | - **Payment Gateway:** **Belum ada integrasi payment gateway eksternal.** Pembayaran QRIS disimulasikan secara internal: `qris_code` diisi string `'HUBBITE-QRIS-' . $orderCode` di `Customer\CheckoutController::process()`, dan gambar QR dimuat dari layanan publik `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=HUBBITE-PAYMENT-SIMULATION` di `resources/views/customer/checkout/index.blade.php`.<br>- **CDN & Aset Eksternal:** Google Fonts (`Plus Jakarta Sans`), Bunny Fonts (`Figtree`), Font Awesome `6.5.1` (`cdnjs.cloudflare.com`), dan fallback gambar placeholder dari `images.unsplash.com` pada accessor `Store::getImageAttribute()`, `Store::getBannerImageAttribute()`, `Menu::getImageUrlAttribute()`, `Menu::getImageAttribute()`, serta `resources/js/app.js`.<br>- **Mail:** `MAIL_MAILER=log` (default `.env.example`, dipakai fitur reset password / verifikasi email Breeze). | `resources/views/customer/checkout/index.blade.php`, `resources/views/layouts/*.blade.php`, `app/Models/Store.php`, `app/Models/Menu.php`, `resources/js/app.js` |
| **Client-Side State (Cart & Toast)** | Keranjang belanja dikelola di browser menggunakan `localStorage` key `'hubbite_cart'` melalui fungsi Alpine.js `window.hubbiteCart()` dan notifikasi toast via `Alpine.store('toast')` di `resources/js/app.js`. | `resources/js/app.js`, `resources/views/layouts/app.blade.php` |

### 1.2 Versi Bahasa, Runtime & Dependensi Utama

#### Runtime Lingkungan Saat Ini
- **PHP:** `^8.3` (terpasang: `PHP 8.3.30`)
- **Node.js / npm:** terpasang `v24.12.0` / `npm 11.6.2`

#### Dependensi PHP (`composer.json`)
- **Production (`require`):**
  - `php`: `^8.3`
  - `laravel/framework`: `^13.17`
  - `laravel/sanctum`: `^4.0`
  - `laravel/tinker`: `^3.0`
- **Development (`require-dev`):**
  - `laravel/breeze`: `^2.4`
  - `laravel/boost`: `^2.10`
  - `laravel/pint`: `^1.27`
  - `laravel/pail`: `^1.2.5`
  - `laravel/pao`: `^1.0.6`
  - `pestphp/pest`: `^4.7`
  - `pestphp/pest-plugin-laravel`: `^4.1`
  - `fakerphp/faker`: `^1.23`
  - `mockery/mockery`: `^1.6`
  - `nunomaduro/collision`: `^8.6`

#### Dependensi JavaScript / Frontend (`package.json`)
- **devDependencies:**
  - `alpinejs`: `^3.4.2`
  - `tailwindcss`: `^3.1.0`
  - `@tailwindcss/forms`: `^0.5.2`
  - `@tailwindcss/vite`: `^4.0.0`
  - `vite`: `^8.0.0`
  - `laravel-vite-plugin`: `^3.1`
  - `postcss`: `^8.4.31`
  - `autoprefixer`: `^10.4.2`
  - `concurrently`: `^10.0.3`
- **optionalDependencies:**
  - `@laravel/multiplex`: `^0.4.1`

---

## 2. Daftar Aktor (Roles) & Hak Akses

### 2.1 Daftar Seluruh Role & Mekanisme Pengecekan

Role disimpan pada kolom `users.role` (`varchar(255)`, default `'buyer'`) dan didefinisikan sebagai konstanta pada `App\Models\User`:

1. **`admin`** (`User::ROLE_ADMIN = 'admin'`) — Administrator HubBite. Dicek lewat `User::isAdmin()` dan middleware `admin` (`App\Http\Middleware\AdminMiddleware`). Jika ditolak: HTTP `403` dengan pesan exact `'Akses ditolak. Halaman ini khusus untuk Administrator HubBite.'`.
2. **`merchant`** (`User::ROLE_MERCHANT = 'merchant'`) — Pemilik Warung / Seller. Dicek lewat `User::isMerchant()` dan middleware `role:merchant` (`App\Http\Middleware\RoleMiddleware`). Jika belum login: redirect ke route `login`. Jika role tidak cocok: HTTP `403` dengan pesan exact `'Akses ditolak. Anda tidak memiliki izin untuk membuka halaman ini.'`.
3. **`buyer`** (`User::ROLE_BUYER = 'buyer'`) — Pembeli / Mahasiswa. Dicek lewat `User::isBuyer()` dan middleware `role:buyer` (`App\Http\Middleware\RoleMiddleware`).
4. **`guest`** (Belum Login) — Pengguna tanpa sesi autentikasi, dibatasi oleh middleware `guest` untuk halaman autentikasi dan dapat mengakses landing page (`GET /`) serta endpoint API publik tertentu.

> **Catatan Faktual Keamanan API (`routes/api.php`):**
> Grup route `Route::prefix('admin')->name('api.admin.')` (`/api/admin/orders`, `POST /api/admin/orders`, `PUT /api/admin/orders/{order}`, `DELETE /api/admin/orders/{order}`) saat ini **tidak dilindungi middleware `auth`, `auth:sanctum`, maupun `admin`**, sehingga secara teknis dapat dipanggil oleh siapa saja (termasuk guest/client eksternal).

### 2.2 Matriks Hak Akses Fitur per Role

| Modul / Fitur | Route / Endpoint | Guest | Buyer (`buyer`) | Merchant (`merchant`) | Admin (`admin`) |
| :--- | :--- | :---: | :---: | :---: | :---: |
| Landing Page | `GET /` | Ya | Ya | Ya | Ya |
| Health Check | `GET /up` | Ya | Ya | Ya | Ya |
| Register, Login, Forgot/Reset Password | `GET/POST /register`, `/login`, `/forgot-password`, `/reset-password*` | Ya | Tidak (redirect) | Tidak (redirect) | Tidak (redirect) |
| Dashboard Role Redirector | `GET /dashboard` | Tidak | Ya (→ `customer.dashboard`) | Ya (→ `seller.dashboard`) | Ya (→ `admin.users.index`) |
| Profile, Update Password, Delete Account, Confirm Password, Verify Email, Logout | `/profile`, `PUT /password`, `/confirm-password`, `/verify-email*`, `POST /logout` | Tidak | Ya | Ya | Ya |
| API Current User | `GET /api/user` (`auth:sanctum`) | Tidak (401) | Ya (token) | Ya (token) | Ya (token) |
| Customer Dashboard & Search | `GET /customer/dashboard` | Tidak | Ya | Tidak (403) | Tidak (403) |
| Detail Warung & Menu | `GET /customer/warung/{slug}` | Tidak | Ya | Tidak (403) | Tidak (403) |
| Checkout, Process, Confirm Payment, Success | `GET /customer/checkout`, `POST /customer/checkout/process`, `POST /customer/checkout/confirm/{order_code}`, `GET /customer/checkout/success/{order_code}` | Tidak | Ya | Tidak (403) | Tidak (403) |
| Riwayat Pesanan Pembeli | `GET /customer/orders` | Tidak | Ya | Tidak (403) | Tidak (403) |
| Seller Dashboard | `GET /seller/dashboard` | Tidak | Tidak (403) | Ya | Tidak (403) |
| Seller Menu CRUD & Toggle Availability | `/seller/menus*`, `PATCH /seller/menus/{menu}/toggle` | Tidak | Tidak (403) | Ya | Tidak (403) |
| Seller Order List, Detail, Update Status, Export CSV | `/seller/orders*` | Tidak | Tidak (403) | Ya | Tidak (403) |
| Seller Store Status, Crowd Status, Go Live | `PATCH /seller/store/status`, `/crowd`, `/go-live` | Tidak | Tidak (403) | Ya | Tidak (403) |
| Seller Analytics (Overview, Kitchen, Optimization, Export CSV) | `/seller/analytics*` | Tidak | Tidak (403) | Ya | Tidak (403) |
| Seller Settings & Help Center | `GET/PUT /seller/settings`, `GET /seller/help` | Tidak | Tidak (403) | Ya | Tidak (403) |
| Admin Manajemen Pengguna (CRUD) | `/admin/users*` | Tidak | Tidak (403) | Tidak (403) | Ya |
| Admin Manajemen Pesanan Web (Index, Store, Update, Destroy) | `/admin/orders*` | Tidak | Tidak (403) | Tidak (403) | Ya |
| Admin Orders JSON API | `GET/POST/PUT/DELETE /api/admin/orders*` | **Ya** *(tanpa middleware)* | **Ya** *(tanpa middleware)* | **Ya** *(tanpa middleware)* | **Ya** *(tanpa middleware)* |

---

## 3. Struktur Database & Model (Untuk Class Diagram)

### 3.1 Entitas Domain Utama

#### 1. Tabel `users` — Model `App\Models\User`
- **Parent Class:** `Illuminate\Foundation\Auth\User` (`Authenticatable`)
- **Traits:** `HasFactory`, `Notifiable`
- **Konfigurasi Model:** `$table = 'users'`, `$primaryKey = 'user_id'`, `$timestamps = false`
- **Konstanta:** `ROLE_ADMIN = 'admin'`, `ROLE_MERCHANT = 'merchant'`, `ROLE_BUYER = 'buyer'`
- **Mass Assignable (`$fillable`):** `email`, `username`, `name` *(virtual via mutator)*, `password`, `role`
- **Hidden (`$hidden`):** `password`, `remember_token`
- **Casts:** `email_verified_at => 'datetime'`, `password => 'hashed'`

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `user_id` | `bigint unsigned` (`$table->id('user_id')`) | No | Auto-increment | **PK** |
| `username` | `varchar(255)` (`string`) | No | - | Nama pengguna |
| `email` | `varchar(255)` (`string`) | No | - | **UNIQUE** |
| `email_verified_at` | `timestamp` | Yes | `NULL` | Waktu verifikasi email |
| `password` | `varchar(255)` (`string`) | No | - | Hash password |
| `role` | `varchar(255)` (`string`) | No | `'buyer'` | Nilai aplikasi: `'admin'`, `'merchant'`, `'buyer'` |
| `remember_token` | `varchar(100)` (`rememberToken`) | Yes | `NULL` | Token remember me |

- **Relasi Eloquent:**
  - `store(): HasOne` → `Store::class` (`stores.user_id` → `users.user_id`)
  - `stores(): HasMany` → `Store::class` (`stores.user_id` → `users.user_id`)
  - `orders(): HasMany` → `Order::class` (`orders.user_id` → `users.user_id`)
  - `cartItems(): HasMany` → `CartItem::class` (`cart_items.user_id` → `users.user_id`)
- **Method / Helper / Accessor / Mutator:**
  - `getIdAttribute(): ?int` — Mengembalikan `$this->user_id` (kompatibilitas Breeze `$user->id`).
  - `getNameAttribute(): ?string` — Mengembalikan `$this->username` (kompatibilitas Breeze `$user->name`).
  - `setNameAttribute(?string $value): void` — Menetapkan `$this->attributes['username'] = $value`.
  - `isAdmin(): bool` — Cek `strtolower((string) $this->role) === self::ROLE_ADMIN`.
  - `isMerchant(): bool` — Cek `strtolower((string) $this->role) === self::ROLE_MERCHANT`.
  - `isBuyer(): bool` — Cek `strtolower((string) $this->role) === self::ROLE_BUYER`.

---

#### 2. Tabel `stores` — Model `App\Models\Store` (Alias: `App\Models\Merchant extends Store`)
- **Traits:** `HasFactory`
- **Konfigurasi Model:** `$table = 'stores'`. `App\Models\Merchant` mewarisi penuh `Store` dengan `$table = 'stores'` sebagai compatibility alias untuk view/controller Buyer.
- **Casts:** `is_live => 'boolean'`, `is_verified => 'boolean'`, `allow_delivery => 'boolean'`, `is_popular => 'boolean'`, `rating => 'decimal:1'`, `wallet_balance => 'decimal:2'`

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `user_id` | `bigint unsigned` (`foreignId`) | Yes | `NULL` | **FK** → `users.user_id` (`ON DELETE SET NULL`) |
| `store_name` | `varchar(255)` (`string`) | No | - | Nama toko / warung |
| `slug` | `varchar(255)` (`string`) | No | - | **UNIQUE** |
| `campus_hub` | `varchar(255)` (`string`) | No | `'Campus Hub - Central'` | Lokasi hub kampus |
| `category` | `varchar(255)` (`string`) | No | `'Aneka Makanan'` | Label kategori toko |
| `description` | `text` | Yes | `NULL` | Deskripsi toko |
| `address` | `text` | Yes | `NULL` | Alamat lengkap toko |
| `contact` | `varchar(255)` (`string`) | Yes | `NULL` | Kontak / WhatsApp |
| `opening_time` | `varchar(10)` (`string(10)`) | No | `'08:00'` | Jam buka |
| `closing_time` | `varchar(10)` (`string(10)`) | No | `'21:00'` | Jam tutup |
| `store_status` | `varchar(255)` (`string`) | No | `'open'` | Nilai aplikasi: `'open'`, `'closed'` |
| `crowd_status` | `varchar(255)` (`string`) | No | `'low'` | Nilai aplikasi: `'low'`, `'medium'`, `'high'` |
| `is_live` | `boolean` | No | `false` | Status operasional aktif/dijeda |
| `is_verified` | `boolean` | No | `true` | Status verifikasi seller |
| `allow_delivery` | `boolean` | No | `true` | Opsi delivery |
| `is_popular` | `boolean` | No | `false` | Penanda warung populer |
| `rating` | `decimal(3,1)` | No | `4.8` | Rating toko |
| `rating_count` | `varchar(255)` (`string`) | No | `'1.2K+ Rating'` | Label jumlah rating |
| `distance` | `varchar(255)` (`string`) | No | `'1.0 km'` | Label jarak |
| `delivery_time` | `varchar(255)` (`string`) | No | `'15-25 min'` | Estimasi waktu antar |
| `avatar` | `varchar(255)` (`string`) | Yes | `NULL` | Path / URL gambar profil toko |
| `banner_image` | `varchar(255)` (`string`) | Yes | `NULL` | Path / URL banner toko |
| `wallet_balance` | `decimal(12,2)` | No | `0` | Saldo dompet toko |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `user(): BelongsTo` → `User::class` (`stores.user_id` → `users.user_id`)
  - `menus(): HasMany` → `Menu::class` (`menus.store_id` → `stores.id`)
  - `products(): HasMany` → `Product::class` (`menus.store_id` → `stores.id`)
  - `orders(): HasMany` → `Order::class` (`orders.store_id` → `stores.id`)
  - `visits(): HasMany` → `StoreVisit::class` (`store_visits.store_id` → `stores.id`)
- **Method / Helper / Accessor:**
  - `getNameAttribute(): string` — Mengembalikan `$this->store_name`.
  - `getPhoneAttribute(): ?string` — Mengembalikan `$this->contact`.
  - `getStatusAttribute(): string` — Mengembalikan `'Buka'` jika `store_status === 'open'`, selain itu `'Tutup'`.
  - `getImageAttribute(): string` — Mengembalikan URL `avatar` (HTTP langsung, atau `asset($this->avatar)` jika file ada di `public_path`), fallback ke URL placeholder Unsplash.
  - `getBannerImageAttribute(?string $value): string` — Mengembalikan URL `banner_image`, fallback ke URL placeholder Unsplash.
  - `isDetailsComplete(): bool` — Validasi non-empty atas `store_name`, `address`, `contact`, `opening_time`, `closing_time`.
  - `hasActiveMenus(): bool` — Cek `$this->menus()->where('availability_status', true)->count() > 0`.
  - `validateGoLiveRequirements(): array` — Mengembalikan `['can_go_live' => bool, 'reasons' => array<int, string>]` dengan alasan exact:
    - `'Informasi toko (nama, alamat, kontak, jam operasional) harus dilengkapi terlebih dahulu di menu Pengaturan.'`
    - `'Toko harus memiliki setidaknya satu menu aktif yang berstatus tersedia.'`

---

#### 3. Tabel `categories` — Model `App\Models\Category`
- **Traits:** `HasFactory`
- **Mass Assignable (`$fillable`):** `name`, `slug`

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `name` | `varchar(255)` (`string`) | No | - | Nama kategori |
| `slug` | `varchar(255)` (`string`) | No | - | **UNIQUE** |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `menus(): HasMany` → `Menu::class` (`menus.category_id` → `categories.id`)

---

#### 4. Tabel `menus` — Model `App\Models\Menu` (Alias: `App\Models\Product extends Menu`)
- **Traits:** `HasFactory`, `SoftDeletes`
- **Konfigurasi Model:** `$table = 'menus'`. `App\Models\Product` mewarisi penuh `Menu` dengan `$table = 'menus'`.
- **Casts:** `price => 'decimal:2'`, `discount_price => 'decimal:2'`, `stock => 'integer'`, `availability_status => 'boolean'`, `is_bestseller => 'boolean'`, `is_popular_campus => 'boolean'`

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `store_id` | `bigint unsigned` (`foreignId`) | No | - | **FK** → `stores.id` (`ON DELETE CASCADE`) |
| `category_id` | `bigint unsigned` (`foreignId`) | Yes | `NULL` | **FK** → `categories.id` (`ON DELETE SET NULL`) |
| `name` | `varchar(255)` (`string`) | No | - | Nama menu |
| `slug` | `varchar(255)` (`string`) | Yes | `NULL` | Slug menu |
| `description` | `text` | Yes | `NULL` | Deskripsi menu |
| `price` | `decimal(12,2)` | No | - | Harga normal |
| `discount_price` | `decimal(12,2)` | Yes | `NULL` | Harga diskon (hanya dibaca di frontend JS) |
| `image` | `varchar(255)` (`string`) | Yes | `NULL` | Path relatif `uploads/menus/...` atau URL eksternal |
| `stock` | `integer` | No | `50` | Jumlah stok |
| `availability_status` | `boolean` | No | `true` | `true` = Tersedia, `false` = Habis/Nonaktif |
| `is_bestseller` | `boolean` | No | `false` | Penanda bestseller |
| `is_popular_campus` | `boolean` | No | `false` | Penanda populer kampus |
| `deleted_at` | `timestamp` (`softDeletes`) | Yes | `NULL` | Soft delete timestamp |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `store(): BelongsTo` → `Store::class` (`menus.store_id` → `stores.id`)
  - `merchant(): BelongsTo` → `Merchant::class` (`menus.store_id` → `stores.id`)
  - `category(): BelongsTo` → `Category::class` (`menus.category_id` → `categories.id`)
  - `orderItems(): HasMany` → `OrderItem::class` (`order_items.menu_id` → `menus.id`)
  - `cartItems(): HasMany` → `CartItem::class` (`cart_items.menu_id` → `menus.id`)
- **Method / Helper / Accessor:**
  - `getIsAvailableAttribute(): bool` — Cast `(bool) $this->availability_status`.
  - `getFormattedPriceAttribute(): string` — Format `'Rp ' . number_format((float) $this->price, 0, ',', '.')`.
  - `getImageUrlAttribute(): string` — Resolusi URL gambar (file lokal `public_path($this->image)`, URL HTTP, atau salah satu dari 5 placeholder Unsplash berdasarkan `($this->id ?? 1) % 5`).
  - `getImageAttribute(?string $value): string` — Resolusi URL gambar identik dengan `getImageUrlAttribute()`.

---

#### 5. Tabel `orders` — Model `App\Models\Order`
- **Traits:** `HasFactory`
- **Konfigurasi Model:** `$table = 'orders'`
- **Konstanta Status:** `STATUS_NEW = 'new'`, `STATUS_COOKING = 'cooking'`, `STATUS_READY = 'ready'`, `STATUS_COMPLETED = 'completed'`, `STATUS_DECLINED = 'declined'`, `STATUS_CANCELLED = 'cancelled'`
- **Casts:** `delivery_fee => 'decimal:2'`, `subtotal => 'decimal:2'`, `total => 'decimal:2'`, `is_priority => 'boolean'`, `preparation_time_minutes => 'integer'`, `received_at => 'datetime'`, `cooking_at => 'datetime'`, `ready_at => 'datetime'`, `completed_at => 'datetime'`

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `order_code` | `varchar(255)` (`string`) | No | - | **UNIQUE** (format: `HB-YYYYMMDD-XXXX`) |
| `order_number` | `varchar(255)` (`string`) | Yes | `NULL` | **INDEX** (format: `#ORD-XXXX`) |
| `user_id` | `bigint unsigned` (`foreignId`) | Yes | `NULL` | **FK** → `users.user_id` (`ON DELETE SET NULL`) |
| `store_id` | `bigint unsigned` (`foreignId`) | No | - | **FK** → `stores.id` (`ON DELETE CASCADE`), **COMPOSITE INDEX** `(store_id, order_status)` |
| `customer_name` | `varchar(255)` (`string`) | No | `'Pelanggan HubBite'` | Nama penerima |
| `delivery_address` | `text` | Yes | `NULL` | Alamat pengantaran |
| `customer_location` | `varchar(255)` (`string`) | Yes | `NULL` | Lokasi pelanggan |
| `service_type` | `varchar(255)` (`string`) | No | `'delivery'` | Nilai aplikasi: `'dine_in'`, `'takeaway'`, `'delivery'` |
| `delivery_type` | `varchar(255)` (`string`) | No | `'reguler'` | Nilai aplikasi: `'reguler'`, `'express'`, `'pickup'` |
| `delivery_fee` | `decimal(12,2)` | No | `0` | Ongkos kirim |
| `table_number` | `varchar(255)` (`string`) | Yes | `NULL` | Nomor meja (untuk dine-in) |
| `special_notes` | `text` | Yes | `NULL` | Catatan pesanan |
| `payment_method` | `varchar(255)` (`string`) | No | `'qris'` | Nilai aplikasi: `'qris'`, `'tunai'`, `'cash'`, `'transfer'`, `'hubpay'` |
| `payment_status` | `varchar(255)` (`string`) | No | `'pending'` | Nilai aplikasi: `'pending'`, `'paid'`, `'failed'` |
| `order_status` | `varchar(255)` (`string`) | No | `'new'` | Nilai aplikasi: `'new'`, `'cooking'`, `'ready'`, `'completed'`, `'declined'`, `'cancelled'`; **COMPOSITE INDEX** `(store_id, order_status)` |
| `subtotal` | `decimal(12,2)` | No | - | Subtotal harga item |
| `total` | `decimal(12,2)` | No | - | Grand total (`subtotal + delivery_fee`) |
| `qris_code` | `text` | Yes | `NULL` | Kode simulasi `'HUBBITE-QRIS-' . $orderCode` |
| `is_priority` | `boolean` | No | `false` | Penanda prioritas |
| `decline_reason` | `text` | Yes | `NULL` | Alasan penolakan/pembatalan |
| `preparation_time_minutes` | `integer` | Yes | `NULL` | Durasi masak (dihitung saat `completed`) |
| `received_at` | `timestamp` | Yes | `NULL` | Waktu pesanan diterima |
| `cooking_at` | `timestamp` | Yes | `NULL` | Waktu mulai dimasak |
| `ready_at` | `timestamp` | Yes | `NULL` | Waktu siap disajikan/diantar |
| `completed_at` | `timestamp` | Yes | `NULL` | Waktu selesai |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `buyer(): BelongsTo` → `User::class` (`orders.user_id` → `users.user_id`)
  - `store(): BelongsTo` → `Store::class` (`orders.store_id` → `stores.id`)
  - `merchant(): BelongsTo` → `Merchant::class` (`orders.store_id` → `stores.id`)
  - `items(): HasMany` → `OrderItem::class` (`order_items.order_id` → `orders.id`)
  - `payment(): HasOne` → `Payment::class` (`payments.order_id` → `orders.id`)
- **Method / Helper / Accessor / Mutator:**
  - `getOrderNumberAttribute(?string $value): string` — Mengembalikan `$value ?? $this->order_code ?? ('HB-' . $this->id)`.
  - `getNotesAttribute(): ?string` — Alias ke `$this->special_notes`.
  - `setNotesAttribute(?string $value): void` — Menetapkan `$this->attributes['special_notes'] = $value`.
  - `getStatusAttribute(): string` — Alias ke `$this->order_status ?? self::STATUS_NEW`.
  - `getFormattedTotalAttribute(): string` — Format `'Rp ' . number_format((float) $this->total, 0, ',', '.')`.
  - `static statusLabels(): array` — Peta label status: `'new' => 'Menunggu / Baru'`, `'cooking' => 'Sedang Dimasak'`, `'ready' => 'Siap Disajikan / Diantar'`, `'completed' => 'Selesai'`, `'declined' => 'Ditolak'`, `'cancelled' => 'Dibatalkan'`.
  - `canTransitionTo(string $newStatus): bool` — State machine transisi valid:
    - `new` → `['cooking', 'declined', 'cancelled']`
    - `cooking` → `['ready', 'cancelled']`
    - `ready` → `['completed']`
    - `completed`, `declined`, `cancelled` → `[]` (state terminal)

---

#### 6. Tabel `order_items` — Model `App\Models\OrderItem`
- **Traits:** `HasFactory`
- **Konfigurasi Model:** `$table = 'order_items'`
- **Casts:** `price => 'decimal:2'`, `quantity => 'integer'`, `subtotal => 'decimal:2'`

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `order_id` | `bigint unsigned` (`foreignId`) | No | - | **FK** → `orders.id` (`ON DELETE CASCADE`) |
| `menu_id` | `bigint unsigned` (`foreignId`) | Yes | `NULL` | **FK** → `menus.id` (`ON DELETE SET NULL`) |
| `menu_name` | `varchar(255)` (`string`) | No | - | Snapshot nama menu saat pemesanan |
| `price` | `decimal(12,2)` | No | - | Harga satuan saat pemesanan |
| `quantity` | `integer` | No | `1` | Jumlah item |
| `subtotal` | `decimal(12,2)` | No | - | `price * quantity` |
| `notes` | `varchar(255)` (`string`) | Yes | `NULL` | Catatan per item |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `order(): BelongsTo` → `Order::class` (`order_items.order_id` → `orders.id`)
  - `menu(): BelongsTo` → `Menu::class` (`order_items.menu_id` → `menus.id`, dengan `->withTrashed()`)
  - `product(): BelongsTo` → `Product::class` (`order_items.menu_id` → `menus.id`, dengan `->withTrashed()`)
- **Method / Accessor:**
  - `getProductNameAttribute(): string` — Mengembalikan `$this->menu_name ?? ($this->menu?->name ?? 'Menu HubBite')`.
  - `getFormattedPriceAttribute(): string` — Format Rupiah `price`.
  - `getFormattedSubtotalAttribute(): string` — Format Rupiah `subtotal`.

---

#### 7. Tabel `payments` — Model `App\Models\Payment`
- **Traits:** `HasFactory`
- **Casts:** `amount => 'decimal:2'`, `paid_at => 'datetime'`

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `order_id` | `bigint unsigned` (`foreignId`) | No | - | **FK** → `orders.id` (`ON DELETE CASCADE`) |
| `payment_method` | `varchar(255)` (`string`) | No | - | Metode pembayaran |
| `payment_status` | `varchar(255)` (`string`) | No | `'pending'` | Status pembayaran (`pending` / `paid` / `failed`) |
| `amount` | `decimal(12,2)` | No | - | Nominal pembayaran |
| `paid_at` | `timestamp` | Yes | `NULL` | Waktu lunas |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `order(): BelongsTo` → `Order::class` (`payments.order_id` → `orders.id`)

---

#### 8. Tabel `store_visits` — Model `App\Models\StoreVisit`
- **Traits:** `HasFactory`
- **Casts:** `visited_at => 'datetime'`, `converted => 'boolean'`
- **Catatan Penggunaan:** Hanya dibaca (`SELECT`) oleh `Seller\AnalyticsController::index()`. Belum ada controller/middleware yang melakukan `INSERT` ke tabel ini.

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `store_id` | `bigint unsigned` (`foreignId`) | No | - | **FK** → `stores.id` (`ON DELETE CASCADE`) |
| `ip_address` | `varchar(45)` (`string(45)`) | Yes | `NULL` | IP pengunjung |
| `visited_at` | `timestamp` | Yes | `NULL` | Waktu kunjungan |
| `converted` | `boolean` | No | `false` | Apakah berujung transaksi |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `store(): BelongsTo` → `Store::class` (`store_visits.store_id` → `stores.id`)

---

#### 9. Tabel `cart_items` — Model `App\Models\CartItem`
- **Traits:** `HasFactory`
- **Konfigurasi Model:** `$table = 'cart_items'`
- **Casts:** `quantity => 'integer'`
- **Catatan Penggunaan:** Tabel dan model telah dibuat, namun **belum digunakan oleh controller mana pun** karena keranjang belanja saat ini disimpan di `localStorage` (`hubbite_cart`).

| Kolom | Tipe Data (Migration) | Nullable | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `bigint unsigned` (`id`) | No | Auto-increment | **PK** |
| `user_id` | `bigint unsigned` (`foreignId`) | No | - | **FK** → `users.user_id` (`ON DELETE CASCADE`) |
| `menu_id` | `bigint unsigned` (`foreignId`) | No | - | **FK** → `menus.id` (`ON DELETE CASCADE`) |
| `quantity` | `integer` | No | `1` | Jumlah item |
| `notes` | `varchar(255)` (`string`) | Yes | `NULL` | Catatan item |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamps |

- **Relasi Eloquent:**
  - `buyer(): BelongsTo` → `User::class` (`cart_items.user_id` → `users.user_id`)
  - `menu(): BelongsTo` → `Menu::class` (`cart_items.menu_id` → `menus.id`)
  - `product(): BelongsTo` → `Product::class` (`cart_items.menu_id` → `menus.id`)

---

### 3.2 Tabel Infrastruktur Bawaan Laravel (Migrations)

| Tabel | File Migration | Kolom Utama & Constraint |
| :--- | :--- | :--- |
| `password_reset_tokens` | `0001_01_01_000000_create_users_table.php` | `email` (PK, `varchar(255)`), `token` (`varchar(255)`), `created_at` (`timestamp`, nullable) |
| `sessions` | `0001_01_01_000000_create_users_table.php` | `id` (PK, `varchar(255)`), `user_id` (`bigint unsigned`, nullable, INDEX), `ip_address` (`varchar(45)`, nullable), `user_agent` (`text`, nullable), `payload` (`longText`), `last_activity` (`integer`, INDEX) |
| `cache` | `0001_01_01_000001_create_cache_table.php` | `key` (PK, `varchar(255)`), `value` (`mediumText`), `expiration` (`bigInteger`, INDEX) |
| `cache_locks` | `0001_01_01_000001_create_cache_table.php` | `key` (PK, `varchar(255)`), `owner` (`varchar(255)`), `expiration` (`bigInteger`, INDEX) |
| `jobs` | `0001_01_01_000002_create_jobs_table.php` | `id` (PK), `queue` (`varchar(255)`, INDEX), `payload` (`longText`), `attempts` (`unsignedSmallInteger`), `reserved_at` (`unsignedInteger`, nullable), `available_at` (`unsignedInteger`), `created_at` (`unsignedInteger`) |
| `job_batches` | `0001_01_01_000002_create_jobs_table.php` | `id` (PK, `varchar(255)`), `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids` (`longText`), `options` (`mediumText`, nullable), `cancelled_at`, `created_at`, `finished_at` |
| `failed_jobs` | `0001_01_01_000002_create_jobs_table.php` | `id` (PK), `uuid` (UNIQUE), `connection` (`text`), `queue` (`text`), `payload` (`longText`), `exception` (`longText`), `failed_at` (`timestamp`, `useCurrent()`), INDEX `(connection, queue, failed_at)` |
| `personal_access_tokens` | `2026_11_21_142541_create_personal_access_tokens_table.php` | `id` (PK), `tokenable_type` + `tokenable_id` (`morphs`), `name` (`text`), `token` (`varchar(64)`, UNIQUE), `abilities` (`text`, nullable), `last_used_at` (`timestamp`, nullable), `expires_at` (`timestamp`, nullable, INDEX), `created_at`, `updated_at` |

### 3.3 Ringkasan Relasi & Kardinalitas Antar Tabel Domain

| Relasi | Kardinalitas (DB / Eloquent) | Foreign Key | Referential Action |
| :--- | :--- | :--- | :--- |
| `users` → `stores` | `1 : 0..*` (DB & `User::stores()`) / `1 : 0..1` (`User::store()` dipakai oleh seluruh Seller controller) | `stores.user_id` → `users.user_id` (nullable) | `ON DELETE SET NULL` |
| `stores` → `menus` | `1 : 0..*` | `menus.store_id` → `stores.id` | `ON DELETE CASCADE` |
| `categories` → `menus` | `1 : 0..*` | `menus.category_id` → `categories.id` (nullable) | `ON DELETE SET NULL` |
| `stores` → `store_visits` | `1 : 0..*` | `store_visits.store_id` → `stores.id` | `ON DELETE CASCADE` |
| `users` → `cart_items` | `1 : 0..*` | `cart_items.user_id` → `users.user_id` | `ON DELETE CASCADE` |
| `menus` → `cart_items` | `1 : 0..*` | `cart_items.menu_id` → `menus.id` | `ON DELETE CASCADE` |
| `users` → `orders` | `1 : 0..*` | `orders.user_id` → `users.user_id` (nullable) | `ON DELETE SET NULL` |
| `stores` → `orders` | `1 : 0..*` | `orders.store_id` → `stores.id` | `ON DELETE CASCADE` |
| `orders` → `order_items` | `1 : 0..*` | `order_items.order_id` → `orders.id` | `ON DELETE CASCADE` |
| `menus` → `order_items` | `1 : 0..*` | `order_items.menu_id` → `menus.id` (nullable) | `ON DELETE SET NULL` |
| `orders` → `payments` | `1 : 0..*` (DB tanpa unique pada `order_id`) / `1 : 0..1` (`Order::payment()` `HasOne`) | `payments.order_id` → `orders.id` | `ON DELETE CASCADE` |

---

## 4. Pemetaan Fitur End-to-End (Untuk Use Case, Activity, & Sequence Diagram)

---

### A. Aktor: Guest (Pengguna Belum Login)

#### A.1 Halaman Landing
- **Nama Fitur & Deskripsi Singkat:** Halaman Landing — Menampilkan halaman awal default Laravel dengan tautan navigasi ke `Log in`, `Register`, atau `Dashboard` (jika sudah login).
- **Aktor yang Terlibat:** Guest (serta Authenticated User).
- **UI / View / Page (Boundary):** `resources/views/welcome.blade.php` — Tautan `Log in` (`route('login')`), `Register` (`route('register')`), atau `Dashboard` (`url('/dashboard')`).
- **Controller / Route / Action / Service (Control):** `GET /` → Closure di `routes/web.php`.
- **Model / Tabel yang Diakses (Entity):** Tidak ada akses database.
- **Alur Normal (Step-by-step):**
  1. Pengguna membuka URL `/`.
  2. Router mengembalikan view `welcome`.
  3. Jika sesi autentikasi aktif, header menampilkan tombol `Dashboard`; jika guest, menampilkan `Log in` dan `Register`.
- **Alur Alternatif / Validasi & Error Handling:** Tidak ada.

#### A.2 Registrasi Akun Baru
- **Nama Fitur & Deskripsi Singkat:** Registrasi Akun Baru — Mendaftarkan akun pengguna baru (otomatis mendapat default role `'buyer'` dari schema DB), langsung login, dan diarahkan ke `/dashboard`.
- **Aktor yang Terlibat:** Guest.
- **UI / View / Page (Boundary):** `resources/views/auth/register.blade.php` (layout `layouts/guest.blade.php`). Input: `name`, `email`, `password`, `password_confirmation`. Tombol: `Register`, tautan `Already registered?`.
- **Controller / Route / Action / Service (Control):**
  - `GET /register` (name: `register`, middleware: `guest`) → `App\Http\Controllers\Auth\RegisteredUserController::create()`
  - `POST /register` (middleware: `guest`) → `App\Http\Controllers\Auth\RegisteredUserController::store(Request $request)`
- **Model / Tabel yang Diakses (Entity):** `CREATE` pada `App\Models\User` (tabel `users`); write sesi pada `sessions`.
- **Alur Normal (Step-by-step):**
  1. Guest membuka `/register` dan mengisi `name`, `email`, `password`, `password_confirmation`, lalu menekan `Register`.
  2. `RegisteredUserController::store()` memvalidasi input.
  3. Sistem membuat record `User` (mutator `setNameAttribute` mengisi kolom `username` dari input `name`, password di-hash dengan `Hash::make()`, kolom `role` terisi default DB `'buyer'`).
  4. Event `Illuminate\Auth\Events\Registered` dipicu.
  5. `Auth::login($user)` membuat sesi login dan redirect ke `route('dashboard', absolute: false)` (yang selanjutnya mengarahkan `buyer` ke `customer.dashboard`).
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi `Request::validate`:
    - `'name' => ['required', 'string', 'max:255']`
    - `'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:App\Models\User']`
    - `'password' => ['required', 'confirmed', Rules\Password::defaults()]`
  - Jika gagal validasi, Laravel mengembalikan redirect back dengan error bag standar dan pesan validasi default Laravel.

#### A.3 Login (Autentikasi Pengguna)
- **Nama Fitur & Deskripsi Singkat:** Login — Memverifikasi kredensial email & password dengan proteksi rate-limiting, lalu mengarahkan pengguna ke dashboard sesuai rolenya.
- **Aktor yang Terlibat:** Guest.
- **UI / View / Page (Boundary):** `resources/views/auth/login.blade.php`. Input: `email`, `password`, checkbox `remember`. Tombol: `Log in`, tautan `Forgot your password?`.
- **Controller / Route / Action / Service (Control):**
  - `GET /login` (name: `login`, middleware: `guest`) → `App\Http\Controllers\Auth\AuthenticatedSessionController::create()`
  - `POST /login` (middleware: `guest`) → `App\Http\Controllers\Auth\AuthenticatedSessionController::store(LoginRequest $request)` (menggunakan `App\Http\Requests\Auth\LoginRequest::authenticate()`)
- **Model / Tabel yang Diakses (Entity):** `READ` pada `users`, `CREATE/UPDATE` pada `sessions`, `READ/WRITE` rate-limit key pada `cache`.
- **Alur Normal (Step-by-step):**
  1. Guest membuka `/login`, mengisi `email`, `password`, dan opsional `remember`, lalu klik `Log in`.
  2. `LoginRequest::authenticate()` mengecek `ensureIsNotRateLimited()` (batas 5 percobaan per `email|ip`).
  3. `Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))` memverifikasi kredensial.
  4. Rate limiter dibersihkan (`RateLimiter::clear`), sesi diregenerasi (`$request->session()->regenerate()`), dan user diarahkan via `redirect()->intended(route('dashboard', absolute: false))`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi `LoginRequest::rules()`: `'email' => ['required', 'string', 'email']`, `'password' => ['required', 'string']`.
  - Jika kredensial salah: `RateLimiter::hit($this->throttleKey())` dan melempar `ValidationException` pada field `email` dengan `trans('auth.failed')` (`"These credentials do not match our records."`).
  - Jika percobaan gagal ≥ 5 kali (`RateLimiter::tooManyAttempts(..., 5)`): memicu event `Lockout` dan melempar `ValidationException` pada field `email` dengan `trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)])`.

#### A.4 Permintaan Reset Kata Sandi (Forgot Password)
- **Nama Fitur & Deskripsi Singkat:** Lupa Password — Mengirimkan tautan reset kata sandi ke email terdaftar.
- **Aktor yang Terlibat:** Guest.
- **UI / View / Page (Boundary):** `resources/views/auth/forgot-password.blade.php`. Input: `email`. Tombol: `Email Password Reset Link`.
- **Controller / Route / Action / Service (Control):**
  - `GET /forgot-password` (name: `password.request`, middleware: `guest`) → `App\Http\Controllers\Auth\PasswordResetLinkController::create()`
  - `POST /forgot-password` (name: `password.email`, middleware: `guest`) → `App\Http\Controllers\Auth\PasswordResetLinkController::store(Request $request)`
- **Model / Tabel yang Diakses (Entity):** `READ` pada `users`; `CREATE/UPDATE` pada `password_reset_tokens`.
- **Alur Normal (Step-by-step):**
  1. Guest mengisi `email` lalu menekan `Email Password Reset Link`.
  2. Controller memvalidasi `'email' => ['required', 'email']`.
  3. `Password::sendResetLink($request->only('email'))` membuat token di `password_reset_tokens` dan mengirim email (via `MAIL_MAILER=log`).
  4. Jika `$status == Password::RESET_LINK_SENT`, redirect back dengan flash `status` berisi `__($status)`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika email tidak ditemukan atau terkena throttle (60 detik sesuai `config/auth.php`), redirect back dengan `withInput` dan `withErrors(['email' => __($status)])`.

#### A.5 Reset Kata Sandi Baru
- **Nama Fitur & Deskripsi Singkat:** Reset Password — Mengatur kata sandi baru menggunakan token reset dari email.
- **Aktor yang Terlibat:** Guest.
- **UI / View / Page (Boundary):** `resources/views/auth/reset-password.blade.php`. Input: hidden `token`, `email`, `password`, `password_confirmation`. Tombol: `Reset Password`.
- **Controller / Route / Action / Service (Control):**
  - `GET /reset-password/{token}` (name: `password.reset`, middleware: `guest`) → `App\Http\Controllers\Auth\NewPasswordController::create(Request $request)`
  - `POST /reset-password` (name: `password.store`, middleware: `guest`) → `App\Http\Controllers\Auth\NewPasswordController::store(Request $request)`
- **Model / Tabel yang Diakses (Entity):** `READ/DELETE` pada `password_reset_tokens`; `UPDATE` pada `users` (`password`, `remember_token`).
- **Alur Normal (Step-by-step):**
  1. Guest membuka tautan `/reset-password/{token}` dan mengisi email + kata sandi baru + konfirmasi.
  2. Controller memvalidasi `token`, `email`, `password` (`confirmed`, `Rules\Password::defaults()`).
  3. `Password::reset(...)` memperbarui `password` (dengan `Hash::make`) dan `remember_token` (`Str::random(60)`), lalu memicu event `PasswordReset`.
  4. Redirect ke `route('login')` dengan flash `status` berisi `__($status)`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika token tidak valid / kedaluwarsa (> 60 menit) atau email tidak cocok, redirect back dengan `withErrors(['email' => __($status)])`.

---

### B. Aktor: Authenticated User (Semua Role: Admin, Merchant, Buyer)

#### B.1 Redirect Dashboard Berdasarkan Role
- **Nama Fitur & Deskripsi Singkat:** Dashboard Role Router — Mengarahkan pengguna yang sudah login ke halaman utama sesuai rolenya.
- **Aktor yang Terlibat:** Admin, Merchant, Buyer.
- **UI / View / Page (Boundary):** Tidak merender view secara langsung (file `resources/views/dashboard.blade.php` ada namun tidak digunakan).
- **Controller / Route / Action / Service (Control):** `GET /dashboard` (name: `dashboard`, middleware: `auth`) → Closure di `routes/web.php`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `users` (melalui `Auth::user()`).
- **Alur Normal (Step-by-step):**
  1. Sistem memeriksa `$user?->isAdmin()` → jika `true`, redirect ke `route('admin.users.index')`.
  2. Jika tidak, memeriksa `$user?->isMerchant()` → jika `true`, redirect ke `route('seller.dashboard')`.
  3. Selain itu (role `buyer` atau lainnya), redirect ke `route('customer.dashboard')`.
- **Alur Alternatif / Validasi & Error Handling:** Jika belum login, middleware `auth` mengarahkan ke `route('login')`.

#### B.2 Manajemen Profil Akun (Edit & Update Profil)
- **Nama Fitur & Deskripsi Singkat:** Perbarui Informasi Profil — Mengubah nama (`username`) dan alamat `email` akun sendiri.
- **Aktor yang Terlibat:** Admin, Merchant, Buyer.
- **UI / View / Page (Boundary):** `resources/views/profile/edit.blade.php` + partial `resources/views/profile/partials/update-profile-information-form.blade.php`. Input: `name`, `email`. Tombol: `Save`.
- **Controller / Route / Action / Service (Control):**
  - `GET /profile` (name: `profile.edit`, middleware: `auth`) → `App\Http\Controllers\ProfileController::edit(Request $request)`
  - `PATCH /profile` (name: `profile.update`, middleware: `auth`) → `App\Http\Controllers\ProfileController::update(ProfileUpdateRequest $request)`
- **Model / Tabel yang Diakses (Entity):** `READ/UPDATE` pada `App\Models\User` (`users`).
- **Alur Normal (Step-by-step):**
  1. User membuka `/profile` dan mengubah `name` / `email`, lalu klik `Save`.
  2. `ProfileUpdateRequest` memvalidasi input.
  3. `$request->user()->fill($request->validated())` dijalankan (input `name` mengisi `username` lewat mutator).
  4. Jika kolom `email` berubah (`isDirty('email')`), `email_verified_at` di-reset menjadi `null`.
  5. Data disimpan dan redirect ke `route('profile.edit')` dengan flash `'status' => 'profile-updated'`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi `ProfileUpdateRequest::rules()`: `'name' => ['required', 'string', 'max:255']`, `'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($this->user()->user_id, 'user_id')]`.

#### B.3 Ubah Kata Sandi Akun Sendiri
- **Nama Fitur & Deskripsi Singkat:** Update Password — Mengganti kata sandi akun yang sedang login dengan verifikasi kata sandi saat ini.
- **Aktor yang Terlibat:** Admin, Merchant, Buyer.
- **UI / View / Page (Boundary):** `resources/views/profile/partials/update-password-form.blade.php`. Input: `current_password`, `password`, `password_confirmation`. Tombol: `Save`.
- **Controller / Route / Action / Service (Control):** `PUT /password` (name: `password.update`, middleware: `auth`) → `App\Http\Controllers\Auth\PasswordController::update(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `UPDATE` pada `users` (`password`).
- **Alur Normal (Step-by-step):**
  1. User mengisi `current_password`, `password`, `password_confirmation` dan menekan `Save`.
  2. Controller memvalidasi ke error bag `'updatePassword'`.
  3. Password di-hash dengan `Hash::make()` dan disimpan ke database.
  4. Redirect `back()->with('status', 'password-updated')`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi (`validateWithBag('updatePassword')`): `'current_password' => ['required', 'current_password']`, `'password' => ['required', Password::defaults(), 'confirmed']`.

#### B.4 Hapus Akun Sendiri
- **Nama Fitur & Deskripsi Singkat:** Delete Account — Menghapus permanen akun yang sedang login setelah konfirmasi password.
- **Aktor yang Terlibat:** Admin, Merchant, Buyer.
- **UI / View / Page (Boundary):** `resources/views/profile/partials/delete-user-form.blade.php`. Tombol `Delete Account` membuka modal `confirm-user-deletion` berisi input `password` serta tombol `Cancel` dan `Delete Account`.
- **Controller / Route / Action / Service (Control):** `DELETE /profile` (name: `profile.destroy`, middleware: `auth`) → `App\Http\Controllers\ProfileController::destroy(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `DELETE` pada `users` (efek FK DB: `cart_items` cascade delete; `stores.user_id` & `orders.user_id` menjadi `NULL`); invalidasi `sessions`.
- **Alur Normal (Step-by-step):**
  1. User membuka modal hapus akun, memasukkan `password`, lalu klik `Delete Account`.
  2. Controller memvalidasi password ke error bag `'userDeletion'`.
  3. `Auth::logout()`, `$user->delete()`, `$request->session()->invalidate()`, `$request->session()->regenerateToken()`, lalu redirect ke `/`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi (`validateWithBag('userDeletion')`): `'password' => ['required', 'current_password']`. Jika salah, modal tetap terbuka menampilkan error.

#### B.5 Konfirmasi Kata Sandi & Verifikasi Email (Breeze Routes)
- **Nama Fitur & Deskripsi Singkat:** Confirm Password & Email Verification — Alur standar Laravel Breeze untuk konfirmasi password area sensitif dan verifikasi alamat email.
- **Aktor yang Terlibat:** Admin, Merchant, Buyer.
- **UI / View / Page (Boundary):** `resources/views/auth/confirm-password.blade.php` (input `password`, tombol `Confirm`) dan `resources/views/auth/verify-email.blade.php` (tombol `Resend Verification Email`, `Log Out`).
- **Controller / Route / Action / Service (Control):**
  - `GET /confirm-password` (`password.confirm`) → `ConfirmablePasswordController::show()`
  - `POST /confirm-password` → `ConfirmablePasswordController::store(Request $request)`
  - `GET /verify-email` (`verification.notice`) → `EmailVerificationPromptController::__invoke(Request $request)`
  - `GET /verify-email/{id}/{hash}` (`verification.verify`, middleware: `signed`, `throttle:6,1`) → `VerifyEmailController::__invoke(EmailVerificationRequest $request)`
  - `POST /email/verification-notification` (`verification.send`, middleware: `throttle:6,1`) → `EmailVerificationNotificationController::store(Request $request)`
- **Model / Tabel yang Diakses (Entity):** `READ/UPDATE` pada `users` (`email_verified_at`), `UPDATE` sesi (`auth.password_confirmed_at`).
- **Alur Normal (Step-by-step):**
  1. Pada `confirm-password`: validasi password via `Auth::guard('web')->validate(...)`, simpan timestamp `auth.password_confirmed_at` di session, redirect intended ke `dashboard`.
  2. Pada `verify-email`: jika sudah terverifikasi, redirect intended ke `dashboard` (`?verified=1`); jika belum, tampilkan prompt / kirim notifikasi / tandai `markEmailAsVerified()` dan picu event `Verified`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika password salah pada `ConfirmablePasswordController::store()`: melempar `ValidationException` dengan `['password' => __('auth.password')]`.
  - Throttle 6 request per menit pada `verification.verify` & `verification.send`.

#### B.6 Logout
- **Nama Fitur & Deskripsi Singkat:** Logout — Mengakhiri sesi autentikasi pengguna dan mengarahkan kembali ke `/`.
- **Aktor yang Terlibat:** Admin, Merchant, Buyer.
- **UI / View / Page (Boundary):** Tombol `Log Out` (`layouts/navigation.blade.php`), `Keluar (Logout)` (`layouts/admin.blade.php`), atau tombol `Logout` dengan modal konfirmasi (`layouts/seller.blade.php`).
- **Controller / Route / Action / Service (Control):** `POST /logout` (name: `logout`, middleware: `auth`) → `App\Http\Controllers\Auth\AuthenticatedSessionController::destroy(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `DELETE` / invalidasi record di tabel `sessions`.
- **Alur Normal (Step-by-step):**
  1. User menekan tombol logout (form `POST /logout` dengan `@csrf`).
  2. `Auth::guard('web')->logout()`, `$request->session()->invalidate()`, `$request->session()->regenerateToken()`.
  3. Redirect ke `/`.
- **Alur Alternatif / Validasi & Error Handling:** Jika tidak ada CSRF token valid, Laravel mengembalikan HTTP `419`.

#### B.7 API Data User Terautentikasi (Sanctum)
- **Nama Fitur & Deskripsi Singkat:** Get Authenticated API User — Mengembalikan objek user terautentikasi dalam format JSON menggunakan guard Sanctum.
- **Aktor yang Terlibat:** Authenticated API Client (Admin, Merchant, Buyer dengan token Sanctum).
- **UI / View / Page (Boundary):** Tidak ada (JSON API).
- **Controller / Route / Action / Service (Control):** `GET /api/user` (middleware: `auth:sanctum`) → Closure di `routes/api.php` mengembalikan `$request->user()`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `personal_access_tokens` dan `users`.
- **Alur Normal (Step-by-step):** Client mengirim header `Authorization: Bearer <token>`, Sanctum memverifikasi token, dan mengembalikan JSON atribut model `User`.
- **Alur Alternatif / Validasi & Error Handling:** Jika token tidak ada / tidak valid, mengembalikan HTTP `401 Unauthenticated` (JSON karena `bootstrap/app.php` mengaktifkan `shouldRenderJsonWhen` untuk `api/*`).

---

### C. Aktor: Buyer / Customer (`role = buyer`)

#### C.1 Beranda Pembeli & Pencarian Warung/Menu
- **Nama Fitur & Deskripsi Singkat:** Customer Dashboard — Menampilkan daftar warung/gerai, daftar menu tersedia/terlaris, serta pencarian kata kunci menu & nama warung.
- **Aktor yang Terlibat:** Buyer (`role:buyer`).
- **UI / View / Page (Boundary):** `resources/views/customer/dashboard.blade.php` (layout `layouts/app.blade.php`). Input pencarian `q`, tombol `Cari`, kartu warung (link ke `customer.warung.show`), kartu menu (klik gambar membuka modal detail, tombol `+ TAMBAH` memanggil `addToCart`), link `Buka Keranjang`, dan floating cart bar.
- **Controller / Route / Action / Service (Control):** `GET /customer/dashboard` (name: `customer.dashboard`, middleware: `auth`, `role:buyer`) → `App\Http\Controllers\Customer\DashboardController::index(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `App\Models\Menu` (`menus` with `store`, `category`) dan `App\Models\Store` (`stores`).
- **Alur Normal (Step-by-step):**
  1. Buyer membuka `/customer/dashboard` (opsional dengan query `?q=...`).
  2. Controller mengambil `$bestSellers`: `Menu` dengan `availability_status = true`, difilter `name LIKE %search% OR description LIKE %search%` jika `$search !== ''`, diurutkan `orderByDesc('is_bestseller')`.
  3. Controller mengambil `$popularCampus`: 6 `Menu` dengan `availability_status = true` diurutkan `orderByDesc('is_popular_campus')` *(catatan: variabel dikirim ke view, namun tidak dirender di template `customer/dashboard.blade.php`)*.
  4. Controller mengambil `$merchants`: `Store` difilter `store_name LIKE %search%` jika `$search !== ''`, diurutkan `orderByDesc('is_popular')`.
  5. View menampilkan hasil warung dan menu.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika daftar warung kosong: menampilkan `'Belum ada warung yang tersedia.'`.
  - Jika daftar menu kosong: menampilkan `'Menu tidak ditemukan.'`.

#### C.2 Melihat Detail Warung & Filter Menu Klien
- **Nama Fitur & Deskripsi Singkat:** Detail Warung — Menampilkan profil warung, banner 5 menu unggulan, seluruh menu tersedia yang dikelompokkan per kategori, pencarian menu langsung di klien (JavaScript), dan rekomendasi 4 warung lain.
- **Aktor yang Terlibat:** Buyer (`role:buyer`).
- **UI / View / Page (Boundary):** `resources/views/customer/warung/show.blade.php`. Input `#searchMenuInput` (`onkeyup="filterMenuItems()"`), kartu menu (klik membuka modal detail, tombol `TAMBAH` memanggil `addToCart`), tombol `Pilihan Gerai Lain`, kartu rekomendasi warung lain.
- **Controller / Route / Action / Service (Control):** `GET /customer/warung/{slug}` (name: `customer.warung.show`, middleware: `auth`, `role:buyer`) → `App\Http\Controllers\Customer\MerchantController::show(string $slug)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `App\Models\Store` (`stores`) dan `App\Models\Menu` (`menus` with `category`).
- **Alur Normal (Step-by-step):**
  1. Buyer mengklik warung menuju `/customer/warung/{slug}`.
  2. Controller mencari `Store::where('slug', $slug)->first()`.
  3. Mengambil `$products` (`Menu` milik `store_id = $warung->id` dengan `availability_status = true`) dan `$otherWarungs` (maksimal 4 `Store` dengan `id != $warung->id`).
  4. View mengelompokkan `$products` berdasarkan `$item->category?->name ?? 'Menu Utama'` dan menampilkan menu.
  5. Pengetikan pada `#searchMenuInput` menyaring elemen `.menu-card` secara client-side berdasarkan `.menu-item-name`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `slug` tidak ditemukan dan `is_numeric($slug)`: fallback ke `Store::find((int) $slug)`.
  - Jika tetap tidak ditemukan: fallback ke `Store::firstOrFail()` (jika tabel `stores` kosong sama sekali, melempar HTTP `404`).

#### C.3 Detail Menu & Manajemen Keranjang Belanja (Client-Side)
- **Nama Fitur & Deskripsi Singkat:** Keranjang Belanja & Modal Detail Menu — Menambahkan menu ke keranjang lokal browser, mengubah jumlah, menghapus item, dan memastikan keranjang hanya berisi menu dari satu warung dalam satu waktu.
- **Aktor yang Terlibat:** Buyer (`role:buyer`).
- **UI / View / Page (Boundary):** `resources/views/layouts/app.blade.php` (Modal detail produk & Floating Cart Bar) + `resources/js/app.js` (`window.hubbiteCart()`, `Alpine.store('toast')`).
- **Controller / Route / Action / Service (Control):** Murni client-side JavaScript (`openProductDetail(product)`, `addToCart(product)`, `updateQuantity(productId, delta)`, `clearCart()`, `saveCart()`). Tidak ada request ke server.
- **Model / Tabel yang Diakses (Entity):** Tidak mengakses database (`localStorage` key `'hubbite_cart'`).
- **Alur Normal (Step-by-step):**
  1. Buyer mengklik gambar/info menu → `openProductDetail(product)` membuka modal dengan gambar, nama, deskripsi, harga (`discount_price || price`), dan tombol `+ Tambah ke Keranjang`.
  2. Buyer klik `+ TAMBAH` / `+ Tambah ke Keranjang` → `addToCart(product)` menambahkan item baru atau menambah `quantity += 1` jika `id` sudah ada, lalu menyimpan ke `localStorage` dan memunculkan toast `"{product.name} ditambahkan ke keranjang."`.
  3. Floating cart bar muncul otomatis di bagian bawah layar ketika `totalItems > 0`, berisi jumlah item, total harga, dan tombol `Checkout Sekarang` → `route('customer.checkout.index')`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika keranjang sudah berisi menu dari `store_id` berbeda: muncul dialog `confirm('Keranjang berisi menu dari warung lain. Kosongkan keranjang dan ganti dengan menu ini?')`. Jika user memilih batal, aksi dibatalkan; jika ya, keranjang dikosongkan lalu diisi menu baru.
  - Pada `updateQuantity(productId, delta)`: jika hasil `quantity <= 0`, item dihapus dari array keranjang (`splice`).

#### C.4 Checkout & Pembuatan Pesanan
- **Nama Fitur & Deskripsi Singkat:** Checkout Pesanan — Buyer meninjau item keranjang, mengisi alamat pengiriman, memilih opsi pengiriman & metode pembayaran, lalu mengirim pesanan ke backend untuk disimpan secara transaksional.
- **Aktor yang Terlibat:** Buyer (`role:buyer`).
- **UI / View / Page (Boundary):** `resources/views/customer/checkout/index.blade.php` (Alpine component `checkoutPage()`). Input: `deliveryAddress` (default `'Sukapura, Kec. Dayeuhkolot, Kabupaten Bandung'`), tombol `-`/`+` quantity item, radio `delivery_type` (`reguler` Rp 3.000, `express` Rp 5.000, `pickup` Rp 0), input `orderNotes`, radio `payment_method` (`tunai`, `qris`, `transfer`), tombol `Beli Sekarang`.
- **Controller / Route / Action / Service (Control):**
  - `GET /customer/checkout` (name: `customer.checkout.index`, middleware: `auth`, `role:buyer`) → `App\Http\Controllers\Customer\CheckoutController::index()`
  - `POST /customer/checkout/process` (name: `customer.checkout.process`, middleware: `auth`, `role:buyer`) → `App\Http\Controllers\Customer\CheckoutController::process(ProcessCheckoutRequest $request)`
- **Model / Tabel yang Diakses (Entity):** `READ` pada `menus`, `stores`; `CREATE` (dalam `DB::transaction`) pada `orders`, `order_items`, `payments`.
- **Alur Normal (Step-by-step):**
  1. Buyer membuka `/customer/checkout`, mengatur alamat, kuantitas, tipe pengiriman, catatan, dan metode pembayaran, lalu klik `Beli Sekarang`.
  2. `handleCheckoutSubmit()` mengirim JSON via `fetch('POST /customer/checkout/process')` dengan `X-CSRF-TOKEN`.
  3. `ProcessCheckoutRequest` memvalidasi payload.
  4. `CheckoutController::process()` menentukan `$storeId` dari item pertama (`Menu::find(...)` → `store_id`, fallback ke `items[0].store_id`, `items[0].merchant_id`, atau `Store::first()?->id`).
  5. Dalam `DB::transaction`:
     - Generate `order_code` (`'HB-' . date('Ymd') . '-' . strtoupper(Str::random(4))`) dan `order_number` (`'#ORD-' . strtoupper(Str::random(4))`).
     - Hitung ulang `$computedSubtotal` di server berdasarkan `$menu->price` (fallback ke `itemInput['price']`) × `quantity`. *(Catatan: tidak ada pengecekan atau pengurangan kolom `menus.stock`.)*
     - Set `service_type = 'takeaway'` jika `delivery_type === 'pickup'`, selain itu `'delivery'`.
     - Set `$isPaidImmediately = true` jika `payment_method` ada dalam `['qris', 'transfer', 'hubpay']` (`payment_status = 'paid'`, `paid_at = now()`); jika `'tunai'` / `'cash'`, `payment_status = 'pending'`, `paid_at = null`.
     - Set `qris_code = 'HUBBITE-QRIS-' . $orderCode` khusus jika `payment_method === 'qris'`.
     - Insert ke `orders`, loop insert ke `order_items`, dan insert 1 record ke `payments`.
  6. Server mengembalikan JSON `200`: `['status' => 'success', 'order_code' => ..., 'order_id' => ..., 'message' => 'Pesanan berhasil dibuat.']`.
  7. Di browser: jika `paymentMethod === 'qris'`, membuka Modal QRIS (`isQrisModalOpen = true`); jika bukan QRIS (`tunai` / `transfer`), memanggil `clearCart()` dan redirect ke `/customer/checkout/success/{order_code}`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika keranjang kosong di browser: menampilkan empty state `'Keranjang Belanja Masih Kosong'` dengan tombol `Mulai Pesan Sekarang`.
  - Validasi `ProcessCheckoutRequest::rules()`:
    - `customer_name` (`required|string|max:150`), `delivery_address` (`required|string|max:500`), `delivery_type` (`required|string|in:reguler,express,pickup`), `delivery_fee` (`required|numeric|min:0`), `notes` (`nullable|string|max:500`), `payment_method` (`required|string|in:tunai,qris,transfer,cash,hubpay`), `items` (`required|array|min:1`), `items.*.quantity` (`required|integer|min:1`), `items.*.notes` (`nullable|string|max:255`), `subtotal` (`required|numeric|min:0`), `total` (`required|numeric|min:0`).
  - Jika `! $storeId`: server mengembalikan HTTP `422` JSON `['status' => 'error', 'message' => 'Toko atau warung tujuan tidak ditemukan.']`.
  - Jika response `!res.ok` atau `data.status !== 'success'`: browser menampilkan `alert(data.message || 'Gagal memproses pesanan.')`.
  - Jika exception jaringan: browser menampilkan `alert('Terjadi kesalahan saat memproses pesanan.')`.

#### C.5 Simulasi / Konfirmasi Pembayaran QRIS
- **Nama Fitur & Deskripsi Singkat:** Konfirmasi Pembayaran QRIS — Mengonfirmasi pembayaran pesanan (memastikan status `paid` pada `orders` dan `payments`), mengosongkan keranjang, dan mengarahkan ke halaman sukses.
- **Aktor yang Terlibat:** Buyer (`role:buyer`).
- **UI / View / Page (Boundary):** Modal QRIS di `resources/views/customer/checkout/index.blade.php` — Gambar QR dari `api.qrserver.com`, tombol `Simulasikan / Konfirmasi Pembayaran` (`@click="confirmPaymentSuccess()"`), tombol `Tutup`.
- **Controller / Route / Action / Service (Control):** `POST /customer/checkout/confirm/{order_code}` (name: `customer.checkout.confirm`, middleware: `auth`, `role:buyer`) → `App\Http\Controllers\Customer\CheckoutController::confirmPayment(string $order_code)`.
- **Model / Tabel yang Diakses (Entity):** `READ/UPDATE` pada `orders` (`payment_status = 'paid'`) dan `payments` (`payment_status = 'paid'`, `paid_at = now()`).
- **Alur Normal (Step-by-step):**
  1. Buyer mengklik `Simulasikan / Konfirmasi Pembayaran` pada modal QRIS.
  2. JS mengirim `fetch('POST /customer/checkout/confirm/' + currentOrderCode)`.
  3. Controller mencari `Order::where('order_code', $order_code)->firstOrFail()`, memverifikasi kepemilikan, lalu update `payment_status = 'paid'` di `orders` dan `payments` (dengan `paid_at = now()`).
  4. Server mengembalikan JSON `['status' => 'success', 'order_code' => ..., 'payment_status' => 'paid']`.
  5. Browser mengosongkan `localStorage` cart (`clearCart()`), menutup modal, dan redirect ke `/customer/checkout/success/{order_code}`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `order_code` tidak ditemukan: HTTP `404` (`firstOrFail()`).
  - Jika `$order->user_id !== null && Auth::user()?->user_id !== $order->user_id`: `abort(403, 'Akses tidak diizinkan.')`.
  - Jika Buyer menekan tombol `Tutup`: modal ditutup tanpa memanggil endpoint konfirmasi (catatan: order sudah tersimpan di DB pada tahap `checkout.process`).

#### C.6 Halaman Sukses Pesanan
- **Nama Fitur & Deskripsi Singkat:** Checkout Success — Menampilkan konfirmasi keberhasilan pembuatan pesanan beserta ringkasan kode order, warung, metode bayar, status, dan total.
- **Aktor yang Terlibat:** Buyer (`role:buyer`).
- **UI / View / Page (Boundary):** `resources/views/customer/checkout/success.blade.php`. Tombol `Cek Pesanan` (`route('customer.orders.index')`) dan `Kembali ke Beranda` (`route('customer.dashboard')`).
- **Controller / Route / Action / Service (Control):** `GET /customer/checkout/success/{order_code}` (name: `customer.checkout.success`, middleware: `auth`, `role:buyer`) → `App\Http\Controllers\Customer\CheckoutController::success(string $order_code)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `orders` (with `store`, `items.menu`).
- **Alur Normal (Step-by-step):**
  1. Buyer diarahkan ke `/customer/checkout/success/{order_code}`.
  2. Controller memuat order berdasarkan `order_code` dan menampilkan view sukses.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `order_code` tidak ada: HTTP `404` (`firstOrFail()`). *(Catatan: tidak ada pengecekan `$order->user_id` di method `success()`.)*

#### C.7 Melihat Riwayat Pesanan Pembeli
- **Nama Fitur & Deskripsi Singkat:** Riwayat Pesanan — Menampilkan seluruh pesanan milik buyer yang sedang login beserta rincian item, ongkir, status dapur, dan status pembayaran.
- **Aktor yang Terlibat:** Buyer (`role:buyer`).
- **UI / View / Page (Boundary):** `resources/views/customer/orders/index.blade.php`. Tautan `Pesan Menu Baru` / `Pesan Sekarang` (`route('customer.dashboard')`).
- **Controller / Route / Action / Service (Control):** `GET /customer/orders` (name: `customer.orders.index`, middleware: `auth`, `role:buyer`) → `App\Http\Controllers\Customer\OrderController::index()`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `orders` (with `store`, `items.menu`, `buyer`) difilter `where('user_id', Auth::user()?->user_id)` diurutkan `latest('created_at')`.
- **Alur Normal (Step-by-step):**
  1. Buyer membuka menu `Riwayat Pesanan` (`/customer/orders`).
  2. Controller mengambil semua order milik user yang sedang login.
  3. View merender daftar kartu order beserta badge warna berdasarkan `order_status`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$orders->isEmpty()`: menampilkan empty state `'Belum Ada Pesanan'` dan tombol `'Pesan Sekarang'`.

---

### D. Aktor: Merchant / Seller (`role = merchant`)

#### D.1 Dashboard Seller & Pipeline Pesanan Aktif
- **Nama Fitur & Deskripsi Singkat:** Seller Dashboard — Menampilkan ringkasan KPI harian (pendapatan hari ini vs kemarin, jumlah pesanan hari ini, pesanan berjalan, pesanan dine-in & meja terisi, status Go Live) serta 3 kolom pipeline pesanan aktif (`Pesanan Baru`, `Sedang Dimasak`, `Siap / Diantar`) yang bisa langsung diproses.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/dashboard/index.blade.php` (layout `layouts/seller.blade.php`, komponen `components/seller/header-controls.blade.php`). Tombol aksi cepat pada kartu pesanan: `Terima & Masak` (`status=cooking`), `Tolak` (`status=declined`), `Tandai Siap Disajikan / Diantar` (`status=ready`), `Selesaikan Pesanan` (`status=completed`).
- **Controller / Route / Action / Service (Control):** `GET /seller/dashboard` (name: `seller.dashboard`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\DashboardController::index(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `stores`, `orders`, `order_items`, `menus` (query Eloquent & `DB::table('order_items')` untuk 5 menu terlaris `$bestSelling` serta tren penjualan `$trendLabels`/`$trendValues` berdasarkan query `?trend_period=today|7days|30days`).
- **Alur Normal (Step-by-step):**
  1. Merchant membuka `/seller/dashboard`.
  2. Controller mengambil `$store = $request->user()->store`.
  3. Menghitung seluruh metrik KPI, sapaan waktu (`Selamat Pagi` < 12, `Selamat Siang` < 17, `Selamat Malam` ≥ 17), tren penjualan, 5 menu terlaris, dan daftar order (`newOrders`, `cookingOrders`, `readyOrders`, `recentCompleted`).
  4. Merender view `seller.dashboard.index`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `! $store`: `abort(404, 'Store tidak ditemukan untuk akun merchant ini.')`.
  - Jika masing-masing kolom pipeline kosong: menampilkan `'Tidak ada pesanan baru.'`, `'Belum ada pesanan dimasak.'`, `'Belum ada pesanan siap antar.'`.

#### D.2 Ubah Status Operasional Toko (Open / Closed)
- **Nama Fitur & Deskripsi Singkat:** Toggle Store Status — Mengubah status buka/tutup toko secara real-time melalui switch di header seller.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/components/seller/header-controls.blade.php` — Toggle switch `Store Status` (`@click="toggleStore()"`).
- **Controller / Route / Action / Service (Control):** `PATCH /seller/store/status` (name: `seller.store.updateStatus`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\StoreController::updateStatus(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `UPDATE` pada `stores` (`store_status`).
- **Alur Normal (Step-by-step):**
  1. Merchant menekan switch `Store Status`.
  2. Alpine.js mengirim `fetch('PATCH /seller/store/status')` dengan body `{ store_status: 'open' | 'closed' }`.
  3. Controller memvalidasi `'store_status' => ['required', 'in:open,closed']` dan menyimpan perubahan.
  4. Mengembalikan JSON `['success' => true, 'message' => "Status toko berhasil diubah menjadi {$statusText}.", 'store_status' => ...]` (atau `back()->with('success', ...)` untuk non-JSON), dengan `$statusText` berupa `'Buka (Open)'` atau `'Tutup (Closed)'`.
  5. Browser menampilkan toast sukses.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika nilai bukan `open` / `closed`: HTTP `422` validation error.
  - Jika error jaringan di klien: toast error `'Gagal memperbarui status toko'`.

#### D.3 Ubah Status Keramaian Toko (Crowd Status)
- **Nama Fitur & Deskripsi Singkat:** Update Crowd Status — Memperbarui indikator kepadatan antrean warung (`low`, `medium`, `high`).
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/components/seller/header-controls.blade.php` — Dropdown `Crowd Status` berisi opsi `Low (Sepi)`, `Medium (Sedang)`, `High (Ramai)` (`@click="setCrowd(...)"`).
- **Controller / Route / Action / Service (Control):** `PATCH /seller/store/crowd` (name: `seller.store.updateCrowd`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\StoreController::updateCrowd(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `UPDATE` pada `stores` (`crowd_status`).
- **Alur Normal (Step-by-step):**
  1. Merchant memilih tingkat keramaian dari dropdown.
  2. Alpine.js mengirim `fetch('PATCH /seller/store/crowd')` dengan body `{ crowd_status: 'low' | 'medium' | 'high' }`.
  3. Controller memvalidasi `'crowd_status' => ['required', 'in:low,medium,high']`, memperbarui tabel `stores`, dan mengembalikan pesan `"Status keramaian toko berhasil diperbarui ke {$crowdLabel}."` (`Low (Sepi)` / `Medium (Sedang)` / `High (Ramai)`).
  4. Browser menampilkan toast sukses.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika nilai tidak valid: HTTP `422`.
  - Jika gagal jaringan di klien: toast error `'Gagal memperbarui crowd status'`.

#### D.4 Toggle Go Live / Go Offline Toko
- **Nama Fitur & Deskripsi Singkat:** Go Live / Go Offline — Mengaktifkan atau menjeda status operasional `is_live` toko dengan pemeriksaan kelengkapan profil toko dan ketersediaan menu aktif.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** Sidebar di `resources/views/layouts/seller.blade.php` — Form `PATCH /seller/store/go-live` dengan tombol `🟢 Go Live` atau `⏸ Go Offline`.
- **Controller / Route / Action / Service (Control):** `PATCH /seller/store/go-live` (name: `seller.store.goLive`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\StoreController::goLive(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `stores` & `menus` (via `Store::validateGoLiveRequirements()`); `UPDATE` pada `stores` (`is_live`).
- **Alur Normal (Step-by-step):**
  1. Jika `$store->is_live === true`: sistem langsung mengubah `is_live = false` dan mengembalikan flash `warning` (atau JSON) dengan pesan `'Toko sekarang dalam mode Offline (Dijeda). Pesanan baru sementara tidak diterima.'`.
  2. Jika `$store->is_live === false`: sistem memanggil `$store->validateGoLiveRequirements()`.
  3. Jika syarat terpenuhi (`isDetailsComplete()` dan `hasActiveMenus()`): sistem mengubah `is_live = true` dan mengembalikan flash `success` (atau JSON) dengan pesan `'Toko Anda sekarang AKTIF (Go Live)! Pelanggan dapat memesan menu Anda.'`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika syarat Go Live tidak terpenuhi (`! $check['can_go_live']`): mengembalikan HTTP `422` (JSON) atau `back()->with('error', "Tidak dapat Go Live: {$reasonList}")` dengan alasan exact dari `Store::validateGoLiveRequirements()`:
    - `'Informasi toko (nama, alamat, kontak, jam operasional) harus dilengkapi terlebih dahulu di menu Pengaturan.'`
    - `'Toko harus memiliki setidaknya satu menu aktif yang berstatus tersedia.'`

#### D.5 Manajemen Menu — Daftar, Pencarian & Filter Kategori
- **Nama Fitur & Deskripsi Singkat:** Daftar Menu Seller — Menampilkan katalog menu milik toko beserta pencarian nama menu, filter kategori (dropdown & tab pil), dan jumlah menu per kategori.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/menus/index.blade.php`. Input `search`, select/tab `category`, tombol `Tambah Menu Baru`, tombol per kartu (`Tersedia`/`Nonaktif`, `Edit`, `Hapus`).
- **Controller / Route / Action / Service (Control):** `GET /seller/menus` (name: `seller.menus.index`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\MenuController::index(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `stores`, `categories`, `menus`.
- **Alur Normal (Step-by-step):**
  1. Merchant membuka `/seller/menus` (opsional query `?search=...&category=...`).
  2. Controller memfilter `Menu` milik `$store->id` berdasarkan `name LIKE %search%` dan relasi `category.slug` (kecuali `'semua'`), diurutkan `latest()`.
  3. Menghitung `$categoryCounts` per kategori dan merender grid kartu menu (menampilkan overlay `'STOK HABIS'` jika `!$menu->availability_status || $menu->stock <= 0`).
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `! $store`: `abort(404, 'Store tidak ditemukan.')`.
  - Jika menu kosong: menampilkan `'Belum ada menu. Klik Tambah Menu Baru untuk mulai menambahkan katalog.'`.

#### D.6 Manajemen Menu — Tambah Menu Baru
- **Nama Fitur & Deskripsi Singkat:** Create Menu — Menambahkan item menu baru ke katalog toko dengan opsi upload gambar lokal atau URL gambar eksternal.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/menus/create.blade.php`. Form `POST /seller/menus` (`enctype="multipart/form-data"`). Input: `name`, `category_id`, `price`, `stock` (default `50`), `description`, file `image`, `image_url`, select `availability_status` (`1` / `0`). Tombol: `Simpan Menu`, `Batal`.
- **Controller / Route / Action / Service (Control):**
  - `GET /seller/menus/create` (name: `seller.menus.create`) → `App\Http\Controllers\Seller\MenuController::create(Request $request)`
  - `POST /seller/menus` (name: `seller.menus.store`) → `App\Http\Controllers\Seller\MenuController::store(StoreMenuRequest $request)`
- **Model / Tabel yang Diakses (Entity):** `READ` pada `categories`, `stores`; `CREATE` pada `menus`; file write ke `public/uploads/menus/` jika ada file upload.
- **Alur Normal (Step-by-step):**
  1. Merchant membuka form tambah menu, mengisi seluruh field, lalu klik `Simpan Menu`.
  2. `StoreMenuRequest` memverifikasi `authorize()` (`isMerchant()`) dan memvalidasi input.
  3. Jika ada file `image`: buat folder `public/uploads/menus` bila belum ada, pindahkan file dengan nama `time() . '_' . Str::slug($name) . '.' . $ext`, simpan path `'uploads/menus/' . $fileName`. Jika tidak ada file namun `image_url` terisi, simpan `image_url`.
  4. Insert record `Menu` dengan `slug = Str::slug($name) . '-' . Str::lower(Str::random(4))`.
  5. Redirect ke `route('seller.menus.index')` dengan flash `success`: `"Menu '{$validated['name']}' berhasil ditambahkan ke daftar menu."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi `StoreMenuRequest::rules()`:
    - `'name' => ['required', 'string', 'max:255']`
    - `'category_id' => ['required', 'exists:categories,id']`
    - `'price' => ['required', 'numeric', 'min:0']`
    - `'description' => ['nullable', 'string']`
    - `'stock' => ['required', 'integer', 'min:0']`
    - `'availability_status' => ['required', 'boolean']`
    - `'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048']`
    - `'image_url' => ['nullable', 'url', 'max:1000']`

#### D.7 Manajemen Menu — Edit & Perbarui Menu
- **Nama Fitur & Deskripsi Singkat:** Edit Menu — Memperbarui informasi, harga, stok, gambar, dan status ketersediaan menu milik toko sendiri.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/menus/edit.blade.php`. Form `PUT /seller/menus/{menu}` (`enctype="multipart/form-data"`). Input sama seperti create menu. Tombol: `Simpan Perubahan`, `Batal`.
- **Controller / Route / Action / Service (Control):**
  - `GET /seller/menus/{menu}/edit` (name: `seller.menus.edit`) → `App\Http\Controllers\Seller\MenuController::edit(Request $request, Menu $menu)`
  - `PUT/PATCH /seller/menus/{menu}` (name: `seller.menus.update`) → `App\Http\Controllers\Seller\MenuController::update(UpdateMenuRequest $request, Menu $menu)`
- **Model / Tabel yang Diakses (Entity):** `READ` pada `categories`, `menus`; `UPDATE` pada `menus`; file write ke `public/uploads/menus/` jika upload baru.
- **Alur Normal (Step-by-step):**
  1. Merchant klik `Edit` pada menu, ubah data, lalu klik `Simpan Perubahan`.
  2. Controller memverifikasi `$menu->store_id === $store->id`.
  3. `UpdateMenuRequest` memvalidasi input (aturan identik dengan `StoreMenuRequest`).
  4. Mempertahankan `$menu->getRawOriginal('image')` bila tidak ada file upload/URL baru, lalu update record `Menu`.
  5. Redirect ke `route('seller.menus.index')` dengan flash `success`: `"Menu '{$menu->name}' berhasil diperbarui."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$menu->store_id !== $store->id` (pada `edit` maupun `update`): `abort(403, 'Akses tidak diizinkan.')`.
  - Jika menu tidak ditemukan / sudah soft-deleted: HTTP `404`.

#### D.8 Manajemen Menu — Toggle Ketersediaan Cepat
- **Nama Fitur & Deskripsi Singkat:** Toggle Availability Menu — Mengubah cepat status `availability_status` menu (Tersedia ↔ Nonaktif) sekaligus menyesuaikan stok otomatis.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** Tombol `Tersedia` / `Nonaktif` di kartu menu `resources/views/seller/menus/index.blade.php` (`@click="toggleAvailability(...)"`).
- **Controller / Route / Action / Service (Control):** `PATCH /seller/menus/{menu}/toggle` (name: `seller.menus.toggle`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\MenuController::toggleAvailability(Request $request, Menu $menu)`.
- **Model / Tabel yang Diakses (Entity):** `UPDATE` pada `menus` (`availability_status`, `stock`).
- **Alur Normal (Step-by-step):**
  1. Merchant mengklik tombol status pada kartu menu.
  2. Alpine.js mengirim `fetch('PATCH /seller/menus/{menu}/toggle')`.
  3. Controller memverifikasi `$menu->store_id === $store->id`.
  4. Membalik `$newStatus = ! $menu->availability_status` dan mengupdate `stock` menjadi `max($menu->stock, 10)` jika aktif, atau `0` jika nonaktif.
  5. Mengembalikan JSON dengan pesan `"Status ketersediaan menu '{$menu->name}' diubah menjadi {$statusLabel}."` (`Tersedia` / `Habis`).
  6. Browser menampilkan toast sukses dan memuat ulang halaman setelah 400ms.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$menu->store_id !== $store->id`: `abort(403, 'Akses tidak diizinkan.')`.
  - Jika response `success` falsy di klien: toast `'Gagal mengubah status'`; jika error jaringan: toast `'Terjadi kesalahan jaringan'`.

#### D.9 Manajemen Menu — Hapus Menu (Soft Delete)
- **Nama Fitur & Deskripsi Singkat:** Delete Menu — Menghapus menu secara lunak (`deleted_at` diisi, data historis di `order_items` tetap terjaga via `withTrashed()`).
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** Tombol `Hapus` di `resources/views/seller/menus/index.blade.php` → membuka modal konfirmasi dengan form `DELETE /seller/menus/{menu}` dan tombol `Batal` / `Ya, Hapus`.
- **Controller / Route / Action / Service (Control):** `DELETE /seller/menus/{menu}` (name: `seller.menus.destroy`) → `App\Http\Controllers\Seller\MenuController::destroy(Request $request, Menu $menu)`.
- **Model / Tabel yang Diakses (Entity):** `UPDATE` (`deleted_at`) pada `menus` (SoftDeletes).
- **Alur Normal (Step-by-step):**
  1. Merchant klik `Hapus`, lalu konfirmasi `Ya, Hapus` di modal.
  2. Controller memverifikasi `$menu->store_id === $store->id` lalu memanggil `$menu->delete()`.
  3. Redirect ke `route('seller.menus.index')` dengan flash `success`: `"Menu '{$menuName}' berhasil dihapus dari daftar menu."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$menu->store_id !== $store->id`: `abort(403, 'Akses tidak diizinkan.')`.

#### D.10 Kelola Pesanan Seller — Daftar, Filter & Statistik
- **Nama Fitur & Deskripsi Singkat:** Seller Order History — Menampilkan daftar pesanan toko dengan pagination (8/halaman), filter status/waktu/layanan/pembayaran, pencarian teks, dan tombol aksi cepat status.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/orders/index.blade.php`. Tab filter status (`Semua`, `Baru`, `Dimasak`, `Siap`, `Selesai`, `Ditolak/Batal`), form `search`, tombol `Export CSV`, tautan detail order, dan tombol aksi cepat status (`Masak`, `Tolak`, `Siap`, `Selesai`).
- **Controller / Route / Action / Service (Control):** `GET /seller/orders` (name: `seller.orders.index`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\OrderController::index(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `stores`, `orders`, `order_items`, `payments`.
- **Alur Normal (Step-by-step):**
  1. Merchant membuka `/seller/orders` dengan parameter opsional `time` (`all|today|7days|30days|custom` + `date_from`/`date_to`), `status` (`all|new|cooking|ready|completed|cancelled`), `service`, `payment`, dan `search`.
  2. Controller memfilter query (khusus `status=cancelled` mencakup `cancelled` dan `declined`), menghitung statistik periode (`totalCompleted`, `totalRevenue`, `avgCookTime`, `totalCancelled`, `cancelRatio`, `statusCounts`), dan memaginasi 8 order per halaman.
  3. Merender tabel pesanan.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `! $store`: `abort(404, 'Store tidak ditemukan.')`.
  - Jika tidak ada hasil: menampilkan `'Tidak ada pesanan.'`.

#### D.11 Kelola Pesanan Seller — Detail Pesanan
- **Nama Fitur & Deskripsi Singkat:** Detail Pesanan Seller — Menampilkan rincian item, alamat, metode pembayaran, status, dan total satu pesanan (mendukung view HTML maupun JSON jika `Accept: application/json`).
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/orders/show.blade.php`. Tautan `← Kembali ke Daftar Pesanan`.
- **Controller / Route / Action / Service (Control):** `GET /seller/orders/{order}` (name: `seller.orders.show`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\OrderController::show(Request $request, Order $order)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `orders` (with `items`, `payment`).
- **Alur Normal (Step-by-step):**
  1. Merchant mengklik kode order atau tombol `Detail`.
  2. Controller memverifikasi `$order->store_id === $store->id` lalu memuat relasi `items` dan `payment`.
  3. Mengembalikan JSON `['success' => true, 'order' => $order]` jika `wantsJson()`, selain itu view `seller.orders.show`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$order->store_id !== $store->id`: `abort(403, 'Akses tidak diizinkan.')`.

#### D.12 Kelola Pesanan Seller — Ubah Status Pesanan (State Machine)
- **Nama Fitur & Deskripsi Singkat:** Update Order Status — Memindahkan pesanan ke tahap berikutnya secara ketat sesuai aturan transisi `Order::canTransitionTo()`, mencatat timestamp tiap tahap, dan menghitung waktu masak saat selesai.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** Form `PATCH` pada `resources/views/seller/dashboard/index.blade.php` dan `resources/views/seller/orders/index.blade.php` (hidden input `status` = `cooking` | `declined` | `ready` | `completed`).
- **Controller / Route / Action / Service (Control):** `PATCH /seller/orders/{order}/status` (name: `seller.orders.updateStatus`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\OrderController::updateStatus(Request $request, Order $order)`.
- **Model / Tabel yang Diakses (Entity):** `READ/UPDATE` pada `orders` (`order_status`, `cooking_at`, `ready_at`, `completed_at`, `preparation_time_minutes`, `decline_reason`).
- **Alur Normal (Step-by-step):**
  1. Merchant menekan tombol transisi status pada pesanan.
  2. Controller memverifikasi `$order->store_id === $store->id`.
  3. Memvalidasi `'status' => ['required', 'string', 'in:cooking,ready,completed,declined,cancelled']` dan `'decline_reason' => ['nullable', 'string', 'max:500']`.
  4. Mengecek `$order->canTransitionTo($newStatus)`:
     - `new` → `cooking` (set `cooking_at = now()`) / `declined` / `cancelled` (set `decline_reason`, default `'Pesanan ditolak/dibatalkan oleh warung.'`).
     - `cooking` → `ready` (set `ready_at = now()`) / `cancelled`.
     - `ready` → `completed` (set `completed_at = now()`, dan jika `cooking_at` terisi hitung `preparation_time_minutes = max(1, (int) $order->cooking_at->diffInMinutes(now()))`).
  5. Simpan perubahan dan kembalikan flash `success` (atau JSON) dengan pesan `"Status pesanan {$order->order_number} berhasil diubah menjadi: {$label}"`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$order->store_id !== $store->id`: `abort(403, 'Akses tidak diizinkan.')`.
  - Jika transisi status tidak diizinkan (`! $order->canTransitionTo($newStatus)`): mengembalikan HTTP `422` (JSON) atau `back()->with('error', ...)` dengan pesan exact: `"Transisi status dari '{$order->order_status}' ke '{$newStatus}' tidak diizinkan."`.

#### D.13 Kelola Pesanan Seller — Export Riwayat Pesanan ke CSV
- **Nama Fitur & Deskripsi Singkat:** Export Order CSV — Mengunduh daftar pesanan toko (mengikuti filter query `time`, `status`, `service`, `payment`) dalam file CSV ber-encoding UTF-8 BOM.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** Tombol `Export CSV` pada `resources/views/seller/orders/index.blade.php`.
- **Controller / Route / Action / Service (Control):** `GET /seller/orders/export` (name: `seller.orders.export`, middleware: `auth`, `role:merchant`) → `App\Http\Controllers\Seller\OrderController::export(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `orders` (with `items`, `payment`).
- **Alur Normal (Step-by-step):**
  1. Merchant mengklik `Export CSV`.
  2. Controller memfilter order sesuai query string dan men-stream file `HubBite_Laporan_Pesanan_YYYYMMDD_HHMMSS.csv` dengan kolom: `Order ID`, `Tanggal & Waktu`, `Nama Pelanggan`, `Lokasi / Meja`, `Tipe Layanan`, `Item Pesanan`, `Metode Pembayaran`, `Total (Rp)`, `Status Pesanan`, `Waktu Masak (Menit)`, `Catatan`.
- **Alur Alternatif / Validasi & Error Handling:** Jika tidak ada data cocok, tetap mengunduh CSV berisi header kolom saja.

#### D.14 Analitik Penjualan, Efisiensi Dapur, Optimasi Menu & Export CSV
- **Nama Fitur & Deskripsi Singkat:** Seller Analytics Suite — Menyediakan 3 tampilan analitik (Ringkasan Penjualan/Pengunjung/Konversi, Efisiensi Waktu Masak Dapur, Rekomendasi Optimasi Menu Nonaktif/Slow-Moving) serta unduhan laporan CSV.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):**
  - `resources/views/seller/analytics/index.blade.php` — Filter periode (`Hari Ini`, `7 Hari`, `30 Hari`), tautan `Efisiensi Dapur`, `Optimasi Menu`, `Export CSV`, kartu KPI & tabel ringkasan harian.
  - `resources/views/seller/analytics/kitchen.blade.php` — Rata-rata waktu masak, jumlah order > 15 menit, dan waktu persiapan per menu (top 8 terlama).
  - `resources/views/seller/analytics/optimization.blade.php` — Daftar menu nonaktif/stok habis (dengan link `Perbarui` ke `seller.menus.edit`) dan daftar menu belum terjual 30 hari terakhir.
- **Controller / Route / Action / Service (Control):**
  - `GET /seller/analytics` (`seller.analytics.index`) → `App\Http\Controllers\Seller\AnalyticsController::index(Request $request)`
  - `GET /seller/analytics/kitchen` (`seller.analytics.kitchen`) → `App\Http\Controllers\Seller\AnalyticsController::kitchen(Request $request)`
  - `GET /seller/analytics/optimization` (`seller.analytics.optimization`) → `App\Http\Controllers\Seller\AnalyticsController::optimization(Request $request)`
  - `GET /seller/analytics/export` (`seller.analytics.export`) → `App\Http\Controllers\Seller\AnalyticsController::export(Request $request)`
- **Model / Tabel yang Diakses (Entity):** `READ` pada `stores`, `orders`, `order_items`, `menus`, `store_visits`.
- **Alur Normal (Step-by-step):**
  1. **`index`**: Membaca `?period=today|7days|30days` (default `30days`), menghitung `totalSales` vs `prevSales` (default growth `12.4` jika `prevSales == 0`), `uniqueVisitors` dari `store_visits` (fallback ke distinct `orders.customer_name` bila `0`; default `visitorGrowth = -3.2` bila `prevVisitors == 0`), `conversionRate` (default `3.85` bila `uniqueVisitors == 0`; `conversionGrowth` hardcoded `0.8`), serta seri harian.
  2. **`kitchen`**: Menghitung `avgPrepTime` (default `12` menit jika null), `slowOrdersCount` (`preparation_time_minutes > 15`), dan rata-rata `preparation_time_minutes` per `menu_name` (limit 8).
  3. **`optimization`**: Menampilkan `$inactiveMenus` (`availability_status = false` atau `stock <= 0`) dan `$slowMovingMenus` (menu yang `id`-nya tidak muncul di `order_items` selama 30 hari terakhir).
  4. **`export`**: Men-stream file `HubBite_Analisis_Penjualan_YYYYMMDD_HHMMSS.csv` berdasarkan `?period=`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Pada `AnalyticsController::index()`: jika `! $store`, `abort(404, 'Store tidak ditemukan.')`.
  - Empty states pada view: `'Belum ada data order selesai.'`, `'Semua menu aktif dan memiliki stok.'`, `'Semua menu memiliki transaksi dalam 30 hari terakhir.'`.

#### D.15 Pengaturan Profil Toko
- **Nama Fitur & Deskripsi Singkat:** Store Settings — Melihat dan memperbarui informasi operasional toko (diperlukan sebagai syarat `Go Live`).
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/settings/index.blade.php`. Form `PUT /seller/settings`. Input: `store_name`, `address`, `description`, `contact`, `opening_time`, `closing_time`. Tombol: `Simpan Pengaturan`.
- **Controller / Route / Action / Service (Control):**
  - `GET /seller/settings` (`seller.settings.index`) → `App\Http\Controllers\Seller\SettingsController::index(Request $request)`
  - `PUT /seller/settings` (`seller.settings.update`) → `App\Http\Controllers\Seller\SettingsController::update(Request $request)`
- **Model / Tabel yang Diakses (Entity):** `READ/UPDATE` pada `stores`.
- **Alur Normal (Step-by-step):**
  1. Merchant membuka `/seller/settings`, mengubah data toko, dan klik `Simpan Pengaturan`.
  2. Controller memvalidasi input dan memperbarui `$store`.
  3. Redirect ke `route('seller.settings.index')` dengan flash `success`: `'Informasi toko berhasil disimpan dan diperbarui.'`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi `Request::validate`:
    - `'store_name' => ['required', 'string', 'max:255']`
    - `'address' => ['required', 'string']`
    - `'description' => ['nullable', 'string']`
    - `'contact' => ['required', 'string', 'max:50']`
    - `'opening_time' => ['required', 'string', 'max:10']`
    - `'closing_time' => ['required', 'string', 'max:10']`

#### D.16 Pusat Bantuan Seller
- **Nama Fitur & Deskripsi Singkat:** Help Center — Menampilkan halaman FAQ statis terkait cara memproses pesanan dan syarat Go Live.
- **Aktor yang Terlibat:** Merchant (`role:merchant`).
- **UI / View / Page (Boundary):** `resources/views/seller/help/index.blade.php`.
- **Controller / Route / Action / Service (Control):** `GET /seller/help` (`seller.help`) → `App\Http\Controllers\Seller\HelpController::index(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `stores` (`$request->user()->store`).
- **Alur Normal (Step-by-step):** Merchant mengklik `Help Center` di sidebar, sistem merender halaman FAQ.
- **Alur Alternatif / Validasi & Error Handling:** Tidak ada.

---

### E. Aktor: Administrator (`role = admin`)

#### E.1 Manajemen Pengguna — Daftar, Pencarian & Filter Role
- **Nama Fitur & Deskripsi Singkat:** Daftar Pengguna Admin — Menampilkan tabel seluruh akun (10 per halaman), kartu ringkasan jumlah per role, pencarian (`username`, `email`, atau `user_id` numerik), dan filter role.
- **Aktor yang Terlibat:** Admin (`admin` middleware).
- **UI / View / Page (Boundary):** `resources/views/admin/users/index.blade.php` (layout `layouts/admin.blade.php`). Kartu filter role, input `search`, select `role`, tombol `Cari`, `Reset`, `Tambah Pengguna Baru`, serta aksi baris (`Detail`, `Edit`, `Hapus`).
- **Controller / Route / Action / Service (Control):** `GET /admin/users` (name: `admin.users.index`, middleware: `auth`, `admin`) → `App\Http\Controllers\Admin\UserController::index(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `App\Models\User` (`users`).
- **Alur Normal (Step-by-step):**
  1. Admin membuka `/admin/users` (opsional `?search=...&role=semua|admin|merchant|buyer`).
  2. Controller memfilter query (termasuk exact match `user_id` jika `is_numeric($search)`), mengurutkan `orderByDesc('user_id')`, memaginasi 10 per halaman, dan menghitung `$roleCounts`.
  3. Merender tabel pengguna; tombol `Hapus` pada baris akun admin yang sedang login dinonaktifkan (`cursor-not-allowed`).
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika role tidak valid pada query string: fallback ke `'semua'`.
  - Jika hasil kosong: menampilkan `'Tidak ada pengguna ditemukan'`.

#### E.2 Manajemen Pengguna — Tambah Pengguna Baru
- **Nama Fitur & Deskripsi Singkat:** Create User — Membuat akun pengguna baru untuk role `admin`, `merchant`, atau `buyer`.
- **Aktor yang Terlibat:** Admin (`admin` middleware).
- **UI / View / Page (Boundary):** `resources/views/admin/users/create.blade.php`. Form `POST /admin/users`. Input: `username`, `email`, radio `role` (`admin` / `merchant` / `buyer`, default `buyer`), `password`, `password_confirmation`. Tombol: `Simpan Pengguna`, `Batal`.
- **Controller / Route / Action / Service (Control):**
  - `GET /admin/users/create` (`admin.users.create`) → `App\Http\Controllers\Admin\UserController::create()`
  - `POST /admin/users` (`admin.users.store`) → `App\Http\Controllers\Admin\UserController::store(StoreUserRequest $request)`
- **Model / Tabel yang Diakses (Entity):** `CREATE` pada `users`.
- **Alur Normal (Step-by-step):**
  1. Admin mengisi formulir pengguna baru lalu klik `Simpan Pengguna`.
  2. `StoreUserRequest` mengecek `authorize()` (`isAdmin()`) dan memvalidasi input.
  3. Controller membuat record `User` dengan `Hash::make($validated['password'])`.
  4. Redirect ke `route('admin.users.index')` dengan flash `success`: `"Pengguna '{$user->username}' ({$user->role}) berhasil ditambahkan."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi & pesan error exact di `App\Http\Requests\Admin\StoreUserRequest`:
    - `'username.required' => 'Username wajib diisi.'` (`max:100`)
    - `'email.required' => 'Alamat email wajib diisi.'`
    - `'email.email' => 'Format alamat email tidak valid.'` (`lowercase`, `max:150`)
    - `'email.unique' => 'Email ini sudah terdaftar pada pengguna lain.'`
    - `'role.required' => 'Role pengguna wajib dipilih.'`
    - `'role.in' => 'Pilihan role tidak valid.'` (`admin`, `merchant`, `buyer`)
    - `'password.required' => 'Kata sandi wajib diisi.'`
    - `'password.min' => 'Kata sandi minimal 6 karakter.'`
    - `'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.'`

#### E.3 Manajemen Pengguna — Detail Pengguna
- **Nama Fitur & Deskripsi Singkat:** Detail User — Menampilkan profil lengkap, role sistem, dan status sesi pengguna terpilih.
- **Aktor yang Terlibat:** Admin (`admin` middleware).
- **UI / View / Page (Boundary):** `resources/views/admin/users/show.blade.php`. Tombol `Kembali`, `Edit Pengguna`, dan `Hapus Pengguna` (disembunyikan untuk akun sendiri).
- **Controller / Route / Action / Service (Control):** `GET /admin/users/{user}` (`admin.users.show`) → `App\Http\Controllers\Admin\UserController::show(User $user)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `users` (route model binding via `user_id`).
- **Alur Normal (Step-by-step):** Admin klik `Detail`, sistem memuat `User` dan menampilkan kartu detail.
- **Alur Alternatif / Validasi & Error Handling:** Jika `user_id` tidak ditemukan: HTTP `404`.

#### E.4 Manajemen Pengguna — Edit & Perbarui Pengguna
- **Nama Fitur & Deskripsi Singkat:** Update User — Memperbarui username, email, role, serta opsional mengatur ulang password pengguna, dengan larangan menurunkan role akun Admin sendiri.
- **Aktor yang Terlibat:** Admin (`admin` middleware).
- **UI / View / Page (Boundary):** `resources/views/admin/users/edit.blade.php`. Form `PUT /admin/users/{user}`. Input: `username`, `email`, radio `role`, opsional `password`, `password_confirmation`. Tombol: `Simpan Perubahan`, `Batal`.
- **Controller / Route / Action / Service (Control):**
  - `GET /admin/users/{user}/edit` (`admin.users.edit`) → `App\Http\Controllers\Admin\UserController::edit(User $user)`
  - `PUT/PATCH /admin/users/{user}` (`admin.users.update`) → `App\Http\Controllers\Admin\UserController::update(UpdateUserRequest $request, User $user)`
- **Model / Tabel yang Diakses (Entity):** `READ/UPDATE` pada `users`.
- **Alur Normal (Step-by-step):**
  1. Admin membuka halaman edit, mengubah data, lalu klik `Simpan Perubahan`.
  2. `UpdateUserRequest` memvalidasi input (email unique mengabaikan `$targetUser->user_id`).
  3. Controller mengecek agar admin tidak menurunkan rolenya sendiri.
  4. Jika `password` diisi, password baru di-hash; selain itu password lama dipertahankan.
  5. `$user->update($updateData)`, redirect ke `route('admin.users.index')` dengan flash `success`: `"Data pengguna '{$user->username}' berhasil diperbarui."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$request->user()->user_id === $user->user_id && $validated['role'] !== User::ROLE_ADMIN`: `back()->withInput()->with('error', 'Anda tidak dapat menurunkan role akun Admin yang sedang Anda gunakan sendiri.')`.
  - Validasi & pesan error exact di `App\Http\Requests\Admin\UpdateUserRequest`:
    - `'username.required' => 'Username wajib diisi.'`
    - `'email.required' => 'Alamat email wajib diisi.'`
    - `'email.email' => 'Format alamat email tidak valid.'`
    - `'email.unique' => 'Email ini sudah digunakan oleh pengguna lain.'`
    - `'role.required' => 'Role pengguna wajib dipilih.'`
    - `'role.in' => 'Pilihan role tidak valid.'`
    - `'password.min' => 'Kata sandi baru minimal 6 karakter.'` (`nullable`)
    - `'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.'`

#### E.5 Manajemen Pengguna — Hapus Pengguna
- **Nama Fitur & Deskripsi Singkat:** Delete User — Menghapus akun pengguna dari sistem dengan proteksi tidak bisa menghapus akun sendiri.
- **Aktor yang Terlibat:** Admin (`admin` middleware).
- **UI / View / Page (Boundary):** Modal `#deleteUserModal` pada `resources/views/admin/users/index.blade.php` atau form dengan `confirm(...)` pada `resources/views/admin/users/show.blade.php`. Form `DELETE /admin/users/{user}`.
- **Controller / Route / Action / Service (Control):** `DELETE /admin/users/{user}` (`admin.users.destroy`) → `App\Http\Controllers\Admin\UserController::destroy(Request $request, User $user)`.
- **Model / Tabel yang Diakses (Entity):** `DELETE` pada `users`.
- **Alur Normal (Step-by-step):**
  1. Admin mengonfirmasi penghapusan pengguna.
  2. Controller memverifikasi `$request->user()->user_id !== $user->user_id`, lalu menghapus user.
  3. Redirect ke `route('admin.users.index')` dengan flash `success`: `"Pengguna '{$deletedUsername}' berhasil dihapus dari sistem."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika `$request->user()->user_id === $user->user_id`: redirect ke `admin.users.index` dengan flash `error`: `'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.'`.

#### E.6 Kelola Semua Pesanan — Daftar, Pencarian & Filter Status
- **Nama Fitur & Deskripsi Singkat:** Monitoring Semua Pesanan — Menampilkan seluruh pesanan lintas warung (10 per halaman) dengan kartu ringkasan status, pencarian kode/nama pelanggan, dan filter status.
- **Aktor yang Terlibat:** Admin (`admin` middleware).
- **UI / View / Page (Boundary):** `resources/views/admin/orders/index.blade.php`. Kartu filter status (`Semua`, `Baru (New)`, `Dimasak`, `Siap Antar`, `Selesai`), form `search`, tombol `+ Tambah Pesanan`, select inline ubah `order_status`, dan tombol `Hapus`.
- **Controller / Route / Action / Service (Control):** `GET /admin/orders` (`admin.orders.index`, middleware: `auth`, `admin`) → `App\Http\Controllers\Admin\OrderController::index(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `orders` (with `store`, `items`, `buyer`) dan `stores` (untuk dropdown modal tambah pesanan).
- **Alur Normal (Step-by-step):**
  1. Admin membuka `/admin/orders` (opsional `?search=...&status=...`).
  2. Controller memfilter berdasarkan `order_code`, `order_number`, `customer_name` dan `order_status`, lalu memaginasi 10 per halaman serta menghitung `$statusCounts`.
  3. Merender tabel seluruh pesanan.
- **Alur Alternatif / Validasi & Error Handling:**
  - Jika hasil kosong: menampilkan `'Belum ada data pesanan.'`.

#### E.7 Kelola Semua Pesanan — Tambah Pesanan Manual
- **Nama Fitur & Deskripsi Singkat:** Create Manual Order — Membuat pesanan manual beserta 1 item pesanan melalui modal di panel Admin (atau via API JSON).
- **Aktor yang Terlibat:** Admin (`admin` middleware) / API Client (lihat F.1).
- **UI / View / Page (Boundary):** Modal `#createOrderModal` di `resources/views/admin/orders/index.blade.php`. Form `POST /admin/orders`. Input: select `store_id`, `customer_name`, `item_name`, `total_price`. Tombol: `Simpan`, `Batal`.
- **Controller / Route / Action / Service (Control):** `POST /admin/orders` (`admin.orders.store`) → `App\Http\Controllers\Admin\OrderController::store(Request $request)`.
- **Model / Tabel yang Diakses (Entity):** `READ` pada `stores`; `CREATE` (dalam `DB::transaction`) pada `orders` dan `order_items` *(catatan: tidak membuat record di tabel `payments`)*.
- **Alur Normal (Step-by-step):**
  1. Admin klik `+ Tambah Pesanan`, mengisi form modal, dan klik `Simpan`.
  2. Controller memvalidasi input dan mengambil `$storeId = $validated['store_id'] ?? Store::first()?->id`.
  3. Dalam `DB::transaction`, membuat `Order` (default `delivery_address = 'Lokasi Kampus HubBite'`, `service_type = 'delivery'`, `delivery_type = 'reguler'`, `delivery_fee = 0`, `payment_method = 'tunai'`, `payment_status = 'pending'`, `order_status = 'new'`, `received_at = now()`) dan 1 `OrderItem` (`quantity = 1`, `menu_id = null`).
  4. Jika `wantsJson()`: HTTP `201` `['success' => true, 'data' => $order->load('items')]`; selain itu redirect ke `admin.orders.index` dengan flash `success`: `"Pesanan {$order->order_code} berhasil ditambahkan."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi `Request::validate`:
    - `'customer_name' => ['required', 'string', 'max:150']`
    - `'store_id' => ['nullable', 'exists:stores,id']`
    - `'item_name' => ['required', 'string', 'max:255']`
    - `'total_price' => ['required', 'numeric', 'min:0']`
    - `'order_status' => ['nullable', Rule::in(array_keys(Order::statusLabels()))]`
    - `'delivery_address' => ['nullable', 'string', 'max:500']`
  - Jika `! $storeId`: `back()->with('error', 'Belum ada data toko/warung di sistem.')`.

#### E.8 Kelola Semua Pesanan — Ubah Status / Data Pesanan
- **Nama Fitur & Deskripsi Singkat:** Update Order Admin — Mengubah status pesanan secara bebas (tanpa batasan `canTransitionTo()`), nama pelanggan, total harga, atau status pembayaran, sambil mengisi timestamp `cooking_at`/`ready_at`/`completed_at` bila belum terisi.
- **Aktor yang Terlibat:** Admin (`admin` middleware) / API Client (lihat F.1).
- **UI / View / Page (Boundary):** Select inline `name="order_status"` (`onchange="this.form.submit()"`) pada setiap baris tabel di `resources/views/admin/orders/index.blade.php` (form `PUT /admin/orders/{order}`).
- **Controller / Route / Action / Service (Control):** `PUT/PATCH /admin/orders/{order}` (`admin.orders.update`) → `App\Http\Controllers\Admin\OrderController::update(Request $request, Order $order)`.
- **Model / Tabel yang Diakses (Entity):** `UPDATE` pada `orders`.
- **Alur Normal (Step-by-step):**
  1. Admin memilih status baru pada dropdown baris pesanan (form otomatis terkirim).
  2. Controller memvalidasi field `sometimes` (`customer_name`, `total_price`, `order_status`, `status`, `payment_status`).
  3. Memperbarui status & timestamp tahap terkait jika sebelumnya kosong, serta menyimpan ke DB.
  4. Jika `wantsJson()`: JSON `['success' => true, 'data' => $order->fresh('items')]`; selain itu redirect ke `admin.orders.index` dengan flash `success`: `"Pesanan {$order->order_code} berhasil diperbarui."`.
- **Alur Alternatif / Validasi & Error Handling:**
  - Validasi: `order_status`/`status` harus ada dalam `['new', 'cooking', 'ready', 'completed', 'declined', 'cancelled']`; `payment_status` harus dalam `['pending', 'paid', 'failed']`; `total_price` (`numeric`, `min:0`).

#### E.9 Kelola Semua Pesanan — Hapus Pesanan
- **Nama Fitur & Deskripsi Singkat:** Delete Order Admin — Menghapus permanen data pesanan (termasuk `order_items` & `payments` secara cascade di database).
- **Aktor yang Terlibat:** Admin (`admin` middleware) / API Client (lihat F.1).
- **UI / View / Page (Boundary):** Tombol `Hapus` dengan `onsubmit="return confirm('Hapus pesanan ini?')"` pada `resources/views/admin/orders/index.blade.php` (form `DELETE /admin/orders/{order}`).
- **Controller / Route / Action / Service (Control):** `DELETE /admin/orders/{order}` (`admin.orders.destroy`) → `App\Http\Controllers\Admin\OrderController::destroy(Request $request, Order $order)`.
- **Model / Tabel yang Diakses (Entity):** `DELETE` pada `orders` (cascade ke `order_items` dan `payments`).
- **Alur Normal (Step-by-step):**
  1. Admin mengklik `Hapus` dan menyetujui dialog konfirmasi.
  2. Controller menghapus `$order`.
  3. Jika `wantsJson()`: JSON `['success' => true, 'message' => 'Pesanan berhasil dihapus']`; selain itu redirect ke `admin.orders.index` dengan flash `success`: `"Pesanan {$orderCode} berhasil dihapus."`.
- **Alur Alternatif / Validasi & Error Handling:** Jika `{order}` tidak ditemukan: HTTP `404`.

---

### F. Aktor: API Client / Publik (Endpoint API Tanpa Middleware Auth)

#### F.1 API CRUD Pesanan Admin (`/api/admin/orders`)
- **Nama Fitur & Deskripsi Singkat:** JSON API Manajemen Pesanan — Menyediakan daftar seluruh pesanan beserta CRUD dalam format JSON menggunakan `App\Http\Controllers\Admin\OrderController`.
- **Aktor yang Terlibat:** Klien API mana pun (saat ini **tidak memiliki middleware `auth`, `auth:sanctum`, ataupun `admin`** di `routes/api.php`).
- **UI / View / Page (Boundary):** Tidak ada (JSON API).
- **Controller / Route / Action / Service (Control):**
  - `GET /api/admin/orders` (`api.admin.orders.index`) → `App\Http\Controllers\Admin\OrderController::apiIndex()`
  - `POST /api/admin/orders` (`api.admin.orders.store`) → `App\Http\Controllers\Admin\OrderController::store(Request $request)`
  - `PUT /api/admin/orders/{order}` (`api.admin.orders.update`) → `App\Http\Controllers\Admin\OrderController::update(Request $request, Order $order)`
  - `DELETE /api/admin/orders/{order}` (`api.admin.orders.destroy`) → `App\Http\Controllers\Admin\OrderController::destroy(Request $request, Order $order)`
- **Model / Tabel yang Diakses (Entity):** `READ/CREATE/UPDATE/DELETE` pada `orders`, `order_items`, dan `READ` pada `stores`.
- **Alur Normal (Step-by-step):**
  1. `GET /api/admin/orders`: memuat `Order::with(['store', 'items'])->latest('created_at')->get()` dan mengembalikan HTTP `200` JSON `['success' => true, 'data' => $orders]`.
  2. `POST /api/admin/orders`, `PUT /api/admin/orders/{order}`, `DELETE /api/admin/orders/{order}`: menjalankan logika identik dengan E.7, E.8, dan E.9 dan mengembalikan response JSON bila header `Accept: application/json` dikirim (`$request->wantsJson()`).
- **Alur Alternatif / Validasi & Error Handling:**
  - Exception dan error validasi otomatis dirender sebagai JSON karena aturan `shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson())` di `bootstrap/app.php`.
  - Catatan perilaku `POST /api/admin/orders`: apabila tabel `stores` kosong dan `store_id` tidak dikirim, method `store()` mengembalikan `back()->with('error', 'Belum ada data toko/warung di sistem.')` (redirect 302, bukan JSON).
