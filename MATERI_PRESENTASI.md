# Materi Presentasi & Tanya-Jawab — Aplikasi POS Kasir Restoran "Pavillon Noir"

> Dokumen ini disusun dari kode asli di repo ini. Semua nama file, route, tabel,
> dan rumus di bawah benar-benar dipakai di project, bukan contoh karangan.

---

## 1. Identitas Project

| Item | Isi |
|---|---|
| Nama aplikasi | Pavillon Noir — POS & Kasir Restoran |
| Jenis | Aplikasi web Point of Sale (kasir) restoran |
| Framework | Laravel 9.19 (PHP ^8.0.2) |
| Database | MySQL, nama DB `projectposkasirukk` |
| Tampilan | Blade Template + Tailwind CSS + Alpine.js 3 |
| Build tool | Vite 4 |
| Autentikasi | Laravel Breeze (login, register, reset password, profile) |
| Testing | PHPUnit 9.5 |
| Pola arsitektur | MVC (Model–View–Controller) + Service Class |

**Satu kalimat untuk pembuka presentasi:**
"Aplikasi ini adalah sistem kasir restoran berbasis web yang menangani pemesanan,
perhitungan diskon bertingkat dan PPN, pengurangan stok otomatis, cetak struk,
serta laporan dashboard dan riwayat transaksi."

---

## 2. Fitur Utama (yang bisa didemokan)

1. **Login / Register / Logout** — semua halaman wajib login (`middleware('auth')`).
2. **Dashboard** — pendapatan, jumlah transaksi, total menu, stok menipis,
   filter periode (Hari Ini / 7 Hari Terakhir / Bulan Ini).
3. **Kasir (POS)** — pilih menu, keranjang, atur qty, tipe pesanan
   (Dine In / Take Away), bayar, hitung kembalian, simpan transaksi.
4. **Produk & Kategori** — CRUD menu, upload gambar, kelola stok, kelola kategori.
5. **Riwayat Transaksi** — daftar semua transaksi, filter status/pencarian,
   lihat & cetak struk thermal 80mm.
6. **Profil user** — ubah nama/email, ubah password, hapus akun.

---

## 3. Alur Kerja Aplikasi (end-to-end)

```
Browser
  │  GET /kasir
  ▼
routes/web.php  ──► middleware auth ──► KasirController@index
  │                                        │
  │                                        ├─ Category::withCount('products')->get()
  │                                        └─ Product::with('category')->where('stock','>',0)->get()
  ▼
resources/views/kasir.blade.php (Blade + Alpine.js)
  │  user klik menu → addToCart() → keranjang di memori (Alpine)
  │  total dihitung live di browser (preview)
  ▼
  │  klik "Bayar" → submitOrder() → fetch POST /kasir (JSON + CSRF token)
  ▼
KasirController@store
  ├─ $request->validate([...])
  ├─ DB::transaction(function () { ... })
  │    ├─ Product::lockForUpdate()->findOrFail(id)
  │    ├─ cek stok
  │    ├─ hitung subtotal DARI HARGA DATABASE
  │    ├─ PosCalculatorService::calculate($subtotal)
  │    ├─ cek paid_amount >= total
  │    ├─ Transaction::create(...)
  │    ├─ TransactionDetail::create(...) per item
  │    └─ product->decrement('stock', qty)
  └─ return response()->json([...])
  ▼
Alpine menampilkan modal sukses + tombol cetak struk
```

---

## 4. Struktur Folder Penting (MVC)

```
app/
├── Http/Controllers/
│   ├── DasborController.php       → dashboard & filter periode
│   ├── KasirController.php        → halaman POS + simpan transaksi
│   ├── MenuController.php         → CRUD produk & kategori
│   ├── TransaksiController.php    → riwayat & struk
│   ├── ProfileController.php      → profil (bawaan Breeze)
│   └── Auth/...                   → login, register, reset password
├── Models/
│   ├── User.php
│   ├── Category.php
│   ├── Product.php
│   ├── Transaction.php
│   └── TransactionDetail.php
├── Services/
│   └── PosCalculatorService.php   → rumus diskon + pajak
└── Http/Middleware/               → auth, CSRF, dll.

routes/web.php                     → semua route utama
database/migrations/               → struktur tabel
database/seeders/DatabaseSeeder.php→ data awal (user + 8 menu)
resources/views/                   → tampilan Blade
tests/Feature/                     → test otomatis
```

