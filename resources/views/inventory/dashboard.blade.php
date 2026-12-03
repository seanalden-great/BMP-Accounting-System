@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                <i data-feather="bar-chart-2" class="text-teal-600 dark:text-teal-400 w-7 h-7"></i> {{ __('Dashboard Inventory') }}
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">{{ __('Pantau total stok gula, pergerakan harian, dan peringatan stok menipis') }}</p>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <a href="{{ route('inventory.index') }}" class="w-full sm:w-auto bg-teal-600 hover:bg-teal-700 text-white px-4 py-2.5 rounded-lg text-sm font-bold flex items-center justify-center gap-2 shadow-sm transition-colors">
                <i data-feather="archive" class="w-4 h-4"></i> {{ __('Stok & Opname') }}
            </a>
            <a href="{{ route('products.index') }}" class="w-full sm:w-auto bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 px-4 py-2.5 rounded-lg text-sm font-bold flex items-center justify-center gap-2 shadow-sm transition-colors">
                <i data-feather="package" class="w-4 h-4"></i> {{ __('Master Produk') }}
            </a>
        </div>
    </div>

    <!-- NOTIFIKASI BANNER STOK MENIPIS -->
    @if($lowStockProducts->count() > 0)
    <div class="bg-red-50 dark:bg-red-900/20 border-l-4 border-red-600 p-4 rounded-xl shadow-sm flex items-start gap-3 transition-colors">
        <i data-feather="alert-triangle" class="w-6 h-6 text-red-600 dark:text-red-400 shrink-0 mt-0.5"></i>
        <div>
            <h3 class="font-bold text-red-800 dark:text-red-300 text-sm">
                {{ __('Peringatan Stok Menipis!') }} ({{ $lowStockProducts->count() }} {{ __('Produk') }})
            </h3>
            <p class="text-xs text-red-700 dark:text-red-400 mt-1">
                {{ __('Terdapat produk dengan stok akhir di bawah batas minimum atau habis. Segera lakukan pengadaan / pembelian ulang.') }}
            </p>
        </div>
    </div>
    @endif

    <!-- 4 KARTU KPI RINGKASAN -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 border-l-4 border-l-blue-600 transition-colors">
            <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">{{ __('Total Stok Gula (All Gudang)') }}</p>
            <h3 class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ number_format($totalStock, 0, ',', '.') }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Akumulasi seluruh gudang aktif') }}</p>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 border-l-4 border-l-emerald-500 transition-colors">
            <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">{{ __('Gula Masuk Hari Ini') }}</p>
            <h3 class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">+{{ number_format($todayIn, 0, ',', '.') }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ \Carbon\Carbon::today()->translatedFormat('d F Y') }}</p>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 border-l-4 border-l-rose-500 transition-colors">
            <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">{{ __('Gula Keluar Hari Ini') }}</p>
            <h3 class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">-{{ number_format($todayOut, 0, ',', '.') }}</h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ \Carbon\Carbon::today()->translatedFormat('d F Y') }}</p>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 border-l-4 border-l-amber-500 transition-colors">
            <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">{{ __('Produk Stok Menipis') }}</p>
            <h3 class="text-2xl font-black {{ $lowStockProducts->count() > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }} mt-1">
                {{ $lowStockProducts->count() }}
            </h3>
            <p class="text-[11px] text-slate-400 mt-1">{{ __('Di bawah stok minimum / kosong') }}</p>
        </div>
    </div>

    <!-- GRAFIK 7 HARI & 30 HARI -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Grafik 7 Hari: Masuk vs Keluar -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 transition-colors">
            <h3 class="font-bold text-slate-800 dark:text-white text-base mb-1">{{ __('Pergerakan Gula 7 Hari Terakhir') }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">{{ __('Perbandingan kuantitas Barang Masuk vs Barang Keluar') }}</p>
            <div class="relative h-72">
                <canvas id="invChart7Days"></canvas>
            </div>
        </div>

        <!-- Grafik 30 Hari: Keluar Terbanyak dari PG -->
        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 transition-colors">
            <h3 class="font-bold text-slate-800 dark:text-white text-base mb-1">{{ __('Gula Keluar Terbanyak per PG (30 Hari)') }}</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">{{ __('Berdasarkan kategori / asal Pabrik Gula (PG) pada penjualan') }}</p>
            <div class="relative h-72">
                <canvas id="invChart30DaysPg"></canvas>
            </div>
        </div>
    </div>

    <!-- TABEL STOK MENIPIS -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-red-200 dark:border-red-900/40 overflow-hidden transition-colors">
        <div class="p-4 border-b border-red-100 dark:border-red-900/30 bg-red-50/70 dark:bg-red-900/20 flex items-center justify-between">
            <h3 class="font-bold text-red-800 dark:text-red-300 text-sm uppercase tracking-wide flex items-center gap-2">
                <i data-feather="alert-circle" class="w-4 h-4"></i> {{ __('Tabel Stok Menipis (Stok Akhir < Stok Minimum)') }}
            </h3>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-600 text-white">
                {{ $lowStockProducts->count() }} {{ __('Item') }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[750px]">
                <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs uppercase text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="p-4 font-semibold">{{ __('SKU') }}</th>
                        <th class="p-4 font-semibold">{{ __('Nama Produk') }}</th>
                        <th class="p-4 font-semibold">{{ __('Kategori / PG') }}</th>
                        <th class="p-4 font-semibold text-center">{{ __('Stok Akhir') }}</th>
                        <th class="p-4 font-semibold text-center">{{ __('Stok Minimum') }}</th>
                        <th class="p-4 font-semibold text-center">{{ __('Status') }}</th>
                        <th class="p-4 font-semibold text-center">{{ __('Aksi') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lowStockProducts as $p)
                    @php $qty = $p->total_stock ?? 0; @endphp
                    <tr class="border-b border-red-50 dark:border-slate-700 bg-red-50/30 dark:bg-red-900/10 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                        <td class="p-4 text-sm font-mono font-bold text-red-700 dark:text-red-400">{{ $p->sku }}</td>
                        <td class="p-4 text-sm font-bold text-slate-800 dark:text-white">{{ $p->name }}</td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-400">{{ $p->category ?: '-' }}</td>
                        <td class="p-4 text-center font-black text-red-600 dark:text-red-400 text-base">
                            {{ number_format($qty, 0, ',', '.') }} {{ $p->unit }}
                        </td>
                        <td class="p-4 text-center font-bold text-slate-600 dark:text-slate-300 text-sm">
                            {{ number_format($p->min_stock, 0, ',', '.') }} {{ $p->unit }}
                        </td>
                        <td class="p-4 text-center">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300 border border-red-200 dark:border-red-800/50">
                                {{ $qty <= 0 ? __('Stok Habis') : __('Stok Menipis') }}
                            </span>
                        </td>
                        <td class="p-4 text-center">
                            <a href="{{ route('products.show', $p->id) }}" class="inline-flex items-center gap-1 text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline">
                                <i data-feather="eye" class="w-3.5 h-3.5"></i> {{ __('Kartu Stok') }}
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-emerald-600 dark:text-emerald-400 font-semibold text-sm">
                            <i data-feather="check-circle" class="w-5 h-5 inline mr-1"></i> {{ __('Semua stok produk berada di atas batas minimum.') }}
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SCRIPT CHART.JS (KOMPATIBEL SPA TURBO DRIVE & DARK MODE) -->
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const isDark = document.documentElement.classList.contains('dark');
        const textColor = isDark ? '#cbd5e1' : '#475569';
        const gridColor = isDark ? 'rgba(148, 163, 184, 0.15)' : 'rgba(148, 163, 184, 0.25)';

        // 1. Bar Chart 7 Hari: Masuk vs Keluar
        const ctx7 = document.getElementById('invChart7Days');
        if (ctx7 && typeof Chart !== 'undefined') {
            const existing7 = Chart.getChart(ctx7);
            if (existing7) existing7.destroy();

            new Chart(ctx7, {
                type: 'bar',
                data: {
                    labels: @json($chart7Labels),
                    datasets: [
                        {
                            label: 'Gula Masuk',
                            data: @json($chart7In),
                            backgroundColor: '#10b981',
                            borderRadius: 6,
                        },
                        {
                            label: 'Gula Keluar',
                            data: @json($chart7Out),
                            backgroundColor: '#f43f5e',
                            borderRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: textColor, font: { weight: 'bold' } } }
                    },
                    scales: {
                        x: { ticks: { color: textColor }, grid: { display: false } },
                        y: { beginAtZero: true, ticks: { color: textColor }, grid: { color: gridColor } }
                    }
                }
            });
        }

        // 2. Bar Chart 30 Hari: Keluar Terbanyak per PG
        const ctx30 = document.getElementById('invChart30DaysPg');
        if (ctx30 && typeof Chart !== 'undefined') {
            const existing30 = Chart.getChart(ctx30);
            if (existing30) existing30.destroy();

            const labels30 = @json($chart30Labels);
            const values30 = @json($chart30Values);

            new Chart(ctx30, {
                type: 'bar',
                data: {
                    labels: labels30.length ? labels30 : ['Belum ada data'],
                    datasets: [{
                        label: 'Qty Keluar (30 Hari)',
                        data: values30.length ? values30 : [0],
                        backgroundColor: ['#3b82f6', '#6366f1', '#8b5cf6', '#ec4899', '#f59e0b', '#14b8a6', '#64748b'],
                        borderRadius: 6,
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { color: textColor }, grid: { color: gridColor } },
                        y: { ticks: { color: textColor, font: { weight: 'bold' } }, grid: { display: false } }
                    }
                }
            });
        }
    });
</script>
@endsection
