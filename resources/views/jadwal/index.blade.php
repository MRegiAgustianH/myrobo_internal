@extends('layouts.app')

@section('header')
Kalender Jadwal Pelatihan
@endsection

@section('content')

@if(session('success'))
<div class="mb-4 p-3 bg-green-100 text-green-700 rounded text-sm">
    {{ session('success') }}
</div>
@endif

{{-- FILTER CABANG (SUPERADMIN) --}}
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

{{-- ADMIN BUTTON --}}
@if(in_array(auth()->user()->role, ['superadmin', 'admin', 'admin_cabang', 'sekretaris']))
<div class="flex justify-end mb-4">
    <button onclick="openCreateModal()"
        class="inline-flex items-center gap-2 bg-[#8FBFC2] hover:bg-[#6FA9AD] text-white px-4 py-2 rounded-lg text-sm transition">
        <i data-feather="plus" class="w-4 h-4"></i>
        Tambah Jadwal
    </button>
</div>
@endif

{{-- CALENDAR CONTAINER --}}
<div class="bg-white rounded-xl shadow p-3 sm:p-4 overflow-hidden">
    <div id="calendar" class="w-full"></div>
</div>

@endsection


@push('scripts')



<script>
    const jadwalMap = @json($jadwalMap);
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const calendarEl = document.getElementById('calendar');
    if (!calendarEl || typeof FullCalendar === 'undefined') return;

    const isMobile = window.innerWidth < 640;

    const events = [
        @foreach($jadwals as $j)
        {
            id: '{{ $j->id }}',
            @if($j->status === 'dibatalkan')
            title: '[DIBATALKAN] ' + '{{ addslashes($j->sekolah->nama_sekolah ?? ($j->homePrivate->nama_kegiatan ?? $j->nama_kegiatan)) }}',
            @else
            title: '{{ addslashes($j->sekolah->nama_sekolah ?? ($j->homePrivate->nama_kegiatan ?? $j->nama_kegiatan)) }}',
            @endif
            start: '{{ $j->tanggal_mulai }}T{{ $j->jam_mulai }}',
            end: (() => {
                const d = new Date('{{ $j->tanggal_selesai }}T{{ $j->jam_selesai }}');
                d.setMinutes(d.getMinutes() + 1);
                return d.toISOString();
            })(),
            backgroundColor: '{{ $j->status === "dibatalkan" ? "#f59e0b" : "#8FBFC2" }}',
            borderColor: '{{ $j->status === "dibatalkan" ? "#d97706" : "#6FA9AD" }}',
        },
        @endforeach
    ];

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: isMobile ? 'listWeek' : 'dayGridMonth',
        height: 'auto',

        locale: 'id',

        headerToolbar: {
            left: 'prev,next',
            center: 'title',
            right: isMobile ? '' : 'dayGridMonth,timeGridWeek'
        },

        buttonText: {
            today: 'Hari Ini',
            month: 'Bulan',
            week: 'Minggu',
            list: 'Daftar'
        },

        views: {
            timeGridWeek: {
                slotMinTime: '06:00:00',
                slotMaxTime: '20:00:00'
            }
        },

        eventDisplay: 'block',
        eventTimeFormat: {
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        },

        events,

        eventClick: function(info) {
            @if(in_array(auth()->user()->role, ['superadmin', 'admin', 'admin_cabang', 'sekretaris']))
            openDetailModal(info.event.id);
            @endif
        },

        windowResize: function(view) {
            calendar.changeView(
                window.innerWidth < 640 ? 'listWeek' : 'dayGridMonth'
            );
        }
    });

    calendar.render();
});
</script>

@endpush


