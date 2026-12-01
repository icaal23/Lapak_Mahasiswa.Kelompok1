<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login', ['isAdmin' => false]);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            // Tolak login jika akun mahasiswa dinonaktifkan oleh admin
            if (isset($user->status) && strtolower((string) $user->status) === 'nonaktif') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan oleh admin kampus.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            // Jika yang login adalah akun admin, arahkan langsung ke ringkasan admin
            if ($this->isAdminUser($user)) {
                return redirect()->route('admin.ringkasan');
            }

            return redirect()->route('dashboard');
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function showRegisterForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:50', 'unique:users,nim'],
            'prodi' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nim.required' => 'NIM wajib diisi.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'prodi.required' => 'Program studi wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'nim' => $validated['nim'],
            'prodi' => $validated['prodi'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'status' => 'aktif',
        ]);

        ActivityLog::create([
            'deskripsi' => "<strong>{$user->name}</strong> mendaftar sebagai mahasiswa baru.",
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Pendaftaran berhasil. Selamat datang di Lapak Kampus!');
    }

    public function showAdminLoginForm()
    {
        return view('auth.login', ['isAdmin' => true]);
    }

    public function adminLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'Email admin wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if (isset($user->status) && strtolower((string) $user->status) === 'nonaktif') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun admin ini sedang dinonaktifkan.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            // Aktifkan blok ini jika kamu ingin membatasi login /admin/login hanya untuk akun admin:
            // if (! $this->isAdminUser($user)) {
            //     Auth::logout();
            //     $request->session()->invalidate();
            //     $request->session()->regenerateToken();
            //
            //     return back()->withErrors([
            //         'email' => 'Akun ini bukan akun admin.',
            //     ])->onlyInput('email');
            // }

            return redirect()->route('admin.ringkasan');
        }

        return back()->withErrors([
            'email' => 'Akun admin tidak ditemukan atau kata sandi salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    protected function isAdminUser($user): bool
    {
        if (! $user) {
            return false;
        }

        if (isset($user->role) && strtolower((string) $user->role) === 'admin') {
            return true;
        }

        return strtolower((string) $user->email) === 'admin@kampus.ac.id';
    }
}