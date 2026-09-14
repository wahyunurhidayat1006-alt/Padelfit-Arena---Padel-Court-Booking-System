<?php
// SCRIPT SAPU JAGAT PADELFIT ARENA
$baseDir = __DIR__;

// 1. BUAT MIGRASI DATABASE (Membuat Tabel)
$migrationDir = $baseDir . '/database/migrations';
if (!is_dir($migrationDir)) mkdir($migrationDir, 0777, true);
$files = glob($migrationDir . '/*');
foreach ($files as $file) {
    if (is_file($file)) unlink($file);
}

$migrationContent = <<<'PHP'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Core
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable(); $table->string('password');
            $table->rememberToken(); $table->timestamps();
        });
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary(); $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable(); $table->text('user_agent')->nullable();
            $table->longText('payload'); $table->integer('last_activity')->index();
        });
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary(); $table->mediumText('value'); $table->integer('expiration');
        });
        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary(); $table->string('owner'); $table->integer('expiration');
        });

        // Enterprise
        Schema::create('roles', function (Blueprint $table) { $table->id(); $table->string('name')->unique(); $table->timestamps(); });
        Schema::create('role_user', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->constrained('users')->cascadeOnDelete(); $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete(); $table->timestamps(); });
        Schema::create('customers', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('nama_pelanggan'); $table->string('email')->unique(); $table->string('no_hp'); $table->text('alamat')->nullable(); $table->enum('status', ['aktif', 'nonaktif'])->default('aktif'); $table->timestamps(); });
        Schema::create('trainers', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('nama_pelatih'); $table->string('no_hp'); $table->enum('status', ['aktif', 'nonaktif'])->default('aktif'); $table->timestamps(); });
        Schema::create('courts', function (Blueprint $table) { $table->id(); $table->string('kode_lapangan')->unique(); $table->string('nama_lapangan'); $table->enum('jenis', ['Indoor', 'Outdoor']); $table->enum('status', ['aktif', 'maintenance', 'nonaktif'])->default('aktif'); $table->text('catatan')->nullable(); $table->timestamps(); });
        Schema::create('court_pricing_rules', function (Blueprint $table) { $table->id(); $table->string('session_name'); $table->time('start_time'); $table->time('end_time'); $table->decimal('hourly_rate', 15, 2); $table->decimal('racket_rate', 15, 2); $table->decimal('pt_rate', 15, 2); $table->timestamps(); });
        Schema::create('packages', function (Blueprint $table) { $table->id(); $table->string('nama_paket'); $table->integer('durasi_jam'); $table->decimal('harga_paket', 15, 2); $table->time('start_time'); $table->time('end_time'); $table->enum('status', ['aktif', 'nonaktif'])->default('aktif'); $table->timestamps(); });
        Schema::create('additional_services', function (Blueprint $table) { $table->id(); $table->string('kode_layanan')->unique(); $table->string('nama_layanan'); $table->enum('kategori', ['Raket', 'Bola', 'Trainer', 'Lainnya']); $table->enum('status', ['aktif', 'nonaktif'])->default('aktif'); $table->timestamps(); });
        Schema::create('fnb_categories', function (Blueprint $table) { $table->id(); $table->string('nama_kategori'); $table->timestamps(); });
        Schema::create('fnb_products', function (Blueprint $table) { $table->id(); $table->foreignId('category_id')->constrained('fnb_categories')->cascadeOnDelete(); $table->string('kode_produk')->unique(); $table->string('nama_produk'); $table->decimal('harga_jual', 15, 2); $table->integer('stok')->default(0); $table->enum('status', ['tersedia', 'habis', 'nonaktif'])->default('tersedia'); $table->timestamps(); });
        Schema::create('bookings', function (Blueprint $table) { $table->id(); $table->string('nomor_booking')->unique(); $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete(); $table->foreignId('court_id')->constrained('courts')->restrictOnDelete(); $table->date('tanggal_main'); $table->time('jam_mulai'); $table->time('jam_selesai'); $table->integer('durasi'); $table->boolean('is_package_applied')->default(false); $table->decimal('total_biaya_lapangan', 15, 2)->default(0); $table->decimal('total_biaya_layanan', 15, 2)->default(0); $table->decimal('total_fnb', 15, 2)->default(0); $table->decimal('grand_total', 15, 2)->default(0); $table->enum('status_booking', ['Menunggu Pembayaran', 'Menunggu Verifikasi', 'Dikonfirmasi', 'Check-in', 'Selesai', 'Batal'])->default('Menunggu Pembayaran'); $table->text('alasan_batal')->nullable(); $table->timestamps(); });
        Schema::create('booking_items', function (Blueprint $table) { $table->id(); $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); $table->foreignId('court_id')->constrained('courts')->restrictOnDelete(); $table->time('jam_slot'); $table->decimal('tarif_jam_snapshot', 15, 2); $table->decimal('subtotal', 15, 2); $table->timestamps(); });
        Schema::create('booking_additional_services', function (Blueprint $table) { $table->id(); $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); $table->foreignId('additional_service_id')->constrained('additional_services')->restrictOnDelete(); $table->time('jam_slot')->nullable(); $table->decimal('harga_snapshot', 15, 2); $table->integer('qty')->default(1); $table->decimal('subtotal', 15, 2); $table->timestamps(); });
        Schema::create('booking_fnb_items', function (Blueprint $table) { $table->id(); $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); $table->foreignId('fnb_product_id')->constrained('fnb_products')->restrictOnDelete(); $table->decimal('harga_snapshot', 15, 2); $table->integer('qty'); $table->decimal('subtotal', 15, 2); $table->timestamps(); });
        Schema::create('trainer_schedules', function (Blueprint $table) { $table->id(); $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete(); $table->date('tanggal'); $table->time('jam_mulai'); $table->time('jam_selesai'); $table->enum('status', ['dijadwalkan', 'selesai', 'batal'])->default('dijadwalkan'); $table->timestamps(); });
        Schema::create('payments', function (Blueprint $table) { $table->id(); $table->string('nomor_pembayaran')->unique(); $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); $table->enum('jenis_pembayaran', ['DP', 'Pelunasan']); $table->decimal('total_tagihan', 15, 2); $table->decimal('jumlah_bayar', 15, 2); $table->string('metode_pembayaran'); $table->string('bukti_pembayaran')->nullable(); $table->enum('status_pembayaran', ['Menunggu', 'Berhasil', 'Ditolak'])->default('Menunggu'); $table->text('alasan_ditolak')->nullable(); $table->timestamp('tanggal_pembayaran')->nullable(); $table->timestamps(); });
        Schema::create('invoices', function (Blueprint $table) { $table->id(); $table->string('nomor_invoice')->unique(); $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete(); $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); $table->timestamp('tanggal_invoice'); $table->decimal('total_bayar', 15, 2); $table->timestamps(); });
        Schema::create('booking_status_logs', function (Blueprint $table) { $table->id(); $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete(); $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('status_lama'); $table->string('status_baru'); $table->text('keterangan')->nullable(); $table->timestamps(); });
        Schema::create('audit_logs', function (Blueprint $table) { $table->id(); $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('aktivitas'); $table->string('modul'); $table->unsignedBigInteger('id_data')->nullable(); $table->string('ip_address')->nullable(); $table->text('user_agent')->nullable(); $table->timestamps(); });
    }
    public function down(): void {}
};
PHP;
file_put_contents($migrationDir . '/2024_01_01_000000_create_all_tables.php', $migrationContent);

