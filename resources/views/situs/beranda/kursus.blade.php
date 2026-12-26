<section id="kursus" class="rak gelap" data-rak aria-labelledby="judul-kursus">
    <div class="rak__panggung">
        <div class="wadah">
            @include('situs.partials.kepala-bagian', ['id' => 'judul-kursus', 'judul' => __('situs.bagian.kursus'), 'topik' => __('situs.bagian.topik.kursus'), 'nomor' => $nomorBab['kursus'] ?? null, 'sub' => null, 'tautan' => [situs_route('situs.kursus'), __('situs.bagian.kursus_semua')]])
        </div>
        {{-- HP dan tanpa gerak: digeser dengan jari. Desktop: bergeser mengikuti gulir --}}
        <div class="rak__jendela" data-rak-jendela>
            <ol class="rak__jalur" data-rak-jalur>
                @foreach($kursus as $k)
                <li class="kupon terang {{ $loop->even ? 'kupon--krem' : '' }}">
                    <div class="kupon__foto">
                        @if($k->gambar)<img src="{{ Storage::url($k->gambar) }}" alt="" loading="lazy">
                        @else @include('situs.partials.ganti-foto', ['i' => $loop->index]) @endif
                        @if($k->usia)<span class="kupon__usia">{{ __('situs.bagian.usia') }} {{ $k->usia }}</span>@endif
                    </div>
                    <div class="kupon__robek" aria-hidden="true"></div>
                    <div class="kupon__isi">
                        <h3>{{ $k->teks('nama') }}</h3>
                        @if($k->teks('deskripsi'))<p class="line-clamp-3 text-redup">{{ $k->teks('deskripsi') }}</p>@endif
                        @if($k->daftarPoin())
                        <ul>@foreach(array_slice($k->daftarPoin(), 0, 3) as $poin)<li><span class="line-clamp-2">{{ $poin }}</span></li>@endforeach</ul>
                        @endif
                        <a href="{{ situs_route('situs.kursus') }}#{{ $k->slug }}" class="tautan mt-auto" aria-label="{{ __('situs.bagian.detail') }}: {{ $k->teks('nama') }}">{{ __('situs.bagian.detail') }}</a>
                    </div>
                </li>
                @endforeach
                @if($waUrl)
                <li class="kupon kupon--ajakan">
                    <h3>{{ str_replace('*', '', \App\Models\Situs\Pengaturan::tampil('penutup_judul')) }}</h3>
                    <img src="{{ asset('images/situs/maskot.webp') }}" alt="" width="440" height="533" loading="lazy">
                    @include('situs.partials.tombol', ['url' => $waUrl, 'teks' => \App\Models\Situs\Pengaturan::tampil('hero_cta')])
                </li>
                @endif
            </ol>
        </div>
        <div class="wadah"><div class="rak__maju" aria-hidden="true"><b data-rak-kini>01</b><span><i data-rak-garis></i></span><b>{{ str_pad($kursus->count(), 2, '0', STR_PAD_LEFT) }}</b></div></div>
    </div>
</section>
