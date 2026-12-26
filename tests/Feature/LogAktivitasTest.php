<?php

use App\Models\Absensi;
use App\Models\ActivityLog;
use App\Models\Cabang;
use App\Models\Jadwal;
use App\Models\Keuangan;
use App\Models\Pembayaran;
use App\Models\Peserta;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\PermissionSeeder;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->cjr = Cabang::create(['nama_cabang' => 'CIANJUR', 'kode_cabang' => 'CJR001']);
    $this->bdg = Cabang::create(['nama_cabang' => 'BANDUNG', 'kode_cabang' => 'BDG001']);
    $this->sekolah = Sekolah::create([
        'cabang_id' => $this->cjr->id, 'nama_sekolah' => 'SD Kreatif', 'alamat' => '-', 'kontak' => '-',
        'tgl_mulai_kerjasama' => now()->toDateString(), 'nominal_pembayaran' => 150000,
    ]);
    $this->peserta = Peserta::create(['sekolah_id' => $this->sekolah->id, 'nama' => 'Budi', 'jenis_kelamin' => 'L']);
    $this->admin = User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cjr->id]);
    ActivityLog::query()->delete();
});

// ---------------------------------------------------------------- login

test('login berhasil dan logout tercatat dengan IP', function () {
    $this->post('/internal/login', ['username' => $this->admin->username, 'password' => 'password']);
    $this->post('/internal/logout');

    $logs = ActivityLog::where('user_id', $this->admin->id)->orderBy('id')->get();
    expect($logs->pluck('aksi')->all())->toBe(['login', 'logout'])
        ->and($logs->first()->ip_address)->toBe('127.0.0.1')
        ->and($logs->first()->cabang_id)->toBe($this->cjr->id);
});

test('login gagal tercatat atas nama akun yang dicoba', function () {
    $this->post('/internal/login', ['username' => $this->admin->username, 'password' => 'salah']);

    $log = ActivityLog::where('aksi', 'login_gagal')->sole();
    expect($log->user_id)->toBe($this->admin->id)
        ->and($log->deskripsi)->toContain($this->admin->username);
});

test('login gagal dengan username tidak dikenal tetap tercatat', function () {
    $this->post('/internal/login', ['username' => 'hacker', 'password' => 'x']);

    expect(ActivityLog::where('aksi', 'login_gagal')->sole()->deskripsi)->toContain('hacker');
});

test('penguncian login tercatat', function () {
    foreach (range(1, 6) as $_) {
        $this->post('/internal/login', ['username' => $this->admin->username, 'password' => 'salah']);
    }

    expect(ActivityLog::where('aksi', 'dikunci')->exists())->toBeTrue();
});

// ---------------------------------------------------------------- data

test('perubahan absensi mencatat nilai sebelum dan sesudah', function () {
    $jadwal = Jadwal::create([
        'cabang_id' => $this->cjr->id, 'sekolah_id' => $this->sekolah->id, 'nama_kegiatan' => 'Robotik',
        'hari' => 'senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:00',
        'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-14',
    ]);
    $absensi = Absensi::create(['jadwal_id' => $jadwal->id, 'peserta_id' => $this->peserta->id, 'tanggal' => '2026-12-14', 'status' => 'hadir']);

    $this->actingAs($this->admin)->put(route('absensi.update', $absensi), ['status' => 'izin', 'keterangan' => 'sakit', 'tanggal' => '2026-12-14']);

    $log = ActivityLog::where('kategori', 'absensi')->where('aksi', 'diubah')->sole();
    expect($log->perubahan['status'])->toEqual(['dari' => 'hadir', 'ke' => 'izin'])
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->deskripsi)->toContain('Budi');
});

test('menandai lunas tercatat, baris belum bayar otomatis tidak', function () {
    $this->actingAs($this->admin)->post('/internal/pembayaran', [
        'mode' => 'bulanan', 'bulan' => 12, 'tahun' => 2026,
        'pembayaran' => ['sekolah_' . $this->peserta->id => ['jenis' => 'sekolah', 'sekolah_id' => $this->sekolah->id]],
    ]);
    expect(ActivityLog::where('kategori', 'pembayaran')->count())->toBe(0);

    $this->actingAs($this->admin)->post('/internal/pembayaran', [
        'mode' => 'bulanan', 'bulan' => 12, 'tahun' => 2026,
        'pembayaran' => ['sekolah_' . $this->peserta->id => ['jenis' => 'sekolah', 'sekolah_id' => $this->sekolah->id, 'status' => '1']],
    ]);

    $log = ActivityLog::where('kategori', 'pembayaran')->sole();
    expect($log->aksi)->toBe('diubah')
        ->and($log->perubahan['status'])->toEqual(['dari' => 'belum', 'ke' => 'lunas'])
        ->and($log->deskripsi)->toContain('Budi')->toContain('Desember 2026');

    // kas masuk otomatis dari pembayaran tidak dicatat dobel
    expect(Keuangan::count())->toBe(1)
        ->and(ActivityLog::where('kategori', 'keuangan')->count())->toBe(0);
});

