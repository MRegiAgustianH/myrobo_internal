<?php

namespace Database\Seeders;

use RuntimeException;

/**
 * Seeder data contoh (akun dengan password mudah ditebak, sekolah dummy) tidak boleh
 * menyentuh database production: updateOrCreate akan mereset password akun asli
 * yang email-nya sama. Untuk production pakai `php artisan myrobo:siapkan-produksi`.
 */
trait TolakDiProduction
{
    protected function tolakDiProduction(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException(
                static::class . ' berisi data contoh dan tidak boleh dijalankan di production. '
                . 'Gunakan: php artisan myrobo:siapkan-produksi'
            );
        }
    }
}
