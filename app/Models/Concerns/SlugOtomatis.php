<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Slug dibuat dari nama_id saat data dibuat bila belum diisi, dan dijaga unik (-2, -3, ...). */
trait SlugOtomatis
{
    protected static function bootSlugOtomatis(): void
    {
        static::saving(function (self $model) {
            if (blank($model->slug)) {
                $model->slug = $model->slugUnik(Str::slug((string) $model->nama_id) ?: 'item');
            } elseif ($model->isDirty('slug')) {
                $model->slug = $model->slugUnik(Str::slug($model->slug) ?: 'item');
            }
        });
    }

    private function slugUnik(string $dasar): string
    {
        $slug = $dasar;
        for ($i = 2; static::where('slug', $slug)->whereKeyNot($this->getKey())->exists(); $i++) {
            $slug = "{$dasar}-{$i}";
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
