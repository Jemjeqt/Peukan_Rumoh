<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Support\Pemantau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules;

class ProfileController extends Controller
{
    /**
     * Show user profile.
     */
    public function index()
    {
        $user = auth()->user();

        // Get stats based on role
        $stats = [];
        if ($user->isPembeli()) {
            $stats['total_orders'] = Order::where('user_id', $user->id)->count();
            $stats['total_spent'] = Order::where('user_id', $user->id)
                ->where('status', 'completed')
                ->sum('total');
        }

        $orders = Order::where('user_id', $user->id)
            ->with('items.product')
            ->latest()
            ->paginate(5);

        // Use dashboard layout for pedagang, kurir
        if ($user->isPedagang() || $user->isKurir()) {
            return view('profile.panel', compact('user', 'orders', 'stats'));
        }

        return view('profile.pembeli', compact('user', 'orders', 'stats'));
    }

    /**
     * Update profile information.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate($this->aturanProfil($user));
        $this->simpanProfil($user, $validated);

        return redirect()->back()->with('success', 'Profil berhasil diperbarui!');
    }

    /** Dipakai halaman web dan API mobile. */
    public function aturanProfil(User $user): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
        ];

        // Add store validation for pedagang
        if ($user->isPedagang()) {
            $rules['store_name'] = ['required', 'string', 'max:255'];
            $rules['store_description'] = ['nullable', 'string', 'max:1000'];
            $rules['store_logo'] = ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:2048'];
        }

        return $rules;
    }

    /** [$validated] hasil validasi dengan [aturanProfil]; store_logo berupa berkas unggahan. */
    public function simpanProfil(User $user, array $validated): void
    {
        // Handle store logo upload
        if (isset($validated['store_logo'])) {
            // Delete old logo
            if ($user->store_logo) {
                Storage::disk('public')->delete($user->store_logo);
            }
            $validated['store_logo'] = $validated['store_logo']->store('store-logos', 'public');
        }

        $emailBerubah = $validated['email'] !== $user->email && !$user->isPembeli();
        if ($emailBerubah) {
            $user->forceFill(['email_verified_at' => null]);
        }

        $user->update($validated);

        if ($emailBerubah) {
            rescue(fn() => $user->sendEmailVerificationNotification());
        }

        Pemantau::activate($user);
    }

    /**
     * Update password.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        auth()->user()->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->back()->with('success', 'Password berhasil diubah!');
    }
}
