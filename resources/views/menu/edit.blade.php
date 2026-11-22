    <!-- MODAL 2: EDIT MENU -->
    <div x-show="showEditModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
        <div @click.away="showEditModal = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-200 overflow-hidden max-h-[90vh] flex flex-col">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between shrink-0">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <div class="w-6 h-6 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                    </div>
                    <span>Edit Data Menu</span>
                </h3>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-slate-600 font-bold">&times;</button>
            </div>

            <form :action="'{{ url('/produk-kategori') }}/' + (activeEditProduct ? activeEditProduct.id : '')" method="POST" enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Menu *</label>
                    <input type="text" name="name" x-model="activeEditProduct.name" required 
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori *</label>
                        <select name="category_id" x-model="activeEditProduct.category_id" required class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Harga (Rp) *</label>
                        <input type="number" name="price" x-model="activeEditProduct.price" required min="0" 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Stok Tersedia *</label>
                    <input type="number" name="stock" x-model="activeEditProduct.stock" required min="0" 
                           class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>

                <!-- EDIT FOTO MENU -->
                <div class="pt-2 border-t border-slate-100">
                    <label class="block text-xs font-bold text-slate-800 mb-1.5">Ganti Foto Menu</label>
                    
                    <div class="flex items-center gap-2 mb-2.5 text-xs">
                        <button type="button" @click="editImageMode = 'upload'" 
                                :class="editImageMode === 'upload' ? 'bg-blue-600 text-white font-bold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" 
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                            <span>Upload File Lokal</span>
                        </button>
                        <button type="button" @click="editImageMode = 'url'" 
                                :class="editImageMode === 'url' ? 'bg-blue-600 text-white font-bold' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" 
                                class="px-3 py-1.5 rounded-lg transition flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                            </svg>
                            <span>URL Gambar</span>
                        </button>
                    </div>

                    <div x-show="editImageMode === 'upload'">
                        <label class="border-2 border-dashed border-slate-200 hover:border-blue-500 rounded-xl p-4 flex flex-col items-center justify-center cursor-pointer bg-slate-50 hover:bg-blue-50/40 transition">
                            <input type="file" name="image_file" accept="image/*" class="hidden" @change="previewImage($event, 'edit')">
                            
                            <template x-if="!editPreview && !activeEditProduct.image">
                                <div class="text-center py-2">
                                    <p class="text-xs font-bold text-slate-800">Pilih file foto baru dari laptop</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">PNG, JPG, JPEG, WEBP</p>
                                </div>
                            </template>

                            <template x-if="editPreview || activeEditProduct.image">
                                <div class="text-center w-full">
                                    <img :src="editPreview || activeEditProduct.image" class="h-32 mx-auto rounded-xl object-cover shadow-sm border border-slate-200">
                                    <p class="text-xs font-bold text-blue-600 mt-2">Klik untuk ganti dengan file lain</p>
                                </div>
                            </template>
                        </label>
                    </div>

                    <div x-show="editImageMode === 'url'">
                        <input type="url" name="image" x-model="activeEditProduct.image" placeholder="https://..." 
                               class="w-full px-3.5 py-2.5 text-xs rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 shadow-sm">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
