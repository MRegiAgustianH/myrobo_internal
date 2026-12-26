{{-- Kerangka (skeleton) tiap halaman publik. Isi <template> tidak dirender; kerangka.js menampilkan yang sesuai
     tujuan saat pindah halaman lebih lama dari sekejap. Bentuknya mengikuti halaman aslinya. --}}
@php $halaman = ['beranda', 'kursus', 'kompetisi', 'kompetisi-detail', 'program-sekolah', 'tentang-kami']; @endphp
@foreach($halaman as $h)
<template data-kerangka="{{ $h }}">
    @if($h === 'beranda')
    <div class="tulang-gelap di-bawah-navbar min-h-full bg-gradient-to-b from-malam from-45% to-langit">
        <div class="wadah flex flex-col items-center pt-10 md:pt-14">
            <div class="tulang h-10 md:h-20 w-[85%] max-w-4xl"></div>
            <div class="tulang h-10 md:h-20 w-[65%] max-w-2xl mt-3"></div>
            <div class="tulang h-5 w-[70%] max-w-md mt-7"></div>
            <div class="flex flex-wrap justify-center gap-3 mt-7">
                <div class="tulang h-[52px] w-60"></div>
                <div class="tulang h-[52px] w-44"></div>
            </div>
            <div class="tulang !rounded-[45%_45%_18%_18%] w-44 h-56 lg:w-60 lg:h-80 mt-14"></div>
        </div>
    </div>
    @else
    <div class="tulang-gelap di-bawah-navbar latar-banner">
        <div class="wadah pt-10 pb-12 md:pt-16 md:pb-16">
            @if($h === 'kompetisi-detail')<div class="tulang h-5 w-40 mb-4"></div>@endif
            <div class="tulang h-10 md:h-16 w-[80%] max-w-2xl"></div>
            <div class="tulang h-6 w-[90%] max-w-xl mt-5"></div>
            <div class="tulang h-2 w-40 mt-8"></div>
        </div>
    </div>
    <div class="wadah py-12 md:py-20">
        @if($h === 'kursus')
            @for($i = 0; $i < 2; $i++)
            <div class="grid gap-8 md:grid-cols-2 items-center py-10">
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
                <div class="rounded-kartu overflow-hidden border-2 border-malam/10">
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
                <div class="rounded-kartu bg-krem p-6 md:p-8">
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
            <div class="tulang h-10 w-80 max-w-full mx-auto"></div>
            <div class="flex flex-wrap justify-center gap-12 mt-12">
                @for($i = 0; $i < 3; $i++)
                <div class="w-64 flex flex-col items-center">
                    <div class="tulang !rounded-full w-44 h-44"></div>
                    <div class="tulang h-6 w-[80%] mt-6"></div>
                    <div class="tulang h-4 w-full mt-3"></div>
                </div>
                @endfor
            </div>
        @endif
    </div>
    @endif
</template>
@endforeach
