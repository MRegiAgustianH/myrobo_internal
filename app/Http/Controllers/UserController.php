<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Cabang;
use App\Models\Sekolah;
use App\Support\Akses;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = User::latest();

        // ADMIN CABANG: hanya lihat user di cabangnya
        if ($user->role === 'admin_cabang') {
            $query->where('cabang_id', $user->cabang_id);
        } elseif ($user->role === 'superadmin' && request('cabang_id')) {
            $query->where('cabang_id', request('cabang_id'));
        }

        $users = $query->paginate(10);
        $sekolahs = Sekolah::all();
        $cabangs = Cabang::orderBy('nama_cabang')->get();

        return view('admin.users.index', compact('users', 'sekolahs', 'cabangs'));
    }

    public function create()
    {
        //
    }

    /** Role yang hanya boleh diberikan / diubah oleh superadmin. */
    // marketing mengelola website seluruh MyRobo (lintas cabang), jadi hanya superadmin yang membuatnya
    private const ROLE_ISTIMEWA = ['superadmin', 'admin', 'admin_cabang', 'marketing'];

    private const ROLE_VALID = 'superadmin,admin,admin_cabang,admin_sekolah,instruktur,bendahara,sekretaris,academic_development,marketing';

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'       => 'required',
            'username'   => 'required|string|max:50|unique:users,username',
            'email'      => 'required|email|unique:users',
            'role'       => 'required|in:' . self::ROLE_VALID,
            'cabang_id'  => 'nullable|exists:cabangs,id',
            'sekolah_id' => $request->role === 'admin_sekolah'
                ? 'required|exists:sekolahs,id'
                : 'nullable',
            'password'   => 'nullable|min:6',
        ]);

        // Hanya superadmin yang boleh membuat akun dengan role istimewa
        if (auth()->user()->role !== 'superadmin' && in_array($data['role'], self::ROLE_ISTIMEWA, true)) {
            abort(403, 'Anda tidak memiliki hak untuk membuat role ini.');
        }

        // Selain superadmin/admin, user baru selalu masuk ke cabang pembuatnya
        if (! Akses::tanpaBatas()) {
            $data['cabang_id'] = auth()->user()->cabang_id;
        }

        if (! empty($data['sekolah_id'])) {
            Akses::sekolahDiminta($data['sekolah_id']);
        }

        if (!empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        User::create($data);

        return back()->with('success', 'User berhasil ditambahkan');
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'       => 'required|string',
            'username'   => 'required|string|max:50|unique:users,username,' . $user->id,
            'email'      => 'required|email|unique:users,email,' . $user->id,
            'role'       => 'required|in:' . self::ROLE_VALID,
            'cabang_id'  => 'nullable|exists:cabangs,id',
            'sekolah_id' => $request->role === 'admin_sekolah'
                ? 'required|exists:sekolahs,id'
                : 'nullable',
        ]);

        $this->pastikanBolehMengelola($user);

        // Role istimewa hanya boleh diberikan oleh superadmin (kecuali role tidak berubah)
        if (auth()->user()->role !== 'superadmin'
            && in_array($data['role'], self::ROLE_ISTIMEWA, true)
            && $data['role'] !== $user->role) {
            abort(403, 'Anda tidak memiliki hak untuk mengubah ke role ini.');
        }

        // Selain superadmin/admin, user tidak bisa dipindah ke cabang lain
        if (! Akses::tanpaBatas()) {
            $data['cabang_id'] = auth()->user()->cabang_id;
        }

        if (! empty($data['sekolah_id'])) {
            Akses::sekolahDiminta($data['sekolah_id']);
        }

        // JIKA ROLE = ADMIN SEKOLAH, pastikan 1 sekolah hanya 1 admin
        if ($data['role'] === 'admin_sekolah') {
            $exists = User::where('role', 'admin_sekolah')
                ->where('sekolah_id', $data['sekolah_id'])
                ->where('id', '!=', $user->id)
                ->exists();

            if ($exists) {
                return back()->withErrors([
                    'sekolah_id' => 'Sekolah ini sudah memiliki Admin Sekolah'
                ]);
            }
        } else {
            $data['sekolah_id'] = null;
        }

        $updateData = [
            'name'       => $data['name'],
            'username'   => $data['username'],
            'email'      => $data['email'],
            'role'       => $data['role'],
            'cabang_id'  => $data['cabang_id'] ?? null,
            'sekolah_id' => $data['sekolah_id'],
        ];

        $user->update($updateData);

        if ($request->filled('password')) {
            $user->update(['password' => bcrypt($request->password)]);
        }

        return back()->with('success', 'User berhasil diperbarui');
    }

    public function destroy(User $user)
    {
        $this->pastikanBolehMengelola($user);

        try {
            if (auth()->id() === $user->id) {
                return redirect()->back()->with('success', 'Anda tidak dapat menghapus akun sendiri');
            }

            // Proteksi: superadmin terakhir tidak boleh dihapus
            if ($user->role === 'superadmin' && User::where('role', 'superadmin')->count() <= 1) {
                return redirect()->back()->with('success', 'Superadmin terakhir tidak boleh dihapus');
            }

            $user->delete();

            return redirect()->route('users.index')->with('success', 'User berhasil dihapus');

        } catch (\Exception $e) {
            report($e);
            return redirect()->route('users.index')->with('success', 'Terjadi kesalahan saat menghapus user');
        }
    }

    /**
     * Superadmin boleh mengelola siapa saja. Role lain tidak boleh menyentuh akun
     * istimewa (superadmin, admin, admin cabang) milik orang lain.
     * Batas cabang sudah dicek oleh middleware PastikanAksesData.
     */
    private function pastikanBolehMengelola(User $target): void
    {
        $saya = auth()->user();

        if ($saya->role === 'superadmin' || $saya->id === $target->id) {
            return;
        }

        abort_if(
            in_array($target->role, self::ROLE_ISTIMEWA, true),
            403,
            'Anda tidak memiliki hak untuk mengelola akun ini.'
        );
    }
}