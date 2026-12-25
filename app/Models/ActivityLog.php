<?php

namespace App\Models;

use App\Support\Akses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Throwable;

class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Log lebih tua dari ini dihapus oleh `php artisan model:prune`. */
    public const SIMPAN_HARI = 730;

    public const KATEGORI = [
        'auth'       => 'Login',
        'absensi'    => 'Absensi',
        'pembayaran' => 'Pembayaran',
        'keuangan'   => 'Keuangan',
        'jadwal'     => 'Jadwal',
        'rapor'      => 'Rapor',
        'data'       => 'Data Master',
        'akses'      => 'User & Hak Akses',
        'inventaris' => 'Inventaris',
        'ekspor'     => 'Unduhan',
        'konten'     => 'Konten Website',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'perubahan'  => 'array',
        'created_at' => 'datetime',
    ];

    private static bool $senyap = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::SIMPAN_HARI));
    }

    /**
     * Mencatat satu aktivitas. Tidak pernah menggagalkan aksi utama:
     * kalau penulisan log gagal, error dilaporkan ke laravel.log saja.
     */
    public static function catat(
        string $kategori,
        string $aksi,
        string $deskripsi,
        ?Model $subject = null,
        ?array $perubahan = null,
        ?User $user = null,
    ): ?self {
        if (self::$senyap) {
            return null;
        }

        try {
            $user ??= auth()->user();
            $request = request();
            $dariPerintah = app()->runningInConsole() && ! app()->runningUnitTests();

            $cabangSubject = $subject ? (Akses::pemilik($subject)['cabang'] ?? null) : null;

            return static::create([
                'user_id'      => $user?->id,
                'user_name'    => $user?->name ?? ($dariPerintah ? 'Sistem (perintah artisan)' : null),
                'user_role'    => $user?->role,
                'cabang_id'    => $cabangSubject ?? $user?->cabang_id,
                'kategori'     => $kategori,
                'aksi'         => $aksi,
                'deskripsi'    => Str::limit($deskripsi, 497),
                'subject_type' => $subject ? $subject::class : null,
                'subject_id'   => $subject?->getKey(),
                'perubahan'    => $perubahan ?: null,
                'ip_address'   => $request?->ip(),
                'user_agent'   => $request ? Str::limit((string) $request->userAgent(), 252) : null,
            ]);
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Menjalankan $callback tanpa mencatat log per baris (mis. import 100 peserta);
     * pemanggil menulis satu log ringkasan sendiri.
     */
    public static function senyap(callable $callback): mixed
    {
        $sebelumnya = self::$senyap;
        self::$senyap = true;

        try {
            return $callback();
        } finally {
            self::$senyap = $sebelumnya;
        }
    }

    /** Membatasi log yang boleh dilihat user (admin cabang hanya cabangnya). */
    public function scopeTerlihatOleh(Builder $query, User $user): Builder
    {
        if (Akses::tanpaBatas($user)) {
            return $query;
        }

        return $query->where('cabang_id', $user->cabang_id);
    }

    public function getLabelKategoriAttribute(): string
    {
        return self::KATEGORI[$this->kategori] ?? ucfirst($this->kategori);
    }
}