<script>
    // Tampilan modal tambah/edit jadwal: rata kiri, tombol mengikuti gaya aplikasi
    function opsiModalJadwal(judul, subjudul, tombol) {
        return {
            // satu baris: judul SweetAlert ikut menampilkan baris baru sebagai jarak
            title: `<div class="text-left"><div class="text-lg font-semibold text-gray-900">${judul}</div><div class="text-sm font-normal text-gray-500 mt-0.5">${subjudul}</div></div>`,
            showCancelButton: true,
            showCloseButton: true,
            confirmButtonText: tombol,
            cancelButtonText: 'Batal',
            reverseButtons: true,
            buttonsStyling: false,
            width: '100%',
            padding: 0,
            customClass: {
                popup: 'max-w-3xl rounded-xl !p-0 overflow-hidden',
                title: '!px-6 !pt-5 !pb-4 !m-0 border-b border-gray-100',
                htmlContainer: '!m-0 !p-0 !text-left',
                validationMessage: '!mx-6 !mb-0 !rounded-lg !bg-red-50 !text-red-700 !text-sm',
                actions: '!w-full !justify-end !gap-2 !m-0 !px-6 !py-4 border-t border-gray-100 bg-gray-50',
                confirmButton: 'px-5 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-white text-sm font-medium',
                cancelButton: 'px-5 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-sm',
                closeButton: '!text-gray-400 hover:!text-gray-700 focus:!shadow-none',
            },
            heightAuto: false,
            scrollbarPadding: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
        };
    }

    function openCreateModal() {
        Swal.fire({
            ...opsiModalJadwal('Tambah jadwal', 'Buat sesi pelatihan sekali atau berulang setiap minggu.', 'Simpan jadwal'),
            html: jadwalForm(),
            didOpen: siapkanFormJadwal,

            preConfirm: () => {
                const cb = document.getElementById('cabang_id');
                if (cb) filterFormMasterData(cb.value);
                const mode = document.getElementById('mode_penjadwalan').value;

                const action = mode === 'single'
                    ? "{{ route('jadwal.store') }}"
                    : "{{ route('jadwal.recurring') }}";

                return handleSubmit(action, 'POST');

            }
        });
    }

    function openEditModal(id) {

        if (!jadwalMap[id]) {
            Swal.fire('Error', 'Data jadwal tidak ditemukan', 'error');
            return;
        }

        const jadwal = jadwalMap[id];

        Swal.fire({
            ...opsiModalJadwal('Edit jadwal', esc(jadwal.nama_kegiatan), 'Simpan perubahan'),
            html: jadwalForm(jadwal, true),
            didOpen: siapkanFormJadwal,

            preConfirm: () => {
                return handleSubmit(`${window.INTERNAL_BASE}/jadwal/${id}`, 'PUT');
            }
        });
    }

    function actionButtons(action, method) {
        return `
            <div class="w-full flex justify-start gap-2">
                <button onclick="handleSubmit('${action}','${method}')" class="btn-primary">
                    ${method === 'POST' ? 'Simpan' : 'Update'}
                </button>
                <button onclick="Swal.close()" class="btn-secondary">Batal</button>
            </div>
        `;
    }
</script>

