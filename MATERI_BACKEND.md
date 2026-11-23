# Materi Backend — POS Kasir "Pavillon Noir" (Laravel 9)

> Semua isi di bawah diambil dari kode asli project ini. Versi framework: **Laravel 9.52.23**, PHP ^8.0.2, MySQL.
> Fokus: sisi server (routing → middleware → controller → model → database → response), bukan CSS/tampilan.

---

## 1. Peta Backend Project

| Lapisan | File | Tugas |
|---|---|---|
| Entry point | `public/index.php` | Titik masuk semua request HTTP |
| Bootstrap | `bootstrap/app.php` | Membuat instance `Application` (IoC container) |
| HTTP Kernel | `app/Http/Kernel.php` | Daftar global middleware, group middleware, alias middleware |
| Routing | `routes/web.php`, `routes/auth.php` | URL → controller |
| Controller | `app/Http/Controllers/*` | Terima request, panggil model/service, kembalikan response |
| Form Request | `app/Http/Requests/Auth/LoginRequest.php`, `ProfileUpdateRequest.php` | Validasi + logika auth khusus form |
| Model | `app/Models/*` | Representasi tabel + relasi + accessor |
| Service | `app/Services/PosCalculatorService.php` | Logika bisnis (diskon & pajak) |
| Migration | `database/migrations/*` | Struktur tabel |
| Seeder | `database/seeders/DatabaseSeeder.php` | Data awal |
| Provider | `app/Providers/*` | Registrasi service, route binding, rate limiter |
| Exception Handler | `app/Exceptions/Handler.php` | Penanganan error global |
| Config | `config/*.php` | Konfigurasi app, DB, auth, session, dll. |

---

## 2. Request Lifecycle (WAJIB PAHAM)

Urutan saat user membuka `http://localhost:8000/kasir`:

```
1. public/index.php
   └─ load autoload composer + bootstrap/app.php

2. bootstrap/app.php
   └─ new Application(...)  → IoC Container
   └─ daftarkan HttpKernel, ConsoleKernel, ExceptionHandler

3. app/Http/Kernel.php  ($middleware = GLOBAL)
   ├─ TrustProxies
   ├─ HandleCors
   ├─ PreventRequestsDuringMaintenance
   ├─ ValidatePostSize
   ├─ TrimStrings              → trim semua input string
   └─ ConvertEmptyStringsToNull → "" jadi null

4. RouteServiceProvider (app/Providers/RouteServiceProvider.php)
   ├─ load routes/api.php  dengan middleware group "api"
   └─ load routes/web.php  dengan middleware group "web"

5. Middleware group "web"  (app/Http/Kernel.php)
   ├─ EncryptCookies
   ├─ AddQueuedCookiesToResponse
   ├─ StartSession              → session aktif
   ├─ ShareErrorsFromSession    → $errors tersedia di Blade
   ├─ VerifyCsrfToken           → cek token CSRF
   └─ SubstituteBindings        → Route Model Binding

6. Route middleware: 'auth' (alias → App\Http\Middleware\Authenticate)
   └─ belum login? redirect ke route('login') / 401 untuk JSON

7. Controller: KasirController@index
   └─ query Eloquent → return view('kasir', compact(...))

8. Response dikirim ke browser
```

**Jawaban singkat kalau ditanya "jelaskan alur request di Laravel":**
"Masuk lewat `public/index.php`, dibuat application container, lewat global middleware, dicocokkan ke route, lewat middleware grup `web` (session + CSRF) dan middleware `auth`, lalu masuk controller. Controller ambil data lewat Eloquent dan mengembalikan view/JSON/redirect."

---

## 3. Routing

### 3.1 Isi `routes/web.php` (ringkas)

```php
Route::get('/', fn () => redirect()->route('login'));

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DasborController::class, 'index'])->name('dashboard');

    Route::get('/kasir',  [KasirController::class, 'index'])->name('pos.index');
    Route::post('/kasir', [KasirController::class, 'store'])->name('pos.store');

    Route::get('/produk-kategori',            [MenuController::class, 'index'])->name('products.index');
    Route::post('/produk-kategori',           [MenuController::class, 'store'])->name('products.store');
    Route::put('/produk-kategori/{product}',  [MenuController::class, 'update'])->name('products.update');
    Route::delete('/produk-kategori/{product}',[MenuController::class, 'destroy'])->name('products.destroy');
    Route::post('/kategori',                  [MenuController::class, 'storeCategory'])->name('categories.store');
    Route::delete('/kategori/{category}',     [MenuController::class, 'destroyCategory'])->name('categories.destroy');

    Route::get('/riwayat-transaksi',              [TransaksiController::class, 'index'])->name('transactions.index');
    Route::get('/riwayat-transaksi/{transaction}',[TransaksiController::class, 'show'])->name('transactions.show');
});

require __DIR__.'/auth.php';   // login, register, logout, reset password
```

