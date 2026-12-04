@extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <!-- HEADER -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="arrow-up-circle" class="text-rose-600 dark:text-rose-400 w-7 h-7"></i>
                    {{ __('Barang Keluar') }}
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">
                    {{ __('Catat pengeluaran barang (Produksi, Penjualan, Rusak) dengan validasi anti-minus & Approval > Rp 1 Juta') }}
                </p>
            </div>

            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <button onclick="openStockOutModal()"
                    class="w-full sm:w-auto bg-rose-600 hover:bg-rose-700 dark:bg-rose-500 dark:hover:bg-rose-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                    <i data-feather="plus-circle" class="w-4 h-4"></i> {{ __('Tambah Barang Keluar') }}
                </button>
            @endif
        </div>

        <!-- TABEL RIWAYAT BARANG KELUAR -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-white dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-28">{{ __('Tanggal') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Gudang Asal') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Produk') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">{{ __('Tujuan') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">{{ __('Qty Keluar') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right w-36">{{ __('Nilai Barang') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Keterangan') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-36">{{ __('Status / Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stockOuts as $adj)
                            <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="p-4 text-sm font-mono text-slate-500 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($adj->date)->format('d/m/Y') }}
                                </td>
                                <td class="p-4 text-sm font-bold text-indigo-700 dark:text-indigo-400">
                                    {{ $adj->warehouse->name ?? '-' }}
                                </td>
                                <td class="p-4 text-sm font-bold text-slate-700 dark:text-slate-200">
                                    [{{ $adj->product_sku }}] {{ $adj->product->name ?? '-' }}
                                </td>
                                <td class="p-4 text-center">
                                    <span class="px-2.5 py-1 bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300 rounded-full text-xs font-bold">
                                        {{ $adj->purpose ?? '-' }}
                                    </span>
                                </td>
                                <td class="p-4 text-center">
                                    <span class="inline-flex items-center gap-1 bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-400 px-2.5 py-1 rounded text-xs font-bold">
                                        -{{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit ?? '' }}
                                    </span>
                                </td>
                                <td class="p-4 text-sm font-bold text-slate-700 dark:text-slate-200 text-right">
                                    Rp {{ number_format($adj->total_value, 0, ',', '.') }}
                                </td>
                                <td class="p-4 text-sm text-slate-500 dark:text-slate-400 italic">
                                    {{ $adj->reason }}
                                </td>
                                <td class="p-4 text-center">
                                    @if ($adj->status === 'Menunggu Approval')
                                        @if (in_array(Auth::user()->role, ['Direktur', 'Developer', 'HEAD/SPV']) ||
                                                \App\Models\CompanySetting::canAction('U', 'Persetujuan'))
                                            <form action="{{ route('inventory.approve', $adj->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Setujui barang keluar ini dan potong stok sekarang?')">
                                                @csrf
                                                <button type="submit"
                                                    class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-xs font-bold inline-flex items-center gap-1 shadow-sm transition-colors">
                                                    <i data-feather="check" class="w-3.5 h-3.5"></i> {{ __('Approve') }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="px-2.5 py-1 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded-full text-[11px] font-bold">
                                                {{ __('Menunggu Bos') }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 rounded-full text-[11px] font-bold">
                                            {{ __('Approved') }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('Belum ada riwayat barang keluar.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Barang Keluar (Sama Persis dengan inventory/index.blade.php) -->
        <div id="stockOutModal"
            class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[55] p-4 backdrop-blur-sm transition-all">
            <div id="stockOutModalContent"
                class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-rose-600 transform transition-transform scale-95 origin-center transition-colors">
                <div
                    class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-rose-50 dark:bg-rose-900/20">
                    <h3 class="text-xl font-bold text-rose-800 dark:text-rose-400 flex items-center gap-2">
                        <i data-feather="arrow-up-circle" class="w-5 h-5"></i> {{ __('Catat Barang Keluar') }}
                    </h3>
                    <button type="button" onclick="closeStockOutModal()"
                        class="text-slate-400 hover:text-red-500 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="stockOutForm" action="{{ route('inventory.stockOut') }}" method="POST"
                    class="p-6 space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal') }}</label>
                            <input type="date" name="date" required value="{{ date('Y-m-d') }}"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 dark:color-scheme-dark">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tujuan Pengeluaran') }}</label>
                            <select name="purpose" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold">
                                <option value="Produksi">{{ __('Produksi') }}</option>
                                <option value="Penjualan">{{ __('Penjualan') }}</option>
                                <option value="Rusak">{{ __('Rusak / Susut') }}</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Gudang Asal') }}</label>
                            <select name="warehouse_id" id="outWarehouse" required onchange="fetchOutStockInfo()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Gudang --') }}</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Pilih Barang') }}</label>
                            <select name="product_sku" id="outProduct" required onchange="fetchOutStockInfo()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Produk --') }}</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Qty Keluar') }}</label>
                            <input type="number" name="quantity" id="outQty" required min="1"
                                oninput="checkApprovalWarning()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold text-center">
                        </div>
                        <div class="p-3 bg-slate-50 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-700 text-xs">
                            <span class="text-slate-500">Sisa Stok Gudang:</span> <b id="outAvailableStock"
                                class="text-slate-800 dark:text-white text-sm">0</b>
                        </div>
                    </div>

                    <div id="approvalWarningBox"
                        class="hidden p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-300 dark:border-amber-700 rounded-lg text-xs text-amber-800 dark:text-amber-300 font-bold">
                        ⚠️ Nilai transaksi melebihi Rp 1.000.000. Pengajuan akan masuk status "Menunggu Approval Bos"
                        sebelum stok dipotong.
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Keterangan') }}</label>
                        <textarea name="reason" required rows="2" placeholder="{{ __('Catatan detail pengeluaran barang...') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 resize-none"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeStockOutModal()"
                            class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold">{{ __('Batal') }}</button>
                        <button type="submit"
                            class="bg-rose-600 hover:bg-rose-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-md">
                            <i data-feather="save" class="w-4 h-4"></i> {{ __('Simpan Barang Keluar') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: @json(__('Berhasil!')),
                    text: @json(session('success')),
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: @json(__('Aksi Gagal!')),
                    text: @json(session('error')),
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif

            const form = document.getElementById('stockOutForm');
            if (form) {
                form.addEventListener('submit', function() {
                    Swal.fire({
                        title: @json(__('Menyimpan Data...')),
                        text: @json(__('Sistem sedang memproses transaksi barang keluar.')),
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                });
            }
        });

        let currentOutHpp = 0;

        async function fetchOutStockInfo() {
            const wh = document.getElementById('outWarehouse')?.value;
            const sku = document.getElementById('outProduct')?.value;
            if (!wh || !sku) return;

            const res = await fetch(
                `{{ route('inventory.getStock') }}?warehouse_id=${wh}&product_sku=${encodeURIComponent(sku)}`);
            const data = await res.json();
            document.getElementById('outAvailableStock').innerText = `${data.stock} ${data.unit}`;
            currentOutHpp = data.hpp || 0;
            checkApprovalWarning();
        }

        function checkApprovalWarning() {
            const qty = parseInt(document.getElementById('outQty')?.value || 0, 10);
            const estValue = qty * currentOutHpp;
            document.getElementById('approvalWarningBox')?.classList.toggle('hidden', estValue <= 1000000);
        }

        function openStockOutModal() {
            const modal = document.getElementById('stockOutModal');
            const content = document.getElementById('stockOutModalContent');
            document.getElementById('stockOutForm').reset();
            document.getElementById('outAvailableStock').innerText = '0';
            document.getElementById('approvalWarningBox').classList.add('hidden');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeStockOutModal() {
            const modal = document.getElementById('stockOutModal');
            const content = document.getElementById('stockOutModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }
    </script>
@endsection
