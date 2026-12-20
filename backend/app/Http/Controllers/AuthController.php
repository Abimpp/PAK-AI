<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $r)
    {
        $creds = $r->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($creds, $r->boolean('remember'))) {
            return back()->withInput($r->only('email'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        $r->session()->regenerate();
        return redirect()->intended('/cuanjujur');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => trim($d['name']),
            'email' => strtolower(trim($d['email'])),
            'password' => $d['password'],
        ]);

        Auth::login($user);
        $r->session()->regenerate();

        return redirect('/cuanjujur');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }
}