### 3.2 Konsep routing yang dipakai

| Konsep | Contoh | Arti |
|---|---|---|
| HTTP verb | `get`, `post`, `put`, `delete` | Jenis aksi |
| Route group | `Route::middleware('auth')->group(...)` | Aturan berlaku untuk semua route di dalamnya |
| Route name | `->name('pos.store')` | Dipakai `route('pos.store')` di Blade/redirect |
| Route parameter | `{product}` | Nilai dinamis dari URL |
| Route Model Binding | `update(Request $r, Product $product)` | `{product}` otomatis jadi object Product; tidak ada → 404 |
| Closure route | `Route::get('/', function () {...})` | Route tanpa controller |

### 3.3 Perintah cek route

```bash
php artisan route:list
php artisan route:list --path=kasir
```

---

## 4. Middleware

Tiga jenis di `app/Http/Kernel.php`:

1. **Global** (`$middleware`) → jalan di SEMUA request.
2. **Group** (`$middlewareGroups`) → `web` dan `api`.
3. **Alias / route** (`$routeMiddleware`) → dipasang per-route, mis. `'auth'`, `'guest'`, `'throttle'`, `'signed'`.

Yang penting di project:

- `auth` → `App\Http\Middleware\Authenticate` (turunan middleware Laravel).
  Kalau belum login: request HTML → redirect `route('login')`; request JSON → 401.
- `VerifyCsrfToken` → menolak POST/PUT/DELETE tanpa token CSRF (kecuali di `$except`).
- `StartSession` → menyalakan session (dipakai login, flash message).
- `SubstituteBindings` → mengubah `{product}` jadi model.
- `TrimStrings` + `ConvertEmptyStringsToNull` → input `customer_name = ""` jadi `null`, makanya di controller bisa pakai `?:` untuk nilai default.

**Kenapa middleware penting?** Supaya pengecekan lintas-fitur (login, CSRF) tidak ditulis ulang di setiap controller.

---

## 5. Controller

### 5.1 Tanggung jawab controller

Controller **tidak** boleh gemuk. Di project ini:
- ambil data lewat model,
- panggil service untuk rumus,
- validasi input,
- kembalikan response.

Tiga jenis return yang dipakai:

| Tipe | Contoh di project | Kapan |
|---|---|---|
| `View` | `return view('kasir', compact(...))` | Halaman HTML |
| `RedirectResponse` | `redirect()->route('products.index')->with('success', ...)` | Setelah form submit biasa |
| `JsonResponse` | `response()->json(['success' => true, ...])` | Dipanggil `fetch()` dari Alpine |

### 5.2 Dependency Injection

```php
public function store(Request $request, PosCalculatorService $calculator): JsonResponse
```

Laravel otomatis membuat object `PosCalculatorService` (service container) lalu memasukkannya. Kita tidak perlu `new PosCalculatorService()`.

### 5.3 `KasirController@store` — alur backend lengkap

```php
public function store(Request $request, PosCalculatorService $calculator): JsonResponse
{
    // 1. VALIDASI
    $request->validate([
        'items' => 'required|array|min:1',
        'items.*.id' => 'required|exists:products,id',
        'items.*.qty' => 'required|integer|min:1',
        'paid_amount' => 'required|numeric|min:0',
        'order_type' => 'nullable|string|max:50',
        'customer_name' => 'nullable|string|max:100',
        'table_number' => 'nullable|string|max:50',
        'payment_method' => 'nullable|string|max:50',
        'notes' => 'nullable|string|max:500',
    ]);

    try {
        // 2. ATOMIC TRANSACTION
        $transaction = DB::transaction(function () use ($request, $calculator) {
            $subtotal = 0;
            $orderItems = [];

            foreach ($request->items as $item) {
                // 3. KUNCI BARIS + ambil produk dari DB (bukan dari browser)
                $product = Product::lockForUpdate()->findOrFail($item['id']);

                // 4. CEK STOK
                if ($product->stock < $item['qty']) {
                    throw new \Exception("Stok {$product->name} tidak mencukupi.");
                }

                // 5. HITUNG DARI HARGA DATABASE
                $itemSubtotal = $product->price * $item['qty'];
                $subtotal += $itemSubtotal;

                $orderItems[] = [
                    'product' => $product,
                    'qty' => $item['qty'],
                    'price' => $product->price,
                    'subtotal' => $itemSubtotal,
                ];
            }

            // 6. DISKON + PAJAK lewat service
            $calc = $calculator->calculate($subtotal);

            // 7. CEK UANG CUKUP
            if ($request->paid_amount < $calc['total_amount']) {
                throw new \Exception('Uang pembayaran kurang dari total tagihan.');
            }

            // 8. SIMPAN HEADER
            $trx = Transaction::create([...]);

            // 9. SIMPAN DETAIL + KURANGI STOK
            foreach ($orderItems as $order) {
                TransactionDetail::create([...]);
                $order['product']->decrement('stock', $order['qty']);
            }

            return $trx;
        });

        return response()->json([
            'success' => true,
            'invoice' => $transaction->invoice_number,
            'change' => $transaction->change_amount,
            'transaction' => $transaction->load(['user', 'details.product']),
        ]);
    } catch (\Exception $e) {
        return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
    }
}
```

