<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function showLogin()
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login', [
            'title' => 'Admin sign in — RockBottom',
            'bodyClass' => 'admin-login-page',
            'error' => null,
            'email' => (string) old('email', ''),
        ]);
    }

    public function login(Request $request)
    {
        $email = mb_strtolower(trim(mb_substr((string) $request->input('email', ''), 0, 190)));
        $password = (string) $request->input('password', '');
        $error = '';

        $throttle = 'admin-login:' . sha1($email . '|' . (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttle, 6)) {
            $error = 'Too many attempts. Wait a few minutes before trying again.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Enter your staff email and password.';
        } elseif (Auth::attempt(['email' => $email, 'password' => $password, 'role' => 'admin'])) {
            RateLimiter::clear($throttle);
            $request->session()->regenerate();
            $this->cart->mergeGuestCart((int) Auth::id());

            return redirect()->route('admin.dashboard')
                ->with('success', 'Control room unlocked. Welcome back, ' . Auth::user()->name . '.');
        } else {
            RateLimiter::hit($throttle, 900);
            usleep(200000);
            $error = 'Those staff credentials were not recognized.';
        }

        return view('admin.login', [
            'title' => 'Admin sign in — RockBottom',
            'bodyClass' => 'admin-login-page',
            'error' => $error,
            'email' => $email,
        ]);
    }
}
