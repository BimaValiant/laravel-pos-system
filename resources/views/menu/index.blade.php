@extends('layouts.pos', ['title' => 'Kelola Produk & Kategori'])

@section('content')
<div x-data="productManager()" class="space-y-6 max-w-7xl mx-auto">
    
    <!-- PAGE HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Produk & Kategori</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola menu makanan, minuman, harga, dan ketersediaan stok restoran.</p>
        </div>

        <div class="flex items-center gap-2.5">
            <!-- Tombol Kelola Kategori -->
            <button @click="showCategoryModal = true" 
                    class="px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition flex items-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                <span>Kelola Kategori</span>
            </button>

            <!-- Tombol Tambah Menu Baru -->
            <button @click="openCreateModal()" 
                    class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Menu Baru</span>
            </button>
        </div>
    </div>

    <!-- STATS SUMMARY CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Total Menu</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $products->count() }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Total Kategori</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $categories->count() }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Stok Tersedia</span>
                <p class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $products->where('stock', '>', 10)->count() }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500">Stok Menipis (&le; 10)</span>
                <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $products->where('stock', '<=', 10)->count() }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- FILTER & SEARCH BAR (Image 3 Style) -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
        <!-- Category Filter Pills (Image 3 horizontal chips) -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs">
            <button @click="selectedCategory = 'all'" 
                    :class="selectedCategory === 'all' ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'" 
                    class="px-4 py-2 rounded-xl font-bold transition whitespace-nowrap">
                Semua Menu ({{ $products->count() }})
            </button>
            @foreach($categories as $category)
                <button @click="selectedCategory = {{ $category->id }}" 
                        :class="selectedCategory === {{ $category->id }} ? 'bg-blue-600 text-white shadow-sm shadow-blue-500/20' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50'" 
                        class="px-4 py-2 rounded-xl font-bold transition whitespace-nowrap">
                    {{ $category->name }} ({{ $category->products_count }})
                </button>
            @endforeach
        </div>

        <!-- Search Input -->
        <div class="relative w-full sm:w-64 shrink-0">
            <input type="text" 
                   x-model="search" 
                   placeholder="Cari nama menu..." 
                   class="w-full pl-9 pr-4 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>
    </div>

    <!-- PRODUCT CARDS GRID (Modern Image 3 Style) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        <template x-for="product in filteredProducts" :key="product.id">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition overflow-hidden flex flex-col justify-between">
                <div>
                    <!-- Product Image / Banner -->
                    <div class="aspect-[4/3] w-full bg-slate-100 relative overflow-hidden">
                        <template x-if="product.image">
                            <img :src="product.image" :alt="product.name" class="w-full h-full object-cover object-center">
                        </template>
                        <template x-if="!product.image">
                            <div class="w-full h-full flex flex-col items-center justify-center bg-gradient-to-br from-slate-100 to-slate-200 text-slate-400">
                                <svg class="w-12 h-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-[10px] mt-1 font-medium">Foto Menu</span>
                            </div>
                        </template>

                        <!-- Stock Status Badge on Top Right -->
                        <div class="absolute top-3 right-3">
                            <span :class="product.stock <= 0
                                    ? 'text-rose-600 bg-rose-50/95 ring-rose-200'
                                    : (product.stock <= 10 ? 'text-amber-700 bg-amber-50/95 ring-amber-200' : 'text-slate-700 bg-white/90 ring-slate-900/5')"
                                  class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-bold shadow-sm backdrop-blur ring-1 transition">
                                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                                <span x-text="product.stock <= 0 ? 'Stok habis' : 'Stok ' + product.stock"></span>
                            </span>
                        </div>
                    </div>

                    <!-- Product Content Details -->
                    <div class="p-4 space-y-2">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider" x-text="product.category ? product.category.name : 'Menu'"></span>
                        </div>
                        <h3 class="font-extrabold text-slate-900 text-base leading-snug" x-text="product.name"></h3>
                        <p class="text-lg font-extrabold text-blue-600 tracking-tight" x-text="formatRupiah(product.price)"></p>
                    </div>
                </div>

                <!-- Footer Card Actions -->
                <div class="p-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2 bg-slate-50/50">
                    <button @click="openEditModal(product)" 
                            class="flex-1 py-2 px-3 rounded-xl bg-white border border-slate-200 hover:border-blue-300 hover:text-blue-600 text-slate-700 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                        <span>Edit</span>
                    </button>

                    <button @click="confirmDelete(product)" 
                            class="py-2 px-3 rounded-xl bg-white border border-slate-200 hover:bg-rose-50 hover:border-rose-300 hover:text-rose-600 text-slate-400 text-xs font-bold transition shadow-sm" title="Hapus Menu">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </template>
    </div>

    <!-- EMPTY STATE -->
    <template x-if="filteredProducts.length === 0">
        <div class="bg-white p-12 rounded-2xl border border-slate-200/80 text-center">
            <div class="w-14 h-14 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-800">Tidak ada produk ditemukan</h3>
            <p class="text-xs text-slate-400 mt-1">Sesuaikan filter kategori atau kata kunci pencarian.</p>
        </div>
    </template>


    <!-- MODAL 1: TAMBAH MENU BARU (file: menu/tambah.blade.php) -->
    @include('menu.tambah')

    <!-- MODAL 2: EDIT MENU (file: menu/edit.blade.php) -->
    @include('menu.edit')

    <!-- MODAL 3: KELOLA KATEGORI -->
    <div x-show="showCategoryModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div @click.away="showCategoryModal = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                        </svg>
                    </div>
                    <span>Kelola Kategori Menu</span>
                </h3>
                <button @click="showCategoryModal = false" class="text-slate-400 hover:text-slate-600 font-bold">&times;</button>
            </div>

            <div class="p-6 space-y-6">
                <!-- Form Tambah Kategori -->
                <form action="{{ route('categories.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <label class="block text-xs font-semibold text-slate-700">Tambah Kategori Baru</label>
                    <div class="flex gap-2">
                        <input type="text" name="name" required placeholder="Nama Kategori (contoh: Dessert)" 
                               class="flex-1 px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm shrink-0">
                            + Tambah
                        </button>
                    </div>
                </form>

                <!-- Daftar Kategori -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Daftar Kategori Saat Ini</label>
                    <div class="divide-y divide-slate-100 max-h-56 overflow-y-auto border border-slate-200 rounded-xl">
                        @foreach($categories as $cat)
                            <div class="p-3 flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-bold text-slate-900">{{ $cat->name }}</span>
                                    <span class="text-slate-400 ml-2">({{ $cat->products_count }} Menu)</span>
                                </div>
                                @if($cat->products_count == 0)
                                    <form action="{{ route('categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:text-rose-800 font-semibold text-[11px]">
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="text-[10px] text-slate-400">Ada menu aktif</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                <button type="button" @click="showCategoryModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-200">
                    Selesai
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 4: KONFIRMASI HAPUS PRODUK -->
    <div x-show="showDeleteModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div @click.away="showDeleteModal = false" class="bg-white rounded-2xl max-w-sm w-full p-6 text-center shadow-2xl border border-slate-200 space-y-4">
            <div class="w-12 h-12 mx-auto rounded-full bg-rose-100 text-rose-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <div>
                <h4 class="font-bold text-slate-900 text-sm"
                    x-text="activeDeleteProduct && activeDeleteProduct.transaction_details_count > 0 ? 'Menu Tidak Bisa Dihapus' : 'Hapus Menu Ini?'"></h4>
                <p class="text-xs text-slate-500 mt-1"
                   x-show="!activeDeleteProduct || activeDeleteProduct.transaction_details_count === 0"
                   x-text="'Anda yakin ingin menghapus ' + (activeDeleteProduct ? activeDeleteProduct.name : '') + ' dari sistem?'"></p>
                <p class="text-xs text-amber-600 mt-1"
                   x-show="activeDeleteProduct && activeDeleteProduct.transaction_details_count > 0">
                    Menu ini sudah dipakai pada
                    <span class="font-bold" x-text="activeDeleteProduct ? activeDeleteProduct.transaction_details_count : 0"></span>
                    transaksi, jadi tidak bisa dihapus agar riwayat pesanan dan struk lama tetap utuh.
                </p>
            </div>

            <form :action="'{{ url('/produk-kategori') }}/' + (activeDeleteProduct ? activeDeleteProduct.id : '')" method="POST" class="flex gap-2">
                @csrf
                @method('DELETE')
                <button type="button" @click="showDeleteModal = false" class="flex-1 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200">
                    <span x-text="activeDeleteProduct && activeDeleteProduct.transaction_details_count > 0 ? 'Tutup' : 'Batal'"></span>
                </button>
                <button type="submit"
                        x-show="!activeDeleteProduct || activeDeleteProduct.transaction_details_count === 0"
                        class="flex-1 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700">
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>

