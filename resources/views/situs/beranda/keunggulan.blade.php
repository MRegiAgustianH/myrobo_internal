@php
    // 3 kolom di desktop; khusus 4 isi memakai 4 kolom supaya tidak ada satu kolom sendirian di baris kedua
    $lebarKolom = $keunggulan->count() === 4 ? 'lg:w-[calc(25%-2.25rem)]' : 'lg:w-[calc(33.333%-2rem)]';
@endphp
<section id="keunggulan" class="bg-white" aria-labelledby="judul-keunggulan">
    <div class="wadah py-16 md:py-24">
        <h2 id="judul-keunggulan" class="text-malam font-bold text-3xl md:text-5xl text-center text-balance">{{ __('situs.bagian.keunggulan') }}</h2>
        <ul class="mt-12 flex flex-wrap justify-center gap-x-12 gap-y-12">
            @foreach($keunggulan as $k)
            <li class="w-full sm:w-[calc(50%-1.5rem)] {{ $lebarKolom }} text-center">
                @if($k->gambar)
                <img src="{{ Storage::url($k->gambar) }}" alt="" width="176" height="176" class="mx-auto w-44 h-44 rounded-full object-cover bg-krem" loading="lazy">
                @else
                <span class="mx-auto flex items-center justify-center w-44 h-44 rounded-full bg-krem font-judul font-bold text-7xl text-malam tabular-nums" aria-hidden="true">{{ $loop->iteration }}</span>
                @endif
                <h3 class="mt-6 text-malam text-2xl font-semibold text-balance">{{ $k->teks('judul') }}</h3>
                @if($k->teks('deskripsi'))<p class="mt-2 mx-auto max-w-xs text-redup">{{ $k->teks('deskripsi') }}</p>@endif
            </li>
            @endforeach
        </ul>
    </div>
</section>
