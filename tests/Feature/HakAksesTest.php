<?php

use App\Models\ActivityLog;
use App\Models\Permission;
use App\Models\User;

beforeEach(function () {
    foreach (array_keys(Permission::roles()) as $role) {
        foreach (array_keys(Permission::modules()) as $module) {
            [$c, $r, $u, $d] = Permission::bawaan($role, $module);
            Permission::updateOrCreate(['role' => $role, 'module' => $module],
                ['can_create' => $c, 'can_read' => $r, 'can_update' => $u, 'can_delete' => $d]);
        }
    }
    $this->super = User::factory()->create(['role' => 'superadmin']);
});

/** Seluruh izin sebagai "role.module" => [c, r, u, d]. */
function semuaIzin(): array
{
    return Permission::all()->sortBy(fn ($p) => "{$p->role}.{$p->module}")->mapWithKeys(fn ($p) => [
        "{$p->role}.{$p->module}" => [$p->can_create, $p->can_read, $p->can_update, $p->can_delete],
    ])->all();
}

/** Isi form hak akses persis seperti dikirim browser lalu diurai PHP (titik pada nama menjadi garis bawah). */
function isianFormHakAkses(string $html): array
{
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $x = new DOMXPath($dom);
    $pasangan = [];
    foreach ($x->query('//form[.//input[@name="_method" and @value="PUT"]]//input[@name and not(@disabled)]') as $i) {
        if ($i->getAttribute('type') !== 'checkbox' || $i->hasAttribute('checked')) {
            $pasangan[] = urlencode($i->getAttribute('name')) . '=' . urlencode($i->getAttribute('value') ?: 'on');
        }
    }
    parse_str(implode('&', $pasangan), $isi);

    return $isi;
}

test('menyimpan form hak akses tanpa perubahan tidak menghapus izin apa pun', function () {
    $sebelum = semuaIzin();
    $isi = isianFormHakAkses($this->actingAs($this->super)->get(route('permissions.index'))->assertOk()->content());

    $this->put(route('permissions.update'), $isi)->assertSessionHasNoErrors()->assertSessionHas('success');

    expect(semuaIzin())->toBe($sebelum);
});

test('centang yang diubah tersimpan dan izin lain tetap', function () {
    $sebelum = semuaIzin();
    $isi = isianFormHakAkses($this->actingAs($this->super)->get(route('permissions.index'))->content());
    $isi['izin']['bendahara']['home-private']['can_create'] = '1';
    unset($isi['izin']['instruktur']['jadwal']['can_update']);

    $this->put(route('permissions.update'), $isi)->assertSessionHasNoErrors();

    $sebelum['bendahara.home-private'][0] = true;
    $sebelum['instruktur.jadwal'][2] = false;
    expect(semuaIzin())->toBe($sebelum);
});

test('form yang kosong atau terpotong ditolak dan tidak mengubah izin', function () {
    $sebelum = semuaIzin();
    $this->actingAs($this->super);
    $this->put(route('permissions.update'), [])->assertSessionHasErrors('lengkap');
    $this->put(route('permissions.update'), ['instruktur_jadwal_can_read' => 'on'])->assertSessionHasErrors('lengkap');
    $this->put(route('permissions.update'), ['izin' => ['instruktur' => ['jadwal' => ['can_read' => '1']]]])->assertSessionHasErrors('lengkap');

    expect(semuaIzin())->toBe($sebelum);
});

test('izin yang terhapus bisa dipulihkan dari log aktivitas', function () {
    Permission::where('role', 'bendahara')->where('module', 'home-private')->update(['can_delete' => true]); // pengaturan khusus
    $sebelum = semuaIzin();

    // keadaan setelah bug lama: semua izin menjadi kosong dan tercatat di log
    $perubahan = [];
    foreach (Permission::all() as $p) {
        foreach (['can_create', 'can_read', 'can_update', 'can_delete'] as $k) {
            if ($p->$k) {
                $perubahan["{$p->role}.{$p->module}.{$k}"] = ['dari' => true, 'ke' => false];
            }
        }
    }
    ActivityLog::catat('akses', 'diubah', 'Mengubah hak akses role', perubahan: $perubahan);
    Permission::query()->update(['can_create' => false, 'can_read' => false, 'can_update' => false, 'can_delete' => false]);
    $kosong = semuaIzin();

    $this->artisan('myrobo:pulihkan-hak-akses --dry-run')->assertSuccessful();
    expect(semuaIzin())->toBe($kosong);

    $this->artisan('myrobo:pulihkan-hak-akses')->assertSuccessful();
    expect(semuaIzin())->toBe($sebelum);
});

test('tanpa log yang cocok, pemulihan tidak mengubah apa pun kecuali diminta memakai bawaan', function () {
    $bawaan = semuaIzin();
    Permission::query()->update(['can_read' => false]);
    $rusak = semuaIzin();

    $this->artisan('myrobo:pulihkan-hak-akses')->assertFailed();
    expect(semuaIzin())->toBe($rusak);

    $this->artisan('myrobo:pulihkan-hak-akses --bawaan')->assertSuccessful();
    expect(semuaIzin())->toBe($bawaan);
});
