<section class="penutup" aria-labelledby="judul-cta">
    <div class="wadah relative">
        <div class="penutup__kartu kartu di-putih" data-penutup>
            <div class="penutup__maskot" aria-hidden="true">
                <img src="{{ asset('images/situs/maskot.webp') }}" alt="" width="440" height="533" loading="lazy" class="w-full h-auto" data-intip>
            </div>
            <h2 id="judul-cta" class="penutup__judul">{!! preg_replace('/\*(.+?)\*/', '<em>$1</em>', e(\App\Models\Situs\Pengaturan::tampil('penutup_judul'))) !!}</h2>
            <p class="text-lg text-redup max-w-[34em]">{{ \App\Models\Situs\Pengaturan::tampil('penutup_teks') }}</p>
            @include('situs.partials.tombol', ['url' => $waUrl, 'teks' => \App\Models\Situs\Pengaturan::tampil('hero_cta')])
        </div>
    </div>
</section>
