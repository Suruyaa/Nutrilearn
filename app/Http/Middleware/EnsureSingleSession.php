<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->active_session_id !== null && $user->active_session_id !== $request->session()->getId()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Sesi Anda berakhir karena akun ini masuk dari perangkat lain.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['error' => $message, 'session_expired' => true], 401);
            }

            return redirect()->route('login')->withErrors(['session' => $message]);
        }

        return $next($request);
    }
}
