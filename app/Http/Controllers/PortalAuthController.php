<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PortalAuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $credentials['email'] = strtolower($credentials['email']);

        if (Auth::guard('intern')->attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->route('intern.dashboard');
        }

        if (Auth::guard('web')->attempt($credentials)) {
            if (!Auth::guard('web')->user()->isAdmin()) {
                Auth::guard('web')->logout();

                throw ValidationException::withMessages([
                    'email' => 'Akun operator tidak memiliki akses ke halaman admin.',
                ]);
            }

            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }



        throw ValidationException::withMessages([
            'email' => 'Email atau password yang kamu masukkan salah.',
        ]);
    }
}