**Poin yang pasti ditanya:**
- Kenapa `lockForUpdate()`? → mencegah dua kasir mengurangi stok yang sama bersamaan.
- Kenapa harga dari DB? → input browser tidak dipercaya.
- Kenapa `DB::transaction`? → kalau satu item gagal, semua dibatalkan.
- Kenapa `try/catch` + 422? → memberi pesan error ke frontend, bukan halaman error 500.

### 5.4 `MenuController` — CRUD

```php
$validated = $request->validate([
    'category_id' => 'required|exists:categories,id',
    'name' => 'required|string|max:100',
    'price' => 'required|numeric|min:0',
    'stock' => 'required|integer|min:0',
    'image' => 'nullable|string|max:500',
    'image_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
]);

if ($request->hasFile('image_file')) {
    $path = $request->file('image_file')->store('products', 'public');
    $validated['image'] = '/storage/' . $path;
}

Product::create($validated);
```

Upload file:
- `store('products', 'public')` → simpan ke `storage/app/public/products`.
- Perlu `php artisan storage:link` agar bisa diakses dari `/storage/...`.
- Validasi `image` + `mimes` + `max:5120` (5 MB) → mencegah file berbahaya.

Guard hapus:
```php
if ($product->transactionDetails()->exists()) {
    return back()->with('error', 'Menu tidak bisa dihapus karena sudah dipakai transaksi.');
}
```

---

## 6. Validasi

### 6.1 Inline (paling sering di project)

```php
$request->validate([
    'name' => 'required|string|max:100',
    'price' => 'required|numeric|min:0',
]);
```

Kalau gagal:
- request HTML → redirect balik + `$errors` + `old()`.
- request JSON/AJAX → response **422** berisi `{ "errors": { ... } }`.

### 6.2 Rule penting yang dipakai

| Rule | Arti |
|---|---|
| `required` | wajib ada & tidak kosong |
| `nullable` | boleh null |
| `string`, `integer`, `numeric`, `array` | tipe data |
| `min:1`, `max:100` | batas nilai/panjang |
| `exists:products,id` | id harus ada di tabel products |
| `unique:categories,name` | nama tidak boleh dobel |
| `confirmed` | harus ada `password_confirmation` yang sama |
| `image`, `mimes:...`, `max:5120` | validasi file gambar |
| `current-password` | password lama harus benar (hapus akun) |

### 6.3 Form Request

`app/Http/Requests/Auth/LoginRequest.php` memisahkan aturan login + rate limiting:

```php
public function rules(): array
{
    return [
        'email' => ['required', 'string', 'email'],
        'password' => ['required', 'string'],
    ];
}

public function authenticate(): void
{
    $this->ensureIsNotRateLimited();   // maksimal 5 percobaan

    if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
        RateLimiter::hit($this->throttleKey());
        throw ValidationException::withMessages(['email' => trans('auth.failed')]);
    }

    RateLimiter::clear($this->throttleKey());
}
```

**Kenapa pakai FormRequest?** Controller jadi bersih, aturan validasi bisa dipakai ulang, dan logika khusus (rate limit) terisolasi.

---

## 7. Eloquent ORM

### 7.1 Model & `$fillable`

```php
class Product extends Model
{
    protected $fillable = ['category_id', 'name', 'price', 'stock', 'image'];
}
```

`$fillable` = daftar kolom yang boleh diisi lewat `create()`/`fill()`.
Tanpa ini, mass assignment ditolak → mencegah user menyisipkan kolom sensitif.

### 7.2 Relasi di project

```php
// Category
public function products(): HasMany { return $this->hasMany(Product::class); }

// Product
public function category(): BelongsTo { return $this->belongsTo(Category::class); }
public function transactionDetails(): HasMany { return $this->hasMany(TransactionDetail::class); }

// Transaction
public function details(): HasMany { return $this->hasMany(TransactionDetail::class); }
public function user(): BelongsTo { return $this->belongsTo(User::class); }

// TransactionDetail
public function product(): BelongsTo { return $this->belongsTo(Product::class); }
public function transaction(): BelongsTo { return $this->belongsTo(Transaction::class); }
```

### 7.3 Query yang dipakai di project

