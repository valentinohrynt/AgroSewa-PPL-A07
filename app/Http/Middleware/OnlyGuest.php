<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class OnlyGuest
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user !== null) {
            if ($user->status !== 'active') {
                return redirect()->route('blocked');
            }

            $dashboard = match ((int) $user->role_id) {
                1 => 'DashboardSA',
                2 => 'DashboardPemerintah',
                3 => 'HomepagePetani',
                4 => 'HomepageKT',
                default => null,
            };

            if ($dashboard !== null) {
                return redirect($dashboard);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $next($request);
    }
}
