<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller untuk mengelola data kategori dan produk/menu restoran (CRUD).
 */
class MenuController extends Controller
{
    /**
     * Menampilkan daftar produk dan kategori.
     *
     * @return View
     */
    public function index(): View
    {
        $categories = Category::withCount('products')->get();
        $products = Product::with('category')->withCount('transactionDetails')->latest()->get();

        return view('menu.index', compact('categories', 'products'));
    }

    /**
     * Menyimpan produk/menu baru ke database.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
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

        return redirect()->route('products.index')->with('success', 'Menu berhasil ditambahkan.');
    }

    /**
     * Memperbarui data produk/menu yang sudah ada.
     *
     * @param Request $request
     * @param Product $product
     * @return RedirectResponse
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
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

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Menu berhasil diperbarui.');
    }

    /**
     * Menghapus produk/menu dari database.
     *
     * @param Product $product
     * @return RedirectResponse
     */
    public function destroy(Product $product): RedirectResponse
    {
        // Menu yang sudah pernah terjual tidak boleh dihapus agar riwayat
        // transaksi dan struk lama tetap utuh (menghindari FK constraint).
        if ($product->transactionDetails()->exists()) {
            return redirect()->route('products.index')
                ->with('error', 'Menu "' . $product->name . '" tidak bisa dihapus karena sudah dipakai pada transaksi. Riwayat pesanan harus tetap utuh.');
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Menu berhasil dihapus.');
    }

    /**
     * Menambahkan kategori menu baru.
     *
     * @param Request $request
     * @return RedirectResponse
     */
    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:categories,name',
        ]);

        Category::create($validated);

        return redirect()->route('products.index')->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    /**
     * Menghapus kategori menu.
     *
     * @param Category $category
     * @return RedirectResponse
     */
    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->products()->count() > 0) {
            return redirect()->route('products.index')->with('error', 'Kategori masih memiliki produk, hapus produknya dulu.');
        }

        $category->delete();

        return redirect()->route('products.index')->with('success', 'Kategori berhasil dihapus.');
    }
}