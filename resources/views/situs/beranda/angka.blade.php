<section id="angka" class="bg-krem" aria-labelledby="judul-angka">
    <div class="wadah py-10 md:py-14">
        <h2 id="judul-angka" class="sr-only">{{ __('situs.bagian.angka') }}</h2>
        <dl class="grid grid-cols-2 md:grid-flow-col md:auto-cols-fr gap-y-8 divide-malam/20 md:divide-x">
            @foreach($angka as $a)
            <div class="px-2 md:px-6 text-center flex flex-col-reverse" data-pulau="angka" data-props='@json(['nilai' => $a->nilai])'>
                <dt class="mt-1 text-redup font-medium">{{ $a->teks('label') }}</dt>
                <dd class="font-judul font-bold text-malam text-5xl md:text-6xl tabular-nums" data-angka-nilai>{{ $a->nilai }}{{ $a->akhiran }}</dd>
            </div>
            @endforeach
        </dl>
    </div>
</section>
