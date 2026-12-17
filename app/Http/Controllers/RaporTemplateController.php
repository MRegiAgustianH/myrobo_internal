<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Peserta;
use App\Models\Rapor;
use App\Models\RaporTemplate;
use App\Models\Sekolah;
use App\Models\Semester;
use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Menu Template Rapor: mengatur tampilan rapor PDF per cabang dan per materi.
 * Superadmin/admin bisa memilih cabang mana pun atau "semua cabang";
 * admin cabang & sekretaris hanya cabangnya sendiri. Materi kosong = semua materi.
 */
class RaporTemplateController extends Controller
{
    public function edit(Request $request)
    {
        $cabangId = $this->cabangTujuan($request);
        $materiId = $this->materiTujuan($request);
        $template = RaporTemplate::untuk($cabangId, $materiId);

        // yang ditampilkan berasal dari template lain (lebih umum) → kombinasi ini belum punya template sendiri
        $milikSendiri = $template->exists && $template->cabang_id === $cabangId && $template->materi_id === $materiId;

        $daftar = RaporTemplate::with(['cabang', 'materi'])
            ->when(! Akses::tanpaBatas(), fn ($q) => $q->where('cabang_id', $cabangId))
            ->orderByRaw('cabang_id IS NULL DESC, materi_id IS NULL DESC')
            ->get();

        return view('admin.rapor-template.edit', [
            'template'     => $template,
            'milikSendiri' => $milikSendiri,
            'cabangId'     => $cabangId,
            'materiId'     => $materiId,
            'cabangs'      => Akses::tanpaBatas() ? Cabang::orderBy('nama_cabang')->get() : collect(),
            'materis'      => \App\Models\Materi::orderBy('nama_materi')->get(),
            'daftar'       => $daftar,
            'komponens'    => \App\Models\KomponenPenilaian::urut()->get(),
            // daftar komponen berlaku untuk semua cabang, jadi hanya superadmin/admin yang mengubahnya
            'bolehKelolaKomponen' => Akses::tanpaBatas(),
            'namaTujuan'   => self::namaKombinasi($cabangId, $materiId),
            'sumber'       => $template->exists ? self::namaKombinasi($template->cabang_id, $template->materi_id) : null,
            'parameter'    => array_filter(['cabang_id' => Akses::tanpaBatas() ? $cabangId : null, 'materi_id' => $materiId]),
        ]);
    }

    public function update(Request $request)
    {
        $cabangId = $this->cabangTujuan($request);
        $materiId = $this->materiTujuan($request);

        $data = $request->validate([
            'nama_ekstrakurikuler'   => 'sometimes|nullable|string|max:100',
            'judul'                  => 'required|string|max:150',
            'subjudul'               => 'nullable|string|max:150',
            'warna'                  => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'tampilkan_logo_sekolah' => 'boolean',
            'tampilkan_watermark'    => 'boolean',
            'tampilkan_predikat'     => 'boolean',
            'label_level'            => 'required|string|max:50',
            'label_aspek_teknis'     => 'required|string|max:100',
            'label_aspek_karakter'   => 'required|string|max:100',
            'label_hasil'            => 'required|string|max:100',
            'label_kesimpulan'       => 'required|string|max:100',
            'kota'                   => 'nullable|string|max:100',
            'jabatan_penandatangan'  => 'nullable|string|max:100',
            'nama_penandatangan'     => 'nullable|string|max:100',
            'ukuran_kertas'          => 'required|in:F4,A4',
            'catatan_kaki'           => 'nullable|string|max:500',
            'logo_kanan_file'        => 'nullable|image|mimes:png,jpg,jpeg|max:1024',
            'ttd_file'               => 'nullable|image|mimes:png,jpg,jpeg|max:1024',
            'hapus_logo_kanan'       => 'boolean',
            'hapus_ttd'              => 'boolean',
        ], [
            'warna.regex' => 'Warna harus berformat #RRGGBB.',
        ]);

        foreach (['tampilkan_logo_sekolah', 'tampilkan_watermark', 'tampilkan_predikat'] as $toggle) {
            $data[$toggle] = $request->boolean($toggle);
        }
        $data['nama_ekstrakurikuler'] = $data['nama_ekstrakurikuler'] ?? null ?: 'Robotik';

        $template = RaporTemplate::firstOrNew(['cabang_id' => $cabangId, 'materi_id' => $materiId]);

        // Template baru dimulai dari salinan template yang selama ini berlaku (termasuk gambar dan
        // label yang tidak ada di form), lalu ditimpa isian form.
        if (! $template->exists) {
            $asal = RaporTemplate::untuk($cabangId, $materiId);
            $salinan = array_merge(RaporTemplate::BAWAAN, \Illuminate\Support\Arr::except(
                $asal->getAttributes(), ['id', 'cabang_id', 'materi_id', 'created_at', 'updated_at']
            ));
            $template->fill($salinan);
        }

        foreach (['logo_kanan', 'ttd'] as $kolom) {
            if ($request->hasFile("{$kolom}_file")) {
                $this->hapusFileJikaTidakDipakai($template->$kolom, $template);
                $template->$kolom = $request->file("{$kolom}_file")->store('rapor-template', 'public');
            } elseif ($request->boolean("hapus_{$kolom}")) {
                $this->hapusFileJikaTidakDipakai($template->$kolom, $template);
                $template->$kolom = null;
            }
        }

        unset($data['logo_kanan_file'], $data['ttd_file'], $data['hapus_logo_kanan'], $data['hapus_ttd']);
        $template->fill($data)->save();

        return redirect()
            ->route('rapor-template.edit', array_filter(['cabang_id' => Akses::tanpaBatas() ? $cabangId : null, 'materi_id' => $materiId]))
            ->with('success', 'Template rapor disimpan. Rapor yang dicetak berikutnya memakai template ini.');
    }

