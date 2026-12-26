{{-- Pemberitahuan event terdekat di pojok. Tersembunyi sampai kartu-event.js menampilkannya.
     Di HP berada di atas tombol WhatsApp melayang. --}}
<aside data-kartu-event="{{ $e->id }}-{{ $e->tanggal_mulai->format('Ymd') }}" aria-label="{{ __('situs.event.judul') }}" hidden
       class="kartu-event fixed z-40 left-4 md:left-6 {{ $waUrl ? 'bottom-24' : 'bottom-4' }} md:bottom-6 w-[min(21rem,calc(100vw-2rem))] rounded-kartu border-2 border-malam bg-white">
    <div class="flex items-center">
        <a href="#event" class="group flex flex-1 min-w-0 items-center gap-3 p-3">
            @if($e->poster)
            <img src="{{ Storage::url($e->poster) }}" alt="" class="w-14 h-[4.5rem] shrink-0 object-cover rounded-[8px]" loading="lazy">
            @endif
            <span class="min-w-0">
                <span class="block font-semibold text-malam leading-snug line-clamp-2 break-words">{{ $e->teks('nama') }}</span>
                <span class="block text-sm text-redup">{{ $e->tanggalTeks() }}</span>
                <span class="block mt-1 text-sm font-semibold text-malam underline underline-offset-4 group-hover:no-underline">{{ __('situs.event.lihat') }}</span>
            </span>
        </a>
        <button type="button" data-tutup aria-label="{{ __('situs.event.tutup') }}"
                class="self-start shrink-0 grid place-items-center w-11 h-11 text-malam rounded-tombol hover:bg-krem">
            <svg viewBox="0 0 24 24" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
        </button>
    </div>
</aside>
