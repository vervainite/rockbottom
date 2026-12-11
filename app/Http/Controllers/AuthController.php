<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private CartService $cart)
    {
    }

    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return $this->redirectAfterLogin($request);
        }

        return view('auth.login', [
            'next' => rb_safe_next((string) $request->query('next', '')),
            'error' => null,
            'email' => '',
            'title' => 'Sign in — RockBottom',
            'description' => 'Sign in to your RockBottom account to view your bag, orders, and little treasures.',
            'bodyClass' => 'auth-page',
            'navActive' => 'account',
        ]);
    }

    public function login(Request $request)
    {
        $email = mb_strtolower(trim(mb_substr((string) $request->input('email', ''), 0, 190)));
        $password = (string) $request->input('password', '');
        $next = rb_safe_next((string) $request->input('next', ''));
        $error = '';

        $now = time();
        $attempts = array_values(array_filter(
            (array) $request->session()->get('login_attempts', []),
            static fn ($ts): bool => is_int($ts) && $ts > $now - 600
        ));

        if (count($attempts) >= 8) {
            $error = 'Too many attempts. Please wait a few minutes and try again.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || $password === '') {
            $error = 'Enter your email and password.';
        } elseif (Auth::attempt(['email' => $email, 'password' => $password])) {
            $request->session()->regenerate();
            $request->session()->forget('login_attempts');
            $this->cart->mergeGuestCart((int) Auth::id());

            $user = Auth::user();
            $request->session()->flash('success', 'Welcome back, ' . $user->name . '.');

            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
            return redirect($next ?? route('profile'));
        } else {
            $attempts[] = $now;
            $request->session()->put('login_attempts', array_slice($attempts, -8));
            usleep(180000);
            $error = 'That email and password combination was not recognized.';
        }

        return view('auth.login', [
            'next' => $next,
            'error' => $error,
            'email' => $email,
            'title' => 'Sign in — RockBottom',
            'description' => 'Sign in to your RockBottom account to view your bag, orders, and little treasures.',
            'bodyClass' => 'auth-page',
            'navActive' => 'account',
        ]);
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('profile');
        }

        return view('auth.register', [
            'title' => 'Create your account — RockBottom',
            'description' => 'Join RockBottom to keep your treasures, track orders, and check out faster.',
            'bodyClass' => 'auth-page',
            'navActive' => 'account',
        ]);
    }

    public function register(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('profile');
        }

        $data = [
            'name' => trim((string) $request->input('name', '')),
            'email' => mb_strtolower(trim((string) $request->input('email', ''))),
            'password' => (string) $request->input('password', ''),
            'password_confirm' => (string) $request->input('password_confirm', ''),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'min:8', 'max:200'],
            'password_confirm' => ['required', 'same:password'],
        ], [
            'name.required' => 'Please enter your name.',
            'name.min' => 'Please enter your name.',
            'email.email' => 'Enter a valid email address.',
            'email.required' => 'Enter a valid email address.',
            'email.unique' => 'That email is already registered. Try signing in.',
            'password.min' => 'Use at least 8 characters.',
            'password.max' => 'That password is too long.',
            'password_confirm.same' => 'The passwords do not match.',
            'password_confirm.required' => 'The passwords do not match.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('register')
                ->withErrors($validator)
                ->withInput($request->only('name', 'email'));
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->cart->mergeGuestCart((int) $user->id);

        return redirect()->route('profile')
            ->with('success', 'Welcome below the surface, ' . $user->name . '. Your account is ready.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('info', 'You have been signed out. Your bag is waiting for you.');
    }

    private function redirectAfterLogin(Request $request)
    {
        if (Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        $next = rb_safe_next((string) $request->query('next', ''));
        return redirect($next ?? route('profile'));
    }
}