    /** Hapus template kombinasi ini; rapor kembali memakai template yang lebih umum. */
    public function destroy(Request $request)
    {
        $cabangId = $this->cabangTujuan($request);
        $materiId = $this->materiTujuan($request);

        $template = RaporTemplate::where('cabang_id', $cabangId)->where('materi_id', $materiId)->firstOrFail();
        $template->delete();
        $this->hapusFileJikaTidakDipakai($template->logo_kanan, $template);
        $this->hapusFileJikaTidakDipakai($template->ttd, $template);

        return redirect()
            ->route('rapor-template.edit', array_filter(['cabang_id' => Akses::tanpaBatas() ? $cabangId : null, 'materi_id' => $materiId]))
            ->with('success', 'Template dihapus. ' . self::keteranganSumber(RaporTemplate::untuk($cabangId, $materiId)));
    }

    private static function keteranganSumber(RaporTemplate $t): string
    {
        return $t->exists
            ? 'Rapor kini memakai template ' . self::namaKombinasi($t->cabang_id, $t->materi_id) . '.'
            : 'Rapor kini memakai tampilan rapor semula.';
    }

    /** PDF contoh dengan data rekaan, memakai template yang tersimpan. */
    public function pratinjau(Request $request)
    {
        $materiId = $this->materiTujuan($request);
        $template = RaporTemplate::untuk($this->cabangTujuan($request), $materiId);

        return RaporController::pdfRapor($this->raporContoh($materiId), $template)->stream('pratinjau-rapor.pdf');
    }

    // ------------------------------------------------------------------

    /** cabang_id yang diatur; null = template bawaan (hanya superadmin/admin). */
    private function cabangTujuan(Request $request): ?int
    {
        if (! Akses::tanpaBatas()) {
            abort_unless(auth()->user()->cabang_id, 403, 'Akun Anda belum terhubung ke cabang.');

            return auth()->user()->cabang_id;
        }

        $id = $request->integer('cabang_id') ?: null;
        abort_if($id && ! Cabang::whereKey($id)->exists(), 404);

        return $id;
    }

    /** materi_id yang diatur; null = semua materi. */
    private function materiTujuan(Request $request): ?int
    {
        $id = $request->integer('materi_id') ?: null;
        abort_if($id && ! \App\Models\Materi::whereKey($id)->exists(), 404);

        return $id;
    }

    public static function namaKombinasi(?int $cabangId, ?int $materiId): string
    {
        $cabang = $cabangId ? 'cabang ' . (Cabang::find($cabangId)?->nama_cabang ?? '-') : 'semua cabang';
        $materi = $materiId ? 'materi ' . (\App\Models\Materi::find($materiId)?->nama_materi ?? '-') : 'semua materi';

        return ucfirst($cabang) . ' · ' . $materi;
    }

    private function hapusFileJikaTidakDipakai(?string $path, RaporTemplate $kecuali): void
    {
        if (! $path) {
            return;
        }

        $masihDipakai = RaporTemplate::where('id', '!=', $kecuali->id ?? 0)
            ->where(fn ($q) => $q->where('logo_kanan', $path)->orWhere('ttd', $path))
            ->exists();

        if (! $masihDipakai) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Rapor rekaan (tidak disimpan) untuk pratinjau, memakai komponen penilaian yang aktif. */
    private function raporContoh(?int $materiId = null): Rapor
    {
        $rapor = new Rapor([
            'kesimpulan' => 'Alhamdulillah, ananda memiliki semangat belajar robotik yang tinggi. Ananda selalu datang dengan rasa ingin tahu yang besar dan tidak malu untuk bertanya. Ke depannya, ananda dapat lebih teliti dalam membaca diagram perakitan agar hasilnya lebih presisi.',
        ]);
        $rapor->format = Rapor::FORMAT_SKOR;
        $rapor->created_at = now();

        $rapor->setRelation('peserta', new Peserta(['nama' => 'Nama Peserta Contoh', 'kelas' => '8C']));
        $rapor->setRelation('semester', new Semester(['nama_semester' => now()->month >= 7 ? 'I' : 'II']));
        $rapor->setRelation('sekolah', new Sekolah(['nama_sekolah' => 'Sekolah Contoh']));
        $rapor->setRelation('materiRef', $materiId ? \App\Models\Materi::find($materiId) : new \App\Models\Materi(['nama_materi' => 'Maze Solving']));

        // skor contoh berulang: 90, 90, 87, 90, 87, ...
        $pola = [90, 90, 87, 90, 87];
        $skors = \App\Models\KomponenPenilaian::aktif()->urut()->get()->values()
            ->map(fn ($k, $i) => new \App\Models\RaporSkor([
                'aspek' => $k->aspek, 'nama' => $k->nama, 'keterangan' => $k->keterangan,
                'urutan' => $k->urutan, 'skor' => $pola[$i % count($pola)],
            ]));
        $rapor->setRelation('skors', $skors);

        $hasil = \App\Support\PenilaianRapor::hitung($skors);
        $rapor->nilai_angka = $hasil['akhir'];
        $rapor->nilai_akhir = $hasil['predikat'];

        return $rapor;
    }
}