```php
// filter stok
Product::with('category')->where('stock', '>', 0)->get();

// hitung relasi tanpa load datanya
Category::withCount('products')->get();
Product::with('category')->withCount('transactionDetails')->latest()->get();

// eager loading (hindari N+1)
Transaction::with(['user', 'details.product'])->latest()->get();

// agregat
Transaction::whereBetween('created_at', [$startUtc, $endUtc])->sum('total_amount');
Transaction::where('status', 'Completed')->count();

// cari / gagal 404
Product::findOrFail($id);

// kunci baris
Product::lockForUpdate()->findOrFail($id);

// update aman
$product->decrement('stock', $qty);

// partial update profil
$user->fill($request->validated());
if ($user->isDirty('email')) { $user->email_verified_at = null; }
$user->save();
```

### 7.4 N+1 Problem

```php
// ❌ N+1: 1 query produk + 1 query kategori PER produk
$products = Product::all();
foreach ($products as $p) { echo $p->category->name; }

// ✅ 2 query total
$products = Product::with('category')->get();
```

`withCount()` = menambah kolom `products_count` tanpa memuat semua relasi.

### 7.5 Accessor

```php
public function getCreatedAtLocalAttribute(): ?Carbon
{
    return $this->created_at?->copy()->timezone(config('app.local_timezone', 'Asia/Jakarta'));
}
```

Dipakai di view: `$trx->created_at_local->format('H:i')`.
Data tetap UTC di DB, hanya tampilan yang WIB.

### 7.6 Casts

```php
protected $casts = ['email_verified_at' => 'datetime'];
```
Mengubah tipe kolom otomatis (string DB → objek Carbon).

---

## 8. Migration & Struktur Database

### 8.1 Contoh migration di project

```php
Schema::create('products', function (Blueprint $table) {
    $table->id();
    $table->foreignId('category_id')->constrained()->cascadeOnDelete();
    $table->string('name', 100);
    $table->decimal('price', 10, 2);
    $table->integer('stock');
    $table->string('image')->nullable();
    $table->timestamps();
});
```

| Potongan | Arti |
|---|---|
| `$table->id()` | BIGINT auto increment primary key |
| `foreignId()->constrained()` | FK ke tabel sesuai nama (`category_id` → `categories.id`) |
| `cascadeOnDelete()` | anak ikut terhapus saat induk dihapus |
| `decimal(10,2)` | angka presisi 2 desimal (cocok untuk uang) |
| `string('name', 100)` | VARCHAR(100) |
| `nullable()` | boleh NULL |
| `timestamps()` | `created_at`, `updated_at` |
| `unique()` | nilai tidak boleh dobel (invoice_number) |

### 8.2 Migration tambahan (alter table)

`2026_11_09_021240_add_extra_fields_to_transactions_table.php`:
```php
Schema::table('transactions', function (Blueprint $table) {
    $table->string('order_type')->default('Dine In')->after('user_id');
    $table->string('customer_name')->nullable()->after('order_type');
    // ...
});
```

### 8.3 Perintah migration

```bash
php artisan migrate                  # jalankan migration yang belum jalan
php artisan migrate:status           # cek status
php artisan migrate:rollback         # batalkan batch terakhir
php artisan migrate:fresh --seed     # hapus semua tabel, buat ulang, isi data
php artisan db:seed                  # isi data awal saja
php artisan db:show                  # info database
php artisan db:table products        # info tabel
```

### 8.4 Seeder

`DatabaseSeeder` memakai `firstOrCreate` supaya **idempotent** (dijalankan berkali-kali tidak bikin duplikat):

```php
$user = User::firstOrCreate(
    ['email' => 'kasir@pavillonnoir.com'],
    ['name' => 'Kasir Restoran', 'password' => Hash::make('password')]
);
```

---

## 9. Database Transaction & Concurrency

### 9.1 Kenapa `DB::transaction`

Transaksi kasir menyentuh 3 tabel: `transactions`, `transaction_details`, `products`.
Kalau langkah ke-2 gagal, header transaksi tidak boleh tetap tersimpan.

```php
DB::transaction(function () {
    // semua query di sini: sukses bersama / rollback bersama
});
```

### 9.2 Kenapa `lockForUpdate()`

Skenario: stok produk = 1, dua kasir checkout bersamaan.
Tanpa lock, keduanya bisa lolos cek `stock < qty` → stok jadi -1.

Dengan `lockForUpdate()`:
1. Kasir A mengunci baris produk.
2. Kasir B menunggu sampai transaksi A selesai.
3. B baru membaca stok terbaru (0) → ditolak.

Syarat: harus di dalam `DB::transaction` dan tabelnya InnoDB (default MySQL).

### 9.3 Apa yang terjadi kalau `throw`?

`DB::transaction` menangkap exception → **rollback** → exception dilempar lagi ke `catch` di controller → response 422.

