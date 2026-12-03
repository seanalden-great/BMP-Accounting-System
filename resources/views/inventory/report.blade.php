@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10">

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                <i data-feather="file-text" class="text-teal-600 dark:text-teal-400 w-7 h-7"></i> {{ __('Laporan Stok & Gula Harian') }}
            </h1>
            <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">{{ __('Rekap stok harian/bulanan, mutasi masuk-keluar, dan konversi tonase gula') }}</p>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <a href="{{ route('inventory.report.export', array_merge(request()->query(), ['format' => 'excel'])) }}" data-turbo="false"
                class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-lg text-sm font-bold flex items-center justify-center gap-2 shadow-sm transition-colors">
                <i data-feather="download" class="w-4 h-4"></i> {{ __('Export Excel') }}
            </a>
            <a href="{{ route('inventory.report.export', array_merge(request()->query(), ['format' => 'pdf'])) }}" target="_blank" data-turbo="false"
                class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-lg text-sm font-bold flex items-center justify-center gap-2 shadow-sm transition-colors">
                <i data-feather="printer" class="w-4 h-4"></i> {{ __('Cetak PDF (1 Hal)') }}
            </a>
        </div>
    </div>

    <!-- FILTER BAR (TANGGAL, GUDANG, KATEGORI) -->
    <div class="bg-white dark:bg-slate-800 p-4 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 transition-colors">
        <form method="GET" action="{{ route('inventory.report') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Dari Tanggal') }}</label>
                <input type="date" name="start_date" value="{{ $startDate }}"
                    class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm dark:color-scheme-dark">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Sampai Tanggal') }}</label>
                <input type="date" name="end_date" value="{{ $endDate }}"
                    class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm dark:color-scheme-dark">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Gudang') }}</label>
                <select name="warehouse_id" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm">
                    <option value="">{{ __('Semua Gudang') }}</option>
                    @foreach($warehouses as $wh)
                        <option value="{{ $wh->id }}" {{ $warehouseId == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Kategori / PG') }}</label>
                <select name="category" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-sm">
                    <option value="">{{ __('Semua Kategori / PG') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" {{ $category == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 bg-teal-600 hover:bg-teal-700 text-white py-2 px-4 rounded-lg text-sm font-bold shadow-sm transition-colors">
                    {{ __('Tampilkan') }}
                </button>
                <a href="{{ route('inventory.report') }}" class="px-3 py-2 bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-lg text-sm font-bold hover:bg-slate-200 dark:hover:bg-slate-600" title="Reset">
                    <i data-feather="rotate-ccw" class="w-4 h-4"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- RINGKASAN TONASE GULA -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 border-l-4 border-l-emerald-500">
            <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">{{ __('Total Gula Masuk (Periode)') }}</p>
            <h3 class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($totalInTon, 2, ',', '.') }} Ton</h3>
            <p class="text-xs text-slate-400 mt-0.5">{{ number_format($totalInQty, 0, ',', '.') }} total unit masuk</p>
        </div>
        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 border-l-4 border-l-rose-500">
            <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">{{ __('Total Gula Keluar (Periode)') }}</p>
            <h3 class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1">{{ number_format($totalOutTon, 2, ',', '.') }} Ton</h3>
            <p class="text-xs text-slate-400 mt-0.5">{{ number_format($totalOutQty, 0, ',', '.') }} total unit keluar</p>
        </div>
        <div class="bg-white dark:bg-slate-800 p-5 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 border-l-4 border-l-blue-600">
            <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">{{ __('Total Stok Akhir Saat Ini') }}</p>
            <h3 class="text-2xl font-black text-slate-800 dark:text-white mt-1">{{ number_format($totalCurrentStock, 0, ',', '.') }}</h3>
            <p class="text-xs text-slate-400 mt-0.5">{{ $selectedWarehouse ? $selectedWarehouse->name : 'Seluruh Gudang' }}</p>
        </div>
    </div>

    <!-- TABEL LAPORAN -->
    <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[900px]">
                <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 text-xs uppercase text-slate-600 dark:text-slate-300">
                    <tr>
                        <th class="p-4 font-semibold">SKU</th>
                        <th class="p-4 font-semibold">{{ __('Nama Barang') }}</th>
                        <th class="p-4 font-semibold">{{ __('Kategori / PG') }}</th>
                        <th class="p-4 font-semibold text-center">{{ __('Satuan') }}</th>
                        <th class="p-4 font-semibold text-right">{{ __('Masuk (Qty)') }}</th>
                        <th class="p-4 font-semibold text-right">{{ __('Masuk (Ton)') }}</th>
                        <th class="p-4 font-semibold text-right">{{ __('Keluar (Qty)') }}</th>
                        <th class="p-4 font-semibold text-right">{{ __('Stok Akhir') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $r)
                    @php $isLow = $r['current_stock'] <= 0 || ($r['min_stock'] > 0 && $r['current_stock'] < $r['min_stock']); @endphp
                    <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                        <td class="p-4 text-sm font-mono font-bold text-blue-600 dark:text-blue-400">{{ $r['sku'] }}</td>
                        <td class="p-4 text-sm font-bold text-slate-800 dark:text-white">{{ $r['name'] }}</td>
                        <td class="p-4 text-sm text-slate-600 dark:text-slate-400">{{ $r['category'] }}</td>
                        <td class="p-4 text-sm text-center text-slate-600 dark:text-slate-400">{{ $r['unit'] }}</td>
                        <td class="p-4 text-sm text-right font-bold text-emerald-600 dark:text-emerald-400">+{{ number_format($r['qty_in'], 0, ',', '.') }}</td>
                        <td class="p-4 text-sm text-right font-bold text-slate-700 dark:text-slate-300">{{ number_format($r['in_ton'], 2, ',', '.') }}</td>
                        <td class="p-4 text-sm text-right font-bold text-rose-600 dark:text-rose-400">-{{ number_format($r['qty_out'], 0, ',', '.') }}</td>
                        <td class="p-4 text-sm text-right font-black {{ $isLow ? 'text-red-600 dark:text-red-400' : 'text-slate-800 dark:text-white' }}">
                            {{ number_format($r['current_stock'], 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="p-8 text-center text-slate-500 dark:text-slate-400">{{ __('Tidak ada data stok untuk filter yang dipilih.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection