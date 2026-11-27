<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AccountStatusMiddleware
{
    public function denialResponse(Request $request): ?Response
    {
        $user = Auth::user();

        if (!$user || $user->isActive()) {
            return null;
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $message = $user->role === 'student' && $user->status === 'graduated'
            ? 'Your student account has been marked as graduated. Login is no longer available.'
            : "Your account is inactive, so you don't have access to LTU Academics.";

        return redirect()->route('login')->with('error', $message);
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $this->denialResponse($request) ?? $next($request);
    }
}