---

## 5. Database

### 5.1 Daftar Tabel

| Tabel | Isi |
|---|---|
| `users` | akun kasir/admin |
| `categories` | kategori menu (Makanan, Minuman, Cemilan) |
| `products` | menu + harga + stok + gambar |
| `transactions` | header/invoice transaksi |
| `transaction_details` | rincian item per transaksi |

### 5.2 Struktur Kolom Penting

**categories**
- `id`, `name`, `timestamps`

**products**
- `id`
- `category_id` → FK ke `categories.id` (**cascadeOnDelete**)
- `name` (100), `price` DECIMAL(10,2), `stock` INT, `image` nullable
- `timestamps`

**transactions**
- `id`
- `invoice_number` (UNIQUE)
- `user_id` → FK ke `users.id`
- `order_type` (default 'Dine In'), `customer_name`, `table_number`
- `payment_method` (default 'Cash'), `status` (default 'Completed'), `notes`
- `subtotal`, `discount`, `tax`, `total_amount`, `paid_amount`, `change_amount` (DECIMAL 12,2)
- `timestamps`

**transaction_details**
- `id`
- `transaction_id` → FK, **cascadeOnDelete**
- `product_id` → FK (**tanpa cascade** = restrict)
- `qty` INT, `price` DECIMAL(10,2), `subtotal` DECIMAL(12,2)
- `timestamps`

### 5.3 Relasi (ERD sederhana)

```
users 1 ──── N transactions
categories 1 ──── N products
transactions 1 ──── N transaction_details N ──── 1 products
```

- `Category` **hasMany** `Product`
- `Product` **belongsTo** `Category`, **hasMany** `TransactionDetail`
- `Transaction` **hasMany** `TransactionDetail`, **belongsTo** `User`
- `TransactionDetail` **belongsTo** `Product`, **belongsTo** `Transaction`

### 5.4 Kenapa `transaction_details` dipisah? (pasti ditanya)

Karena satu transaksi bisa berisi banyak menu, dan satu menu bisa muncul di
banyak transaksi → relasi **many-to-many** yang dipecah lewat tabel pivot
`transaction_details` (punya kolom tambahan `qty`, `price`, `subtotal`).
Ini bentuk **normalisasi database** supaya tidak ada data berulang.

### 5.5 Kenapa `price` & `subtotal` disimpan lagi di detail?

Supaya **histori tidak berubah**. Kalau besok harga Nasi Goreng naik dari
25.000 → 30.000, struk transaksi lama harus tetap 25.000. Jadi harga saat
transaksi di-*snapshot*.

---

## 6. Logika Bisnis (PALING SERING DITANYA)

### 6.1 Aturan Diskon & Pajak — `app/Services/PosCalculatorService.php`

```
Subtotal >= 100.000  → diskon 15%
Subtotal >=  50.000  → diskon 10%
Subtotal <   50.000  → diskon 0%
PPN = 10% × (subtotal − diskon)
Total = (subtotal − diskon) + PPN
```

Kode aslinya:

```php
$discountPercent = 0;
if ($subtotal >= 100000)      $discountPercent = 15;
elseif ($subtotal >= 50000)   $discountPercent = 10;

$discountAmount = $subtotal * ($discountPercent / 100);
$afterDiscount  = $subtotal - $discountAmount;
$taxAmount      = $afterDiscount * 0.10;
$totalAmount    = $afterDiscount + $taxAmount;
```

### 6.2 Contoh Hitung (hafalkan minimal satu!)

**Contoh A — subtotal 120.000**
- Diskon 15% = 18.000
- Setelah diskon = 102.000
- PPN 10% = 10.200
- **Total = 112.200**
- Bayar 150.000 → **kembalian 37.800**

**Contoh B — subtotal 60.000**
- Diskon 10% = 6.000 → 54.000
- PPN 10% = 5.400
- **Total = 59.400**

**Contoh C — subtotal 30.000**
- Diskon 0 → 30.000
- PPN 10% = 3.000
- **Total = 33.000**

