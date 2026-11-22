    <!-- MODAL 1: TAMBAH MENU BARU -->
    <div x-show="showCreateModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div @click.away="showCreateModal = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                    </div>
                    <span>Tambah Menu Restoran Baru</span>
                </h3>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 font-bold">&times;</button>
            </div>

            <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Menu *</label>
                    <input type="text" name="name" required placeholder="Contoh: Ayam Bakar Madu" 
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                        <select name="category_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="" disabled selected>-- Pilih Kategori --</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Harga (Rp) *</label>
                        <input type="number" name="price" required min="0" placeholder="Contoh: 28000" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Stok Awal *</label>
                    <input type="number" name="stock" required min="0" value="50" 
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- PILIHAN FOTO MENU (UPLOAD FILE LOKAL ATAU URL) -->
                <div class="pt-2 border-t border-slate-100">
                    <label class="block text-xs font-bold text-slate-800 mb-1.5">Foto Menu Makanan / Minuman</label>
                    
                    <!-- Tabs Pilihan Mode Gambar -->
                    <div class="flex items-center gap-2 mb-2.5 text-xs">
                        <button type="button" @click="createImageMode = 'upload'" 
                                :class="createImageMode === 'upload' ? 'bg-blue-600 text-white font-bold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" 
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>Upload dari File Explorer</span>
                        </button>
                        <button type="button" @click="createImageMode = 'url'" 
                                :class="createImageMode === 'url' ? 'bg-blue-600 text-white font-bold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" 
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                            </svg>
                            <span>Gunakan Link URL</span>
                        </button>
                    </div>

                    <!-- Input Upload File Lokal -->
                    <div x-show="createImageMode === 'upload'">
                        <label class="border-2 border-dashed border-slate-200 hover:border-blue-500 rounded-xl p-4 flex flex-col items-center justify-center cursor-pointer bg-slate-50 hover:bg-blue-50/40 transition">
                            <input type="file" name="image_file" accept="image/*" class="hidden" @change="previewImage($event, 'create')">
                            
                            <template x-if="!createPreview">
                                <div class="text-center py-2">
                                    <div class="w-10 h-10 mx-auto rounded-full bg-blue-100 text-blue-600 flex items-center justify-center mb-2">
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <p class="text-xs font-bold text-slate-800">Pilih foto dari komputer / laptop</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Mendukung format PNG, JPG, JPEG, WEBP (maks 5MB)</p>
                                </div>
                            </template>

                            <template x-if="createPreview">
                                <div class="text-center w-full">
                                    <img :src="createPreview" class="h-32 mx-auto rounded-xl object-cover shadow-sm border border-slate-200">
                                    <p class="text-xs font-bold text-blue-600 mt-2">Klik untuk mengganti foto</p>
                                </div>
                            </template>
                        </label>
                    </div>

                    <!-- Input URL -->
                    <div x-show="createImageMode === 'url'">
                        <input type="url" name="image" placeholder="https://images.unsplash.com/..." 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <p class="text-[10px] text-slate-400 mt-1">Tempelkan tautan langsung ke gambar makanan / minuman.</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm">
                        Simpan Menu
                    </button>
                </div>
            </form>
        </div>
    </div>