---

## 10. Service Layer

`app/Services/PosCalculatorService.php`:

```php
class PosCalculatorService
{
    public function calculate(float $subtotal): array
    {
        $discountPercent = 0;
        if ($subtotal >= 100000)    $discountPercent = 15;
        elseif ($subtotal >= 50000) $discountPercent = 10;

        $discountAmount = $subtotal * ($discountPercent / 100);
        $afterDiscount  = $subtotal - $discountAmount;
        $taxAmount      = $afterDiscount * 0.10;
        $totalAmount    = $afterDiscount + $taxAmount;

        return [
            'subtotal' => $subtotal,
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
        ];
    }
}
```

**Kenapa dipisah dari controller?**
- Single Responsibility: controller urus request, service urus rumus.
- Reusable: bisa dipakai controller lain / command / API.
- Testable: bisa dibuat unit test tanpa HTTP & database.

Contoh unit test yang bisa lo tambahkan:
```php
public function test_diskon_15_persen_untuk_belanja_100_ribu_ke_atas()
{
    $calc = (new \App\Services\PosCalculatorService())->calculate(120000);

    $this->assertEquals(15, $calc['discount_percent']);
    $this->assertEquals(18000, $calc['discount_amount']);
    $this->assertEquals(10200, $calc['tax_amount']);
    $this->assertEquals(112200, $calc['total_amount']);
}
```

---

## 11. Autentikasi & Session

### 11.1 Konfigurasi

- Guard default: `web` (`config/auth.php`), driver `session`.
- Provider: `eloquent`, model `App\Models\User`.
- Session driver: `file` (`storage/framework/sessions`), lifetime 120 menit.

### 11.2 Alur login

`AuthenticatedSessionController@store`:
```php
$request->authenticate();                 // Auth::attempt + rate limit
$request->session()->regenerate();        // cegah session fixation
return redirect()->intended(RouteServiceProvider::HOME);  // '/dashboard'
```

`LoginRequest@authenticate`:
- `RateLimiter::tooManyAttempts(key, 5)` → maksimal 5 percobaan.
- Key = `email|ip` (di-transliterate & lowercase).
- Gagal → `RateLimiter::hit()` + `ValidationException`.
- Sukses → `RateLimiter::clear()`.

### 11.3 Alur logout

```php
Auth::guard('web')->logout();
$request->session()->invalidate();       // hapus semua data session
$request->session()->regenerateToken();  // ganti token CSRF
return redirect('/');
```

### 11.4 Register

```php
$request->validate([
    'name' => ['required','string','max:255'],
    'email' => ['required','string','email','max:255','unique:'.User::class],
    'password' => ['required','confirmed', Rules\Password::defaults()],
]);

$user = User::create([
    'name' => $request->name,
    'email' => $request->email,
    'password' => Hash::make($request->password),   // HASH, bukan plain text
]);
```

Password **tidak pernah** disimpan plain text. Laravel memakai bcrypt (default).

### 11.5 Hapus akun

```php
$request->validateWithBag('userDeletion', [
    'password' => ['required', 'current-password'],
]);
```
`validateWithBag` → error masuk ke error bag khusus supaya tidak bentrok dengan form lain di halaman yang sama.

---

## 12. Keamanan Backend (ringkas + alasan)

| Serangan | Pertahanan di project | Penjelasan |
|---|---|---|
| SQL Injection | Eloquent / Query Builder binding | Input tidak digabung ke string SQL |
| XSS | `{{ }}` Blade | Output otomatis di-escape |
| CSRF | `@csrf` + `X-CSRF-TOKEN` | Request harus bawa token sesi |
| Mass assignment | `$fillable` | Kolom terlarang tidak bisa diisi massal |
| Manipulasi harga | hitung ulang di server | Harga diambil dari `products` |
| Oversell / stok minus | `lockForUpdate` + cek stok | Kunci baris + validasi |
| Brute force login | `RateLimiter` 5x | Batasi percobaan per email+IP |
| Password bocor | `Hash::make` (bcrypt) | Hash satu arah |
| Upload file jahat | `image`, `mimes`, `max` | Batasi tipe & ukuran |
| Akses tanpa login | middleware `auth` | Semua route utama diproteksi |
| Hapus data berelasi | guard controller + FK restrict | Riwayat tetap utuh |

Yang **belum** ada (jawab jujur kalau ditanya):
- Role/permission (admin vs kasir).
- Email verification (model `User` tidak implements `MustVerifyEmail`).
- Audit log / activity log.
- Soft delete.

---

## 13. Zona Waktu di Backend

```php
// config/app.php
'timezone' => 'UTC',
'local_timezone' => env('APP_LOCAL_TIMEZONE', 'Asia/Jakarta'),
```

Pola yang dipakai:

