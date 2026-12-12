<?php

namespace App\Http\Controllers\Api\Pedagang;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ProfileController as WebProfileController;
use App\Models\User;
use App\Models\Violation;
use App\Support\Pemantau;
use Illuminate\Http\Request;

/**
 * Profil toko. Sengaja di luar middleware `approved`: pedagang yang akunnya
 * belum aktif harus bisa melengkapi data lewat sini.
 */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(['success' => true, 'data' => $this->tampil($request->user())]);
    }

    /** POST (bukan PUT) karena logo dikirim sebagai multipart. */
    public function update(Request $request, WebProfileController $web)
    {
        $user = $request->user();

        $web->simpanProfil($user, $request->validate($web->aturanProfil($user)));

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'data' => $this->tampil($user->fresh()),
        ]);
    }

    private function tampil(User $user): array
    {
        return $user->only([
            'id', 'name', 'email', 'role', 'phone', 'address',
            'store_name', 'store_description', 'is_approved',
        ]) + [
            'store_logo_url' => $user->store_logo ? asset('storage/' . $user->store_logo) : null,
            'email_verified' => $user->hasVerifiedEmail(),
            'missing' => Pemantau::missingRequirements($user),
            'suspended_until' => $user->isSuspended() ? $user->suspended_until : null,
            'violations' => $user->isSuspended()
                ? Violation::where('user_id', $user->id)->latest()->limit(5)->get()
                    ->map(fn(Violation $catatan) => $catatan->only(['type', 'order_id', 'created_at']))->values()
                : [],
        ];
    }
}