// 2. BUAT 20 MODEL TANPA ERROR MERAH
$modelsDir = $baseDir . '/app/Models';
if (!is_dir($modelsDir)) mkdir($modelsDir, 0777, true);

$models = [
    'User' => "use Illuminate\Foundation\Auth\User as Authenticatable; class User extends Authenticatable { protected \$fillable = ['name', 'email', 'password']; public function roles() { return \$this->belongsToMany(Role::class); } }",
    'Role' => "use Illuminate\Database\Eloquent\Model; class Role extends Model { protected \$fillable = ['name']; public function users() { return \$this->belongsToMany(User::class); } }",
    'Customer' => "use Illuminate\Database\Eloquent\Model; class Customer extends Model { protected \$fillable = ['user_id', 'nama_pelanggan', 'email', 'no_hp', 'alamat', 'status']; public function user() { return \$this->belongsTo(User::class); } public function bookings() { return \$this->hasMany(Booking::class); } }",
    'Trainer' => "use Illuminate\Database\Eloquent\Model; class Trainer extends Model { protected \$fillable = ['user_id', 'nama_pelatih', 'no_hp', 'status']; public function schedules() { return \$this->hasMany(TrainerSchedule::class); } }",
    'Court' => "use Illuminate\Database\Eloquent\Model; class Court extends Model { protected \$fillable = ['kode_lapangan', 'nama_lapangan', 'jenis', 'status', 'catatan']; public function bookings() { return \$this->hasMany(Booking::class); } }",
    'CourtPricingRule' => "use Illuminate\Database\Eloquent\Model; class CourtPricingRule extends Model { protected \$fillable = ['session_name', 'start_time', 'end_time', 'hourly_rate', 'racket_rate', 'pt_rate']; }",
    'Package' => "use Illuminate\Database\Eloquent\Model; class Package extends Model { protected \$fillable = ['nama_paket', 'durasi_jam', 'harga_paket', 'start_time', 'end_time', 'status']; }",
    'AdditionalService' => "use Illuminate\Database\Eloquent\Model; class AdditionalService extends Model { protected \$fillable = ['kode_layanan', 'nama_layanan', 'kategori', 'status']; }",
    'FnbCategory' => "use Illuminate\Database\Eloquent\Model; class FnbCategory extends Model { protected \$fillable = ['nama_kategori']; public function products() { return \$this->hasMany(FnbProduct::class, 'category_id'); } }",
    'FnbProduct' => "use Illuminate\Database\Eloquent\Model; class FnbProduct extends Model { protected \$fillable = ['category_id', 'kode_produk', 'nama_produk', 'harga_jual', 'stok', 'status']; public function category() { return \$this->belongsTo(FnbCategory::class, 'category_id'); } }",
    'Booking' => "use Illuminate\Database\Eloquent\Model; class Booking extends Model { protected \$fillable = ['nomor_booking', 'customer_id', 'court_id', 'tanggal_main', 'jam_mulai', 'jam_selesai', 'durasi', 'is_package_applied', 'total_biaya_lapangan', 'total_biaya_layanan', 'total_fnb', 'grand_total', 'status_booking', 'alasan_batal']; }",
    'BookingItem' => "use Illuminate\Database\Eloquent\Model; class BookingItem extends Model { protected \$fillable = ['booking_id', 'court_id', 'jam_slot', 'tarif_jam_snapshot', 'subtotal']; }",
    'BookingAdditionalService' => "use Illuminate\Database\Eloquent\Model; class BookingAdditionalService extends Model { protected \$fillable = ['booking_id', 'additional_service_id', 'jam_slot', 'harga_snapshot', 'qty', 'subtotal']; }",
    'BookingFnbItem' => "use Illuminate\Database\Eloquent\Model; class BookingFnbItem extends Model { protected \$fillable = ['booking_id', 'fnb_product_id', 'harga_snapshot', 'qty', 'subtotal']; }",
    'TrainerSchedule' => "use Illuminate\Database\Eloquent\Model; class TrainerSchedule extends Model { protected \$fillable = ['booking_id', 'trainer_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'status']; }",
    'Payment' => "use Illuminate\Database\Eloquent\Model; class Payment extends Model { protected \$fillable = ['nomor_pembayaran', 'booking_id', 'jenis_pembayaran', 'total_tagihan', 'jumlah_bayar', 'metode_pembayaran', 'bukti_pembayaran', 'status_pembayaran', 'alasan_ditolak', 'tanggal_pembayaran']; }",
    'Invoice' => "use Illuminate\Database\Eloquent\Model; class Invoice extends Model { protected \$fillable = ['nomor_invoice', 'payment_id', 'booking_id', 'tanggal_invoice', 'total_bayar']; }",
    'BookingStatusLog' => "use Illuminate\Database\Eloquent\Model; class BookingStatusLog extends Model { protected \$fillable = ['booking_id', 'user_id', 'status_lama', 'status_baru', 'keterangan']; }",
    'AuditLog' => "use Illuminate\Database\Eloquent\Model; class AuditLog extends Model { protected \$fillable = ['user_id', 'aktivitas', 'modul', 'id_data', 'ip_address', 'user_agent']; }"
];

foreach ($models as $name => $classData) {
    file_put_contents($modelsDir . '/' . $name . '.php', "<?php\nnamespace App\Models;\n" . $classData);
}

// 3. SEEDER (Isi Database)
$seederContent = <<<'PHP'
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
PHP;
file_put_contents($baseDir . '/database/seeders/DatabaseSeeder.php', $seederContent);
echo "✅ File Berhasil Dibuat Semua!";
