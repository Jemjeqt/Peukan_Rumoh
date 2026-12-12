<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\LoginThrottle;
use App\Support\Pemantau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|min:8|confirmed',
            'role' => 'nullable|in:pembeli,pedagang,kurir',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'store_name' => 'nullable|string|max:255',
            'store_description' => 'nullable|string|max:1000',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['role'] = $validated['role'] ?? 'pembeli';
        $validated['is_approved'] = $validated['role'] === 'pembeli'; // Pembeli auto-approved

        $user = User::create($validated);
        if (!$user->is_approved) {
            rescue(fn() => $user->sendEmailVerificationNotification());
            Pemantau::activate($user);
        }

        return response()->json([
            'success' => true,
            'message' => $user->is_approved
                ? 'Registrasi berhasil'
                : 'Registrasi berhasil. Verifikasi email dan lengkapi data untuk mengaktifkan akun.',
            'user' => $user,
        ] + ($user->is_approved ? ['token' => $user->createToken('auth-token')->plainTextToken] : []), 201);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        LoginThrottle::ensureAllowed($request);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            LoginThrottle::recordFailure($request);

            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        LoginThrottle::clear($request);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    public function user(Request $request)
    {
        return response()->json([
            'success' => true,
            'user' => $request->user(),
        ]);
    }

    /**
     * Update user profile
     * PUT /api/user/profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'store_name' => $user->isPedagang() ? 'sometimes|required|string|max:255' : 'nullable|string|max:255',
            'store_description' => 'nullable|string|max:1000',
        ]);

        $user->update($validated);
        Pemantau::activate($user);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Upload user avatar
     * POST /api/user/avatar
     */
    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120', // Max 5MB
        ]);

        $user = $request->user();

        // Delete old avatar if exists
        $old = $user->getRawOriginal('avatar');
        if ($old && \Illuminate\Support\Facades\Storage::disk('public')->exists($old)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($old);
        }

        // Store new avatar
        $path = $request->file('avatar')->store('avatars', 'public');

        // Update user with new avatar path
        $user->update(['avatar' => $path]);

        return response()->json([
            'success' => true,
            'message' => 'Avatar berhasil diupload',
            'avatar_url' => asset('storage/' . $path),
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Change user password
     * PUT /api/user/password
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Password saat ini salah.'],
            ]);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        $sekarang = $user->currentAccessToken();
        $user->tokens()
            ->when($sekarang instanceof PersonalAccessToken, fn ($query) => $query->whereKeyNot($sekarang->getKey()))
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah',
        ]);
    }
}
