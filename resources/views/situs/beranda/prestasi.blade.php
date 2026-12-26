<section id="prestasi" class="bagian bg-white di-putih" aria-labelledby="judul-prestasi">
    @include('situs.partials.ombak', ['warna' => '#fff'])
    <div class="wadah">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-prestasi', 'judul' => __('situs.bagian.prestasi'), 'topik' => __('situs.bagian.topik.prestasi'), 'nomor' => $nomorBab['prestasi'] ?? null, 'sub' => null, 'tautan' => [situs_route('situs.kompetisi'), __('situs.bagian.prestasi_semua')]])
        <ul class="tumpuk" data-tumpuk>
            @foreach($prestasi as $k)
            <li style="--i: {{ $loop->index }}">
                <article class="berkas berkas--{{ $loop->index % 4 }} {{ $loop->index % 4 > 1 ? 'gelap' : '' }}">
                    <div class="berkas__sisi" aria-hidden="true">
                        <span class="berkas__no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        @if($k->tanggal)<span class="berkas__kode">{{ $k->tanggal->translatedFormat('F Y') }}</span>@endif
                    </div>
                    <div class="berkas__isi">
                        <div class="min-w-0">
                            <h3 class="berkas__judul">{{ $k->teks('nama') }}</h3>
                            <p class="mt-3 font-medium opacity-90">{{ collect([$k->tanggal?->translatedFormat('j F Y'), $k->lokasi])->filter()->implode(' · ') }}</p>
                            @if($k->juara->isNotEmpty())
                            <ul class="mt-6 space-y-3">
                                @foreach($k->juara->take(4) as $j)
                                <li class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    @if($j->peringkat)<span class="label-stiker">{{ $j->peringkat }}</span>@endif
                                    <span class="font-bold">{{ $j->nama }}</span>
                                    @if($j->teks('kategori'))<span class="opacity-90">{{ $j->teks('kategori') }}</span>@endif
                                </li>
                                @endforeach
                            </ul>
                            @elseif($k->teks('deskripsi'))
                            <p class="mt-5 text-lg">{{ \Illuminate\Support\Str::limit($k->teks('deskripsi'), 220) }}</p>
                            @endif
                            <a href="{{ situs_route('situs.kompetisi.show', $k) }}" class="tautan mt-6" aria-label="{{ __('situs.bagian.detail') }}: {{ $k->teks('nama') }}">{{ __('situs.bagian.detail') }}</a>
                        </div>
                        <div class="berkas__foto">
                            @if($k->sampul)<img src="{{ Storage::url($k->sampul) }}" alt="" loading="lazy">
                            @else @include('situs.partials.ganti-foto', ['i' => $loop->index]) @endif
                        </div>
                    </div>
                </article>
            </li>
            @endforeach
        </ul>
    </div>
</section>