**Batas (sering jadi jebakan):**
- 50.000 **pas** → dapat diskon 10% (pakai `>=`)
- 100.000 **pas** → dapat diskon 15%
- 99.999 → hanya 10%

### 6.3 Kembalian

```
change_amount = paid_amount − total_amount
```

Dihitung di backend (`KasirController@store`) dan juga ditampilkan live di
frontend (`get changeAmount()`).

### 6.4 Kenapa rumus ada di 2 tempat (JS & PHP)?

- **Frontend (Alpine.js)** → supaya kasir langsung lihat total berubah saat
  menambah menu (UX, tanpa reload).
- **Backend (PosCalculatorService)** → **sumber kebenaran**. Angka dari browser
  tidak dipercaya; backend menghitung ulang sebelum menyimpan.

Jawaban aman: *"Frontend hanya preview, backend tetap hitung ulang. Kalau
bedanya, yang dipakai adalah hasil backend."*

---

## 7. Konsep Laravel yang Dipakai (beserta penjelasan singkat)

| Konsep | Di project ini | Penjelasan 1 kalimat |
|---|---|---|
| Routing | `routes/web.php` | Memetakan URL ke method controller. |
| Route name | `->name('pos.store')` | Nama route dipakai di `route('pos.store')`. |
| Route Model Binding | `function update(Request $r, Product $product)` | Laravel otomatis cari `Product` berdasarkan `{product}` di URL. |
| Middleware | `Route::middleware('auth')` | Menyaring request sebelum masuk controller (harus login). |
| Controller | `KasirController`, `MenuController` | Tempat logika request; harus tipis, bukan tempat query berat. |
| Model | `Product`, `Transaction`, ... | Representasi tabel + relasi (Eloquent ORM). |
| Migration | `database/migrations` | Version control untuk struktur database. |
| Seeder | `DatabaseSeeder` | Mengisi data awal (user kasir + 8 menu). |
| Validasi | `$request->validate([...])` | Memastikan input sesuai aturan sebelum diproses. |
| Mass assignment | `protected $fillable` | Membatasi kolom yang boleh diisi massal (keamanan). |
| Eloquent relation | `hasMany`, `belongsTo` | Menghubungkan model tanpa SQL manual. |
| Eager loading | `with('category')`, `withCount(...)` | Mengambil relasi sekaligus → menghindari N+1 query. |
| DB transaction | `DB::transaction(...)` | Semua query sukses bersama atau batal bersama (atomic). |
| Row locking | `lockForUpdate()` | Mengunci baris produk supaya stok tidak bentrok antar kasir. |
| Accessor | `getCreatedAtLocalAttribute()` | Kolom virtual `created_at_local` (konversi ke WIB). |
| Service class | `PosCalculatorService` | Memisahkan rumus bisnis dari controller → mudah dites & dipakai ulang. |
| Blade | `@extends`, `@section`, `@foreach`, `@if` | Template engine untuk view. |
| CSRF | `@csrf`, `X-CSRF-TOKEN` | Token anti-pemalsuan form/request. |
| Dependency Injection | `store(Request $r, PosCalculatorService $calculator)` | Laravel menyuntik objek service otomatis. |
| JSON response | `response()->json([...])` | Dipakai untuk komunikasi AJAX dari Alpine. |
| Testing | `php artisan test` | Menjalankan test PHPUnit. |

---

## 8. Penjelasan Tiap File Inti (siap ditanya "ini fungsinya apa?")

### 8.1 `routes/web.php`
- `/` → redirect ke login.
- Semua route utama dibungkus `middleware('auth')`.
- Resource manual: GET/POST/PUT/DELETE untuk produk, POST/DELETE kategori.

### 8.2 `KasirController@index`
- Ambil kategori + jumlah produk (`withCount`).
- Ambil produk yang stoknya **> 0** saja.
- Hitung jumlah order hari ini (batas hari WIB dikonversi ke UTC).
- Ambil 6 order terbaru hari ini untuk ticker.

