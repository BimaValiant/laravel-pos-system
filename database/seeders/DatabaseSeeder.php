<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Mengisi data awal user, kategori, dan menu restoran.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@pavillonnoir.com'],
            [
                'name' => 'Admin Pavillon',
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@pavillonnoir.com'],
            [
                'name' => 'Kasir Pavillon',
                'role' => User::ROLE_KASIR,
                'password' => Hash::make('password'),
            ]
        );

        User::updateOrCreate(
            ['email' => 'dapur@pavillonnoir.com'],
            [
                'name' => 'Dapur Pavillon',
                'role' => User::ROLE_DAPUR,
                'password' => Hash::make('password'),
            ]
        );

        $makanan = Category::firstOrCreate(['name' => 'Makanan']);
        $minuman = Category::firstOrCreate(['name' => 'Minuman']);
        $cemilan = Category::firstOrCreate(['name' => 'Cemilan']);

        // Hapus kategori 'Snack' lama jika ada dan pindahkan/ganti ke 'Cemilan'
        Category::where('name', 'Snack')->update(['name' => 'Cemilan']);

        $menus = [
            [
                'category_id' => $makanan->id,
                'name' => 'Nasi Goreng Spesial',
                'price' => 25000,
                'stock' => 50,
                'image' => 'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=500&auto=format&fit=crop&q=60'
            ],
            [
                'category_id' => $makanan->id,
                'name' => 'Ayam Bakar Madu',
                'price' => 28000,
                'stock' => 40,
                'image' => 'https://images.unsplash.com/photo-1598515214211-89d3c73ae83b?w=500&auto=format&fit=crop&q=60'
            ],
            [
                'category_id' => $makanan->id,
                'name' => 'Mie Goreng Seafood',
                'price' => 22000,
                'stock' => 45,
                'image' => 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=500&auto=format&fit=crop&q=60'
            ],
            [
                'category_id' => $minuman->id,
                'name' => 'Es Teh Manis',
                'price' => 5000,
                'stock' => 100,
                'image' => 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=500&auto=format&fit=crop&q=60'
            ],
            [
                'category_id' => $minuman->id,
                'name' => 'Es Kopi Susu Gula Aren',
                'price' => 16000,
                'stock' => 60,
                'image' => 'https://images.unsplash.com/photo-1517701550927-30cf4ba1dba5?w=500&auto=format&fit=crop&q=60'
            ],
            [
                'category_id' => $minuman->id,
                'name' => 'Matcha Latte Dingin',
                'price' => 20000,
                'stock' => 35,
                'image' => 'https://images.unsplash.com/photo-1536256263959-770b48d82b0a?w=500&auto=format&fit=crop&q=60'
            ],
            [
                'category_id' => $cemilan->id,
                'name' => 'Kentang Goreng Crispy',
                'price' => 15000,
                'stock' => 50,
                'image' => 'https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=500&auto=format&fit=crop&q=60'
            ],
            [
                'category_id' => $cemilan->id,
                'name' => 'Pisang Goreng Keju',
                'price' => 14000,
                'stock' => 30,
                'image' => 'https://images.unsplash.com/photo-1587314168485-3236d6710814?w=500&auto=format&fit=crop&q=60'
            ],
        ];

        foreach ($menus as $menu) {
            Product::firstOrCreate(
                ['name' => $menu['name']],
                $menu
            );
        }
    }
}