```php
// batas hari lokal → UTC untuk query
$timezone   = config('app.local_timezone', 'Asia/Jakarta');
$todayStart = now($timezone)->startOfDay()->utc();
$todayEnd   = now($timezone)->endOfDay()->utc();

Transaction::whereBetween('created_at', [$todayStart, $todayEnd])->count();

// tampil → balik ke WIB
$trx->created_at_local->format('H:i');
```

**Kenapa?** DB menyimpan UTC (standar, tidak ambigu). Batas "hari ini" harus dihitung
di zona restoran, lalu dikonversi ke UTC agar perbandingan timestamp benar.

---

## 14. Error Handling & Response

### 14.1 Di controller kasir

```php
try {
    // ...
} catch (\Exception $e) {
    return response()->json([
        'success' => false,
        'message' => $e->getMessage(),
    ], 422);
}
```

- **422 Unprocessable Entity** = input valid secara format tapi gagal aturan bisnis
  (stok kurang, uang kurang).
- **404** = `findOrFail` / Route Model Binding tidak menemukan data.
- **419** = CSRF token salah/kadaluarsa.
- **500** = error tak terduga (cek `storage/logs/laravel.log`).

### 14.2 Exception Handler

`app/Exceptions/Handler.php`:
- `$dontFlash` → password tidak pernah di-flash balik ke session saat validasi gagal.
- `register()` → tempat menambah callback `reportable`/`renderable` bila perlu.

### 14.3 `APP_DEBUG`

`.env` sekarang `APP_DEBUG=true` (mode development).
**Saat produksi harus `false`**, kalau tidak detail error (termasuk query & path) terlihat user.

### 14.4 Debugging backend

```bash
php artisan route:list          # cek route
php artisan tinker              # REPL: Product::count(), dll.
php artisan db:show
php artisan about               # ringkasan environment
tail storage/logs/laravel.log   # Windows: Get-Content -Tail 50
```

Di kode: `dd($data)`, `dump($data)`, `Log::info($data)`.

---

## 15. Testing Backend

### 15.1 Struktur

- `tests/Unit/` → uji fungsi murni (belum ada test kalkulator!).
- `tests/Feature/` → uji request HTTP end-to-end.

### 15.2 Anatomi feature test

```php
class DashboardPeriodFilterTest extends TestCase
{
    use RefreshDatabase;   // DB bersih tiap test

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-10 12:00:00', 'Asia/Jakarta'));
    }

    public function test_default_period_only_counts_today_transactions()
    {
        $user = User::factory()->create();
        $this->makeTransaction($user, 50000, '2026-11-10 09:00:00');
        $this->makeTransaction($user, 30000, '2026-11-08 09:00:00');

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Pendapatan Hari Ini');
        $this->assertEquals(50000, $response->viewData('periodRevenue'));
    }
}
```

| Alat | Fungsi |
|---|---|
| `RefreshDatabase` | reset DB tiap test (pakai transaction) |
| `actingAs($user)` | login sebagai user |
| `travelTo()` | palsukan waktu |
| `get/post/put/delete` | simulasi request |
| `assertOk`, `assertStatus` | cek status code |
| `assertSee` | cek teks tampil di HTML |
| `assertViewHas`, `viewData` | cek data yang dikirim ke view |
| `assertDatabaseHas/Missing` | cek isi DB |
| `assertRedirect` | cek tujuan redirect |
| `assertSessionHas` | cek flash message |

### 15.3 Jalankan

```bash
php artisan test
php artisan test --filter=DashboardPeriodFilterTest
vendor/bin/phpunit
```

---

## 16. Artisan Cheat Sheet (backend)

```bash
# Project
php artisan serve
php artisan about
php artisan optimize:clear

# Routing
php artisan route:list

# Database
php artisan migrate
php artisan migrate:status
php artisan migrate:rollback
php artisan migrate:fresh --seed
php artisan db:seed
php artisan db:show
php artisan db:table products
php artisan tinker

# Membuat file
php artisan make:model Supplier -m
php artisan make:controller SupplierController --resource
php artisan make:migration create_suppliers_table
php artisan make:seeder SupplierSeeder
php artisan make:request StoreSupplierRequest
php artisan make:middleware EnsureAdmin
php artisan make:test SupplierTest
```

Arti flag model: `-m` migration, `-c` controller, `-f` factory, `-s` seeder, `-r` resource controller.

---

## 17. Kelemahan Backend di Project (siap ditanya "apa yang perlu diperbaiki?")