### 8.3 `KasirController@store` (paling penting)
Urutan yang benar:
1. **Validasi** input (items array, qty integer min 1, id harus ada di products).
2. **DB::transaction** → kalau ada 1 error, semua dibatalkan (rollback).
3. **lockForUpdate** → kunci baris produk, cek stok.
4. Hitung subtotal **dari harga di database**, bukan dari browser.
5. Hitung diskon & pajak lewat service.
6. Cek uang bayar cukup.
7. Simpan `transactions` → simpan `transaction_details` → `decrement` stok.
8. Response JSON `success`, `invoice`, `change`, `transaction`.

### 8.4 `MenuController`
- `index` → daftar produk + kategori + jumlah terjual (`withCount('transactionDetails')`).
- `store`/`update` → validasi, upload gambar ke `storage/app/public/products`, simpan.
- `destroy` → **tolak hapus** kalau produk sudah pernah dipakai transaksi.
- `storeCategory` → nama kategori wajib unik.
- `destroyCategory` → tolak hapus kalau masih ada produk.

### 8.5 `DasborController`
- `period` diambil dari query string: `today` | `7days` | `month`.
- Kalau tidak valid → fallback ke `today` (whitelist, bukan percaya input).
- `periodStart()` pakai `match` expression.
- Semua batas tanggal dihitung di zona WIB lalu dikonversi ke UTC.

### 8.6 `TransaksiController`
- `index` → semua transaksi + statistik (total, hari ini, pendapatan, status).
- `show` → kalau request minta JSON (`wantsJson`/`ajax`) balikan JSON,
  kalau bukan balikan view `struk`.

### 8.7 `PosCalculatorService`
Satu-satunya tempat rumus diskon/pajak di sisi server → gampang di-unit-test.

---

## 9. Frontend (Blade + Alpine.js)

- `x-data="posApp()"` → state keranjang, pembayaran, modal.
- **Getter computed**: `subtotal`, `discountPercent`, `discountAmount`,
  `taxAmount`, `totalAmount`, `changeAmount` → otomatis reaktif.
- `x-for` → render daftar menu & item keranjang.
- `x-show` / `x-if` → tampilkan modal, badge, empty state.
- `@json($products)` → data dari Laravel dikirim ke JS sebagai JSON.
- `fetch()` + `X-CSRF-TOKEN` → kirim transaksi tanpa reload halaman.
- `formatRupiah()` → `toLocaleString('id-ID')` untuk format `Rp25.000`.

---

## 10. Zona Waktu (pertanyaan "kenapa jamnya beda?")

- `config/app.php`: `'timezone' => 'UTC'` → **semua timestamp disimpan UTC**.
- `'local_timezone' => 'Asia/Jakarta'` → zona operasional restoran.
- Saat query "hari ini", batas hari WIB dikonversi dulu ke UTC:
  ```php
  $todayStart = now($timezone)->startOfDay()->utc();
  $todayEnd   = now($timezone)->endOfDay()->utc();
  ```
- Saat ditampilkan, dikonversi balik lewat accessor:
  ```php
  $this->created_at?->copy()->timezone(config('app.local_timezone'));
  ```
- **Alasan:** UTC itu standar universal (tidak ambigu, aman untuk server beda
  zona), konversi hanya dilakukan saat tampil.

---

## 11. Keamanan yang Sudah Diterapkan

| Ancaman | Penanganan |
|---|---|
| SQL Injection | Eloquent/Query Builder memakai parameter binding, bukan string concat. |
| XSS | Blade `{{ }}` otomatis meng-escape HTML. |
| CSRF | `@csrf` di form, `X-CSRF-TOKEN` di fetch. |
| Mass assignment | `$fillable` di setiap model. |
| Harga dimanipulasi dari browser | Harga & total dihitung ulang di server dari database. |
| Stok minus / oversell | Cek stok + `lockForUpdate()` di dalam DB transaction. |
| Akses tanpa login | `middleware('auth')`. |
| Upload file berbahaya | Validasi `image|mimes:jpeg,png,jpg,webp,gif|max:5120`. |
| Hapus data yang masih dipakai | Guard di `MenuController@destroy` + FK restrict. |

---

## 12. Testing

