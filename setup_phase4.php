<?php

echo "🚀 Menginstal Sistem Login & Memperbaiki Booking...\n";
$baseDir = __DIR__;

// 1. UPDATE ROUTES (JALUR WEB)
$routeFile = $baseDir . '/routes/web.php';
$routeContent = <<<'PHP'
<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;

Route::get('/', [HomeController::class, 'index']);
Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');

// Auth Routes (Login & Register)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Customer Panel (Hanya bisa diakses kalau sudah login)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [CustomerController::class, 'index'])->name('dashboard');
});
PHP;
file_put_contents($routeFile, $routeContent);

// 2. BUAT AUTH CONTROLLER
$authController = $baseDir . '/app/Http/Controllers/AuthController.php';
$authContent = <<<'PHP'
<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Role;
use App\Models\Customer;

class AuthController extends Controller {
    public function showLogin() { return view('auth.login'); }
    
    public function login(Request $request) {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->intended('/dashboard');
        }
        return back()->withErrors(['email' => 'Email atau Password salah.'])->onlyInput('email');
    }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $request) {
        $request->validate([
            'name' => 'required|string|max:255', 'email' => 'required|email|unique:users',
            'no_hp' => 'required|string', 'password' => 'required|min:6|confirmed'
        ]);

        // Buat User
        $user = User::create(['name' => $request->name, 'email' => $request->email, 'password' => Hash::make($request->password)]);
        
        // Beri Role Pelanggan
        $role = Role::where('name', 'pelanggan')->first();
        if($role) $user->roles()->attach($role);

        // Buat Profil Customer
        Customer::create(['user_id' => $user->id, 'nama_pelanggan' => $user->name, 'email' => $user->email, 'no_hp' => $request->no_hp]);

        Auth::login($user);
        return redirect('/dashboard');
    }

    public function logout(Request $request) {
        Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
        return redirect('/');
    }
}
PHP;
file_put_contents($authController, $authContent);

// 3. BUAT CUSTOMER CONTROLLER
$custController = $baseDir . '/app/Http/Controllers/CustomerController.php';
$custContent = <<<'PHP'
<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller {
    public function index() {
        $user = Auth::user();
        return view('dashboard.customer', compact('user'));
    }
}
PHP;
file_put_contents($custController, $custContent);

// 4. BUAT VIEWS (LOGIN, REGISTER, DASHBOARD)
$authDir = $baseDir . '/resources/views/auth';
$dashDir = $baseDir . '/resources/views/dashboard';
if (!is_dir($authDir)) mkdir($authDir, 0777, true);
if (!is_dir($dashDir)) mkdir($dashDir, 0777, true);

// VIEW: LOGIN
$loginView = <<<'PHP'
@extends('layouts.app')
@section('content')
<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-10 rounded-[2rem] shadow-sm border border-gray-100">
        <h2 class="text-3xl font-bold text-center text-appleDark mb-8">Masuk.</h2>
        @if($errors->any()) <div class="bg-red-50 text-red-500 p-3 rounded-xl mb-4 text-sm">{{ $errors->first() }}</div> @endif
        <form method="POST" action="{{ route('login') }}" class="space-y-6">
            @csrf
            <div><label class="block text-sm font-medium text-gray-700">Email Apple ID / Email Anda</label><input type="email" name="email" required class="mt-2 w-full px-4 py-3 bg-appleGray rounded-xl border-none focus:ring-2 focus:ring-black"></div>
            <div><label class="block text-sm font-medium text-gray-700">Kata Sandi</label><input type="password" name="password" required class="mt-2 w-full px-4 py-3 bg-appleGray rounded-xl border-none focus:ring-2 focus:ring-black"></div>
            <button type="submit" class="w-full bg-black text-white font-medium py-3 rounded-full hover:bg-gray-800 transition">Lanjutkan</button>
        </form>
        <p class="mt-6 text-center text-sm text-gray-500">Belum punya akun? <a href="{{ route('register') }}" class="text-blue-600 font-medium">Buat sekarang</a></p>
    </div>
</div>
@endsection
PHP;
file_put_contents($authDir . '/login.blade.php', $loginView);

