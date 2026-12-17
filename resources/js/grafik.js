/**
 * Chart dashboard. Setiap <canvas data-grafik='{...}'> dirender otomatis.
 *
 * Format config (dibuat oleh komponen <x-grafik>):
 *   { jenis: 'bar' | 'barH' | 'line', label: [...], format: 'rupiah' | 'persen' | 'angka',
 *     seri: [{ nama, data: [...] }], max?: number }
 */
import {
    Chart, BarController, BarElement, LineController, LineElement, PointElement,
    CategoryScale, LinearScale, Tooltip, Legend,
} from 'chart.js';

Chart.register(BarController, BarElement, LineController, LineElement, PointElement, CategoryScale, LinearScale, Tooltip, Legend);

// Urutan warna tetap (divalidasi untuk buta warna): seri 1 biru, seri 2 oranye.
const WARNA_SERI = ['#257de0', '#f47230'];
const TEKS = '#374151';
const TEKS_LEMAH = '#6b7280';
const GRID = '#eef0f3';

Chart.defaults.font.family = 'Figtree, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.color = TEKS_LEMAH;

const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const ringkas = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const angka = new Intl.NumberFormat('id-ID');

const formatter = {
    rupiah: { panjang: (v) => rupiah.format(v), sumbu: (v) => 'Rp ' + ringkas.format(v) },
    persen: { panjang: (v) => `${angka.format(v)}%`, sumbu: (v) => `${v}%` },
    angka:  { panjang: (v) => angka.format(v), sumbu: (v) => angka.format(v) },
};

function buatGrafik(canvas) {
    const cfg = JSON.parse(canvas.dataset.grafik);
    const fmt = formatter[cfg.format] ?? formatter.angka;
    const horizontal = cfg.jenis === 'barH';
    const garis = cfg.jenis === 'line';
    const banyakSeri = cfg.seri.length > 1;

    const datasets = cfg.seri.map((seri, i) => {
        const warna = WARNA_SERI[i] ?? WARNA_SERI[0];
        return garis
            ? {
                label: seri.nama, data: seri.data,
                borderColor: warna, backgroundColor: warna,
                borderWidth: 2, tension: 0.25, spanGaps: false,
                pointRadius: 4, pointHoverRadius: 6,
                pointBorderColor: '#ffffff', pointBorderWidth: 2,
            }
            : {
                label: seri.nama, data: seri.data,
                backgroundColor: warna,
                borderRadius: 4, borderSkipped: 'start',
                // celah 2px antar batang yang berdampingan
                borderColor: '#ffffff', borderWidth: banyakSeri ? { top: 0, right: 2, bottom: 0, left: 2 } : 0,
                barPercentage: 0.9, categoryPercentage: banyakSeri ? 0.7 : 0.55,
                maxBarThickness: 40,
            };
    });

    const sumbuNilai = {
        beginAtZero: true,
        max: cfg.max,
        grid: { color: GRID, drawTicks: false },
        border: { display: false },
        ticks: { padding: 8, callback: (v) => fmt.sumbu(v), maxTicksLimit: 5 },
    };
    const sumbuKategori = {
        grid: { display: false },
        border: { color: '#d1d5db' },
        ticks: { color: TEKS, padding: 6 },
    };

    new Chart(canvas, {
        type: garis ? 'line' : 'bar',
        data: { labels: cfg.label, datasets },
        options: {
            indexAxis: horizontal ? 'y' : 'x',
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false, axis: horizontal ? 'y' : 'x' },
            scales: horizontal ? { x: sumbuNilai, y: sumbuKategori } : { x: sumbuKategori, y: sumbuNilai },
            plugins: {
                // legenda hanya bila lebih dari satu seri; satu seri sudah dinamai judul kartu
                legend: {
                    display: banyakSeri,
                    position: 'top',
                    align: 'end',
                    labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10, color: TEKS, padding: 16 },
                },
                tooltip: {
                    backgroundColor: '#111827',
                    titleColor: '#ffffff',
                    bodyColor: '#e5e7eb',
                    padding: 10,
                    cornerRadius: 8,
                    boxPadding: 4,
                    usePointStyle: true,
                    callbacks: {
                        label: (ctx) => {
                            const v = horizontal ? ctx.parsed.x : ctx.parsed.y;
                            const nilai = v === null || v === undefined ? 'tidak ada data' : fmt.panjang(v);
                            return ` ${ctx.dataset.label}: ${nilai}`;
                        },
                    },
                },
            },
        },
    });
}

document.querySelectorAll('canvas[data-grafik]').forEach(buatGrafik);
