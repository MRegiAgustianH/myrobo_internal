{{-- Kerangka (skeleton) tiap halaman publik. Isi <template> tidak dirender; kerangka.js menampilkan yang sesuai
     tujuan saat pindah halaman lebih lama dari sekejap. Bentuknya mengikuti halaman aslinya. --}}
@php $halaman = ['beranda', 'kursus', 'kompetisi', 'kompetisi-detail', 'program-sekolah', 'tentang-kami']; @endphp
@foreach($halaman as $h)
<template data-kerangka="{{ $h }}">
    @if($h === 'beranda')
    <div class="hero__poster flex flex-col justify-center gap-6 min-h-full pt-24 pb-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="tulang h-24 md:h-44 w-full md:w-[52%]"></div>
            <div class="tulang h-14 w-56"></div>
        </div>
        <div class="tulang !rounded-[20px] w-full h-[34vh] md:h-[46vh]"></div>
        <div class="tulang h-7 w-64"></div>
    </div>
    @else
    <div class="di-bawah-navbar">
        <div class="wadah pt-3 pb-6">
        <div class="kepala-halaman latar-banner tulang-gelap">
            @if($h === 'kompetisi-detail')<div class="tulang h-5 w-40 mb-4"></div>@endif
            <div class="tulang h-10 md:h-16 w-[80%] max-w-2xl"></div>
            <div class="tulang h-6 w-[90%] max-w-xl mt-5"></div>
        </div>
        </div>
    </div>
    <div class="wadah py-12 md:py-20">
        @if($h === 'kursus')
            @for($i = 0; $i < 2; $i++)
            <div class="kartu grid gap-8 md:grid-cols-2 items-center p-6 md:p-10 mb-10">
                <div>
                    <div class="tulang h-8 w-28"></div>
                    <div class="tulang h-9 w-64 max-w-full mt-4"></div>
                    <div class="tulang h-5 w-32 mt-4"></div>
                    <div class="tulang h-4 w-full mt-6"></div>
                    <div class="tulang h-4 w-[90%] mt-3"></div>
                    <div class="tulang h-4 w-[60%] mt-3"></div>
                </div>
                <div class="tulang w-full aspect-[4/3]"></div>
            </div>
            @endfor
        @elseif($h === 'kompetisi')
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @for($i = 0; $i < 6; $i++)
                <div class="kartu overflow-hidden">
                    <div class="tulang !rounded-none w-full aspect-[4/3]"></div>
                    <div class="p-5">
                        <div class="tulang h-6 w-[80%]"></div>
                        <div class="tulang h-4 w-[55%] mt-3"></div>
                    </div>
                </div>
                @endfor
            </div>
        @elseif($h === 'kompetisi-detail')
            <div class="grid gap-12 lg:grid-cols-[1.4fr_1fr] items-start">
                <div>
                    <div class="tulang w-full aspect-[4/3]"></div>
                    <div class="tulang h-4 w-full mt-8"></div>
                    <div class="tulang h-4 w-[85%] mt-3"></div>
                </div>
                <div class="kartu p-6 md:p-8">
                    <div class="tulang h-8 w-40"></div>
                    @for($i = 0; $i < 3; $i++)
                    <div class="flex items-center gap-4 mt-6">
                        <div class="tulang w-16 h-16 shrink-0"></div>
                        <div class="flex-1"><div class="tulang h-5 w-[80%]"></div><div class="tulang h-4 w-[50%] mt-2"></div></div>
                    </div>
                    @endfor
                </div>
            </div>
        @elseif($h === 'program-sekolah')
            <div class="tulang h-12 w-56 -mt-2 md:-mt-10"></div>
            <div class="tulang h-10 w-72 max-w-full mt-16"></div>
            <div class="grid gap-8 md:grid-cols-3 mt-10">
                @for($i = 0; $i < 3; $i++)
                <div>
                    <div class="tulang !rounded-full w-11 h-11"></div>
                    <div class="tulang h-6 w-[60%] mt-5"></div>
                    <div class="tulang h-4 w-[90%] mt-3"></div>
                </div>
                @endfor
            </div>
        @else
            <div class="tulang w-full aspect-[2/1]"></div>
        @endif
    </div>
    @endif
</template>
@endforeach
