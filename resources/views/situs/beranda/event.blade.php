@php
    $utama = $event->first();
    $lain = $event->slice(1);
    $waEvent = fn ($e) => \App\Support\KontenSitus::waUrl(null, __('situs.event.pesan', ['nama' => $e->teks('nama')]));
    $waUtama = $waEvent($utama);
@endphp
<section id="event" class="bagian bg-krem" aria-labelledby="judul-event">
    <div class="wadah">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-event', 'judul' => __('situs.event.judul'), 'nomor' => null, 'sub' => null, 'tautan' => null])

        <article class="kartu p-4 sm:p-6 lg:p-8 [--bayang:theme(colors.langit)] {{ $utama->poster ? 'grid gap-8 lg:gap-14 lg:grid-cols-[minmax(0,28rem)_1fr] items-center' : '' }}">
            @if($utama->poster)
            <img src="{{ Storage::url($utama->poster) }}" alt="Poster {{ $utama->teks('nama') }}"
                 class="w-full max-w-md h-auto rounded-tombol border-2 border-malam rasio-saat-memuat" loading="lazy">
            @endif
            <div class="min-w-0">
                <h3 class="text-malam font-extrabold tracking-[-0.03em] leading-[1.08] text-3xl md:text-5xl text-balance break-words">{{ $utama->teks('nama') }}</h3>
                <p class="mt-3 text-lg font-semibold text-malam">{{ $utama->tanggalTeks() }}</p>
                @if($utama->lokasi)<p class="mt-1 text-lg text-redup break-words">{{ $utama->lokasi }}</p>@endif
                @if($utama->teks('deskripsi'))
                <p class="mt-5 text-lg max-w-2xl whitespace-pre-line break-words">{{ $utama->teks('deskripsi') }}</p>
                @endif
                @if($waUtama)
                @include('situs.partials.tombol', ['url' => $waUtama, 'teks' => __('situs.event.daftar'), 'kelas' => 'mt-7'])
                @endif
            </div>
        </article>

        @if($lain->isNotEmpty())
        <h3 class="mt-14 text-malam font-semibold text-xl md:text-2xl">{{ __('situs.event.lain') }}</h3>
        <ul class="mt-4 border-t-2 border-malam/15">
            @foreach($lain as $e)
            @php $wa = $waEvent($e); @endphp
            <li class="flex flex-wrap items-center justify-between gap-x-8 gap-y-2 py-4 border-b-2 border-malam/15">
                <div class="min-w-0">
                    <p class="font-semibold text-malam text-lg break-words">{{ $e->teks('nama') }}</p>
                    <p class="text-redup break-words">{{ collect([$e->tanggalTeks(), $e->lokasi])->filter()->implode(' · ') }}</p>
                </div>
                @if($wa)
                <a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="{{ __('situs.event.daftar') }}: {{ $e->teks('nama') }}"
                   class="tombol-garis border-malam text-malam hover:bg-malam hover:text-white">{{ __('situs.event.daftar') }}</a>
                @endif
            </li>
            @endforeach
        </ul>
        @endif
    </div>
</section>
