<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\LoginThrottle;
use App\Support\Pemantau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        LoginThrottle::ensureAllowed($request);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            LoginThrottle::clear($request);
            $user = Auth::user();

            $request->session()->regenerate();

            // Redirect based on role
            if ($user->isPedagang()) {
                return redirect()->intended(route('pedagang.dashboard'));
            }
            if ($user->isKurir()) {
                return redirect()->intended(route('kurir.dashboard'));
            }

            return redirect()->intended(route('home'));
        }

        LoginThrottle::recordFailure($request);

        return back()->withErrors([
            'email' => 'Email atau password salah.',
        ])->onlyInput('email');
    }

    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['nullable', 'in:pembeli,pedagang,kurir'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'store_name' => ['nullable', 'string', 'max:255'],
            'store_description' => ['nullable', 'string', 'max:1000'],
        ]);

        $role = $request->role ?? 'pembeli';
        
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $role,
            'phone' => $request->phone,
            'address' => $request->address,
            'store_name' => $role === 'pedagang' ? $request->store_name : null,
            'store_description' => $role === 'pedagang' ? $request->store_description : null,
            'is_approved' => $role === 'pembeli',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        if ($role === 'pembeli') {
            return redirect()->route('home');
        }

        // Gagal kirim email tidak membatalkan pendaftaran; pengguna bisa mengirim ulang.
        rescue(fn() => $user->sendEmailVerificationNotification());
        Pemantau::activate($user);

        return redirect()->route('profile.index')
            ->with('info', 'Pendaftaran berhasil. Akun aktif otomatis setelah email diverifikasi dan data lengkap.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
