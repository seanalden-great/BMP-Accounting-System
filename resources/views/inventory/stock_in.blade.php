@extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <!-- HEADER -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="arrow-down-circle" class="text-emerald-600 dark:text-emerald-400 w-7 h-7"></i>
                    {{ __('Barang Masuk') }}
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">
                    {{ __('Catat penerimaan barang dari Supplier / PG lengkap dengan kalkulasi DPP/PPN dan Surat Jalan') }}
                </p>
            </div>

            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <button onclick="openStockInModal()"
                    class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-500 dark:hover:bg-emerald-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                    <i data-feather="plus-circle" class="w-4 h-4"></i> {{ __('Tambah Barang Masuk') }}
                </button>
            @endif
        </div>

        <!-- TABEL RIWAYAT BARANG MASUK -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-white dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-28">{{ __('Tanggal') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Gudang Tujuan') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Produk') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">{{ __('Qty Masuk') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right w-40">{{ __('Total Nilai') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Keterangan / Pajak') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-32">{{ __('Surat Jalan & Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stockIns as $adj)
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
                                    <span class="inline-flex items-center gap-1 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 px-2.5 py-1 rounded text-xs font-bold">
                                        +{{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit ?? '' }}
                                    </span>
                                </td>
                                <td class="p-4 text-sm font-bold text-slate-700 dark:text-slate-200 text-right">
                                    Rp {{ number_format($adj->total_value, 0, ',', '.') }}
                                </td>
                                <td class="p-4 text-sm text-slate-500 dark:text-slate-400 italic">
                                    {{ $adj->reason }}
                                </td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        @if ($adj->evidence_photo)
                                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('s3')->url($adj->evidence_photo) }}"
                                                target="_blank" data-turbo="false"
                                                class="text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 p-2 rounded-lg transition-colors"
                                                title="{{ __('Lihat Surat Jalan') }}">
                                                <i data-feather="file-text" class="w-4 h-4"></i>
                                            </a>
                                        @endif
                                        <span class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 rounded-full text-[11px] font-bold">
                                            {{ $adj->status ?? 'Approved' }}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('Belum ada riwayat barang masuk.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Barang Masuk (Sama Persis dengan inventory/index.blade.php) -->
        <div id="stockInModal"
            class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[55] p-4 backdrop-blur-sm transition-all">
            <div id="stockInModalContent"
                class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh] border-t-4 border-emerald-600 transform transition-transform scale-95 origin-center transition-colors">
                <div
                    class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-emerald-50 dark:bg-emerald-900/20">
                    <h3 class="text-xl font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-2">
                        <i data-feather="arrow-down-circle" class="w-5 h-5"></i> {{ __('Catat Barang Masuk') }}
                    </h3>
                    <button type="button" onclick="closeStockInModal()"
                        class="text-slate-400 hover:text-red-500 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="stockInForm" action="{{ route('inventory.stockIn') }}" method="POST"
                    enctype="multipart/form-data" class="p-6 space-y-4 overflow-y-auto custom-scrollbar"
                    onsubmit="unformatRibuan(this)">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal Masuk') }}</label>
                            <input type="date" name="date" required value="{{ date('Y-m-d') }}"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 dark:color-scheme-dark">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Supplier / Nama PG') }}</label>
                            <select name="contact_id" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Supplier / PG --') }}</option>
                                @foreach ($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Gudang Tujuan') }}</label>
                            <select name="warehouse_id" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Gudang Tujuan --') }}</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Pilih Barang') }}</label>
                            <select name="product_sku" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Produk --') }}</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }} ({{ $p->unit ?: 'Unit' }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Qty Masuk') }}</label>
                            <input type="number" name="quantity" id="inQty" required min="1" value="1"
                                oninput="calcStockInTax()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold text-center">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Harga Beli / Unit (Rp)') }}</label>
                            <input type="text" name="price" id="inPrice" required placeholder="0"
                                oninput="formatRibuan(this); calcStockInTax();"
                                class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold text-right">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tipe Pajak (PPN 11%)') }}</label>
                            <select name="tax_mode" id="inTaxMode" required onchange="calcStockInTax()"
                                class="w-full border border-emerald-300 dark:border-emerald-700 bg-emerald-50/50 dark:bg-emerald-900/20 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold">
                                <option value="include">{{ __('Include PPN') }}</option>
                                <option value="exclude">{{ __('Exclude PPN') }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- PREVIEW OTOMATIS DPP & PPN -->
                    <div class="grid grid-cols-3 gap-3 bg-slate-50 dark:bg-slate-900/50 p-3.5 rounded-lg border border-slate-200 dark:border-slate-700 text-center">
                        <div>
                            <p class="text-[11px] font-bold uppercase text-slate-400">{{ __('Total DPP') }}</p>
                            <p id="inPreviewDpp" class="text-sm font-black text-slate-800 dark:text-white mt-0.5">Rp 0</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase text-slate-400">{{ __('Total PPN (11%)') }}</p>
                            <p id="inPreviewPpn" class="text-sm font-black text-amber-600 dark:text-amber-400 mt-0.5">Rp 0</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase text-slate-400">{{ __('Grand Total') }}</p>
                            <p id="inPreviewTotal" class="text-sm font-black text-emerald-600 dark:text-emerald-400 mt-0.5">Rp 0</p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Upload Surat Jalan (JPG / PNG / PDF, Max 2MB)') }}</label>
                        <input type="file" name="surat_jalan" required accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-xs">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan / No. Surat Jalan (Opsional)') }}</label>
                        <textarea name="notes" rows="2" placeholder="{{ __('Cth: SJ-001/PG-Krebet, driver Ahmad...') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 resize-none"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeStockInModal()"
                            class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold">{{ __('Batal') }}</button>
                        <button type="submit"
                            class="bg-emerald-600 hover:bg-emerald-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-md">
                            <i data-feather="save" class="w-4 h-4"></i> {{ __('Simpan Barang Masuk') }}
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

            const form = document.getElementById('stockInForm');
            if (form) {
                form.addEventListener('submit', function() {
                    Swal.fire({
                        title: @json(__('Menyimpan Data...')),
                        text: @json(__('Sistem sedang memproses transaksi barang masuk.')),
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                });
            }
        });

        function formatRibuan(inputElement) {
            let value = inputElement.value.replace(/[^0-9]/g, '');
            inputElement.value = value !== '' ? parseInt(value, 10).toLocaleString('id-ID') : '';
        }

        function unformatRibuan(formElement) {
            formElement.querySelectorAll('.format-ribuan').forEach(input => {
                input.value = input.value.replace(/\./g, '');
            });
        }

        function openStockInModal() {
            const modal = document.getElementById('stockInModal');
            const content = document.getElementById('stockInModalContent');
            document.getElementById('stockInForm').reset();
            calcStockInTax();
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeStockInModal() {
            const modal = document.getElementById('stockInModal');
            const content = document.getElementById('stockInModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        function calcStockInTax() {
            const qty = parseInt(document.getElementById('inQty')?.value || 0, 10);
            const rawPrice = (document.getElementById('inPrice')?.value || '0').replace(/\./g, '');
            const price = parseFloat(rawPrice) || 0;
            const mode = document.getElementById('inTaxMode')?.value || 'include';

            let totalDpp = 0, totalPpn = 0, grandTotal = 0;

            if (mode === 'include') {
                const unitDpp = price / 1.11;
                totalDpp = unitDpp * qty;
                grandTotal = price * qty;
                totalPpn = grandTotal - totalDpp;
            } else {
                totalDpp = price * qty;
                totalPpn = totalDpp * 0.11;
                grandTotal = totalDpp + totalPpn;
            }

            const fmt = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');
            document.getElementById('inPreviewDpp').innerText = fmt(totalDpp);
            document.getElementById('inPreviewPpn').innerText = fmt(totalPpn);
            document.getElementById('inPreviewTotal').innerText = fmt(grandTotal);
        }
    </script>
@endsection
