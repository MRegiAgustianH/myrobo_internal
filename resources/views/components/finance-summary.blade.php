@props([
    'uangMasuk',
    'uangKeluar',
    'saldo',
    'periode',
])

<div {{ $attributes->merge(['class' => 'grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6 mb-8']) }}>
    <x-stat-card size="lg" label="Uang Masuk" :caption="$periode" icon="arrow-down-left"
        :value="'Rp ' . number_format($uangMasuk, 0, ',', '.')" />

    <x-stat-card size="lg" label="Uang Keluar" :caption="$periode" icon="arrow-up-right"
        :value="'Rp ' . number_format($uangKeluar, 0, ',', '.')" />

    <x-stat-card size="lg" label="Saldo Bersih" :caption="$periode" icon="dollar-sign"
        :value="'Rp ' . number_format($saldo, 0, ',', '.')"
        :value-class="$saldo >= 0 ? 'text-gray-900' : 'text-red-600'" />
</div>