| # | Masalah | Dampak | Solusi |
|---|---|---|---|
| 1 | `invoice_number` = `INV-YmdHis` | Bisa bentrok kalau 2 transaksi di detik yang sama → error unique | Tambah mikrodetik/random/sequence |
| 2 | Rumus diskon ada di JS & PHP | Rawan tidak sinkron | Simpan aturan di config/endpoint, JS hanya preview |
| 3 | Tanpa role/permission | Semua user bisa hapus produk | Middleware `can:` + Gate/Policy |
| 4 | Tanpa pagination | `->get()` semua data → berat saat data besar | `->paginate(20)` |
| 5 | `status` hardcode `Completed` | Kartu "Pending" selalu 0 | Tambah alur status |
| 6 | `PosCalculatorService` belum ada unit test | Rumus tidak terjaga regresi | Tambah unit test |
| 7 | Gambar lama tidak dihapus saat update | Storage menumpuk | `Storage::delete()` file lama |
| 8 | Uang pakai float di PHP/JS | Risiko pembulatan | Simpan dalam integer (sen) atau `round()` konsisten |
| 9 | Tanpa index pada `created_at` | Query dashboard melambat | `$table->index('created_at')` |
| 10 | Tanpa soft delete | Data terhapus permanen | `SoftDeletes` |

---

## 18. Pertanyaan Backend yang Sering Keluar + Jawaban

### Routing & lifecycle

**1. Bagaimana request diproses Laravel?**
`public/index.php` → `bootstrap/app.php` (container) → HTTP Kernel (global middleware) → RouteServiceProvider load route → middleware `web` (session, CSRF) + `auth` → controller → response.

**2. Apa itu service container / IoC?**
Wadah yang mengatur pembuatan object & dependency. Contoh: `PosCalculatorService` otomatis dibuat saat dibutuhkan controller.

**3. Apa beda `$middleware`, `$middlewareGroups`, `$routeMiddleware`?**
Global (semua request), grup (`web`/`api`), dan alias per-route (`auth`, `guest`, `throttle`).

**4. Apa itu Route Model Binding?**
Laravel otomatis mengubah parameter URL `{product}` menjadi model `Product`; tidak ditemukan → 404.

**5. Apa fungsi `->name()` pada route?**
Memberi nama agar bisa dipanggil `route('pos.store')` — kalau URL berubah, kode lain tidak perlu diubah.

### Controller & validasi

**6. Apa bedanya `validate()` dan FormRequest?**
`validate()` cepat & inline; FormRequest memisahkan aturan + bisa berisi logika (mis. rate limit login), lebih rapi untuk form kompleks.

**7. Ke mana error validasi pergi?**
HTML → redirect balik + session `$errors` + `old()`; JSON → 422 dengan `errors`.

**8. Kenapa controller tidak boleh gemuk?**
Sulit dites & dirawat. Logika bisnis dipindah ke Service, validasi ke FormRequest, query kompleks ke Model/Repository.

**9. Kapan controller mengembalikan JSON?**
Saat dipanggil AJAX/`fetch()` — di project: `KasirController@store` dan `TransaksiController@show` (kalau `wantsJson()`).

### Eloquent & database

**10. Apa itu Eloquent?**
ORM Laravel: tabel jadi model, baris jadi object, relasi jadi method.

**11. Apa itu N+1 dan cara mengatasinya?**
1 query utama + N query relasi. Solusi: `with()` (eager loading) atau `withCount()`.

**12. Apa fungsi `$fillable`?**
Membatasi kolom yang boleh diisi massal → mencegah mass assignment vulnerability.

**13. Apa beda `find()`, `findOrFail()`, `firstOrFail()`?**
`find` → null kalau tidak ada; `findOrFail`/`firstOrFail` → lempar 404.

**14. Apa itu accessor?**
Method `getXxxAttribute()` yang membuat atribut virtual, mis. `created_at_local`.

**15. Kenapa pakai `decimal` untuk uang?**
Presisi. `float` bisa menghasilkan pembulatan aneh pada operasi desimal.

**16. Apa fungsi foreign key & cascade?**
Menjaga integritas relasi; cascade menghapus anak saat induk dihapus. Di project `product_id` sengaja **tanpa** cascade agar riwayat aman.

**17. Apa beda `migrate` dan `migrate:fresh`?**
`migrate` menjalankan yang belum jalan; `migrate:fresh` menghapus SEMUA tabel lalu buat ulang.

### Transaksi & konkurensi

**18. Kenapa `DB::transaction`?**
Atomicity — semua query sukses atau semua rollback.

**19. Kenapa `lockForUpdate`?**
Mencegah race condition stok (dua kasir checkout barang terakhir).

**20. Apa yang terjadi kalau exception di dalam transaksi?**
Rollback otomatis, lalu exception dilempar ke `catch` → response 422.

**21. Kenapa stok dikurangi dengan `decrement`?**
Aman & atomik di level query (`UPDATE ... SET stock = stock - qty`), bukan baca-lalu-tulis manual.

### Auth & keamanan

