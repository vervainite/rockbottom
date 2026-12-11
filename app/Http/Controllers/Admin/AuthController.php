<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
            'email' => '',
        ]);
    }

    public function login(Request $request)
    {
        $email = mb_strtolower(trim(mb_substr((string) $request->input('email', ''), 0, 190)));
        $password = (string) $request->input('password', '');
        $error = '';

        $now = time();
        $attempts = array_values(array_filter(
            (array) $request->session()->get('admin_login_attempts', []),
            static fn ($ts): bool => is_int($ts) && $ts > $now - 900
        ));

        if (count($attempts) >= 6) {
            $error = 'Too many attempts. Wait a few minutes before trying again.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Enter your staff email and password.';
        } elseif (Auth::attempt(['email' => $email, 'password' => $password, 'role' => 'admin'])) {
            $request->session()->regenerate();
            $request->session()->forget('admin_login_attempts');
            $this->cart->mergeGuestCart((int) Auth::id());

            return redirect()->route('admin.dashboard')
                ->with('success', 'Control room unlocked. Welcome back, ' . Auth::user()->name . '.');
        } else {
            $attempts[] = $now;
            $request->session()->put('admin_login_attempts', array_slice($attempts, -6));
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