File test yang ada:
- `tests/Feature/PosAndSidebarPagesTest.php` → semua halaman bisa diakses user login.
- `tests/Feature/TransactionConsistencyTest.php` → angka dashboard = riwayat = ticker POS.
- `tests/Feature/DashboardPeriodFilterTest.php` → filter today/7days/month + timezone.
- `tests/Feature/ProductDeletionTest.php` → produk terpakai tidak bisa dihapus.
- `tests/Feature/Auth/*` → login, register, reset password, dll.

Konsep yang dipakai:
- `RefreshDatabase` → database di-reset tiap test (pakai transaction).
- `travelTo()` → memalsukan waktu (mis. 12 Nov 2026 10:00 WIB).
- `actingAs($user)` → login sebagai user di test.
- `assertSee()`, `assertViewHas()`, `viewData()` → cek isi halaman.
- `assertDatabaseHas()`, `assertDatabaseMissing()` → cek isi database.

Cara menjalankan:
```bash
php artisan test
# atau
vendor/bin/phpunit
```

---

## 13. Cara Menjalankan Project (demo)

```bash
composer install
copy .env.example .env        # Windows
php artisan key:generate
# atur DB di .env (DB_DATABASE=projectposkasirukk)
php artisan migrate:fresh --seed
php artisan storage:link
npm install && npm run build  # atau: npm run dev
php artisan serve
```

Akun demo dari seeder:
- Email: `kasir@pavillonnoir.com`
- Password: `password`

---

## 14. KEMUNGKINAN PERTANYAAN GURU + JAWABAN

### A. Pertanyaan umum / pengantar

**1. Apa itu aplikasi ini?**
Sistem kasir (POS) restoran berbasis web untuk mencatat pesanan, menghitung
total bayar (diskon + pajak), mengurangi stok, mencetak struk, dan menampilkan
laporan penjualan.

**2. Kenapa pakai Laravel, bukan PHP biasa?**
Laravel sudah menyediakan MVC, ORM (Eloquent), migration, validasi, autentikasi,
CSRF protection, dan testing. Jadi lebih cepat, aman, dan terstruktur.

**3. Apa itu MVC?**
Model = data & aturan database, View = tampilan, Controller = penghubung
request–logika–view. Tujuannya memisahkan tanggung jawab (separation of concerns).

**4. Framework & library apa saja yang dipakai?**
Laravel 9, MySQL, Blade, Tailwind CSS, Alpine.js, Vite, PHPUnit, Laravel Breeze.

**5. Apa bedanya frontend dan backend di project ini?**
Backend (PHP/Laravel) mengatur data, validasi, dan perhitungan final.
Frontend (Blade + Alpine.js) mengatur tampilan & interaksi. Komunikasi data
lewat `@json()` dan `fetch()`.

---

### B. Database

**6. Sebutkan tabelnya dan relasinya.**
`users`, `categories`, `products`, `transactions`, `transaction_details`.
User punya banyak transaksi; kategori punya banyak produk; transaksi punya
banyak detail; detail merujuk ke satu produk.

**7. Apa itu primary key dan foreign key?**
PK = kolom unik identitas baris (`id`). FK = kolom yang merujuk PK tabel lain
(`category_id`, `transaction_id`, `product_id`) untuk menjaga integritas relasi.

**8. Kenapa pakai tabel `transaction_details`?**
Karena relasi transaksi–produk many-to-many dan butuh kolom tambahan
(qty, harga saat itu, subtotal). Ini normalisasi.

**9. Apa fungsi `cascadeOnDelete`?**
Kalau data induk dihapus, data anak ikut terhapus. Di project:
- hapus kategori → produk ikut terhapus (tapi dijaga di controller),
- hapus transaksi → detail ikut terhapus.
- `product_id` **tidak** cascade, supaya produk yang sudah terjual tidak
  menghilangkan riwayat.

**10. Apa itu migration?**
File PHP untuk membuat/mengubah struktur tabel secara ter-version, jadi semua
developer punya struktur DB yang sama. Perintah: `php artisan migrate`.

**11. Apa itu seeder?**
Pengisi data awal. Di project mengisi user kasir + 3 kategori + 8 menu.
Perintah: `php artisan db:seed`.

**12. Kenapa harga pakai DECIMAL, bukan FLOAT?**
DECIMAL menyimpan angka desimal presisi (cocok untuk uang), FLOAT bisa
menimbulkan pembulatan aneh (mis. 0.1 + 0.2 ≠ 0.3).