**22. Bagaimana Laravel menyimpan password?**
Hash bcrypt (`Hash::make`). Verifikasi saat login lewat `Auth::attempt` (bandingkan hash).

**23. Kenapa `session()->regenerate()` setelah login?**
Mencegah session fixation (penyerang memakai session ID lama).

**24. Kenapa logout pakai `invalidate()` + `regenerateToken()`?**
Menghapus seluruh data session dan mengganti token CSRF agar tidak bisa dipakai ulang.

**25. Bagaimana rate limit login bekerja?**
Key `email|ip`, maksimal 5 percobaan; lewat batas → `Lockout` + pesan tunggu N detik.

**26. Bagaimana CSRF bekerja di AJAX project ini?**
Token dari `<meta name="csrf-token">` dikirim sebagai header `X-CSRF-TOKEN` pada `fetch()`.

**27. Apakah input user aman dari SQL injection?**
Ya, karena Eloquent memakai prepared statement/parameter binding.

### Testing

**28. Apa itu `RefreshDatabase`?**
Trait yang mereset database sebelum tiap test sehingga test independen.

**29. Kenapa `travelTo()` penting di project ini?**
Karena ada logika "hari ini/7 hari/bulan ini" — waktu harus dikontrol agar test deterministik.

**30. Apa beda unit dan feature test?**
Unit: satu fungsi, tanpa HTTP/DB. Feature: alur lengkap lewat request HTTP.

---

## 19. Latihan "Jelaskan baris ini" (biar siap ditunjuk guru)

1. `Route::middleware('auth')->group(function () { ... });`
   → semua route di dalam wajib login.

2. `Product::lockForUpdate()->findOrFail($item['id']);`
   → ambil produk + kunci baris sampai transaksi DB selesai; 404 kalau tidak ada.

3. `DB::transaction(function () use ($request, $calculator) { ... });`
   → jalankan semua query secara atomik.

4. `$product->decrement('stock', $order['qty']);`
   → `stock = stock - qty` langsung di database.

5. `Category::withCount('products')->get();`
   → ambil kategori + jumlah produknya (kolom `products_count`).

6. `$transaction->load(['user', 'details.product']);`
   → eager load relasi setelah model ada (hindari query tambahan berulang).

7. `return redirect()->route('products.index')->with('success', '...');`
   → redirect + flash message sekali tampil.

8. `if ($request->hasFile('image_file')) { $path = $request->file('image_file')->store('products', 'public'); }`
   → simpan upload ke disk `public` folder `products`.

9. `$request->session()->regenerate();`
   → ganti session ID setelah login (anti session fixation).

10. `RateLimiter::tooManyAttempts($this->throttleKey(), 5)`
    → cek apakah sudah 5 kali gagal login.

11. `Transaction::whereBetween('created_at', [$startUtc, $endUtc])->sum('total_amount');`
    → total pendapatan pada rentang waktu (UTC).

12. `$this->created_at?->copy()->timezone(config('app.local_timezone'));`
    → konversi waktu tampilan ke WIB tanpa mengubah data asli.

---

## 20. Kalau Guru Minta "Tambah Fitur Backend", Contoh Langkahnya

**Studi kasus: tambah kolom `phone` di users.**

1. Buat migration:
   ```bash
   php artisan make:migration add_phone_to_users_table --table=users
   ```
2. Isi:
   ```php
   Schema::table('users', function (Blueprint $table) {
       $table->string('phone', 20)->nullable()->after('email');
   });
   ```
3. Jalankan: `php artisan migrate`
4. Tambah ke `$fillable` di `User`.
5. Tambah rule validasi di `ProfileUpdateRequest`: `'phone' => ['nullable','string','max:20']`.
6. Tambah input di view profile.
7. Tambah assertion di test.

**Studi kasus: buat endpoint API daftar produk.**

```php
// routes/api.php
Route::get('/products', function () {
    return Product::with('category')->get();
});
```
Akses: `http://localhost:8000/api/products` (middleware group `api`, rate limit 60/menit).

---

## 21. Ringkasan 10 Poin yang Wajib Bisa Dijelaskan

1. Alur request Laravel (index.php → kernel → route → middleware → controller).
2. MVC dan pembagian tanggung jawab di project ini.
3. Alur `KasirController@store` langkah demi langkah.
4. Rumus diskon bertingkat + PPN + kembalian, dengan contoh angka.
5. Kenapa `DB::transaction` dan `lockForUpdate`.
6. Kenapa harga dihitung ulang di backend.
7. Relasi Eloquent + eager loading (N+1).
8. Auth: `Auth::attempt`, hashing, session regenerate, rate limit.
9. Keamanan: CSRF, validasi, `$fillable`, escape Blade, middleware auth.
10. Testing: `RefreshDatabase`, `actingAs`, `travelTo`, `assertDatabaseHas`.