// VIEW: REGISTER
$registerView = <<<'PHP'
@extends('layouts.app')
@section('content')
<div class="min-h-[80vh] flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-10 rounded-[2rem] shadow-sm border border-gray-100">
        <h2 class="text-3xl font-bold text-center text-appleDark mb-8">Buat Akun.</h2>
        <form method="POST" action="{{ route('register') }}" class="space-y-5">
            @csrf
            <div><label class="block text-sm font-medium text-gray-700">Nama Lengkap</label><input type="text" name="name" required class="mt-1 w-full px-4 py-3 bg-appleGray rounded-xl border-none"></div>
            <div><label class="block text-sm font-medium text-gray-700">Email</label><input type="email" name="email" required class="mt-1 w-full px-4 py-3 bg-appleGray rounded-xl border-none"></div>
            <div><label class="block text-sm font-medium text-gray-700">Nomor WhatsApp</label><input type="text" name="no_hp" required class="mt-1 w-full px-4 py-3 bg-appleGray rounded-xl border-none"></div>
            <div><label class="block text-sm font-medium text-gray-700">Kata Sandi</label><input type="password" name="password" required class="mt-1 w-full px-4 py-3 bg-appleGray rounded-xl border-none"></div>
            <div><label class="block text-sm font-medium text-gray-700">Konfirmasi Sandi</label><input type="password" name="password_confirmation" required class="mt-1 w-full px-4 py-3 bg-appleGray rounded-xl border-none"></div>
            <button type="submit" class="w-full bg-black text-white font-medium py-3 rounded-full mt-4 hover:bg-gray-800 transition">Daftar</button>
        </form>
    </div>
</div>
@endsection
PHP;
file_put_contents($authDir . '/register.blade.php', $registerView);

// VIEW: CUSTOMER DASHBOARD
$dashView = <<<'PHP'
@extends('layouts.app')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-bold tracking-tight">Halo, {{ $user->name }}.</h1>
        <form action="{{ route('logout') }}" method="POST">@csrf <button type="submit" class="text-red-500 font-medium">Keluar</button></form>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-8 rounded-[2rem] shadow-sm border border-gray-100 md:col-span-2">
            <h3 class="text-xl font-semibold mb-4">Jadwal Mendatang</h3>
            <div class="bg-appleGray p-6 rounded-2xl flex items-center justify-between">
                <div><p class="text-gray-500 text-sm">Belum ada booking.</p></div>
                <a href="{{ route('booking.index') }}" class="bg-black text-white px-5 py-2 rounded-full text-sm">Pesan Sekarang</a>
            </div>
        </div>
        <div class="bg-black text-white p-8 rounded-[2rem] shadow-lg">
            <h3 class="text-xl font-semibold mb-2">PadelFit Pro</h3>
            <p class="text-gray-400 text-sm mb-6">Status Member: Aktif</p>
        </div>
    </div>
</div>
@endsection
PHP;
file_put_contents($dashDir . '/customer.blade.php', $dashView);

// 5. UPDATE NAVBAR APP.BLADE.PHP UNTUK MENU LOGIN
$appLayout = $baseDir . '/resources/views/layouts/app.blade.php';
$appContent = file_get_contents($appLayout);
$appContent = str_replace(
    '<div>
                    <a href="#" class="bg-black text-white px-5 py-2 rounded-full text-sm font-medium hover:bg-gray-800 transition shadow-sm">
                        Booking Sekarang
                    </a>
                </div>',
    '<div>
        @auth
            <a href="{{ route(\'dashboard\') }}" class="text-gray-600 font-medium mr-4">Dashboard</a>
            <a href="{{ route(\'booking.index\') }}" class="bg-black text-white px-5 py-2 rounded-full text-sm font-medium hover:bg-gray-800 transition shadow-sm">Booking</a>
        @else
            <a href="{{ route(\'login\') }}" class="text-gray-600 font-medium mr-4 hover:text-black">Masuk</a>
            <a href="{{ route(\'booking.index\') }}" class="bg-black text-white px-5 py-2 rounded-full text-sm font-medium hover:bg-gray-800 transition shadow-sm">Booking Sekarang</a>
        @endauth
    </div>',
    $appContent
);
file_put_contents($appLayout, $appContent);

