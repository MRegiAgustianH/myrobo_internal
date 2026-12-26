<?php

use App\Models\Cabang;
use App\Models\HomePrivate;
use App\Models\Keuangan;
use App\Models\Pembayaran;
use App\Models\Peserta;
use App\Models\Sekolah;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->cabang = Cabang::create(['nama_cabang' => 'CJR', 'kode_cabang' => 'CJR001']);
    $sekolah = Sekolah::create([
        'cabang_id' => $this->cabang->id, 'nama_sekolah' => 'SD A', 'alamat' => '-', 'kontak' => '-',
        'tgl_mulai_kerjasama' => now()->toDateString(),
    ]);
    $this->siswa = Peserta::create(['sekolah_id' => $sekolah->id, 'nama' => 'Siswa Sekolah', 'jenis_kelamin' => 'L', 'kelas' => '5', 'status' => 'aktif']);
    $this->privat = HomePrivate::create([
        'cabang_id' => $this->cabang->id, 'nama_kegiatan' => 'Privat', 'nama_peserta' => 'Anak Privat',
        'nama_wali' => 'Wali', 'no_hp' => '08', 'status' => 'aktif',
    ]);
    // inti kasusnya: dua peserta berbeda jenis dengan nomor ID yang sama
    DB::table('home_privates')->where('id', $this->privat->id)->update(['id' => $this->siswa->id]);
    $this->privat = HomePrivate::find($this->siswa->id);
    $this->actingAs(User::factory()->create(['role' => 'admin_cabang', 'cabang_id' => $this->cabang->id]));
});

/** Kirim ulang form apa adanya seperti browser: kunci kembar saling menimpa, isian disabled tidak ikut. */
function kirimFormPembayaran($test, array $lunas)
{
    $html = $test->get(route('pembayaran.index', ['bulan' => 12, 'tahun' => 2026]))->assertOk()->content();
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8">' . $html);
    $x = new DOMXPath($dom);
    $isian = [];
    foreach ($x->query('//tr[td]') as $baris) {
        $dicentang = in_array(true, array_map(fn ($n) => str_contains($baris->textContent, $n), array_keys($lunas)), true);
        foreach ($x->query('.//input[@name]', $baris) as $i) {
            $tipe = $i->getAttribute('type');
            if ($tipe === 'checkbox' && ! $dicentang) continue;
            if ($tipe !== 'hidden' && ! $dicentang) continue;
            $nilai = $i->getAttribute('value') ?: ($tipe === 'checkbox' ? 'on' : '');
            if (str_ends_with($i->getAttribute('name'), '[jumlah]')) {
                foreach ($lunas as $nama => $jumlah) if (str_contains($baris->textContent, $nama)) $nilai = $jumlah;
            }
            if (str_ends_with($i->getAttribute('name'), '[tanggal_bayar]')) $nilai = '2026-12-05';
            $isian[] = urlencode($i->getAttribute('name')) . '=' . urlencode($nilai);
        }
    }
    parse_str(implode('&', $isian), $data);

    return $test->post(route('pembayaran.store'), $data + ['mode' => 'bulanan', 'bulan' => 12, 'tahun' => 2026]);
}

test('siswa sekolah dan home private ber-ID sama tersimpan sendiri-sendiri', function () {
    kirimFormPembayaran($this, ['Siswa Sekolah' => 175000, 'Anak Privat' => 400000])->assertRedirect()->assertSessionHasNoErrors();

    expect(Pembayaran::count())->toBe(2);
    $s = Pembayaran::firstWhere('peserta_id', $this->siswa->id);
    $h = Pembayaran::firstWhere('home_private_id', $this->privat->id);
    expect([$s->jenis_peserta, $s->status, (int) $s->jumlah])->toBe(['sekolah', 'lunas', 175000])
        ->and([$h->jenis_peserta, $h->status, (int) $h->jumlah])->toBe(['home_private', 'lunas', 400000])
        ->and((int) Keuangan::sum('jumlah'))->toBe(575000);
});

test('melunasi satu peserta tidak ikut melunasi peserta lain ber-ID sama', function () {
    kirimFormPembayaran($this, ['Siswa Sekolah' => 175000])->assertRedirect();

    expect(Pembayaran::firstWhere('peserta_id', $this->siswa->id)?->status)->toBe('lunas')
        ->and(Pembayaran::firstWhere('home_private_id', $this->privat->id)?->status)->toBe('belum')
        ->and(Keuangan::count())->toBe(1);
});

test('kunci peserta yang tidak dikenal ditolak, tidak disimpan ke peserta yang salah', function () {
    $this->post(route('pembayaran.store'), [
        'mode' => 'bulanan', 'bulan' => 12, 'tahun' => 2026,
        'pembayaran' => [$this->siswa->id => ['status' => 'on', 'jumlah' => 1]],
    ])->assertStatus(422);
    expect(Pembayaran::count())->toBe(0);
});
