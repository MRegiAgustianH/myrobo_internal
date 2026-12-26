<section class="pernyataan" aria-label="{{ __('situs.bagian.tentang') }}">
    <div class="wadah">
        <p class="pernyataan__teks" data-tinta>{{ \App\Models\Situs\Pengaturan::tampil('tentang') }}</p>
        <div class="mt-8 md:mt-12 pt-4 border-t-2 border-malam/15">
            <a href="{{ situs_route('situs.tentang') }}" class="tautan">{{ __('situs.bagian.tentang') }}</a>
        </div>
    </div>
    <div class="arus" data-arus aria-hidden="true">
        <svg viewBox="0 0 1440 220" preserveAspectRatio="none" focusable="false">
            <path d="M-40 120C180 34 340 42 540 112S920 176 1140 88 1320 44 1480 96V230H-40Z" fill="#FBF6E8"/>
            <path class="arus__garis" pathLength="1" d="M-40 120C180 34 340 42 540 112S920 176 1140 88 1320 44 1480 96" stroke="#F6E7BC" stroke-width="28"/>
            <path class="arus__garis" pathLength="1" d="M-40 120C180 34 340 42 540 112S920 176 1140 88 1320 44 1480 96" stroke="#186FB1" stroke-width="7" data-jalur/>
            <path class="arus__garis" pathLength="1" d="M-40 150C180 64 340 72 540 142S920 196 1140 118 1320 74 1480 126" stroke="#0AC4E0" stroke-width="2.5"/>
        </svg>
        <img class="arus__maskot" src="{{ asset('images/situs/maskot.webp') }}" alt="" width="440" height="533" loading="lazy">
    </div>
</section>
