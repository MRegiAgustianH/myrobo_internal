@extends('layouts.app')

@section('header')
Dashboard Bendahara
@endsection

@section('content')

<x-filter-periode :periode="$periode" :pilihan-tahun="$pilihanTahun" />

{{-- ================= RINGKASAN KEUANGAN ================= --}}
<x-finance-summary :uang-masuk="$uangMasuk" :uang-keluar="$uangKeluar" :saldo="$saldo" :periode="$periode->label()" />

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6 mb-8">
    <x-grafik class="lg:col-span-2" :judul="'Arus kas · ' . $periode->judulTren()"
        :label="$grafikKas['label']" format="rupiah"
        :seri="[['nama' => 'Kas masuk', 'data' => $grafikKas['masuk']], ['nama' => 'Kas keluar', 'data' => $grafikKas['keluar']]]" />
    <x-meter-pembayaran :data="$meterBayar" :periode="$periode" />
</div>

{{-- ================= STATUS PEMBAYARAN ================= --}}
<div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6 mb-8">
    <x-stat-card size="lg" label="Belum Lunas" :caption="$periode->label()" :value="$pembayaranBelum" icon="alert-circle"
        :href="route('pembayaran.index') . '?status=belum'" />
    <x-stat-card size="lg" label="Lunas" :caption="$periode->label()" :value="$pembayaranLunas" icon="check-circle"
        :href="route('pembayaran.index') . '?status=lunas'" />
</div>

{{-- ================= QUICK ACCESS ================= --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <x-quick-links title="Keuangan & Pembayaran" icon="credit-card" :links="[
        'Arus Kas (Cashflow)' => route('keuangan.cashflow'),
        'Pembayaran' => route('pembayaran.index'),
        'Cetak Invoice' => route('pembayaran.invoice.form'),
        'Rekap Pembayaran' => route('pembayaran.rekap'),
        'Pengeluaran' => route('keuangan.index'),
    ]" />
</div>

@endsection
