<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use App\Models\Customer;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            $user = Auth::user();

            AuditLogService::log("User login berhasil", "Auth", $user->id, $user);

            return $this->redirectByRole($user);
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan tidak cocok.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'no_hp' => 'required|string|min:8|max:20',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'email.unique' => 'Alamat email ini sudah terdaftar. Silakan gunakan email lain atau masuk.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $user = User::create([
            'name' => trim($request->name),
            'email' => strtolower(trim($request->email)),
            'password' => Hash::make($request->password),
        ]);

        // Assign Customer Role
        $customerRole = Role::whereIn('name', ['customer', 'pelanggan'])->first();
        if ($customerRole) {
            $user->roles()->attach($customerRole);
        }

        // Create Customer Profile Record
        Customer::create([
            'user_id' => $user->id,
            'nama_pelanggan' => $user->name,
            'email' => $user->email,
            'no_hp' => trim($request->no_hp),
            'alamat' => null,
            'status' => 'aktif',
        ]);

        AuditLogService::log("Registrasi akun customer baru", "Auth", $user->id, $user);

        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'Selamat datang di PadelFit Arena! Akun Anda berhasil dibuat.');
    }

    public function logout(Request $request)
    {
        if (Auth::check()) {
            AuditLogService::log("User logout", "Auth", Auth::id());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda telah berhasil keluar.');
    }

    protected function redirectByRole(User $user)
    {
        if ($user->isOwner()) {
            return redirect()->intended('/owner');
        } elseif ($user->isAdmin()) {
            return redirect()->intended('/admin');
        } else {
            return redirect()->intended('/dashboard');
        }
    }
}