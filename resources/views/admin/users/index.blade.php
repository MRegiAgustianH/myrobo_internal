@extends('layouts.app')

@section('header')
Manajemen User
@endsection

@section('content')

{{-- ACTION BAR --}}
@if(auth()->user()->role === 'superadmin' && isset($cabangs))
<form method="GET" class="mb-4 flex gap-3 items-end">
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Filter Cabang</label>
        <select name="cabang_id" class="bg-white border border-[#E3EEF0] rounded-lg px-3 py-2 text-sm" onchange="this.form.submit()">
            <option value="">-- Semua Cabang --</option>
            @foreach($cabangs as $cb)
                <option value="{{ $cb->id }}" {{ (string)request('cabang_id') === (string)$cb->id ? 'selected' : '' }}>
                    {{ $cb->nama_cabang }} ({{ $cb->kode_cabang }})
                </option>
            @endforeach
        </select>
    </div>
</form>
@endif
<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5">
    <h2 class="text-lg font-semibold text-gray-700">
        Daftar User
    </h2>

    <button onclick="openCreateModal()"
        class="inline-flex items-center gap-2 bg-[#8FBFC2] hover:bg-[#6FA9AD] text-white px-4 py-2 rounded-lg text-sm transition">
        <i data-feather="plus" class="w-4 h-4"></i>
        Tambah User
    </button>
</div>

@if(session('success'))
<div class="mb-4 p-3 rounded bg-green-100 text-green-700">
    {{ session('success') }}
</div>
@endif

{{-- ================= MOBILE CARD VIEW ================= --}}
<div class="grid grid-cols-1 gap-4 md:hidden">

@foreach($users as $u)
<div class="bg-white rounded-xl shadow p-4 space-y-3">

    <div>
        <p class="font-semibold text-gray-800">{{ $u->name }}</p>
        <p class="text-xs text-gray-500">{{ $u->email }}</p>
    </div>

    <div class="flex justify-between text-sm">
        <span class="text-gray-500">Username</span>
        <span>{{ $u->username }}</span>
    </div>

    <div class="flex justify-between items-center text-sm">
        <span class="text-gray-500">Role</span>
        <span class="px-3 py-1 rounded-full text-xs bg-gray-100">
            {{ \App\Models\Permission::roles()[$u->role] ?? ucfirst(str_replace('_',' ',$u->role)) }}
        </span>
    </div>

    <div class="flex gap-2 pt-3">
        <button onclick='openEditModal(@json($u))'
            class="flex-1 bg-yellow-100 text-yellow-700 text-xs py-2 rounded">
            Edit
        </button>

        <form action="{{ route('users.destroy',$u->id) }}"
              method="POST"
              onsubmit="return confirmDelete(event)">
            @csrf
            @method('DELETE')
            <button
                class="bg-red-100 text-red-700 text-xs px-3 py-2 rounded">
                Hapus
            </button>
        </form>
    </div>

</div>
@endforeach

</div>

{{-- ================= DESKTOP TABLE VIEW ================= --}}
<div class="hidden md:block bg-white rounded-xl shadow overflow-x-auto">

<table class="min-w-full text-sm">
<thead class="bg-gray-100">
<tr>
    <th class="px-4 py-3 text-left">Nama</th>
    <th class="px-4 py-3 text-left">Username</th>
    <th class="px-4 py-3 text-left">Email</th>
    <th class="px-4 py-3 text-center">Role</th>
    <th class="px-4 py-3 text-center w-32">Aksi</th>
</tr>
</thead>

<tbody class="divide-y">
@foreach($users as $u)
<tr class="hover:bg-gray-50 transition">
    <td class="px-4 py-2 font-medium">{{ $u->name }}</td>
    <td class="px-4 py-2">{{ $u->username }}</td>
    <td class="px-4 py-2">{{ $u->email }}</td>
    <td class="px-4 py-2 text-center">
        <span class="px-3 py-1 rounded-full text-xs bg-gray-100">
            {{ \App\Models\Permission::roles()[$u->role] ?? ucfirst(str_replace('_',' ',$u->role)) }}
        </span>
    </td>
    <td class="px-4 py-2 text-center space-x-1">
        <button onclick='openEditModal(@json($u))'
            class="text-xs bg-yellow-100 px-2 py-1 rounded">
            Edit
        </button>

        <form action="{{ route('users.destroy',$u->id) }}"
              method="POST"
              class="inline"
              onsubmit="return confirmDelete(event)">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="text-xs bg-red-100 px-2 py-1 rounded">
                Hapus
            </button>
        </form>
    </td>
