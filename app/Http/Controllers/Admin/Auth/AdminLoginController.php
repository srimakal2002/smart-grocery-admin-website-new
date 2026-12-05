<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use App\Http\Requests\Admin\SetupAdminRequest;
use App\Models\Admin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminLoginController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Admin::query()->count() === 0) {
            return redirect()->route('admin.setup');
        }

        return view('admin.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $admin = Auth::guard('admin')->user();
        if ($admin) {
            $admin->forceFill(['last_login_at' => now()])->save();
        }

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Welcome back, '.($admin?->name ?? 'Admin').'!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'You have been signed out safely.');
    }

    public function showSetupForm(): View|RedirectResponse
    {
        if (Admin::query()->count() > 0) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.setup');
    }

    public function storeSetup(SetupAdminRequest $request): RedirectResponse
    {
        $admin = DB::transaction(function () use ($request) {
            if (Admin::query()->lockForUpdate()->exists()) {
                return null;
            }

            return Admin::query()->create([
                'name' => $request->string('name')->trim()->value(),
                'email' => $request->string('email')->lower()->value(),
                'password' => Hash::make($request->string('password')->value()),
                'role' => Admin::ROLE_SUPER_ADMIN,
                'is_active' => true,
                'last_login_at' => now(),
            ]);
        });

        if (! $admin) {
            return redirect()->route('admin.login')
                ->with('error', 'Initial Super Admin setup is already completed.');
        }

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('success', 'Super Admin account created. Welcome to the FreshMart Admin Panel!');
    }
}
