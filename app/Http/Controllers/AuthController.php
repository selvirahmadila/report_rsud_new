<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('username', $credentials['username'])->first();

        if ($user && $this->verifyPassword($user, $credentials['password'])) {
            if (!$user->is_active) {
                return back()->withErrors([
                    'username' => 'Akun ini sedang dinonaktifkan.',
                ])->onlyInput('username');
            }

            Auth::guard('web')->logout();
            Auth::guard('web')->login($user);
            $request->session()->migrate(true);

            $path = route('dashboard', absolute: false);

            return redirect()->to($request->getSchemeAndHttpHost().$path);
        }

        return back()->withErrors([
            'username' => 'Username atau password salah.',
        ])->onlyInput('username');
    }

    private function verifyPassword(User $user, string $password): bool
    {
        $storedPassword = (string) $user->password;

        if (password_verify($password, $storedPassword)) {
            return true;
        }

        if (! hash_equals($storedPassword, $password)) {
            return false;
        }

        $user->forceFill([
            'password' => Hash::make($password),
        ])->save();

        return true;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->migrate(true);

        return redirect()->route('login');
    }
}
