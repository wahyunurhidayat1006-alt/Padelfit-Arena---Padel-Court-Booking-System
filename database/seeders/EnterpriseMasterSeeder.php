<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\{Role, User, Customer, Court, AdditionalService, Promo, Gallery, Expense};

class EnterpriseMasterSeeder extends Seeder {
    public function run(): void {
        // 1. Roles: ensure customer, admin, owner exist
        $roles = ['admin', 'owner', 'customer', 'pelanggan', 'kasir', 'pelatih', 'manager'];
        foreach ($roles as $r) {
            Role::firstOrCreate(['name' => $r]);
        }

        $adminRole = Role::where('name', 'admin')->first();
        $ownerRole = Role::where('name', 'owner')->first();
        $customerRole = Role::where('name', 'customer')->first();

        // 2. Seed Default Accounts
        // Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@padelfit.id'],
            ['name' => 'Admin Operasional', 'password' => Hash::make('password')]
        );
        if (!$admin->roles()->where('roles.id', $adminRole->id)->exists()) {
            $admin->roles()->attach($adminRole);
        }

        // Owner
        $owner = User::firstOrCreate(
            ['email' => 'owner@padelfit.id'],
            ['name' => 'Owner PadelFit', 'password' => Hash::make('password')]
        );
        if (!$owner->roles()->where('roles.id', $ownerRole->id)->exists()) {
            $owner->roles()->attach($ownerRole);
        }

        // Customer
        $customerUser = User::firstOrCreate(
            ['email' => 'customer@padelfit.id'],
            ['name' => 'Budi Pratama', 'password' => Hash::make('password')]
        );
        if (!$customerUser->roles()->where('roles.id', $customerRole->id)->exists()) {
            $customerUser->roles()->attach($customerRole);
        }
        $customerProfile = Customer::firstOrCreate(
            ['email' => 'customer@padelfit.id'],
            [
                'user_id' => $customerUser->id,
                'nama_pelanggan' => 'Budi Pratama',
                'no_hp' => '6281234567890',
                'alamat' => 'Jl. Kemang Raya No. 45, Jakarta Selatan',
                'status' => 'aktif'
            ]
        );

        // 3. Ensure All 8 Courts
        $courtsData = [
            ['kode' => 'CRT001', 'nama' => 'Court 1', 'jenis' => 'Indoor', 'catatan' => 'Indoor AC - Standar World Padel Tour (WPT), karpet monofilamen premium, pencahayaan LED anti-glare.'],
            ['kode' => 'CRT002', 'nama' => 'Court 2', 'jenis' => 'Indoor', 'catatan' => 'Indoor AC - Standar World Padel Tour (WPT), karpet monofilamen premium, pencahayaan LED anti-glare.'],
            ['kode' => 'CRT003', 'nama' => 'Court 3', 'jenis' => 'Indoor', 'catatan' => 'Indoor AC - Standar World Padel Tour (WPT), karpet monofilamen premium, pencahayaan LED anti-glare.'],
            ['kode' => 'CRT004', 'nama' => 'Court 4', 'jenis' => 'Indoor', 'catatan' => 'Indoor AC - Standar World Padel Tour (WPT), karpet monofilamen premium, pencahayaan LED anti-glare.'],
            ['kode' => 'CRT005', 'nama' => 'Court 5', 'jenis' => 'Outdoor', 'catatan' => 'Outdoor Panoramic Glass - Kaca tempered 12mm panoramic view, sirkulasi udara alami, view sunset.'],
            ['kode' => 'CRT006', 'nama' => 'Court 6', 'jenis' => 'Outdoor', 'catatan' => 'Outdoor Panoramic Glass - Kaca tempered 12mm panoramic view, sirkulasi udara alami, view sunset.'],
            ['kode' => 'CRT007', 'nama' => 'Court 7', 'jenis' => 'Outdoor', 'catatan' => 'Outdoor Panoramic Glass - Kaca tempered 12mm panoramic view, sirkulasi udara alami, view sunset.'],
            ['kode' => 'CRT008', 'nama' => 'Court 8', 'jenis' => 'Outdoor', 'catatan' => 'Outdoor Panoramic Glass - Kaca tempered 12mm panoramic view, sirkulasi udara alami, view sunset.'],
        ];

        foreach ($courtsData as $c) {
            Court::updateOrCreate(
                ['kode_lapangan' => $c['kode']],
                [
                    'nama_lapangan' => $c['nama'],
                    'jenis' => $c['jenis'],
                    'status' => 'aktif',
                    'catatan' => $c['catatan']
                ]
            );
        }

        // 4. Ensure Master Additional Services
        $servicesData = [
            ['kode' => 'ADD001', 'nama' => 'Sewa Raket', 'kategori' => 'Raket', 'harga' => 50000],
            ['kode' => 'ADD002', 'nama' => 'Bola Padel', 'kategori' => 'Bola', 'harga' => 80000],
            ['kode' => 'ADD003', 'nama' => 'Coach Privat', 'kategori' => 'Trainer', 'harga' => 200000],
            ['kode' => 'ADD004', 'nama' => 'Air Mineral', 'kategori' => 'Lainnya', 'harga' => 20000],
        ];

