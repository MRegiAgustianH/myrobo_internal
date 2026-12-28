<?php

namespace App\Support;

use App\Rules\BatasPiksel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Menyimpan gambar konten website ke disk public, diperkecil supaya halaman ringan di HP.
 * Foto disimpan WebP; PNG (logo, biasanya transparan) tetap PNG,
 * kecuali $foto = true (mis. poster ekspor Canva) yang jauh lebih ringan sebagai WebP.
 */
class GambarKonten
{
    public static function aturan(): array
    {
        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240', new BatasPiksel()];
    }

    /** Pesan validasi berbahasa Indonesia untuk isian gambar $kolom (mis. 'logo' atau 'foto.*'). */
    public static function pesan(string $kolom): array
    {
        return [
            "{$kolom}.image"    => ':attribute harus berupa gambar JPG, PNG, atau WebP.',
            "{$kolom}.mimes"    => ':attribute harus berupa gambar JPG, PNG, atau WebP.',
            "{$kolom}.max"      => ':attribute maksimal 10 MB.',
            "{$kolom}.uploaded" => ':attribute gagal diunggah. Ukurannya mungkin melebihi batas server, coba perkecil fotonya.',
        ];
    }

    public static function simpan(UploadedFile $file, string $folder, int $lebarMaks = 1920, bool $foto = false): string
    {
        $sumber = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($sumber === false) {
            throw new \InvalidArgumentException('File bukan gambar yang bisa dibaca.');
        }

        $sumber = self::putarSesuaiExif($sumber, $file);

        $png = strtolower($file->getClientOriginalExtension()) === 'png' || $file->getMimeType() === 'image/png';
        // GD di sebagian hosting dikompilasi tanpa WebP: pakai JPEG sebagai cadangan
        $webp = function_exists('imagewebp') && (imagetypes() & IMG_WEBP);
        if ($png && $foto && $webp) {
            imagepalettetotruecolor($sumber);   // imagewebp menolak gambar berpalet
        }
        $gambar = self::perkecil($sumber, $lebarMaks, $png);
        $png = $png && ! ($foto && $webp);

        ob_start();
        match (true) {
            $png   => imagepng($gambar, null, 8),
            $webp  => imagewebp($gambar, null, 82),
            default => imagejpeg($gambar, null, 85),
        };
        $isi = ob_get_clean();

        if ($gambar !== $sumber) {
            imagedestroy($gambar);
        }
        imagedestroy($sumber);

        $path = trim($folder, '/') . '/' . Str::random(32) . ($png ? '.png' : ($webp ? '.webp' : '.jpg'));
        Storage::disk('public')->put($path, $isi);

        return $path;
    }

    /**
     * Banner website: dipotong 2:1 dari tengah lalu disimpan tiga versi, <nama> (1920), <nama>-kecil (960),
     * dan <nama>-buram (latar kepala halaman). Mengembalikan path versi 1920.
     */
    public static function simpanBanner(UploadedFile $file): string
    {
        $sumber = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($sumber === false) {
            throw new \InvalidArgumentException('File bukan gambar yang bisa dibaca.');
        }
        $sumber = self::putarSesuaiExif($sumber, $file);

        $w = imagesx($sumber);
        $h = imagesy($sumber);
        $lebar = min($w, $h * 2);
        $tinggi = intdiv($lebar, 2);
        $besar = self::kanvasBanner(1920);
        imagecopyresampled($besar, $sumber, 0, 0, intdiv($w - $lebar, 2), intdiv($h - $tinggi, 2), 1920, 960, $lebar, $tinggi);
        imagedestroy($sumber);

        $kecil = self::kanvasBanner(960);
        imagecopyresampled($kecil, $besar, 0, 0, 0, 0, 960, 480, 1920, 960);

        // diburamkan dalam ukuran kecil supaya cepat, lalu dibesarkan lagi
        $mini = self::kanvasBanner(480);
        imagecopyresampled($mini, $besar, 0, 0, 0, 0, 480, 240, 1920, 960);
        for ($i = 0; $i < 8; $i++) {
            imagefilter($mini, IMG_FILTER_GAUSSIAN_BLUR);
        }
        $buram = self::kanvasBanner(960);
        imagecopyresampled($buram, $mini, 0, 0, 0, 0, 960, 480, 480, 240);
        imagedestroy($mini);

        $webp = function_exists('imagewebp') && (imagetypes() & IMG_WEBP);
        $path = 'situs/banner/' . Str::random(32) . ($webp ? '.webp' : '.jpg');
        foreach (array_combine(self::versiBanner($path), [$besar, $kecil, $buram]) as $tujuan => $gambar) {
            ob_start();
            $webp ? imagewebp($gambar, null, 82) : imagejpeg($gambar, null, 85);
            Storage::disk('public')->put($tujuan, ob_get_clean());
            imagedestroy($gambar);
        }

        return $path;
    }

    /** Path ketiga versi banner: besar, kecil, buram. */
    public static function versiBanner(string $path): array
    {
        return ['besar' => $path, 'kecil' => preg_replace('/(\.\w+)$/', '-kecil$1', $path), 'buram' => preg_replace('/(\.\w+)$/', '-buram$1', $path)];
    }

    /** Kanvas 2:1 berwarna biru MyRobo, terlihat bila gambarnya transparan. */
    private static function kanvasBanner(int $lebar): \GdImage
    {
        $kanvas = imagecreatetruecolor($lebar, intdiv($lebar, 2));
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 0x0B, 0x2D, 0x72));

        return $kanvas;
    }

    public static function hapus(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    /** Foto HP sering disimpan miring dengan tag EXIF Orientation; GD tidak memutarnya sendiri. */
    private static function putarSesuaiExif(\GdImage $gambar, UploadedFile $file): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $gambar;
        }
        $orientasi = (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1);

        $hasil = match ($orientasi) {
            3 => imagerotate($gambar, 180, 0),
            6 => imagerotate($gambar, -90, 0),   // putar 90 derajat searah jarum jam
            8 => imagerotate($gambar, 90, 0),
            default => null,
        };
        if ($orientasi === 2) { imageflip($gambar, IMG_FLIP_HORIZONTAL); }
        if ($orientasi === 4) { imageflip($gambar, IMG_FLIP_VERTICAL); }
        if ($hasil instanceof \GdImage) {
            imagedestroy($gambar);
            return $hasil;
        }

        return $gambar;
    }

    private static function perkecil(\GdImage $sumber, int $lebarMaks, bool $transparan): \GdImage
    {
        $w = imagesx($sumber);
        $h = imagesy($sumber);
        if ($w <= $lebarMaks) {
            if ($transparan) {
                imagesavealpha($sumber, true);
            }
            return $sumber;
        }

        $hBaru = (int) round($h * $lebarMaks / $w);
        $baru = imagecreatetruecolor($lebarMaks, $hBaru);
        if ($transparan) {
            imagealphablending($baru, false);
            imagesavealpha($baru, true);
        }
        imagecopyresampled($baru, $sumber, 0, 0, 0, 0, $lebarMaks, $hBaru, $w, $h);

        return $baru;
    }
}
