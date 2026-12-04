<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    // Menampilkan halaman login
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Memproses data login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Akun yang dinonaktifkan admin tidak bisa login
        if (Auth::attempt([...$credentials, 'is_active' => true])) {
            $request->session()->regenerate();

            return redirect()->intended(match (Auth::user()->role) {
                'admin' => '/admin/users',
                'sales' => '/sales/dashboard',
                'collection' => '/collection/dashboard',
            });
        }

        return back()->onlyInput('email')->withErrors([
            'email' => 'Email atau password salah.',
        ]);
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
