<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user || !$user->status_aktif) {
            Auth::logout();
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Sesi tidak valid atau akun nonaktif.'], 401);
            }
            return redirect()->route('login')->withErrors(['username' => 'Sesi berakhir atau akun dinonaktifkan.']);
        }

        if (!empty($roles) && !in_array($user->peran, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Akses ditolak untuk peran Anda.'], 403);
            }
            abort(403, 'Akses ditolak. Fitur ini tidak tersedia untuk peran ' . $user->peran . '.');
        }

        return $next($request);
    }
}