<script>
    /** Escape teks sebelum disisipkan ke HTML modal (nama kegiatan dsb. diketik pengguna). */
    function esc(teks) {
        return String(teks ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }

    const formatTanggal = (tgl) => tgl
        ? new Date(`${tgl}T00:00:00`).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })
        : '-';
    const formatJam = (jam) => (jam ?? '').slice(0, 5);

    const STATUS_JADWAL = {
        aktif:      ['Aktif', 'bg-green-50 text-green-700 ring-green-600/20'],
        nonaktif:   ['Nonaktif', 'bg-gray-100 text-gray-600 ring-gray-500/20'],
        dibatalkan: ['Dibatalkan', 'bg-amber-50 text-amber-700 ring-amber-600/20'],
    };

    const chip = (teks) => `<span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 text-xs font-medium text-gray-700">${esc(teks)}</span>`;
    const daftarChip = (arr) => Array.isArray(arr) && arr.length
        ? `<div class="flex flex-wrap gap-1.5">${arr.map(chip).join('')}</div>`
        : '<span class="text-gray-400">—</span>';

    function openDetailModal(id) {
        if (!jadwalMap[id]) {
            Swal.fire('Error', 'Data jadwal tidak ditemukan', 'error');
            return;
        }

        const j = jadwalMap[id];
        const jenisLabel = j.jenis_jadwal === 'sekolah' ? 'Sekolah' : 'Home private';
        const namaLokasi = j.jenis_jadwal === 'sekolah' ? j.sekolah_nama : j.home_private_nama;
        const [labelStatus, kelasStatus] = STATUS_JADWAL[j.status] ?? STATUS_JADWAL.aktif;
        const satuHari = j.tanggal_mulai === j.tanggal_selesai;

        const baris = (ikon, label, isi) => `
            <div class="flex gap-3 py-3 border-b border-gray-100 last:border-0">
                <i data-feather="${ikon}" class="w-4 h-4 text-gray-400 mt-0.5 shrink-0"></i>
                <div class="min-w-0 flex-1">
                    <dt class="text-xs text-gray-500">${label}</dt>
                    <dd class="mt-0.5 text-sm text-gray-900">${isi}</dd>
                </div>
            </div>`;

        const tanggal = satuHari
            ? formatTanggal(j.tanggal_mulai)
            : `${formatTanggal(j.tanggal_mulai)} – ${formatTanggal(j.tanggal_selesai)}`;

        Swal.fire({
            title: `<div class="text-left"><div class="flex items-center gap-2 flex-wrap"><span class="text-lg font-semibold text-gray-900">${esc(j.nama_kegiatan)}</span><span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset ${kelasStatus}">${labelStatus}</span></div><div class="text-sm font-normal text-gray-500 mt-0.5">${esc(namaLokasi ?? 'Belum diatur')}</div></div>`,
            html: `
                <dl class="px-6 py-2">
                    ${baris('calendar', 'Tanggal', esc(tanggal))}
                    ${baris('clock', 'Waktu', `${esc(formatJam(j.jam_mulai))} – ${esc(formatJam(j.jam_selesai))} WIB`)}
                    ${baris(j.jenis_jadwal === 'sekolah' ? 'home' : 'user', jenisLabel, esc(namaLokasi ?? 'Belum diatur'))}
                    ${baris('users', 'Instruktur', daftarChip(j.instruktur_nama))}
                    ${baris('book-open', 'Materi', daftarChip(j.materi_nama))}
                </dl>
                <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2 px-6 py-4 border-t border-gray-100 bg-gray-50">
                    <div class="flex gap-1">
                        ${j.status !== 'dibatalkan' ? `
                        <button type="button" onclick="batalkanJadwal(${id})"
                                class="px-3 py-2 rounded-lg text-sm text-amber-700 hover:bg-amber-50">Batalkan sesi</button>` : ''}
                        <button type="button" onclick="deleteJadwal(${id})"
                                class="px-3 py-2 rounded-lg text-sm text-red-600 hover:bg-red-50">Hapus</button>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" onclick="openEditModal(${id})"
                                class="flex-1 sm:flex-none px-4 py-2 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-sm text-gray-700">Edit</button>
                        <a href="${window.INTERNAL_BASE}/absensi/jadwal/${id}"
                           class="flex-1 sm:flex-none text-center px-4 py-2 rounded-lg bg-gray-900 hover:bg-gray-800 text-sm font-medium text-white">Lihat absensi</a>
                    </div>
                </div>`,
            showConfirmButton: false,
            showCloseButton: true,
            width: '100%',
            padding: 0,
            customClass: {
                popup: 'max-w-lg rounded-xl !p-0 overflow-hidden',
                title: '!px-6 !pt-5 !pb-4 !m-0 border-b border-gray-100',
                htmlContainer: '!m-0 !p-0 !text-left',
                closeButton: '!text-gray-400 hover:!text-gray-700 focus:!shadow-none',
            },
            didOpen: () => feather.replace(),
        });
    }
</script>

