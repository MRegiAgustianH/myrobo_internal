@php
    use App\Models\Situs\Pengaturan;
    use App\Models\Situs\Lokasi;
    $sosial = collect(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'facebook' => 'Facebook'])
        ->filter(fn ($label, $kunci) => Pengaturan::ambil($kunci));
    $lokasi = \Illuminate\Support\Facades\Cache::remember('situs.footer-lokasi', now()->addDay(), fn () => Lokasi::tampil()->limit(4)->get(['nama', 'kota', 'maps_url']));
    $email = Pengaturan::ambil('email');
    $alamat = Pengaturan::ambil('alamat');
@endphp
<footer class="bg-malam pt-12 pb-24 md:pb-12">
    <div class="wadah">
        <div class="bg-krem rounded-kartu p-6 sm:p-10 grid gap-8 md:grid-cols-[1.3fr_1fr_1fr]">
            <div>
                <img src="{{ asset('images/situs/logo-myrobo.png') }}" alt="MyRobo School of Robotics" width="447" height="154" class="h-12 w-auto" loading="lazy">
                @if($alamat)<p class="mt-4 text-redup whitespace-pre-line">{{ $alamat }}</p>@endif
                @if($waUrl)
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="tombol-stiker mt-6">
                    @include('situs.partials.ikon', ['nama' => 'whatsapp'])
                    {{ __('situs.cta.gratis') }}
                </a>
                @endif
            </div>

            @if($sosial->isNotEmpty() || $email)
            <div>
                <h2 class="font-judul text-xl font-semibold text-malam">{{ __('situs.footer.sosial') }}</h2>
                <ul class="mt-3 space-y-1">
                    @foreach($sosial as $kunci => $label)
                    <li>
                        <a href="{{ Pengaturan::ambil($kunci) }}" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-2 min-h-[44px] text-malam font-medium hover:underline underline-offset-4">
                            @include('situs.partials.ikon', ['nama' => $kunci]) {{ $label }}
                        </a>
                    </li>
                    @endforeach
                    @if($email)
                    <li>
                        <a href="mailto:{{ $email }}" class="inline-flex items-center gap-2 min-h-[44px] text-malam font-medium hover:underline underline-offset-4 break-all">
                            @include('situs.partials.ikon', ['nama' => 'email']) {{ $email }}
                        </a>
                    </li>
                    @endif
                </ul>
            </div>
            @endif

            @if($lokasi->isNotEmpty())
            <div>
                <h2 class="font-judul text-xl font-semibold text-malam">{{ __('situs.footer.lokasi') }}</h2>
                <ul class="mt-3 space-y-1">
                    @foreach($lokasi as $l)
                    <li>
                        @if($l->maps_url)
                        <a href="{{ $l->maps_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 min-h-[44px] text-malam font-medium hover:underline underline-offset-4">
                            @include('situs.partials.ikon', ['nama' => 'pin']) {{ $l->nama }}
                        </a>
                        @else
                        <span class="inline-flex items-center gap-2 min-h-[44px] text-malam font-medium">
                            @include('situs.partials.ikon', ['nama' => 'pin']) {{ $l->nama }}
                        </span>
                        @endif
                    </li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm text-kabut">
            <p>© {{ now()->year }} MyRobo School of Robotics</p>
            <a href="{{ route('login') }}" class="inline-flex items-center min-h-[44px] hover:text-white underline-offset-4 hover:underline">{{ __('situs.footer.internal') }}</a>
        </div>
    </div>
</footer>