</div>

<script>
function productManager() {
    return {
        products: @json($products),
        categories: @json($categories),
        search: '',
        selectedCategory: 'all',
        showCreateModal: false,
        showEditModal: false,
        showCategoryModal: false,
        showDeleteModal: false,
        activeEditProduct: null,
        activeDeleteProduct: null,
        createImageMode: 'upload',
        editImageMode: 'upload',
        createPreview: null,
        editPreview: null,

        previewImage(event, mode) {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                if (mode === 'create') {
                    this.createPreview = e.target.result;
                } else {
                    this.editPreview = e.target.result;
                }
            };
            reader.readAsDataURL(file);
        },

        get filteredProducts() {
            return this.products.filter(p => {
                const matchCat = this.selectedCategory === 'all' || p.category_id === this.selectedCategory;
                const matchSearch = p.name.toLowerCase().includes(this.search.toLowerCase());
                return matchCat && matchSearch;
            });
        },

        openCreateModal() {
            this.createPreview = null;
            this.createImageMode = 'upload';
            this.showCreateModal = true;
        },

        openEditModal(product) {
            this.activeEditProduct = { ...product };
            this.editPreview = null;
            this.editImageMode = product.image && !product.image.startsWith('/storage') && product.image.startsWith('http') ? 'url' : 'upload';
            this.showEditModal = true;
        },

        confirmDelete(product) {
            this.activeDeleteProduct = product;
            this.showDeleteModal = true;
        },

        formatRupiah(num) {
            return 'Rp' + Number(num).toLocaleString('id-ID');
        }
    }
}
</script>
@endsection