<script>
    /** Konfirmasi memakai helper global (resources/js/konfirmasi.js); mengembalikan janji berisi { isConfirmed }. */
    function konfirmasi(judul, teks, tombol, bahaya = false) {
        return mintaKonfirmasi({ judul, teks, tombol, jenis: bahaya ? 'bahaya' : 'peringatan' })
            .then((isConfirmed) => ({ isConfirmed }));
    }

    function kirimForm(action, method) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = action;
        form.innerHTML = `
            <input type="hidden" name="_token" value="{{ csrf_token() }}">
            <input type="hidden" name="_method" value="${method}">`;
        document.body.appendChild(form);
        form.submit();
    }

    function batalkanJadwal(id) {
        if (!id || id === 'undefined') {
            Swal.fire('Error', 'ID jadwal tidak ditemukan', 'error');
            return;
        }
        konfirmasi('Batalkan sesi ini?',
            'Dipakai untuk libur atau acara sekolah. Jadwal tidak dihapus; statusnya menjadi dibatalkan dan tidak dihitung untuk gaji.',
            'Ya, batalkan sesi'
        ).then((r) => { if (r.isConfirmed) kirimForm(`${window.INTERNAL_BASE}/jadwal/${id}/batalkan`, 'PATCH'); });
    }

    function deleteJadwal(id) {
        if (!id || id === 'undefined') {
            Swal.fire('Error', 'ID jadwal tidak ditemukan', 'error');
            return;
        }
        konfirmasi('Hapus jadwal ini?',
            'Jadwal beserta absensi peserta dan absensi instruktur (dasar gaji) dihapus permanen dan tidak bisa dikembalikan. Untuk libur, gunakan "Batalkan sesi".',
            'Ya, hapus permanen', true
        ).then((r) => { if (r.isConfirmed) kirimForm(`${window.INTERNAL_BASE}/jadwal/${id}`, 'DELETE'); });
    }
</script>

