<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

abstract class RoleMiddleware
{
    /**
     * The role allowed through this middleware.
     */
    abstract protected function role(): string;

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $user = Auth::user();

        // Guests must log in.
        if (! $user) {
            return redirect()->route('login');
        }

        /*
        |--------------------------------------------------------------------------
        | ACCOUNT STATUS CHECK
        |--------------------------------------------------------------------------
        |
        | This runs on every request protected by admin, teacher
        | or student middleware.
        |
        | Therefore, changing an account to inactive or graduated
        | immediately blocks its existing authenticated session
        | on the next protected request.
        |
        */

        if (! $user->isActive()) {

            $message = $user->accountAccessMessage();

            Auth::logout();

            $request->session()->invalidate();

            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', $message);
        }

        /*
        |--------------------------------------------------------------------------
        | ROLE CHECK
        |--------------------------------------------------------------------------
        */

        if ($user->role !== $this->role()) {

            $home = $user->dashboardRoute();

            // Unknown role.
            if (! $home) {

                Auth::logout();

                $request->session()->invalidate();

                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->with(
                        'error',
                        'Your account role is not recognized.'
                    );
            }

            // Wrong role: redirect safe requests.
            if ($request->isMethodSafe()) {
                return redirect()->route($home);
            }

            abort(403);
        }

        $response = $next($request);

        /*
        |--------------------------------------------------------------------------
        | PREVENT BROWSER CACHE AFTER LOGOUT
        |--------------------------------------------------------------------------
        */

        $response->headers->set(
            'Cache-Control',
            'no-cache, no-store, max-age=0, must-revalidate'
        );

        $response->headers->set('Pragma', 'no-cache');

        $response->headers->set(
            'Expires',
            'Fri, 01 Jan 1990 00:00:00 GMT'
        );

        return $response;
    }
}