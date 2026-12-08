<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            if (Auth::user()->isPegawai()) {
                return redirect()->route('portal.dashboard');
            }
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $loginInput = $request->input('login') ?? $request->input('email');
        $request->merge(['login' => $loginInput]);

        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ], [
            'login.required' => 'NIP atau Email wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $login = trim($loginInput);
        $cleanLogin = str_replace([' ', '-', '.'], '', $login);
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Cari akun pengguna berdasarkan NIP (dengan atau tanpa spasi) atau Email
        $user = User::where(function ($q) use ($login, $cleanLogin) {
            $q->where('email', $login)
              ->orWhere('nip', $login)
              ->orWhereRaw("REPLACE(REPLACE(nip, ' ', ''), '-', '') = ?", [$cleanLogin]);
        })->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return back()->withErrors([
                'login' => 'NIP/Email atau password yang Anda masukkan tidak sesuai.',
            ])->onlyInput('login');
        }

        if ($user->status !== 'aktif') {
            return back()->withErrors([
                'login' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Administrator.',
            ])->onlyInput('login');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $user->update([
            'last_login_at' => now(),
        ]);

        if ($user->isPegawai()) {
            $intended = $request->session()->pull('url.intended');
            $intendedPath = $intended ? (parse_url($intended, PHP_URL_PATH) ?? '') : '';
            $portalPrefix = rtrim(parse_url(route('portal.dashboard'), PHP_URL_PATH) ?? '/portal', '/');
            $isPortalIntended = $intendedPath === $portalPrefix || str_starts_with($intendedPath, $portalPrefix . '/');
            $target = $isPortalIntended ? $intended : route('portal.dashboard');

            return redirect()->to($target)
                ->with('success', 'Selamat datang di SIMPEG, ' . $user->name);
        }

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali, ' . $user->name);
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('info', 'Anda telah keluar dari sistem.');
    }
}
