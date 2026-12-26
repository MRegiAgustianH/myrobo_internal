@extends('situs.layout')

@push('kepala')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context' => 'https://schema.org',
    '@type' => 'EducationalOrganization',
    'name' => 'MyRobo School of Robotics',
    'url' => url('/'),
    'logo' => asset('images/situs/logo-myrobo.png'),
    'sameAs' => array_values(array_filter([
        \App\Models\Situs\Pengaturan::ambil('instagram'), \App\Models\Situs\Pengaturan::ambil('tiktok'),
        \App\Models\Situs\Pengaturan::ambil('youtube'), \App\Models\Situs\Pengaturan::ambil('facebook'),
    ])),
    'email' => \App\Models\Situs\Pengaturan::ambil('email'),
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('isi')
    @php $waUrl = \App\Support\KontenSitus::waUrl(); @endphp
    @include('situs.beranda.hero')
    @includeWhen($event->isNotEmpty(), 'situs.partials.kartu-event', ['e' => $event->first(), 'waUrl' => $waUrl])
    @includeWhen($event->isNotEmpty(), 'situs.beranda.event')
    @includeWhen($keunggulan->isNotEmpty(), 'situs.beranda.keunggulan')
    @includeWhen($kursus->isNotEmpty(), 'situs.beranda.kursus')
    @includeWhen($belajar->isNotEmpty(), 'situs.beranda.belajar')
    @includeWhen($metode->isNotEmpty(), 'situs.beranda.metode')
    @includeWhen($prestasi->isNotEmpty(), 'situs.beranda.prestasi')
    @includeWhen($mitra->isNotEmpty(), 'situs.beranda.mitra')
    @includeWhen($lokasi->isNotEmpty(), 'situs.beranda.lokasi')
    @includeWhen($testimoni->isNotEmpty(), 'situs.beranda.testimoni')
    @includeWhen($waUrl, 'situs.partials.cta', ['waUrl' => $waUrl])
    @includeWhen($faq->isNotEmpty(), 'situs.beranda.faq')
@endsection