test('pembayaran tidak bisa dicatat ke cabang lain lewat form', function () {
    $sekolahBdg = Sekolah::create([
        'cabang_id' => $this->bdg->id, 'nama_sekolah' => 'SD Bandung', 'alamat' => '-', 'kontak' => '-',
        'tgl_mulai_kerjasama' => now()->toDateString(),
    ]);
    $pesertaBdg = Peserta::create(['sekolah_id' => $sekolahBdg->id, 'nama' => 'Ani', 'jenis_kelamin' => 'P']);

    $this->actingAs($this->admin)->post('/internal/pembayaran', [
        'mode' => 'bulanan', 'bulan' => 12, 'tahun' => 2026,
        'pembayaran' => ['sekolah_' . $pesertaBdg->id => ['jenis' => 'sekolah', 'sekolah_id' => $this->sekolah->id, 'status' => '1']],
    ])->assertForbidden();

    expect(Pembayaran::count())->toBe(0);
});

test('perubahan password dicatat tanpa menyimpan nilainya', function () {
    $superadmin = User::factory()->create(['role' => 'superadmin']);
    $target = User::factory()->create(['role' => 'instruktur', 'cabang_id' => $this->cjr->id]);

    $this->actingAs($superadmin)->put(route('users.update', $target), [
        'name' => $target->name, 'username' => $target->username, 'email' => $target->email,
        'role' => 'instruktur', 'cabang_id' => $this->cjr->id, 'password' => 'RahasiaBaru123',
    ]);

    $log = ActivityLog::where('kategori', 'akses')->where('subject_id', $target->id)->latest('id')->first();
    expect($log->perubahan)->toHaveKey('password')
        ->and(json_encode(ActivityLog::all()))->not->toContain('RahasiaBaru123')
        ->and(json_encode(ActivityLog::all()))->not->toContain('$2y$');
});

test('unduhan rekap absensi tercatat', function () {
    $this->actingAs($this->admin)->get('/internal/absensi/rekap/export-pdf?sekolah_id=' . $this->sekolah->id)->assertOk();

    $log = ActivityLog::where('kategori', 'ekspor')->sole();
    expect($log->deskripsi)->toContain('rekap absensi')->toContain('SD Kreatif');
});

test('gagal menulis log tidak menggagalkan aksi utama', function () {
    \Illuminate\Support\Facades\Schema::rename('activity_logs', 'activity_logs_tmp');

    try {
        $this->actingAs($this->admin)->put(route('sekolah.update', $this->sekolah), [
            'nama_sekolah' => 'SD Kreatif Baru', 'alamat' => '-', 'kontak' => '-',
            'tgl_mulai_kerjasama' => now()->toDateString(), 'nominal_pembayaran' => 150000,
        ]);
        expect($this->sekolah->fresh()->nama_sekolah)->toBe('SD Kreatif Baru');
    } finally {
        \Illuminate\Support\Facades\Schema::rename('activity_logs_tmp', 'activity_logs');
    }
});

// ---------------------------------------------------------------- halaman log

test('admin cabang hanya melihat log cabangnya', function () {
    ActivityLog::create(['kategori' => 'auth', 'aksi' => 'login', 'deskripsi' => 'log-cianjur', 'cabang_id' => $this->cjr->id]);
    ActivityLog::create(['kategori' => 'auth', 'aksi' => 'login', 'deskripsi' => 'log-bandung', 'cabang_id' => $this->bdg->id]);

    $this->actingAs($this->admin)->get('/internal/log-aktivitas')
        ->assertOk()->assertSee('log-cianjur')->assertDontSee('log-bandung');
});

test('role selain admin tidak bisa membuka log', function (string $role) {
    $user = User::factory()->create(['role' => $role, 'cabang_id' => $this->cjr->id]);
    $this->actingAs($user)->get('/internal/log-aktivitas')->assertForbidden();
})->with(['instruktur', 'bendahara', 'sekretaris', 'admin_sekolah']);

test('log lebih dari dua tahun dihapus oleh model:prune', function () {
    ActivityLog::create(['kategori' => 'auth', 'aksi' => 'login', 'deskripsi' => 'lama', 'created_at' => now()->subDays(800)]);
    ActivityLog::create(['kategori' => 'auth', 'aksi' => 'login', 'deskripsi' => 'baru']);

    $this->artisan('model:prune', ['--model' => [ActivityLog::class]]);

    expect(ActivityLog::pluck('deskripsi')->all())->toBe(['baru']);
});
