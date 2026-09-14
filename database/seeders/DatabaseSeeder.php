<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\{Role, User, Court, CourtPricingRule, Package, AdditionalService, FnbCategory, FnbProduct};

class DatabaseSeeder extends Seeder {
    public function run(): void {
        $roles = ['admin', 'kasir', 'pelatih', 'manager', 'pelanggan'];
        foreach ($roles as $role) { Role::create(['name' => $role]); }
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@padelfit.id', 'password' => Hash::make('password')]);
        $admin->roles()->attach(Role::first());

        for ($i = 1; $i <= 8; $i++) {
            Court::create(['kode_lapangan' => 'CRT00'.$i, 'nama_lapangan' => 'Court '.$i, 'jenis' => $i<=4?'Indoor':'Outdoor']);
        }
        CourtPricingRule::create(['session_name' => 'Pagi', 'start_time' => '09:00:00', 'end_time' => '17:59:59', 'hourly_rate' => 150000, 'racket_rate' => 50000, 'pt_rate' => 60000]);
        CourtPricingRule::create(['session_name' => 'Malam', 'start_time' => '18:00:00', 'end_time' => '23:59:59', 'hourly_rate' => 180000, 'racket_rate' => 70000, 'pt_rate' => 80000]);
        Package::create(['nama_paket' => 'Promo Pagi', 'durasi_jam' => 3, 'harga_paket' => 399000, 'start_time' => '09:00:00', 'end_time' => '17:59:59']);
    }
}