<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use SweetAlert2\Laravel\Swal;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('pages.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = [...$request->validated(), 'is_active' => true];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            Swal::error([
                'title' => 'Login Gagal',
            ]);

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Nama pengguna atau kata sandi salah.']);
        }

        $request->session()->regenerate();

        ActivityLog::create([
            'user_id' => Auth::id(),
            'activity' => 'LOGIN',
            'module' => 'Auth',
            'description' => 'Pengguna berhasil masuk ke aplikasi.',
        ]);
        Swal::success([
            'title' => 'Login Berhasil.',
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(): RedirectResponse
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'activity' => 'LOGOUT',
            'module' => 'Auth',
            'description' => 'Pengguna keluar dari aplikasi.',
        ]);

        Auth::logout();

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        // Swal::success([
        //     'title' => 'Logout Berhasil.',
        // ]);
        // Toast with pause on hover
       

        return redirect()->route('login');
    }
}