// 6. FIX TOTAL BOOKING GRID (ANTI GAGAL JAVASCRIPT)
$bookingBlade = $baseDir . '/resources/views/booking.blade.php';
$newBooking = <<<'PHP'
@extends('layouts.app')
@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 flex flex-col lg:flex-row gap-8">
    <div class="w-full lg:w-2/3 bg-white p-6 sm:p-8 rounded-[2rem] shadow-sm border border-gray-100">
        <h2 class="text-2xl font-semibold mb-6">Pilih Jadwal Main</h2>
        <div class="overflow-x-auto pb-4">
            <div class="min-w-[800px]">
                <table class="w-full text-left border-separate border-spacing-y-2 border-spacing-x-2">
                    <thead><tr><th class="p-2 text-sm font-semibold text-gray-400 w-32">LOKASI</th>@foreach($timeSlots as $time)<th class="p-2 text-xs text-center text-gray-400">{{ $time }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach($courts as $court)
                            <tr>
                                <td class="p-2 font-medium text-sm border-r">{{ $court->nama_lapangan }}</td>
                                @foreach($timeSlots as $time)
                                    @php 
                                        $dbKey = $court->id . '-' . $time;
                                        $isBooked = in_array($dbKey, $bookedSlots);
                                        $isMorning = (int)substr($time, 0, 2) < 18 ? 1 : 0;
                                    @endphp
                                    <td class="p-1 text-center">
                                        <button type="button" onclick="klikSlot('{{ $dbKey }}', {{ $isMorning }}, '{{ $court->nama_lapangan }}', '{{ $time }}', this)" class="w-full h-10 rounded-lg text-xs font-medium transition-all {{ $isBooked ? 'bg-red-50 text-red-300 pointer-events-none' : 'bg-green-50 text-green-700' }}">{{ $isBooked ? 'Full' : 'Pilih' }}</button>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="w-full lg:w-1/3">
        <div class="bg-black text-white p-8 rounded-[2rem] shadow-lg sticky top-24">
            <h3 class="text-xl font-semibold mb-6">Ringkasan</h3>
            <ul id="list-pesanan" class="space-y-3 mb-6 text-sm text-gray-300"></ul>
            <div class="border-t border-gray-800 pt-6">
                <div class="flex justify-between items-end mt-4"><span class="text-gray-300">Total</span><span class="text-3xl font-bold" id="total-harga">Rp 0</span></div>
            </div>
            <button type="button" id="btn-bayar" onclick="kirimPesanan()" disabled class="w-full bg-white text-black font-semibold py-4 rounded-full mt-8 disabled:opacity-50">Lanjut Pembayaran</button>
        </div>
    </div>
</div>
<script>
    // DATA DIKUNCI MANUAL AGAR TIDAK ERROR
    const Harga = { pagi: 150000, malam: 180000 };
    let keranjang = [];

    function klikSlot(key, isMorning, nama, jam, tombol) {
        let index = keranjang.findIndex(k => k.key === key);
        if (index > -1) {
            keranjang.splice(index, 1);
            tombol.classList.replace('bg-black', 'bg-green-50');
            tombol.classList.replace('text-white', 'text-green-700');
            tombol.innerText = 'Pilih';
        } else {
            keranjang.push({ key, isMorning, nama, jam });
            tombol.classList.replace('bg-green-50', 'bg-black');
            tombol.classList.replace('text-green-700', 'text-white');
            tombol.innerText = 'Ceklis';
        }
        updateRingkasan();
    }

    function updateRingkasan() {
        let listHTML = ''; let total = 0;
        keranjang.forEach(item => {
            let hargaSlot = item.isMorning ? Harga.pagi : Harga.malam;
            total += hargaSlot;
            listHTML += `<li class="flex justify-between border-b border-gray-800 pb-2"><span>${item.nama} (${item.jam})</span><span>Rp ${hargaSlot.toLocaleString('id-ID')}</span></li>`;
        });
        document.getElementById('list-pesanan').innerHTML = listHTML;
        document.getElementById('total-harga').innerText = 'Rp ' + total.toLocaleString('id-ID');
        document.getElementById('btn-bayar').disabled = keranjang.length === 0;
    }

    function kirimPesanan() {
        alert("Sistem Checkout (Simpan ke DB, Kirim WhatsApp/Email) akan dibuat di Phase 5. Data pesanan Anda sudah siap!");
    }
</script>
@endsection
PHP;
file_put_contents($bookingBlade, $newBooking);

echo "✅ Berhasil! Halaman Booking Fix, Panel Customer & Auth Selesai.\n";