</tr>
@endforeach
</tbody>
</table>

</div>

<div class="mt-4">{{ $users->links() }}</div>

<script>
function openCreateModal() {
    Swal.fire({
        title: 'Tambah User',
        html: userForm(),
        showConfirmButton: false,
        width: 600,
        footer: actionButtons("{{ route('users.store') }}", 'POST')
    });
}

function openEditModal(data) {
    Swal.fire({
        title: 'Edit User',
        html: userForm(data),
        showConfirmButton: false,
        width: 600,
        footer: actionButtons(`${window.INTERNAL_BASE}/users/${data.id}`, 'PUT')
    });
}

function actionButtons(action, method) {
    return `
    <div class="w-full flex justify-start gap-2">
        <button onclick="handleSubmit('${action}','${method}')"
            class="btn-primary">
            ${method === 'POST' ? 'Simpan' : 'Update'}
        </button>
        <button onclick="Swal.close()" class="btn-secondary">
            Batal
        </button>
    </div>
    `;
}

function userForm(data = {}) {
    return `
    <input type="hidden" id="csrf" value="{{ csrf_token() }}">

    <div class="space-y-4 text-left text-sm">

        <div>
            <label class="block mb-1 font-medium">Nama</label>
            <input id="name" class="w-full px-3 py-2 border rounded"
                value="${data.name ?? ''}">
        </div>

        <div>
            <label class="block mb-1 font-medium">Username</label>
            <input id="username"
                class="w-full px-3 py-2 border rounded"
                value="${data.username ?? ''}">
        </div>

        <div>
            <label class="block mb-1 font-medium">Email</label>
            <input id="email" type="email"
                class="w-full px-3 py-2 border rounded"
                value="${data.email ?? ''}">
        </div>

        <div>
            <label class="block mb-1 font-medium">Role</label>
            <select id="role"
                onchange="toggleSekolah()"
                class="w-full px-3 py-2 border rounded">
                <option value="">-- Pilih Role --</option>
                @if(auth()->user()->role === 'superadmin')
                <option value="superadmin" ${data.role === 'superadmin' ? 'selected' : ''}>Superadmin</option>
                <option value="admin_cabang" ${data.role === 'admin_cabang' ? 'selected' : ''}>Admin Cabang</option>
                <option value="marketing" ${data.role === 'marketing' ? 'selected' : ''}>Marketing (konten website)</option>
                @endif
                ${data.role === 'admin' ? '<option value="admin" selected>Admin (lama, semua cabang)</option>' : ''}
                <option value="instruktur" ${data.role === 'instruktur' ? 'selected' : ''}>Instruktur</option>
                <option value="admin_sekolah" ${data.role === 'admin_sekolah' ? 'selected' : ''}>Admin Sekolah</option>
                <option value="bendahara" ${data.role === 'bendahara' ? 'selected' : ''}>Bendahara</option>
                <option value="sekretaris" ${data.role === 'sekretaris' ? 'selected' : ''}>Sekretaris</option>
                <option value="academic_development" ${data.role === 'academic_development' ? 'selected' : ''}>Academic Development</option>
            </select>
        </div>

        <div id="sekolah-wrapper"
             class="${data.role === 'admin_sekolah' ? '' : 'hidden'}">
            <label class="block mb-1 font-medium">Sekolah</label>
            <select id="sekolah_id"
                class="w-full px-3 py-2 border rounded">
                <option value="">-- Pilih Sekolah --</option>
                @foreach($sekolahs as $s)
                    <option value="{{ $s->id }}"
                        ${data.sekolah_id == {{ $s->id }} ? 'selected' : ''}>
                        {{ $s->nama_sekolah }}
                    </option>
                @endforeach
            </select>
        </div>

        <div id="cabang-wrapper"
             class="${['admin', 'admin_cabang', 'instruktur', 'bendahara', 'sekretaris', 'academic_development'].includes(data.role) ? '' : 'hidden'}">
            <label class="block mb-1 font-medium">Cabang</label>
            @if(auth()->user()->role === 'superadmin')
            <select id="cabang_id"
                class="w-full px-3 py-2 border rounded">
                <option value="">-- Pilih Cabang --</option>
                @foreach($cabangs as $cb)
                    <option value="{{ $cb->id }}"
                        ${data.cabang_id == {{ $cb->id }} ? 'selected' : ''}>
                        {{ $cb->nama_cabang }} ({{ $cb->kode_cabang }})
                    </option>
                @endforeach
            </select>
            @else
            <input type="hidden" id="cabang_id" value="{{ auth()->user()->cabang_id }}">
            <input type="text" class="w-full px-3 py-2 border rounded bg-gray-50" value="{{ auth()->user()->cabang?->nama_cabang ?? '-' }}" readonly>
            @endif
        </div>

        <div>
            <label class="block mb-1 font-medium">
                Password <span class="text-xs text-gray-500">(kosongkan jika tidak diubah)</span>
            </label>
            <input id="password" type="password"
                class="w-full px-3 py-2 border rounded">
        </div>

    </div>
    `;
}

