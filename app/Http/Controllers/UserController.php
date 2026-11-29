<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Daftar user dan role.
     */
    public function index(): View
    {
        $users = User::query()
            ->withCount(['shifts', 'transactions'])
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'kasir' THEN 2 WHEN 'dapur' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();

        return view('users.index', compact('users'));
    }

    /**
     * Buat user baru (admin saja).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_KASIR, User::ROLE_DAPUR])],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $request->boolean('is_active', true),
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    /**
     * Perbarui data user/role/password.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_KASIR, User::ROLE_DAPUR])],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $nextActive = $request->has('is_active') ? $request->boolean('is_active') : (bool) $user->is_active;

        if ($request->user()->id === $user->id && ! $nextActive) {
            return redirect()->route('users.index')->with('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        if ($user->isAdmin() && $validated['role'] !== User::ROLE_ADMIN && User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count() <= 1 && $user->isActive()) {
            return redirect()->route('users.index')->with('error', 'Tidak bisa mengubah role admin aktif terakhir.');
        }

        if ($user->isAdmin() && $user->isActive() && ! $nextActive && User::where('role', User::ROLE_ADMIN)->where('is_active', true)->count() <= 1) {
            return redirect()->route('users.index')->with('error', 'Tidak bisa menonaktifkan admin aktif terakhir.');
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'is_active' => $nextActive,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Hapus user dengan pengaman.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->id === $user->id) {
            return redirect()->route('users.index')->with('error', 'Anda tidak bisa menghapus akun sendiri.');
        }

        if ($user->isAdmin() && User::where('role', User::ROLE_ADMIN)->count() <= 1) {
            return redirect()->route('users.index')->with('error', 'Admin terakhir tidak bisa dihapus.');
        }

        if ($user->transactions()->exists() || $user->shifts()->exists()) {
            return redirect()->route('users.index')
                ->with('error', 'User "' . $user->name . '" tidak bisa dihapus karena memiliki riwayat transaksi/shift. Ubah rolenya atau nonaktifkan lewat pengembangan berikutnya.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User berhasil dihapus.');
    }
}
