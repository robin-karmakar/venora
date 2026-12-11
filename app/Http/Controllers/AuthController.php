<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.auth', ['tab' => 'login']);
    }

    public function showRegister()
    {
        return view('auth.auth', ['tab' => 'register']);
    }

    public function login(Request $request, CartService $cart)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'These credentials do not match our records.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();
        $cart->mergeGuestCart(Auth::user());

        // Redirect admins to the admin dashboard and customers to the homepage.
        $user = Auth::user();

        $default = $user instanceof User && $user->isAdmin()
            ? route('admin.dashboard')
            : route('home');

        return redirect()->intended($default);
    }

    public function register(Request $request, CartService $cart)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        // The role is never read from the form: every new account is a customer.
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // hashed by the User model
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $cart->mergeGuestCart($user);

        return redirect()->route('home')->with('success', 'Welcome to VÉNORA, ' . $user->name . '!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}