function toggleSekolah() {
    const role = document.getElementById('role').value;
    const sekolahWrapper = document.getElementById('sekolah-wrapper');
    const cabangWrapper = document.getElementById('cabang-wrapper');

    // Sekolah: only for admin_sekolah
    if (role === 'admin_sekolah') {
        sekolahWrapper.classList.remove('hidden');
    } else {
        sekolahWrapper.classList.add('hidden');
        const sekolah = document.getElementById('sekolah_id');
        if (sekolah) sekolah.value = '';
    }

    // Cabang: for admin_cabang, instruktur, bendahara, sekretaris (NOT superadmin)
    if (['admin', 'admin_cabang', 'instruktur', 'bendahara', 'sekretaris', 'academic_development'].includes(role)) {
        cabangWrapper.classList.remove('hidden');
    } else {
        cabangWrapper.classList.add('hidden');
        const cabang = document.getElementById('cabang_id');
        if (cabang) cabang.value = '';
    }
}

function handleSubmit(action, method) {
    const name = document.getElementById('name').value;
    const username = document.getElementById('username').value;
    const email = document.getElementById('email').value;
    const role = document.getElementById('role').value;

    if (!name || !username || !email || !role) {
        Swal.showValidationMessage('Nama, username, email, dan role wajib diisi');
        return;
    }

    submitForm(action, method);
}


function submitForm(action, method) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = action;

    const sekolahEl = document.getElementById('sekolah_id');

    form.innerHTML = `
        <input type="hidden" name="_token" value="${document.getElementById('csrf').value}">
        ${method !== 'POST'
            ? `<input type="hidden" name="_method" value="${method}">`
            : ''
        }

        <input type="hidden" name="name" value="${document.getElementById('name').value}">
        <input type="hidden" name="username" value="${document.getElementById('username').value}">
        <input type="hidden" name="email" value="${document.getElementById('email').value}">
        <input type="hidden" name="role" value="${document.getElementById('role').value}">
            <input type="hidden" name="cabang_id" value="${document.getElementById('cabang_id')?.value || ''}">
        <input type="hidden" name="password" value="${document.getElementById('password').value}">
        <input type="hidden" name="sekolah_id"
               value="${sekolahEl ? sekolahEl.value : ''}">
    `;

    document.body.appendChild(form);
    form.submit();
}


function confirmDelete(e) {
    e.preventDefault();
    Swal.fire({
        title: 'Hapus user?',
        text: 'User akan dihapus permanen',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, hapus'
    }).then(res => {
        if (res.isConfirmed) {
            e.target.submit();
        }
    });
}
</script>

@endsection
