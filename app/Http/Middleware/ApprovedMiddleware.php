<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApprovedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if (!auth()->user()->isPembeli() && !auth()->user()->is_approved) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Akun Anda belum aktif. Verifikasi email dan lengkapi data.'], 403);
            }
            return redirect()->route('profile.index')
                ->with('warning', 'Akun Anda belum aktif. Verifikasi email dan lengkapi data.');
        }

        return $next($request);
    }
}
