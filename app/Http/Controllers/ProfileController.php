<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\MidtransService;
use App\Services\PosSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form and store settings.
     */
    public function edit(
        Request $request,
        PosSettingService $posSettings,
        MidtransService $midtrans
    ): View {
        return view('profile.edit', [
            'user' => $request->user(),
            'settings' => $posSettings->all(),
            'midtransConfigured' => $midtrans->isConfigured(),
            'midtransEnabled' => $midtrans->isEnabled($posSettings),
            'paymentMode' => $posSettings->paymentMode(),
            'midtransMode' => config('midtrans.is_production', false) ? 'Production' : 'Sandbox',
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Simpan aturan diskon bertingkat dan pajak restoran dari halaman profil.
     */
    public function updateSettings(Request $request, PosSettingService $posSettings): RedirectResponse
    {
        $validated = $request->validate([
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'discount_tier_1_min' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'discount_tier_1_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'discount_tier_2_min' => ['required', 'numeric', 'min:0', 'max:1000000000', 'gt:discount_tier_1_min'],
            'discount_tier_2_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $posSettings->save($validated);

        return Redirect::route('profile.edit')
            ->with('settings_status', 'Pengaturan diskon dan pajak tersimpan. Berlaku untuk transaksi berikutnya.');
    }

    /**
     * Pilih mode pembayaran: Midtrans otomatis atau manual (QRIS/rekening toko).
     */
    public function updatePaymentMode(
        Request $request,
        PosSettingService $posSettings,
        MidtransService $midtrans
    ): RedirectResponse {
        $validated = $request->validate([
            'mode' => 'required|in:midtrans,manual',
        ]);

        if ($validated['mode'] === PosSettingService::PAYMENT_MODE_MIDTRANS && ! $midtrans->isConfigured()) {
            return Redirect::route('profile.edit')
                ->withErrors(['payment_mode' => 'Isi MIDTRANS_CLIENT_KEY dan MIDTRANS_SERVER_KEY di .env dulu sebelum mengaktifkan Midtrans.']);
        }

        $posSettings->setPaymentMode($validated['mode']);

        return Redirect::route('profile.edit')->with(
            'payment_mode_status',
            $validated['mode'] === PosSettingService::PAYMENT_MODE_MANUAL
                ? 'Mode Manual aktif. QRIS toko dan rekening toko dipakai sampai Anda mengaktifkan Midtrans kembali.'
                : 'Mode Midtrans aktif. Pembayaran QRIS/Transfer kembali diverifikasi otomatis.'
        );
    }

    /**
     * Kembalikan aturan diskon dan pajak ke nilai bawaan.
     */
    public function resetSettings(PosSettingService $posSettings): RedirectResponse
    {
        $posSettings->reset();

        return Redirect::route('profile.edit')
            ->with('settings_status', 'Pengaturan diskon dan pajak dikembalikan ke nilai bawaan.');
    }

    /**
     * Unggah gambar QRIS statis toko yang dipakai di halaman kasir.
     * Gambar disimpan ke public/images/qris.png (menimpa file lama).
     */
    public function uploadQris(Request $request): RedirectResponse
    {
        $request->validate([
            'qris_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $destination = public_path('images');

        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        // Tulis langsung ke target agar aman saat menimpa file lama.
        // move()/rename() bisa gagal di Windows bila file target masih terbuka.
        $uploadedFile = $request->file('qris_image');
        $content = @file_get_contents($uploadedFile->getRealPath());
        $target = $destination . DIRECTORY_SEPARATOR . 'qris.png';

        if ($content === false || @file_put_contents($target, $content) === false) {
            return Redirect::route('profile.edit')
                ->withErrors(['qris_image' => 'Gagal menyimpan gambar QRIS toko. Silakan coba lagi.']);
        }

        return Redirect::route('profile.edit')
            ->with('qris_status', 'Gambar QRIS toko berhasil diperbarui!');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current-password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