---

### C. Laravel

**13. Apa fungsi `routes/web.php`?**
Mendaftarkan URL → controller → nama route, dan mengelompokkan route yang
butuh login.

**14. Apa itu middleware `auth`?**
Penjaga sebelum request masuk controller: kalau belum login, dialihkan ke
halaman login.

**15. Bagaimana cara kerja Route Model Binding?**
`/produk-kategori/{product}` + parameter `Product $product` → Laravel otomatis
mencari produk berdasarkan ID; kalau tidak ada → 404.

**16. Apa itu Eloquent ORM?**
Cara berinteraksi dengan database lewat object/class, bukan SQL manual.
Contoh: `Product::where('stock','>',0)->get()`.

**17. Apa itu eager loading dan kenapa dipakai?**
`with('category')` mengambil relasi dalam satu query tambahan, bukan satu query
per baris. Mencegah masalah **N+1 query** (lambat kalau data banyak).

**18. Apa fungsi `withCount()`?**
Menghitung jumlah relasi tanpa memuat semua datanya, mis.
`Category::withCount('products')` → dapat `products_count`.

**19. Apa itu mass assignment dan `$fillable`?**
Pengisian banyak kolom sekaligus dari array (`create($data)`). `$fillable`
membatasi kolom mana yang boleh diisi, mencegah user menyisipkan kolom sensitif.

**20. Apa itu CSRF token?**
Token unik per sesi untuk memastikan request POST/PUT/DELETE benar-benar dari
form/aplikasi kita, bukan dari situs lain. Di form pakai `@csrf`, di fetch pakai
header `X-CSRF-TOKEN`.

**21. Apa itu Blade?**
Template engine Laravel. `{{ $var }}` otomatis escape (aman dari XSS),
`@foreach`, `@if`, `@extends`, `@section`.

**22. Apa itu Dependency Injection di `store(Request $r, PosCalculatorService $c)`?**
Laravel otomatis membuatkan object `PosCalculatorService` lalu memasukkannya ke
method, jadi kita tidak perlu `new` manual.

**23. Kenapa logika hitung dipisah ke Service class?**
Supaya controller tetap ringkas, rumus bisa dipakai ulang, dan mudah diuji
terpisah (single responsibility).

**24. Apa itu `DB::transaction`?**
Membungkus beberapa query jadi satu unit atomik. Kalau satu gagal, semua
di-rollback, jadi tidak ada transaksi setengah jadi.

**25. Apa itu `lockForUpdate()`?**
Mengunci baris yang dibaca sampai transaksi database selesai, sehingga kasir
lain tidak bisa mengubah stok di waktu yang sama (mencegah oversell).

**26. Apa itu accessor?**
Method yang menciptakan atribut virtual. Contoh `getCreatedAtLocalAttribute()`
→ bisa dipakai `$trx->created_at_local` untuk waktu WIB.

**27. Apa itu `match` expression di `DasborController`?**
Alternatif `switch` yang mengembalikan nilai, lebih ringkas:
`match($period) { '7days' => ..., 'month' => ..., default => ... }`.

**28. Bagaimana cara mengirim data ke JavaScript?**
`@json($products)` di dalam `<script>` → data Eloquent jadi JSON yang bisa
dibaca Alpine.js.

**29. Kenapa response transaksi berupa JSON, bukan redirect?**
Karena checkout dikirim lewat `fetch()` (AJAX), jadi butuh JSON untuk
menampilkan modal sukses tanpa reload. Controller lain yang pakai form biasa
memakai `redirect()->with('success', ...)`.

**30. Apa fungsi `->with('success', ...)`?**
Menyimpan pesan **flash session** yang hanya muncul sekali di request
berikutnya (notifikasi hijau/merah di layout).

---

### D. Logika bisnis & transaksi

**31. Jelaskan alur saat kasir menekan tombol bayar.**
Validasi → DB transaction → lock produk → cek stok → hitung subtotal dari DB →
hitung diskon & PPN → cek uang cukup → simpan transaksi → simpan detail →
kurangi stok → balas JSON → tampil modal & struk.

