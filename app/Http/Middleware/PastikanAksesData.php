<?php

namespace App\Http\Middleware;

use App\Support\Akses;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Menolak request yang menyentuh data milik cabang/sekolah lain lewat ID di URL
 * (mis. /sekolah/5/edit milik cabang lain). Berlaku untuk semua route web
 * setelah route model binding.
 */
class PastikanAksesData
{
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check() && $request->route()) {
            foreach ($request->route()->parameters() as $parameter) {
                if ($parameter instanceof Model && ! Akses::bolehModel($parameter)) {
                    abort(403, 'Data ini bukan milik cabang atau sekolah Anda.');
                }
            }
        }

        return $next($request);
    }
}
