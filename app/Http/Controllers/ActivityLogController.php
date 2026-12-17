<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Cabang;
use App\Models\User;
use App\Support\Akses;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $saya = $request->user();

        $request->validate([
            'kategori' => 'nullable|in:' . implode(',', array_keys(ActivityLog::KATEGORI)),
            'user_id'  => 'nullable|integer',
            'cabang_id'=> 'nullable|integer',
            'dari'     => 'nullable|date',
            'sampai'   => 'nullable|date',
            'q'        => 'nullable|string|max:100',
        ]);

        $logs = ActivityLog::query()
            ->terlihatOleh($saya)
            ->when($request->kategori, fn ($q, $v) => $q->where('kategori', $v))
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->cabang_id && Akses::tanpaBatas($saya), fn ($q) => $q->where('cabang_id', $request->cabang_id))
            ->when($request->dari, fn ($q, $v) => $q->where('created_at', '>=', $v . ' 00:00:00'))
            ->when($request->sampai, fn ($q, $v) => $q->where('created_at', '<=', $v . ' 23:59:59'))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('deskripsi', 'like', "%{$v}%")
                ->orWhere('user_name', 'like', "%{$v}%")
                ->orWhere('ip_address', 'like', "%{$v}%")))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        // Ringkasan 7 hari terakhir untuk kartu di atas tabel
        $ringkasan = ActivityLog::query()
            ->terlihatOleh($saya)
            ->where('created_at', '>=', now()->subDays(7))
            ->selectRaw('kategori, aksi, COUNT(*) as jumlah')
            ->groupBy('kategori', 'aksi')
            ->get();

        $users = User::query()
            ->when(! Akses::tanpaBatas($saya), fn ($q) => $q->where('cabang_id', $saya->cabang_id))
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $cabangs = Akses::tanpaBatas($saya) ? Cabang::orderBy('nama_cabang')->get() : collect();

        return view('admin.log-aktivitas.index', [
            'logs'          => $logs,
            'users'         => $users,
            'cabangs'       => $cabangs,
            'kategoriList'  => ActivityLog::KATEGORI,
            'loginSukses'   => $ringkasan->where('kategori', 'auth')->where('aksi', 'login')->sum('jumlah'),
            'loginGagal'    => $ringkasan->where('kategori', 'auth')->whereIn('aksi', ['login_gagal', 'dikunci'])->sum('jumlah'),
            'perubahanData' => $ringkasan->where('kategori', '!=', 'auth')->where('kategori', '!=', 'ekspor')->sum('jumlah'),
            'unduhan'       => $ringkasan->where('kategori', 'ekspor')->sum('jumlah'),
        ]);
    }
}