**32. Bagaimana rumus diskon dan pajaknya?**
≥100.000 diskon 15%, ≥50.000 diskon 10%, selain itu 0%. PPN 10% dari harga
setelah diskon.

**33. Hitung total kalau subtotal 120.000.**
Diskon 18.000 → 102.000 → PPN 10.200 → total 112.200.

**34. Kalau pelanggan bayar 150.000 untuk total 112.200?**
Kembalian 37.800.

**35. Kenapa stok dikurangi setelah detail transaksi dibuat?**
Supaya dalam satu DB transaction: transaksi & detail tersimpan, lalu stok
berkurang. Kalau ada error, semuanya rollback.

**36. Bagaimana mencegah stok jadi minus?**
Cek `stock < qty` sebelum simpan + `lockForUpdate()` supaya dua kasir tidak
sama-sama lolos cek di saat bersamaan.

**37. Bagaimana kalau harga di browser diubah lewat Inspect Element?**
Tidak berpengaruh. Backend mengambil harga dari `Product` di database dan
menghitung ulang semuanya.

**38. Bagaimana kalau uang bayar kurang?**
Ditolak dua lapis: tombol bayar disabled di frontend, dan backend melempar
exception → response 422 dengan pesan "Uang pembayaran kurang dari total tagihan."

**39. Kenapa status transaksi selalu "Completed"?**
Karena saat ini transaksi hanya disimpan setelah pembayaran lolos validasi.
(Kalau guru tanya lebih jauh: fitur status Pending belum diimplementasikan,
sehingga kartu "Pending" di halaman riwayat selalu 0.)

**40. Kenapa produk yang sudah terjual tidak bisa dihapus?**
Agar riwayat transaksi & struk lama tetap utuh dan tidak melanggar foreign key.
Controller mengecek `transactionDetails()->exists()` lalu menolak dengan pesan.

**41. Kenapa kategori yang masih punya produk tidak bisa dihapus?**
Supaya tidak ada produk tanpa kategori. Controller mengecek
`products()->count() > 0`.

---

### E. Keamanan

**42. Bagaimana aplikasi mencegah SQL Injection?**
Semua query lewat Eloquent/Query Builder yang memakai parameter binding,
bukan menyambung string input user ke SQL.

**43. Bagaimana mencegah XSS?**
Output di Blade memakai `{{ }}` yang otomatis meng-escape HTML.

**44. Apakah semua halaman aman dari akses tanpa login?**
Ya, route utama ada dalam grup `Route::middleware('auth')`, dan `/` diarahkan
ke login.

**45. Apakah ada pembatasan hak akses (role admin vs kasir)?**
Belum. Saat ini semua user yang login punya hak yang sama. (Jujur saja kalau
ditanya; ini bisa jadi poin "pengembangan selanjutnya".)

**46. Bagaimana keamanan upload gambar?**
Divalidasi harus file gambar dengan ekstensi tertentu dan maksimal 5 MB, lalu
disimpan di `storage/app/public/products`, bukan di folder public langsung.

---

### F. Testing & kualitas

**47. Apa itu unit test dan feature test?**
Unit test menguji satu fungsi kecil; feature test menguji alur fitur lengkap
(request HTTP → response). Project ini dominan feature test.

**48. Apa fungsi `RefreshDatabase`?**
Mengembalikan database ke kondisi bersih sebelum/sesudah setiap test supaya
test tidak saling mempengaruhi.

**49. Apa fungsi `travelTo()`?**
Memalsukan waktu sistem saat test, dipakai untuk menguji filter "hari ini",
"7 hari", "bulan ini" secara konsisten.

**50. Kenapa perlu test?**
Memastikan perubahan kode tidak merusak fitur lama (regresi), dan membuktikan
logika (mis. angka dashboard = angka riwayat) benar secara otomatis.

---

### G. Pertanyaan "jebakan" / analitis

**51. Apa kelemahan project ini?**
Jawab jujur + solusi:
1. Nomor invoice `INV-YmdHis` bisa bentrok kalau 2 transaksi di detik yang sama
   → solusi: tambah mikrodetik/random/sequence.
