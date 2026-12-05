<?php

namespace App\Http\Controllers\Store\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CustomerLoginRequest;
use App\Http\Requests\Store\RegisterRequest;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class CustomerAuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('store.account.profile');
        }

        return view('store.auth.login');
    }

    public function login(CustomerLoginRequest $request, CartService $cartService): RedirectResponse
    {
        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (! Auth::guard('web')->attempt($credentials, $remember)) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'These credentials do not match our records.',
                ]);
        }

        /** @var User $customer */
        $customer = Auth::guard('web')->user();

        if (! $customer->is_active) {
            Auth::guard('web')->logout();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->with('error', 'Your customer account has been deactivated. Please contact support.')
                ->withErrors([
                    'email' => 'Your customer account is inactive.',
                ]);
        }

        $request->session()->regenerate();
        $cartService->mergeSessionToUser($customer);

        return redirect()->intended(route('home'))
            ->with('success', "Welcome back, {$customer->name}!");
    }

    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('store.account.profile');
        }

        return view('store.auth.register');
    }

    public function register(RegisterRequest $request, CartService $cartService): RedirectResponse
    {
        $validated = $request->validated();

        $customer = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        Auth::guard('web')->login($customer);
        $request->session()->regenerate();
        $cartService->mergeSessionToUser($customer);

        return redirect()->route('home')
            ->with('success', 'Your FreshMart account has been created!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->forget(['cart', 'applied_coupon_code']);
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'You have been signed out.');
    }
}