<script>

    // ---------- komponen kecil form ----------
    const KELAS_INPUT = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-gray-500 focus:ring-2 focus:ring-gray-200 focus:outline-none';
    const label = (teks, wajib = false, untuk = '') =>
        `<label ${untuk ? `for="${untuk}"` : ''} class="block mb-1.5 text-sm font-medium text-gray-700">${teks}${wajib ? ' <span class="text-red-500">*</span>' : ''}</label>`;
    const bagian = (judul, isi, keterangan = '') => `
        <section class="px-6 py-5 border-b border-gray-100 last:border-b-0">
            <div class="mb-4">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">${judul}</h3>
                ${keterangan ? `<p class="text-xs text-gray-400 mt-0.5">${keterangan}</p>` : ''}
            </div>
            ${isi}
        </section>`;

    /** Tombol pilihan (segmented control) yang mengisi input tersembunyi #idInput */
    function segmen(idInput, nilai, pilihan, saatBerubah = '') {
        const tombol = pilihan.map(([v, teks, ket]) => `
            <button type="button" data-segmen="${idInput}" data-nilai="${v}"
                    onclick="pilihSegmen('${idInput}', '${v}'); ${saatBerubah}"
                    class="flex-1 text-left rounded-lg border px-3 py-2 transition ${v === nilai ? 'border-gray-900 bg-gray-900 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'}">
                <span class="block text-sm font-medium">${teks}</span>
                ${ket ? `<span class="block text-xs ${v === nilai ? 'text-gray-300' : 'text-gray-500'}" data-ket>${ket}</span>` : ''}
            </button>`).join('');

        return `<input type="hidden" id="${idInput}" value="${nilai}">
                <div class="flex flex-col sm:flex-row gap-2" role="radiogroup">${tombol}</div>`;
    }

    function pilihSegmen(idInput, nilai) {
        document.getElementById(idInput).value = nilai;
        document.querySelectorAll(`[data-segmen="${idInput}"]`).forEach((btn) => {
            const aktif = btn.dataset.nilai === nilai;
            btn.setAttribute('aria-checked', aktif);
            btn.classList.toggle('border-gray-900', aktif);
            btn.classList.toggle('bg-gray-900', aktif);
            btn.classList.toggle('text-white', aktif);
            btn.classList.toggle('border-gray-300', !aktif);
            btn.classList.toggle('bg-white', !aktif);
            btn.classList.toggle('text-gray-700', !aktif);
            btn.querySelector('[data-ket]')?.classList.toggle('text-gray-300', aktif);
            btn.querySelector('[data-ket]')?.classList.toggle('text-gray-500', !aktif);
        });
    }

    /** Daftar kotak centang (pengganti multi-select yang butuh Ctrl+klik) */
    function daftarCentang(id, opsi, terpilih) {
        const item = opsi.map((o) => `
            <label class="pilihan-centang flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm cursor-pointer hover:bg-gray-50 has-[:checked]:border-gray-900 has-[:checked]:bg-gray-50"
                   ${o.cabang !== undefined ? `data-cabang="${o.cabang ?? ''}"` : ''}>
                <input type="checkbox" name="${id}" value="${o.id}" class="rounded border-gray-300 text-gray-900 focus:ring-gray-400"
                       onchange="perbaruiJumlah('${id}')" ${terpilih.includes(o.id) ? 'checked' : ''}>
                <span class="truncate">${o.nama}</span>
            </label>`).join('');

        return `<div id="${id}" class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-44 overflow-y-auto pr-1">${item}</div>`;
    }

    function nilaiCentang(id) {
        return [...document.querySelectorAll(`#${id} input[type=checkbox]:checked`)].map((c) => c.value);
    }

    function perbaruiJumlah(id) {
        const el = document.getElementById(`jumlah_${id}`);
        if (el) el.textContent = `${nilaiCentang(id).length} dipilih`;
    }

    const dataInstruktur = @json($instrukturs->map(fn ($i) => ['id' => $i->id, 'nama' => $i->name, 'cabang' => $i->cabang_id])->values());
    const dataMateri = @json($materis->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama_materi])->values());

    function jadwalForm(data = {}, modeEdit = false) {
        const jenis = data.jenis_jadwal ?? 'sekolah';
        const instrukturTerpilih = (data.instrukturs ?? []).map(Number);
        const materiTerpilih = (data.materis ?? []).map(Number);

        const penjadwalan = modeEdit ? '' : bagian('Penjadwalan', `
            ${segmen('mode_penjadwalan', 'single', [
                ['single', 'Satu kali', 'Satu sesi pada tanggal tertentu'],
                ['bulanan', 'Berulang · bulanan', 'Setiap minggu dalam satu bulan'],
                ['semester', 'Berulang · semester', 'Setiap minggu selama satu semester'],
            ], 'toggleRecurring(this.dataset.nilai)')}
        `);

        const tempat = bagian('Tempat', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    @if(in_array(auth()->user()->role, ['superadmin', 'sekretaris']))
                    ${label('Cabang', true, 'cabang_id')}
                    <select id="cabang_id" class="${KELAS_INPUT}" onchange="filterFormMasterData(this.value)">
                        <option value="">Pilih cabang</option>
                        @foreach($cabangs as $cb)
                        <option value="{{ $cb->id }}" ${data.cabang_id == {{ $cb->id }} ? 'selected' : ''}>{{ $cb->nama_cabang }} ({{ $cb->kode_cabang }})</option>
                        @endforeach
                    </select>
                    @else
                    ${label('Cabang')}
                    <input type="hidden" id="cabang_id" value="{{ auth()->user()->cabang_id }}">
                    <div class="${KELAS_INPUT} bg-gray-50 text-gray-600">{{ auth()->user()->cabang?->nama_cabang ?? '-' }}</div>
                    @endif
                </div>
                <div>
                    ${label('Jenis jadwal', true)}
                    ${segmen('jenis_jadwal', jenis, [['sekolah', 'Sekolah'], ['home_private', 'Home private']], 'toggleJenis(this.dataset.nilai)')}
                </div>
                <div id="sekolahField" class="sm:col-span-2" style="${jenis === 'sekolah' ? '' : 'display:none'}">
                    ${label('Sekolah', true, 'sekolah_id')}
                    <select id="sekolah_id" class="${KELAS_INPUT}">
                        @foreach($sekolahs as $s)
                        <option value="{{ $s->id }}" data-cabang="{{ $s->cabang_id }}" ${data.sekolah_id == {{ $s->id }} ? 'selected' : ''}>{{ $s->nama_sekolah }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="homePrivateField" class="sm:col-span-2" style="${jenis === 'home_private' ? '' : 'display:none'}">
                    ${label('Peserta home private', true, 'home_private_id')}
                    <select id="home_private_id" class="${KELAS_INPUT}">
                        @foreach($homePrivates as $hp)
                        <option value="{{ $hp->id }}" data-cabang="{{ $hp->cabang_id }}" ${data.home_private_id == {{ $hp->id }} ? 'selected' : ''}>{{ $hp->nama_kegiatan }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    ${label('Nama kegiatan', true, 'nama_kegiatan')}
                    <input id="nama_kegiatan" class="${KELAS_INPUT}" maxlength="255" placeholder="mis. Ekstrakurikuler Robotik Kelas 7"
                           value="${(data.nama_kegiatan ?? '').replace(/"/g, '&quot;')}">
                </div>
            </div>
        `);

        const waktu = bagian('Waktu', `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <span id="labelTanggalMulai">${label('Tanggal', true, 'tanggal_mulai')}</span>
                    <input type="date" id="tanggal_mulai" class="${KELAS_INPUT}" value="${data.tanggal_mulai ?? ''}">
                </div>
                <div>
                    <span id="labelTanggalSelesai">${label('Tanggal selesai', true, 'tanggal_selesai')}</span>
                    <input type="date" id="tanggal_selesai" class="${KELAS_INPUT}" value="${data.tanggal_selesai ?? ''}">
                </div>
                <div id="hariField" style="display:none">
                    ${label('Setiap hari', true, 'hari')}
                    <select id="hari" class="${KELAS_INPUT}">
                        ${['senin','selasa','rabu','kamis','jumat','sabtu','minggu'].map((h) =>
                            `<option value="${h}" ${data.hari === h ? 'selected' : ''}>${h.charAt(0).toUpperCase() + h.slice(1)}</option>`).join('')}
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:col-span-2">
                    <div>
                        ${label('Jam mulai', true, 'jam_mulai')}
                        <input type="time" id="jam_mulai" class="${KELAS_INPUT}" value="${(data.jam_mulai ?? '').slice(0, 5)}">
                    </div>
                    <div>
                        ${label('Jam selesai', true, 'jam_selesai')}
                        <input type="time" id="jam_selesai" class="${KELAS_INPUT}" value="${(data.jam_selesai ?? '').slice(0, 5)}">
                    </div>
                </div>
                <div id="skipDatesField" class="sm:col-span-2" style="display:none">
                    ${label('Tanggal dilewati', false, 'skip_dates')}
                    <textarea id="skip_dates" rows="2" class="${KELAS_INPUT}"
                              placeholder="Satu tanggal per baris, mis.&#10;2026-09-17"></textarea>
                    <p class="text-xs text-gray-500 mt-1">Libur atau acara sekolah; tidak dibuatkan sesi.</p>
                </div>
            </div>
        `);

        const pengajar = bagian('Pengajar & materi', `
            <div class="space-y-4">
                <div>
                    <div class="flex items-baseline justify-between">
                        ${label('Instruktur', true)}
                        <span id="jumlah_instrukturs" class="text-xs text-gray-500">${instrukturTerpilih.length} dipilih</span>
                    </div>
                    ${daftarCentang('instrukturs', dataInstruktur, instrukturTerpilih)}
                    <p class="text-xs text-gray-500 mt-1.5">Minimal 1. Pilih lebih dari satu bila mengajar bersama.</p>
                </div>
                <div>
                    <div class="flex items-baseline justify-between">
                        ${label('Materi')}
                        <span id="jumlah_materis" class="text-xs text-gray-500">${materiTerpilih.length} dipilih</span>
                    </div>
                    ${daftarCentang('materis', dataMateri, materiTerpilih)}
                    <p class="text-xs text-gray-500 mt-1.5">Maksimal 2 materi.</p>
                </div>
                <div class="sm:w-1/2">
                    ${label('Status')}
                    ${segmen('status', data.status === 'nonaktif' ? 'nonaktif' : 'aktif', [['aktif', 'Aktif'], ['nonaktif', 'Nonaktif']])}
                </div>
            </div>
        `);

        return `
            <input type="hidden" id="csrf" value="{{ csrf_token() }}">
            <div class="max-h-[70vh] overflow-y-auto">
                ${penjadwalan}${tempat}${waktu}${pengajar}
            </div>`;
    }

    /** Dijalankan saat modal terbuka: saring data sesuai cabang & sesuaikan label tanggal. */
    function siapkanFormJadwal() {
        const cb = document.getElementById('cabang_id');
        if (cb) filterFormMasterData(cb.value);
        toggleRecurring(document.getElementById('mode_penjadwalan')?.value ?? 'single');
    }

    function filterFormMasterData(cabangId) {
        const sekolahSelect = document.getElementById('sekolah_id');
        const homePrivateSelect = document.getElementById('home_private_id');

        const saringSelect = (select) => {
            if (!select) return;
            let pertama = null;
            [...select.options].forEach((opt) => {
                const cocok = !cabangId || opt.getAttribute('data-cabang') === String(cabangId);
                opt.hidden = !cocok;
                if (cocok && !pertama) pertama = opt;
            });
            if (pertama && (!select.value || select.selectedOptions[0]?.hidden)) select.value = pertama.value;
        };
        saringSelect(sekolahSelect);
        saringSelect(homePrivateSelect);

        // Instruktur: sembunyikan yang bukan cabang ini (dan lepas centangnya)
        document.querySelectorAll('#instrukturs .pilihan-centang').forEach((el) => {
            const cocok = !cabangId || el.dataset.cabang === String(cabangId);
            el.style.display = cocok ? '' : 'none';
            if (!cocok) el.querySelector('input').checked = false;
        });
        perbaruiJumlah('instrukturs');
    }

    function toggleJenis(val) {
        document.getElementById('sekolahField').style.display = val === 'sekolah' ? '' : 'none';
        document.getElementById('homePrivateField').style.display = val === 'home_private' ? '' : 'none';
    }
</script>

<script>
    function handleSubmit(action, method) {

        const cabang = document.getElementById('cabang_id')?.value;
        const jenis = document.getElementById('jenis_jadwal').value;
        const nama  = document.getElementById('nama_kegiatan').value;

        if (!cabang) {
            Swal.showValidationMessage('Cabang wajib dipilih'); return false;
        }
        const sekolah = document.getElementById('sekolah_id')?.value;
        const homePrivate = document.getElementById('home_private_id')?.value;

        const instrukturs = nilaiCentang('instrukturs');
        if (instrukturs.length === 0) {
            Swal.showValidationMessage('Minimal 1 instruktur harus dipilih'); return false;
        }

        const materis = nilaiCentang('materis');
        if (materis.length > 2) {
            Swal.showValidationMessage('Maksimal 2 materi'); return false;
        }



        if (!nama) {
            Swal.showValidationMessage('Nama kegiatan wajib diisi'); return false;
        }

        const tglMulai = document.getElementById('tanggal_mulai').value;
        const tglSelesai = document.getElementById('tanggal_selesai').value;
        const jamMulai = document.getElementById('jam_mulai').value;
        const jamSelesai = document.getElementById('jam_selesai').value;
        if (!tglMulai || !tglSelesai) {
            Swal.showValidationMessage('Tanggal mulai dan selesai wajib diisi'); return false;
        }
        if (tglSelesai < tglMulai) {
            Swal.showValidationMessage('Tanggal selesai tidak boleh sebelum tanggal mulai'); return false;
        }
        if (!jamMulai || !jamSelesai) {
            Swal.showValidationMessage('Jam mulai dan selesai wajib diisi'); return false;
        }
        if (jamSelesai <= jamMulai) {
            Swal.showValidationMessage('Jam selesai harus setelah jam mulai'); return false;
        }

        if (jenis === 'sekolah' && !sekolah) {
            Swal.showValidationMessage('Sekolah wajib dipilih'); return false;
        }

        if (jenis === 'home_private' && !homePrivate) {
            Swal.showValidationMessage('Home Private wajib dipilih'); return false;
        }

        return submitFormAjax(action, method);
    }

    function submitFormAjax(action, method) {

        const instrukturs = nilaiCentang('instrukturs');
        const materis = nilaiCentang('materis');

        const jenis = document.getElementById('jenis_jadwal').value;

        const formData = new FormData();
        formData.append('_token', document.getElementById('csrf').value);
        if (method !== 'POST') formData.append('_method', method);

        // ===============================
        // FIELD WAJIB
        // ===============================
        const mode = document.getElementById('mode_penjadwalan')?.value ?? 'single';
        formData.append('mode', mode);

        if (mode !== 'single') {
            formData.append('hari', document.getElementById('hari').value);
            const skipDates = document.getElementById('skip_dates')?.value || '';
            formData.append('skip_dates', skipDates);
        }

        const cabangVal = document.getElementById('cabang_id')?.value || '';
        formData.append('cabang_id', cabangVal);
        formData.append('jenis_jadwal', jenis);
        formData.append('nama_kegiatan', document.getElementById('nama_kegiatan').value);
        formData.append('tanggal_mulai', document.getElementById('tanggal_mulai').value);
        formData.append('tanggal_selesai', document.getElementById('tanggal_selesai').value);
        formData.append('jam_mulai', document.getElementById('jam_mulai').value);
        formData.append('jam_selesai', document.getElementById('jam_selesai').value);
        formData.append('status', document.getElementById('status').value);

        // ===============================
        // CONDITIONAL FIELD (INI INTINYA)
        // ===============================
        if (jenis === 'sekolah') {
            formData.append('sekolah_id', document.getElementById('sekolah_id').value);
        }

        if (jenis === 'home_private') {
            formData.append('home_private_id', document.getElementById('home_private_id').value);
        }

        instrukturs.forEach(i => formData.append('instrukturs[]', i));
        materis.forEach(m => formData.append('materis[]', m));

        return fetch(action, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json' }
        })
        .then(async response => {
            if (!response.ok) {
                const data = await response.json();
                return Promise.reject(data);
            }
            window.location.reload();
        })
        .catch(error => {
            console.error('ERROR RESPONSE:', error);
            handleAjaxError(error);
            Swal.hideLoading();
            return false;
        });


    }

    function handleAjaxError(error) {


        let title = 'Gagal Menyimpan Jadwal';
        let message = 'Terjadi kesalahan saat menyimpan jadwal';

        if (error?.errors) {

            if (error.errors.materis) {
                title = 'Batas Materi';
                message = error.errors.materis.join('\n');
            }
            else if (error.errors.instrukturs) {
                title = 'Jadwal Bentrok';
                message = error.errors.instrukturs.join('\n');
            }
            else {
                message = Object.values(error.errors).flat().join('\n');
            }
        }

        Swal.showValidationMessage(message);
    }

    function toggleRecurring(mode) {
        const berulang = mode !== 'single';
        document.getElementById('hariField').style.display = berulang ? '' : 'none';
        document.getElementById('skipDatesField').style.display = berulang ? '' : 'none';
        // satu kali: tanggal sesi; berulang: rentang periode yang diisi sesi tiap minggu
        document.getElementById('labelTanggalMulai').innerHTML = label(berulang ? 'Periode mulai' : 'Tanggal', true, 'tanggal_mulai');
        document.getElementById('labelTanggalSelesai').innerHTML = label(berulang ? 'Periode selesai' : 'Tanggal selesai', true, 'tanggal_selesai');
    }


</script>