2. Rumus diskon ada di dua tempat (JS & PHP) → rawan tidak sinkron.
3. Belum ada role/permission.
4. Belum ada pagination (semua data di-`get()`).
5. `pendingCount` selalu 0 karena status di-hardcode.
6. `PosCalculatorService` belum punya unit test khusus.
7. Gambar lama tidak dihapus saat update.

**52. Kalau data transaksi sudah ribuan, apa yang perlu diperbaiki?**
Pagination/`paginate()`, index database pada `created_at` dan `invoice_number`,
query agregat (`sum`, `count`) alih-alih memuat semua ke memori.

**53. Kenapa dashboard pakai `whereBetween(created_at)` dan bukan `whereDate`?**
`whereBetween` memakai rentang timestamp yang sudah dikonversi ke UTC sehingga
akurat terhadap zona WIB dan bisa memanfaatkan index. `whereDate` membungkus
kolom dengan fungsi sehingga index tidak terpakai.

**54. Bagaimana aplikasi tahu "hari ini" padahal server UTC?**
Batas awal/akhir hari dihitung di `Asia/Jakarta`, lalu dikonversi ke UTC
sebelum query; saat ditampilkan dikonversi balik ke WIB.

**55. Kalau dua kasir checkout produk stok 1 bersamaan?**
`lockForUpdate()` mengunci baris produk; kasir kedua menunggu, lalu gagal di
pengecekan stok. Tidak terjadi stok minus.

**56. Apa yang terjadi kalau simpan detail transaksi gagal di tengah jalan?**
Karena dibungkus `DB::transaction`, seluruh perubahan di-rollback: transaksi
tidak tersimpan dan stok tidak berkurang.

**57. Kenapa `invoice_number` diberi unique?**
Supaya tidak ada dua transaksi dengan nomor sama (integritas & referensi struk).

**58. Kenapa memakai Alpine.js, bukan React/Vue?**
Kebutuhannya ringan (reaktivitas keranjang & modal) dan Alpine cukup ditulis
langsung di Blade tanpa build kompleks — cocok untuk project Laravel kecil.

**59. Apa fungsi Vite?**
Bundler untuk compile asset (Tailwind CSS & JS) saat development/build produksi.

**60. Kalau mau menambah fitur cetak laporan PDF / export Excel, bagaimana?**
Buat method/route baru di controller, query data dengan filter periode yang
sudah ada, lalu gunakan library seperti `barryvdh/laravel-dompdf` atau
`maatwebsite/excel`, dan tambahkan test fitur.

---

## 15. Istilah Wajib Hafal (glossary kilat)

- **MVC** — Model View Controller, pola pemisahan tanggung jawab.
- **ORM / Eloquent** — akses database lewat object.
- **Migration** — version control struktur database.
- **Seeder** — pengisi data awal.
- **Middleware** — lapisan penyaring request.
- **CSRF** — token anti pemalsuan request.
- **Route Model Binding** — auto-fetch model dari parameter URL.
- **Eager Loading** — memuat relasi sekaligus, cegah N+1.
- **Mass Assignment** — pengisian kolom massal, dibatasi `$fillable`.
- **DB Transaction** — atomic: semua sukses atau semua batal.
- **Row Lock** — kunci baris saat transaksi DB.
- **Accessor** — atribut virtual hasil olahan.
- **Service Class** — kelas khusus logika bisnis.
- **Blade** — template engine Laravel.
- **Alpine.js** — library JS reaktif ringan untuk interaksi UI.
- **PHPUnit** — framework testing PHP.

---

## 16. Checklist Sebelum Presentasi

- [ ] Bisa jelaskan alur: login → pilih menu → bayar → struk.
- [ ] Bisa hitung manual 1 contoh diskon + PPN + kembalian.
- [ ] Bisa sebut 5 tabel + relasinya.
- [ ] Bisa jelaskan kenapa pakai `DB::transaction` & `lockForUpdate`.
- [ ] Bisa jelaskan kenapa harga dihitung ulang di backend.
- [ ] Bisa jelaskan kenapa waktu disimpan UTC.
- [ ] Bisa sebut minimal 3 keamanan (CSRF, validasi, escape Blade).
- [ ] Bisa jalankan `php artisan test` dan tunjukkan hasilnya.
- [ ] Siap jawab "kelemahan project" dengan 2–3 poin + solusinya.