        foreach ($servicesData as $s) {
            AdditionalService::updateOrCreate(
                ['kode_layanan' => $s['kode']],
                [
                    'nama_layanan' => $s['nama'],
                    'kategori' => $s['kategori'],
                    'harga' => $s['harga'],
                    'status' => 'aktif'
                ]
            );
        }

        // 5. Seed Promos
        Promo::updateOrCreate(
            ['code' => 'PADEL10'],
            [
                'name' => 'Diskon Pembukaan 10%',
                'type' => 'percentage',
                'value' => 10,
                'minimum_transaction' => 100000,
                'maximum_discount' => 100000,
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->addMonths(3)->toDateString(),
                'usage_limit' => 500,
                'status' => 'active'
            ]
        );

        Promo::updateOrCreate(
            ['code' => 'HEMAT50000'],
            [
                'name' => 'Potongan Langsung Rp50.000',
                'type' => 'fixed',
                'value' => 50000,
                'minimum_transaction' => 250000,
                'maximum_discount' => 50000,
                'start_date' => now()->subDays(5)->toDateString(),
                'end_date' => now()->addMonths(3)->toDateString(),
                'usage_limit' => 200,
                'status' => 'active'
            ]
        );

        // 6. Seed Sample Galleries
        $galleries = [
            ['title' => 'Indoor Arena Center Court', 'category' => 'Indoor Court', 'image_url' => 'https://images.unsplash.com/photo-1554068865-24cecd4e34b8?auto=format&fit=crop&w=1200&q=80', 'description' => 'Lapangan indoor ber-AC standar turnamen internasional.'],
            ['title' => 'Outdoor Panoramic Glass Court', 'category' => 'Outdoor Court', 'image_url' => 'https://images.unsplash.com/photo-1622279457486-62dcc4a431d6?auto=format&fit=crop&w=1200&q=80', 'description' => 'Kaca tempered panoramic dengan suasana bermain outdoor yang segar.'],
            ['title' => 'Premium Players Lounge & Cafe', 'category' => 'Café', 'image_url' => 'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1200&q=80', 'description' => 'Area santai dengan hidangan kopi artisan dan minuman elektrolit.'],
            ['title' => 'Equipment Rental & Pro Shop', 'category' => 'Equipment', 'image_url' => 'https://images.unsplash.com/photo-1587280501635-68a0e82cd5ff?auto=format&fit=crop&w=1200&q=80', 'description' => 'Penyewaan raket Bullpadel, Babolat, dan Nox serta merchandise resmi.'],
            ['title' => 'Executive Shower & Locker Room', 'category' => 'Lobby', 'image_url' => 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1200&q=80', 'description' => 'Loker elektronik aman dan shower air panas bertekanan tinggi.'],
            ['title' => 'Spacious Secure Parking Lot', 'category' => 'Parking', 'image_url' => 'https://images.unsplash.com/photo-1506521781263-d8422e82f27a?auto=format&fit=crop&w=1200&q=80', 'description' => 'Area parkir mobil dan motor luas dengan pengawasan CCTV 24 jam.'],
        ];

        foreach ($galleries as $g) {
            Gallery::updateOrCreate(
                ['title' => $g['title']],
                $g
            );
        }

        // 7. Seed Sample Initial Operational Expenses
        $sampleExpenses = [
            ['category' => 'Electricity', 'amount' => 6500000, 'date' => now()->subDays(10)->toDateString(), 'description' => 'Tagihan listrik operasional arena & pendingin AC indoor.'],
            ['category' => 'Maintenance', 'amount' => 2800000, 'date' => now()->subDays(8)->toDateString(), 'description' => 'Perawatan rutin kaca panoramic & karpet sintetis Court 1-4.'],
            ['category' => 'Equipment', 'amount' => 3500000, 'date' => now()->subDays(5)->toDateString(), 'description' => 'Restock 30 unit bola Padel WPT dan grip raket baru.'],
            ['category' => 'Internet', 'amount' => 1200000, 'date' => now()->subDays(3)->toDateString(), 'description' => 'Langganan Dedicated Fiber Optic 200Mbps venue.'],
            ['category' => 'Cleaning', 'amount' => 1800000, 'date' => now()->subDays(1)->toDateString(), 'description' => 'Peralatan sanitasi locker room dan chemical perawatan lapangan.'],
        ];

        foreach ($sampleExpenses as $e) {
            Expense::firstOrCreate(
                ['description' => $e['description'], 'date' => $e['date']],
                array_merge($e, ['user_id' => $admin->id])
            );
        }

        echo "✅ Enterprise Master Data Seeded Successfully!\n";
    }
}