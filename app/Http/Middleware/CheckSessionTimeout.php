<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckSessionTimeout
{
    /**
     * Validasi batas waktu tidak aktif (idle timeout) di server.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check() || $request->routeIs('login', 'logout', 'password.*')) {
            return $next($request);
        }

        $timeoutMinutes = (int) config('session.idle_timeout', 30);
        if ($timeoutMinutes <= 0) {
            return $next($request);
        }

        $timeoutSeconds = $timeoutMinutes * 60;
        $lastActivity = $request->session()->get('last_activity');
        $now = time();

        if ($lastActivity !== null && ($now - (int) $lastActivity) > $timeoutSeconds) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->ajax() || $request->wantsJson() || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Sesi berakhir, silakan login kembali',
                    'redirect' => route('login'),
                ], 401);
            }

            return redirect()->route('login')
                ->with('warning', 'Sesi berakhir, silakan login kembali');
        }

        // Jangan perpanjang last_activity hanya karena pengecekan tab (ping-session)
        if (!$request->routeIs('ping-session')) {
            $request->session()->put('last_activity', $now);
        }

        return $next($request);
    }
}
