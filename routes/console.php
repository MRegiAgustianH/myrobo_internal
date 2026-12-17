<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Hapus log aktivitas yang lebih tua dari 2 tahun (lihat ActivityLog::SIMPAN_HARI).
// Butuh cron di hosting: * * * * * php /path/ke/artisan schedule:run
\Illuminate\Support\Facades\Schedule::command('model:prune', ['--model' => [\App\Models\ActivityLog::class]])->daily();
