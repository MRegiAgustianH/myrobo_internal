@php
    use App\Models\Situs\Pengaturan;
    use App\Models\Situs\Lokasi;
    $sosial = collect(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'facebook' => 'Facebook'])
        ->filter(fn ($label, $kunci) => Pengaturan::ambil($kunci));
    $lokasi = \Illuminate\Support\Facades\Cache::remember('situs.footer-lokasi', now()->addDay(), fn () => Lokasi::tampil()->limit(4)->get(['nama', 'kota', 'maps_url']));
    $email = Pengaturan::ambil('email');
    $alamat = Pengaturan::ambil('alamat');
@endphp
<footer class="bg-malam text-white border-t-2 border-krem/20 pt-14 md:pt-20 overflow-hidden">
    <div class="wadah">
        <div class="grid gap-10 md:grid-cols-[1.6fr_1fr_1fr]">
            <div>
                {{-- logo ungu tidak terbaca di atas biru tua, jadi diberi alas putih --}}
                <span class="inline-block bg-white rounded-tombol px-4 py-3">
                    <img src="{{ asset('images/situs/logo-myrobo.png') }}" alt="MyRobo School of Robotics" width="447" height="154" class="h-11 w-auto" loading="lazy">
                </span>
                @if($alamat)<p class="mt-5 text-kabut whitespace-pre-line max-w-sm">{{ $alamat }}</p>@endif
                @if($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="tombol-stiker mt-6 md:hidden">
                    @include('situs.partials.ikon', ['nama' => 'whatsapp'])
                    {{ __('situs.cta.gratis') }}
                </a>
                <div data-qr="{{ $waUrl }}" hidden class="mt-8">
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="hidden md:inline-flex items-center gap-5 rounded-kartu">
                        <span data-qr-gambar class="block w-36 shrink-0 bg-white rounded-tombol overflow-hidden"></span>
                        <span class="font-judul text-2xl font-semibold text-krem max-w-[12rem] text-balance">{{ __('situs.footer.qr') }}</span>
                    </a>
                </div>
                @endif
            </div>

            @if($sosial->isNotEmpty() || $email)
            <div>
                <h2 class="font-judul text-xl font-semibold text-krem">{{ __('situs.footer.sosial') }}</h2>
                <ul class="mt-3 space-y-1">
                    @foreach($sosial as $kunci => $label)
                    <li>
                        <a href="{{ Pengaturan::ambil($kunci) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 min-h-[44px] text-krem font-medium hover:underline underline-offset-4">
                            @include('situs.partials.ikon', ['nama' => $kunci]) {{ $label }}
                        </a>
                    </li>
                    @endforeach
                    @if($email)
                    <li>
                        <a href="mailto:{{ $email }}" class="inline-flex items-center gap-2 min-h-[44px] text-krem font-medium hover:underline underline-offset-4 break-all">
                            @include('situs.partials.ikon', ['nama' => 'email']) {{ $email }}
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif

            @if($lokasi->isNotEmpty())
            <div>
                <h2 class="font-judul text-xl font-semibold text-krem">{{ __('situs.footer.lokasi') }}</h2>
                <ul class="mt-3 space-y-1">
                    @foreach($lokasi as $l)
                    <li>
                        @if($l->maps_url)
                        <a href="{{ $l->maps_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 min-h-[44px] text-krem font-medium hover:underline underline-offset-4">
                            @include('situs.partials.ikon', ['nama' => 'pin']) {{ $l->nama }}
                        </a>
                        @else
                        <span class="inline-flex items-center gap-2 min-h-[44px] text-krem font-medium">
                            @include('situs.partials.ikon', ['nama' => 'pin']) {{ $l->nama }}
                        </span>
                        @endif
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <p class="mt-12 text-sm text-kabut">© {{ now()->year }} MyRobo School of Robotics</p>

        @include('situs.partials.wordmark', ['kelas' => 'block w-full mt-8'])
    </div>
</footer>
