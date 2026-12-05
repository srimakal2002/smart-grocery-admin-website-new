<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $customer = Auth::guard('web')->user();

        if ($customer && ! $customer->is_active) {
            Auth::guard('web')->logout();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Your customer account has been deactivated.',
                ], 403);
            }

            return redirect()->route('store.login')
                ->with('error', 'Your customer account has been deactivated. Please contact support.');
        }

        return $next($request);
    }
}
