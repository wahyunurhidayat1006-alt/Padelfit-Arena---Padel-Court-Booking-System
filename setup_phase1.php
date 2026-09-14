'id();
$table->string("name")->unique();
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("roles"); }
};',

'2026_01_01_000002_create_role_user_table.php' => 'id();
$table->foreignId("user_id")->constrained()->cascadeOnDelete();
$table->foreignId("role_id")->constrained()->cascadeOnDelete();
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("role_user"); }
};',

'2026_01_01_000003_create_customers_table.php' => 'id();
$table->foreignId("user_id")->nullable()->constrained()->nullOnDelete();
$table->string("nama_pelanggan");
$table->string("email")->unique();
$table->string("no_hp");
$table->text("alamat")->nullable();
$table->enum("status", ["aktif", "nonaktif"])->default("aktif");
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("customers"); }
};',

'2026_01_01_000004_create_trainers_table.php' => 'id();
$table->foreignId("user_id")->nullable()->constrained()->nullOnDelete();
$table->string("nama_pelatih");
$table->string("no_hp");
$table->enum("status", ["aktif", "nonaktif"])->default("aktif");
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("trainers"); }
};',

'2026_01_01_000005_create_courts_table.php' => 'id();
$table->string("kode_lapangan")->unique();
$table->string("nama_lapangan");
$table->enum("jenis", ["indoor", "outdoor"]);
$table->decimal("tarif_per_jam", 12, 2);
$table->enum("status", ["aktif", "maintenance", "nonaktif"])->default("aktif");
$table->text("catatan")->nullable();
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("courts"); }
};',

'2026_01_01_000006_create_additional_services_table.php' => 'id();
$table->string("kode_layanan")->unique();
$table->string("nama_layanan");
$table->decimal("harga", 12, 2);
$table->enum("status", ["aktif", "nonaktif"])->default("aktif");
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("additional_services"); }
};',

'2026_01_01_000007_create_bookings_table.php' => 'id();
$table->string("nomor_booking")->unique();
$table->foreignId("customer_id")->constrained()->cascadeOnDelete();
$table->foreignId("court_id")->constrained()->cascadeOnDelete();
$table->date("tanggal_main");
$table->time("jam_mulai");
$table->time("jam_selesai");
$table->integer("durasi");
$table->integer("jumlah_pemain")->default(4);
$table->decimal("total_biaya_lapangan", 12, 2);
$table->decimal("total_biaya_layanan", 12, 2)->default(0);
$table->decimal("grand_total", 12, 2);
$table->enum("status_booking", ["Menunggu Pembayaran", "Menunggu Verifikasi", "Dikonfirmasi", "Check-in", "Selesai", "Batal"])->default("Menunggu Pembayaran");
$table->text("alasan_batal")->nullable();
$table->text("catatan")->nullable();
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("bookings"); }
};',

'2026_01_01_000008_create_payments_table.php' => 'id();
$table->string("nomor_pembayaran")->unique();
$table->foreignId("booking_id")->constrained()->cascadeOnDelete();
$table->enum("jenis_pembayaran", ["DP", "Pelunasan"]);
$table->decimal("total_tagihan", 12, 2);
$table->decimal("jumlah_bayar", 12, 2);
$table->string("metode_pembayaran");
$table->string("bukti_pembayaran")->nullable();
$table->enum("status_pembayaran", ["Belum Bayar", "Menunggu Verifikasi", "Valid", "Tidak Valid", "Batal"])->default("Menunggu Verifikasi");
$table->text("alasan_ditolak")->nullable();
$table->timestamp("tanggal_pembayaran")->useCurrent();
$table->timestamps();
});
}
public function down(): void { Schema::dropIfExists("payments"); }
};',
];

// Generate Migrations
foreach (\(migrations as\)filename => $content) {
file_put_contents(base_path("database/migrations/\(filename"),\)content);
echo "✅ Migration dibuat: $filename\n";
}

// 2. Seeder Utama
$seederContent = 'insertOrIgnore(["name" => $role, "created_at" => now(), "updated_at" => now()]);
}

// Insert Admin User
$adminId = DB::table("users")->insertGetId([
"name" => "Admin PadelFit",
"email" => "admin@padelfit.com",
"password" => Hash::make("password"),
"created_at" => now(),
"updated_at" => now(),
]);
DB::table("role_user")->insert(["user_id" => $adminId, "role_id" => 1]);

// Insert Courts
DB::table("courts")->insert([
["kode_lapangan" => "CRT001", "nama_lapangan" => "Court 1", "jenis" => "indoor", "tarif_per_jam" => 250000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
["kode_lapangan" => "CRT002", "nama_lapangan" => "Court 2", "jenis" => "indoor", "tarif_per_jam" => 250000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
["kode_lapangan" => "CRT003", "nama_lapangan" => "Court 3", "jenis" => "outdoor", "tarif_per_jam" => 200000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
["kode_lapangan" => "CRT004", "nama_lapangan" => "Court 4", "jenis" => "outdoor", "tarif_per_jam" => 200000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
]);

// Insert Additional Services
DB::table("additional_services")->insert([
["kode_layanan" => "ADD001", "nama_layanan" => "Sewa Raket", "harga" => 50000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
["kode_layanan" => "ADD002", "nama_layanan" => "Bola Padel", "harga" => 80000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
["kode_layanan" => "ADD003", "nama_layanan" => "Pelatih Privat 1 Jam", "harga" => 200000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
["kode_layanan" => "ADD004", "nama_layanan" => "Air Mineral Paket Tim", "harga" => 30000, "status" => "aktif", "created_at" => now(), "updated_at" => now()],
]);
}
}';

file_put_contents(base_path("database/seeders/DatabaseSeeder.php"), $seederContent);
echo "✅ Seeder dibuat: DatabaseSeeder.php\n";

echo "\n🎉 Selesai! Sekarang jalankan: php artisan migrate:fresh --seed\n";