{{-- Gambar banner website dengan pratinjau potongan di laptop dan HP sebelum disimpan --}}
@php $banner = \App\Support\KontenSitus::banner(); @endphp
<section class="bg-white rounded-xl border border-gray-200 shadow-sm p-5 space-y-4" aria-labelledby="judul-banner"
         x-data="{
            asli: @js($banner['kecil']), bawaan: @js($banner['bawaan']), url: null, kembali: false, kecil: false,
            pilih(e) {
                if (this.url) URL.revokeObjectURL(this.url);
                const f = e.target.files[0];
                this.url = f ? URL.createObjectURL(f) : null;
                this.kecil = false;
                if (f) this.kembali = false;
            },
         }">
    <div>
        <h2 id="judul-banner" class="font-semibold text-gray-900 text-base">Gambar banner</h2>
        <p class="text-gray-700 mt-1">Dipakai di beranda, di Tentang Kami, dan sebagai latar buram di kepala tiap halaman.
            Ukuran ideal 1920 × 960 piksel, minimal 1200 × 600. Tepi gambar bisa terpotong, jadi letakkan logo atau tulisan penting di tengah.</p>
    </div>

    <div x-show="!kembali" class="flex flex-wrap items-end gap-4">
        {{-- gambar dipotong 2:1 dulu seperti saat disimpan, baru dipotong seukuran bingkai; logo banner bawaan ada di 40% lebar --}}
        @foreach(['Di laptop' => ['w-full max-w-md', '1080 / 353', 'w-full top-1/2'], 'Di HP' => ['w-44', '339 / 238', 'h-full top-0']] as $layar => [$lebar, $rasio, $letak])
        <figure class="{{ $lebar }}">
            <div class="relative overflow-hidden rounded-lg border border-gray-200" style="aspect-ratio: {{ $rasio }}">
                <img src="{{ $banner['kecil'] }}" :src="url || asli" alt="Pratinjau banner {{ strtolower($layar) }}"
                     @load="kecil = !!url && ($el.naturalWidth < 1200 || $el.naturalHeight < 600)"
                     class="absolute left-1/2 max-w-none object-cover {{ $letak }}"
                     style="aspect-ratio: 2"
                     :style="{ transform: `translate(${(url || !bawaan || {{ $loop->first ? 'true' : 'false' }}) ? -50 : -40}%, {{ $loop->first ? '-50%' : '0' }})` }">
            </div>
            <figcaption class="text-xs text-gray-600 mt-1">{{ $layar }}</figcaption>
        </figure>
        @endforeach
    </div>
    <p x-show="url && !kecil" x-cloak class="text-gray-700">Ini baru pratinjau. Klik Simpan pengaturan supaya tampil di website.</p>
    <p x-show="kecil" x-cloak role="alert" class="text-red-700">Gambar ini terlalu kecil. Pilih gambar minimal 1200 × 600 piksel.</p>

    <input type="file" name="banner" accept="image/jpeg,image/png,image/webp" aria-label="Unggah gambar banner" @change="pilih($event)" class="block w-full text-sm text-gray-700">

    @unless($banner['bawaan'])
    <label x-show="!url" class="flex items-center gap-2 text-gray-800">
        <input type="checkbox" name="hapus_banner" value="1" x-model="kembali" class="rounded border-gray-300"> Kembali ke banner bawaan
    </label>
    <p x-show="kembali" x-cloak class="text-gray-700">Banner unggahan akan dihapus setelah Anda klik Simpan pengaturan.</p>
    @endunless
</section>
