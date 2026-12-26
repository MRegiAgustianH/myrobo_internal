@php $n = $metode->count(); @endphp
<section id="metode" class="bagian bg-kertas" aria-labelledby="judul-metode">
    <div class="wadah">
        @include('situs.partials.kepala-bagian', ['id' => 'judul-metode', 'judul' => __('situs.bagian.metode'), 'topik' => __('situs.bagian.topik.metode'), 'nomor' => $nomorBab['metode'] ?? null, 'sub' => null, 'tautan' => null])
        <div class="langkah" data-langkah>
            {{-- dek foto di kiri hanya untuk layar lebar dengan gerak; selain itu foto ada di tiap langkah --}}
            <div class="langkah__dek" aria-hidden="true">
                <div class="langkah__dek-isi kartu">
                    @foreach($metode as $m)
                    <div class="cetak">
                        <div class="cetak__foto">
                            @if($m->gambar)<img src="{{ Storage::url($m->gambar) }}" alt="" loading="lazy">
                            @else @include('situs.partials.ganti-foto', ['i' => $loop->index]) @endif
                        </div>
                        <div class="cetak__kaki">
                            <span class="flex items-baseline gap-3 min-w-0"><span class="cetak__no">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="truncate">{{ $m->teks('judul') }}</span></span>
                            <span class="cetak__garis">@for($i = 1; $i <= $n; $i++)<i class="{{ $i <= $loop->iteration ? 'isi' : '' }}"></i>@endfor</span>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            <ol class="langkah__daftar">
                @foreach($metode as $m)
                <li class="langkah__kartu kartu">
                    <p class="langkah__kepala">{{ __('situs.bagian.langkah') }} {{ $loop->iteration }} / {{ $n }}</p>
                    @if($m->gambar)<div class="langkah__foto"><img src="{{ Storage::url($m->gambar) }}" alt="" class="w-full h-full object-cover" loading="lazy"></div>@endif
                    <h3>{{ $m->teks('judul') }}</h3>
                    @if($m->teks('deskripsi'))<p>{{ $m->teks('deskripsi') }}</p>@endif
                </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
