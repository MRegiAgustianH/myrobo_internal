<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;

/** Bahasa website publik ditentukan oleh alamat: /... = Indonesia, /en/... = Inggris. */
class AturBahasaSitus
{
    public function handle(Request $request, Closure $next, string $locale = 'id')
    {
        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
