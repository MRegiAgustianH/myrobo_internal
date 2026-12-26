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
