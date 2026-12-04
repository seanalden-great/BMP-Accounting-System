{{-- <!-- resources/views/inventory/index.blade.php -->
@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10">
    <div class="flex justify-between items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                <i data-feather="archive" class="text-teal-600 w-7 h-7"></i> Stok & Penyesuaian
            </h1>
            <p class="text-slate-500 mt-1">Sesuaikan jumlah stok fisik per Gudang dan otomatis catat selisih persediaan</p>
        </div>
        <button onclick="document.getElementById('invModal').classList.remove('hidden')" class="bg-teal-600 hover:bg-teal-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
            <i data-feather="plus" class="w-4 h-4"></i> Stock Opname
        </button>
    </div>

    <!-- Tabel Riwayat Penyesuaian Stok -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1000px]">
                <thead class="bg-white border-b border-slate-200">
                    <tr>
                        <th class="p-4 text-sm font-semibold text-slate-600 w-28">Tanggal</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Gudang</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Produk</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center">Tipe Mutasi</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center w-28">Selisih Qty</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right w-36">Nilai Barang</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adjustments as $adj)
                    <tr class="border-b border-slate-50 hover:bg-slate-50">
                        <td class="p-4 text-sm">{{ \Carbon\Carbon::parse($adj->date)->format('d/m/Y') }}</td>
                        <!-- Menampilkan nama gudang dari relasi -->
                        <td class="p-4 text-sm font-bold text-indigo-700">{{ $adj->warehouse->name ?? '-' }}</td>
                        <td class="p-4 text-sm font-bold text-slate-700">[{{ $adj->product_sku }}] {{ $adj->product->name }}</td>
                        <td class="p-4 text-center">
                            @if ($adj->type === 'Penambahan')
                                <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold">
                                    <i data-feather="arrow-up-right" class="w-3 h-3"></i> Tambah
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 bg-red-100 text-red-700 px-2 py-1 rounded text-xs font-bold">
                                    <i data-feather="arrow-down-right" class="w-3 h-3"></i> Kurang
                                </span>
                            @endif
                        </td>
                        <td class="p-4 text-sm font-bold text-center">{{ $adj->quantity }} {{ $adj->product->unit }}</td>
                        <td class="p-4 text-sm font-medium text-slate-600 text-right">Rp {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                        <td class="p-4 text-sm text-slate-500 italic">{{ $adj->reason }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="p-8 text-center text-slate-500">Belum ada riwayat penyesuaian stok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Penyesuaian Stok (Stock Opname) -->
    <div id="invModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col">
            <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                <h3 class="text-xl font-bold text-slate-800">Form Penyesuaian Stok Gudang</h3>
                <button onclick="document.getElementById('invModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal</label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                    <!-- Dropdown Pilihan Gudang -->
                    <div>
                        <label class="block text-sm font-bold text-indigo-900 mb-1">Lokasi Gudang</label>
                        <select name="warehouse_id" required class="w-full border border-indigo-200 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="" disabled selected>-- Pilih Gudang --</option>
                            @foreach ($warehouses as $wh)
                                <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-teal-900 mb-1">Pilih Produk</label>
                    <select name="product_sku" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="" disabled selected>-- Pilih Produk --</option>
                        @foreach ($products as $p)
                            <!-- Menghilangkan info stok lama, karena sekarang stok dihitung per gudang -->
                            <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4 bg-teal-50 p-4 rounded-lg border border-teal-100">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Tipe Penyesuaian</label>
                        <select name="type" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold">
                            <option value="Penambahan">➕ Penambahan Stok Masuk</option>
                            <option value="Pengurangan">➖ Pengurangan Stok Keluar</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Kuantitas Selisih</label>
                        <input type="number" name="quantity" required min="1" placeholder="Berapa qty?" class="w-full border border-slate-300 rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan Penyesuaian</label>
                    <textarea name="reason" required rows="2" placeholder="Cth: Barang rusak, salah hitung di gudang, daluwarsa..." class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" onclick="document.getElementById('invModal').classList.add('hidden')" class="px-5 py-2 text-slate-600 hover:bg-slate-100 rounded-lg font-bold">Batal</button>
                    <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2">
                        Sesuaikan Stok & Jurnal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection --}}

{{-- <!-- resources/views/inventory/index.blade.php -->
@extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10">
        <div class="flex justify-between items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                    <i data-feather="archive" class="text-teal-600 w-7 h-7"></i> Stok & Penyesuaian
                </h1>
                <p class="text-slate-500 mt-1">Sesuaikan jumlah stok fisik per Gudang dan otomatis catat selisih persediaan
                </p>
            </div>
            <!-- Cek Hak Akses CREATE (C) -->
            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <button onclick="openInvModal('create')"
                    class="bg-teal-600 hover:bg-teal-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                    <i data-feather="plus" class="w-4 h-4"></i> Stock Opname
                </button>
            @endif
        </div>

        <!-- Tabel Riwayat Penyesuaian Stok -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-white border-b border-slate-200">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 w-28">Tanggal</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Gudang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Tipe Mutasi</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center w-28">Selisih Qty</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right w-36">Nilai Barang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Alasan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                    <tr class="border-b border-slate-50 hover:bg-slate-50">
                        <td class="p-4 text-sm">{{ \Carbon\Carbon::parse($adj->date)->format('d/m/Y') }}</td>
                        <!-- Menampilkan nama gudang dari relasi -->
                        <td class="p-4 text-sm font-bold text-indigo-700">{{ $adj->warehouse->name ?? '-' }}</td>
                        <td class="p-4 text-sm font-bold text-slate-700">[{{ $adj->product_sku }}] {{ $adj->product->name }}</td>
                        <td class="p-4 text-center">
                            @if ($adj->type === 'Penambahan')
                                <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold">
                                    <i data-feather="arrow-up-right" class="w-3 h-3"></i> Tambah
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 bg-red-100 text-red-700 px-2 py-1 rounded text-xs font-bold">
                                    <i data-feather="arrow-down-right" class="w-3 h-3"></i> Kurang
                                </span>
                            @endif
                        </td>
                        <td class="p-4 text-sm font-bold text-center">{{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit }}</td>
                        <td class="p-4 text-sm font-medium text-slate-600 text-right">Rp {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                        <td class="p-4 text-sm text-slate-500 italic">{{ $adj->reason }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="p-8 text-center text-slate-500">Belum ada riwayat penyesuaian stok.</td></tr>
                    @endforelse

                        @forelse($adjustments as $adj)
                            <tr class="border-b border-slate-50 hover:bg-slate-50">
                                <!-- Menampilkan Tanggal beserta JAM (H:i) dari waktu aktual sistem -->
                                <td class="p-4 text-sm font-mono text-slate-500">
                                    {{ \Carbon\Carbon::parse($adj->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="p-4 text-sm font-bold text-indigo-700">{{ $adj->warehouse->name ?? '-' }}</td>
                                <td class="p-4 text-sm font-bold text-slate-700">[{{ $adj->product_sku }}]
                                    {{ $adj->product->name }}</td>
                                <td class="p-4 text-center">
                                    @if ($adj->type === 'Penambahan')
                                        <span
                                            class="inline-flex items-center gap-1 bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold"><i
                                                data-feather="arrow-up-right" class="w-3 h-3"></i> Tambah</span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 bg-red-100 text-red-700 px-2 py-1 rounded text-xs font-bold"><i
                                                data-feather="arrow-down-right" class="w-3 h-3"></i> Kurang</span>
                                    @endif
                                </td>
                                <td class="p-4 text-sm font-bold text-center">
                                    {{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit }}</td>
                                <td class="p-4 text-sm font-medium text-slate-600 text-right">Rp
                                    {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                                <td class="p-4 text-sm text-slate-500 italic">{{ $adj->reason }}</td>

                                <!-- KOLOM AKSI (UPDATE & DELETE) -->
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- Cek Hak Akses UPDATE (U) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Inventori'))
                                            <button onclick="openEditInvModal({{ json_encode($adj) }})"
                                                class="text-blue-500 hover:bg-blue-100 p-1.5 rounded transition-colors"
                                                title="Ubah Keterangan">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- Cek Hak Akses UPDATE (U) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Inventori'))
                                            <button onclick="openInvModal('edit', {{ json_encode($adj) }})"
                                                class="text-blue-500 hover:bg-blue-100 p-1.5 rounded transition-colors"
                                                title="Ubah Keseluruhan Data">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- Cek Hak Akses DELETE (D) -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Inventori'))
                                            <form action="{{ route('inventory.destroy', $adj->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('PENTING: Yakin ingin membatalkan Stock Opname ini? Stok akan dikembalikan (Rollback) ke posisi semula.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 hover:bg-red-100 p-1.5 rounded transition-colors"
                                                    title="Batalkan & Hapus">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500">Belum ada riwayat penyesuaian
                                    stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Penyesuaian Stok (Stock Opname) -->
        <div id="invModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-xl font-bold text-slate-800">Form Penyesuaian Stok Gudang</h3>
                    <button onclick="document.getElementById('invModal').classList.add('hidden')"
                        class="text-slate-400 hover:text-slate-700">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <!-- PERHATIAN: Tambahkan event onsubmit="unformatRibuan(this)" pada form -->
                <form action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4"
                    onsubmit="unformatRibuan(this)">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal</label>
                            <input type="date" name="date" required value="{{ date('Y-m-d') }}"
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-bold text-indigo-900">Lokasi Gudang</label>
                                <button type="button" onclick="openQuickWarehouseModal()"
                                    class="text-xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline flex items-center gap-1">
                                    <i data-feather="plus" class="w-3 h-3"></i> Tambah Baru
                                </button>
                            </div>
                            <!-- PERHATIKAN penambahan id="warehouseDropdown" di sini -->
                            <select name="warehouse_id" id="warehouseDropdown" required
                                class="w-full border border-indigo-200 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="" disabled selected>-- Pilih Gudang --</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-teal-900 mb-1">Pilih Produk</label>
                        <select name="product_sku" required
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="" disabled selected>-- Pilih Produk --</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 bg-teal-50 p-4 rounded-lg border border-teal-100">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Tipe Penyesuaian</label>
                            <select name="type" required
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold">
                                <option value="Penambahan">➕ Penambahan Stok Masuk</option>
                                <option value="Pengurangan">➖ Pengurangan Stok Keluar</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Kuantitas Selisih</label>
                            <!-- PERHATIAN: Input diubah jadi type="text" dengan class="format-ribuan" dan event oninput -->
                            <input type="text" name="quantity" required placeholder="Berapa qty?"
                                oninput="formatRibuan(this)"
                                class="format-ribuan w-full border border-slate-300 rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan Penyesuaian</label>
                        <textarea name="reason" required rows="2"
                            placeholder="Cth: Barang rusak, salah hitung di gudang, daluwarsa..."
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" onclick="document.getElementById('invModal').classList.add('hidden')"
                            class="px-5 py-2 text-slate-600 hover:bg-slate-100 rounded-lg font-bold">Batal</button>
                        <button type="submit"
                            class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2">
                            Sesuaikan Stok & Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Dinamis (Create & Edit) -->
        <div id="invModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 id="invModalTitle" class="text-xl font-bold text-slate-800">Form Penyesuaian Stok Gudang</h3>
                    <button type="button" onclick="closeInvModal()" class="text-slate-400 hover:text-slate-700">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="invForm" action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <input type="hidden" name="_method" id="invFormMethod" value="POST">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal</label>
                            <input type="date" name="date" id="inpDate" required value="{{ date('Y-m-d') }}" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-bold text-indigo-900">Lokasi Gudang</label>
                                <button type="button" onclick="openQuickWarehouseModal()" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline flex items-center gap-1">
                                    <i data-feather="plus" class="w-3 h-3"></i> Tambah Baru
                                </button>
                            </div>
                            <select name="warehouse_id" id="inpWarehouse" required class="w-full border border-indigo-200 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="" disabled selected>-- Pilih Gudang --</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-teal-900 mb-1">Pilih Produk</label>
                        <select name="product_sku" id="inpProduct" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="" disabled selected>-- Pilih Produk --</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 bg-teal-50 p-4 rounded-lg border border-teal-100">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Tipe Penyesuaian</label>
                            <select name="type" id="inpType" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold">
                                <option value="Penambahan">➕ Penambahan Stok</option>
                                <option value="Pengurangan">➖ Pengurangan Stok</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Kuantitas Selisih</label>
                            <input type="text" name="quantity" id="inpQty" required placeholder="Berapa qty?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan Penyesuaian</label>
                        <textarea name="reason" id="inpReason" required rows="2" placeholder="Cth: Barang rusak..." class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeInvModal()" class="px-5 py-2 text-slate-600 hover:bg-slate-100 rounded-lg font-bold">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2">Simpan & Jurnal</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL POP-UP TAMBAH GUDANG CEPAT -->
        <div id="quickWarehouseModal"
            class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-[60] p-4">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-lg font-bold text-slate-800">Tambah Gudang Baru</h3>
                    <button type="button" onclick="closeQuickWarehouseModal()"
                        class="text-slate-400 hover:text-slate-700 transition-colors"><i data-feather="x"
                            class="w-5 h-5"></i></button>
                </div>

                <form id="quickWarehouseForm" onsubmit="submitQuickWarehouse(event)" class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Kode Gudang</label>
                        <input type="text" name="code" required placeholder="Misal: WH-002"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Gudang / Cabang</label>
                        <input type="text" name="name" required placeholder="Misal: Gudang Transit Jakarta"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Alamat Lokasi (Opsional)</label>
                        <textarea name="location" rows="3" placeholder="Alamat lengkap gudang..."
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm resize-none"></textarea>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2 border-t border-slate-100">
                        <button type="button" onclick="closeQuickWarehouseModal()"
                            class="px-4 py-2 text-slate-600 hover:bg-slate-100 rounded-lg text-sm font-bold transition-colors">Batal</button>
                        <button type="submit" id="btnSaveWarehouse"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded-lg text-sm font-bold transition-colors">Simpan
                            Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Form Edit Keterangan Stock Opname -->
    <div id="editInvModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col">
            <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                <h3 class="text-xl font-bold text-slate-800">Ubah Keterangan Opname</h3>
                <button onclick="document.getElementById('editInvModal').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-700"><i data-feather="x" class="w-5 h-5"></i></button>
            </div>
            <form method="POST" id="editInvForm" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan / Keterangan Baru</label>
                    <textarea name="reason" id="editReason" required rows="3"
                        class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
                    <div class="mt-2 p-3 bg-teal-50 border border-teal-100 rounded text-xs text-teal-800 font-medium">
                        Sistem hanya mengizinkan pengubahan keterangan teks untuk menjaga integritas jurnal akuntansi. Jika
                        terjadi kesalahan pada angka Qty (jumlah), Anda wajib menekan tombol <b>Hapus</b> untuk membatalkan
                        jurnal, dan membuat Stock Opname baru.
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-4">
                    <button type="button" onclick="document.getElementById('editInvModal').classList.add('hidden')"
                        class="px-5 py-2 text-slate-600 hover:bg-slate-100 rounded-lg font-bold transition-colors">Batal</button>
                    <button type="submit"
                        class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2 rounded-lg font-bold transition-colors shadow-sm">Simpan
                        Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Form Mutasi Stok (Transfer Antar Gudang) -->
    <div id="transferModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-[55] p-4">
        <div class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col">
            <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-blue-50">
                <h3 class="text-xl font-bold text-blue-900 flex items-center gap-2">
                    <i data-feather="repeat" class="w-5 h-5"></i> Transfer Stok Internal
                </h3>
                <button onclick="document.getElementById('transferModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-700"><i data-feather="x"></i></button>
            </div>

            <form action="{{ route('inventory.transfer') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-rose-800 mb-1">Gudang Asal (Keluar)</label>
                        <select name="from_warehouse_id" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-rose-50/30">
                            <option value="" disabled selected>-- Pilih Gudang Asal --</option>
                            @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-emerald-800 mb-1">Gudang Tujuan (Masuk)</label>
                        <select name="to_warehouse_id" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-emerald-50/30">
                            <option value="" disabled selected>-- Pilih Gudang Tujuan --</option>
                            @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Pilih Produk</label>
                        <select name="product_sku" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="" disabled selected>-- Pilih Produk --</option>
                            @foreach ($products as $p) <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Jumlah Pemindahan</label>
                        <input type="text" name="quantity" required placeholder="Berapa kuantitas?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Pengiriman Internal (Opsional)</label>
                    <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="hidden">
                    <textarea name="notes" rows="2" placeholder="Cth: Menggunakan mobil box B 1234 CD, driver Budi..." class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                </div>

                <div class="p-3 bg-blue-50 border border-blue-100 rounded text-xs text-blue-800 font-medium">
                    <b>Info Akuntansi:</b> Transaksi ini adalah mutasi barang fisik dan <b>tidak akan</b> memengaruhi Harga Pokok Penjualan (HPP) maupun mencetak beban jurnal di Buku Besar.
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('transferModal').classList.add('hidden')" class="px-5 py-2 text-slate-600 hover:bg-slate-100 rounded-lg font-bold transition-colors">Batal</button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 transition-colors shadow-sm">Proses & Pindahkan Stok</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- HELPER JAVASCRIPT GLOBAL UNTUK INPUT ANGKA -->
    <!-- ========================================== -->
    <script>
        /**
         * Helper 1: Format Ribuan (Saat user mengetik)
         * Tambahkan `oninput="formatRibuan(this)"` pada tag <input type="text">
         */
        function formatRibuan(inputElement) {
            // Hapus semua karakter selain angka (0-9)
            let value = inputElement.value.replace(/[^0-9]/g, '');

            // Format kembali angka dengan titik (standard locale Indonesia)
            if (value !== '') {
                inputElement.value = parseInt(value, 10).toLocaleString('id-ID');
            } else {
                inputElement.value = '';
            }
        }

        /**
         * Helper 2: Hapus Titik Sebelum Submit Form
         * Tambahkan `onsubmit="unformatRibuan(this)"` pada tag <form>
         * Tambahkan class `format-ribuan` pada input terkait agar terdeteksi
         */
        function unformatRibuan(formElement) {
            let formattedInputs = formElement.querySelectorAll('.format-ribuan');
            formattedInputs.forEach(input => {
                // Hilangkan semua titik sebelum data dikirim ke Controller/Database
                input.value = input.value.replace(/\./g, '');
            });
        }

        // FUNGSI UNTUK MODAL GUDANG CEPAT (AJAX)
        function openQuickWarehouseModal() {
            document.getElementById('quickWarehouseModal').classList.remove('hidden');
        }

        function closeQuickWarehouseModal() {
            document.getElementById('quickWarehouseModal').classList.add('hidden');
            document.getElementById('quickWarehouseForm').reset();
        }

        async function submitQuickWarehouse(e) {
            e.preventDefault();
            const form = document.getElementById('quickWarehouseForm');
            const btn = document.getElementById('btnSaveWarehouse');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerText = 'Menyimpan...';

            try {
                const response = await fetch("{{ route('warehouses.store') }}", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },
                    body: formData
                });
                const result = await response.json();

                if (response.ok && result.success) {
                    // Buat opsi dropdown baru secara dinamis
                    const newOption = document.createElement("option");
                    newOption.value = result.warehouse.id;
                    newOption.text = `[${result.warehouse.code}] ${result.warehouse.name}`;

                    const dropdown = document.getElementById('warehouseDropdown');
                    dropdown.add(newOption);
                    dropdown.value = result.warehouse.id; // Otomatis pilih gudang yang baru dibuat

                    closeQuickWarehouseModal();
                    alert('Gudang berhasil ditambahkan dan dipilih!');
                } else {
                    alert(result.message || 'Gagal menambahkan gudang.');
                }
            } catch (error) {
                alert('Terjadi kesalahan jaringan.');
            } finally {
                btn.disabled = false;
                btn.innerText = 'Simpan Data';
            }
        }

        function openInvModal(mode, adj = null) {
            const modal = document.getElementById('invModal');
            const form = document.getElementById('invForm');

            if (mode === 'edit') {
                document.getElementById('invModalTitle').innerText = "Edit Data Stock Opname";
                document.getElementById('invFormMethod').value = "PUT";
                form.action = `/inventory/${adj.id}`;

                // Isi formulir dengan data lama
                document.getElementById('inpDate').value = adj.date.split(' ')[0]; // Ambil Y-m-d
                document.getElementById('inpWarehouse').value = adj.warehouse_id;
                document.getElementById('inpProduct').value = adj.product_sku;
                document.getElementById('inpType').value = adj.type;

                const qtyInput = document.getElementById('inpQty');
                qtyInput.value = adj.quantity;
                formatRibuan(qtyInput); // Panggil fungsi ribuan agar format titik langsung muncul

                document.getElementById('inpReason').value = adj.reason;
            } else {
                document.getElementById('invModalTitle').innerText = "Form Penyesuaian Stok Gudang";
                document.getElementById('invFormMethod').value = "POST";
                form.action = "{{ route('inventory.adjust') }}";
                form.reset();
            }

            modal.classList.remove('hidden');
        }

        function closeInvModal() {
            document.getElementById('invModal').classList.add('hidden');
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10">
        <div class="flex justify-between items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                    <i data-feather="archive" class="text-teal-600 w-7 h-7"></i> Stok & Penyesuaian
                </h1>
                <p class="text-slate-500 mt-1">Sesuaikan jumlah stok fisik per Gudang dan otomatis catat selisih persediaan
                </p>
            </div>

            <!-- Cek Hak Akses CREATE (C) -->
            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <button onclick="openInvModal('create')"
                    class="bg-teal-600 hover:bg-teal-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                    <i data-feather="plus" class="w-4 h-4"></i> Stock Opname
                </button>
            @endif
        </div>

        <!-- Tabel Riwayat Penyesuaian Stok -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-white border-b border-slate-200">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 w-28">Tanggal</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Gudang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Tipe Mutasi</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center w-28">Selisih Qty</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right w-36">Nilai Barang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Alasan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr class="border-b border-slate-50 hover:bg-slate-50">
                                <!-- Menampilkan Tanggal beserta JAM (H:i) dari waktu aktual sistem -->
                                <td class="p-4 text-sm font-mono text-slate-500">
                                    {{ \Carbon\Carbon::parse($adj->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="p-4 text-sm font-bold text-indigo-700">{{ $adj->warehouse->name ?? '-' }}</td>
                                <td class="p-4 text-sm font-bold text-slate-700">[{{ $adj->product_sku }}]
                                    {{ $adj->product->name }}</td>
                                <td class="p-4 text-center">
                                    @if ($adj->type === 'Penambahan')
                                        <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 px-2 py-1 rounded text-xs font-bold">
                                            <i data-feather="arrow-up-right" class="w-3 h-3"></i> Tambah
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 bg-red-100 text-red-700 px-2 py-1 rounded text-xs font-bold">
                                            <i data-feather="arrow-down-right" class="w-3 h-3"></i> Kurang
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-sm font-bold text-center">
                                    {{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit }}</td>
                                <td class="p-4 text-sm font-medium text-slate-600 text-right">Rp
                                    {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                                <td class="p-4 text-sm text-slate-500 italic">{{ $adj->reason }}</td>

                                <!-- KOLOM AKSI (UPDATE & DELETE) -->
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">

                                        <!-- Cek Hak Akses UPDATE (U) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Inventori'))
                                            <button onclick="openInvModal('edit', {{ json_encode($adj) }})"
                                                class="text-blue-500 hover:bg-blue-100 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200"
                                                title="Ubah Keseluruhan Data">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- Cek Hak Akses DELETE (D) DENGAN SWAL -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Inventori'))
                                            <form action="{{ route('inventory.destroy', $adj->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="confirmDelete(event, this)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 hover:bg-red-100 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200"
                                                    title="Batalkan & Hapus">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500">Belum ada riwayat penyesuaian stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Dinamis (Create & Edit) -->
        <div id="invModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="invModalContent" class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 id="invModalTitle" class="text-xl font-bold text-slate-800">Form Penyesuaian Stok Gudang</h3>
                    <button type="button" onclick="closeInvModal()" class="text-slate-400 hover:text-red-500 bg-white rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="invForm" action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <input type="hidden" name="_method" id="invFormMethod" value="POST">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal</label>
                            <input type="date" name="date" id="inpDate" required value="{{ date('Y-m-d') }}" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-bold text-indigo-900">Lokasi Gudang</label>
                                <button type="button" onclick="openQuickWarehouseModal()" class="text-xs font-bold text-indigo-600 hover:text-indigo-800 hover:underline flex items-center gap-1">
                                    <i data-feather="plus" class="w-3 h-3"></i> Tambah Baru
                                </button>
                            </div>
                            <select name="warehouse_id" id="inpWarehouse" required class="w-full border border-indigo-200 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="" disabled selected>-- Pilih Gudang --</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-teal-900 mb-1">Pilih Produk</label>
                        <select name="product_sku" id="inpProduct" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="" disabled selected>-- Pilih Produk --</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 bg-teal-50 p-4 rounded-lg border border-teal-100">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Tipe Penyesuaian</label>
                            <select name="type" id="inpType" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold">
                                <option value="Penambahan">➕ Penambahan Stok</option>
                                <option value="Pengurangan">➖ Pengurangan Stok</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Kuantitas Selisih</label>
                            <input type="text" name="quantity" id="inpQty" required placeholder="Berapa qty?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan Penyesuaian</label>
                        <textarea name="reason" id="inpReason" required rows="2" placeholder="Cth: Barang rusak..." class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeInvModal()" class="px-5 py-2.5 text-slate-600 hover:bg-slate-100 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-md transition-colors">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan & Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL POP-UP TAMBAH GUDANG CEPAT -->
        <div id="quickWarehouseModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-[60] p-4 backdrop-blur-sm transition-all">
            <div id="quickWarehouseContent" class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-indigo-600 transform transition-transform scale-95 origin-center">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-lg font-bold text-slate-800">Tambah Gudang Baru</h3>
                    <button type="button" onclick="closeQuickWarehouseModal()" class="text-slate-400 hover:text-red-500 bg-white rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="quickWarehouseForm" onsubmit="submitQuickWarehouse(event)" class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Kode Gudang</label>
                        <input type="text" name="code" required placeholder="Misal: WH-002" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono uppercase bg-slate-50">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Gudang / Cabang</label>
                        <input type="text" name="name" required placeholder="Misal: Gudang Transit Jakarta" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-medium">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Alamat Lokasi (Opsional)</label>
                        <textarea name="location" rows="3" placeholder="Alamat lengkap gudang..." class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm resize-none"></textarea>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2 border-t border-slate-100">
                        <button type="button" onclick="closeQuickWarehouseModal()" class="px-4 py-2 text-slate-600 hover:bg-slate-100 rounded-lg text-sm font-bold transition-colors">Batal</button>
                        <button type="submit" id="btnSaveWarehouse" class="bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Edit Keterangan Stock Opname -->
        <div id="editInvModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="editInvModalContent" class="bg-white rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 class="text-xl font-bold text-slate-800">Ubah Keterangan Opname</h3>
                    <button type="button" onclick="closeEditInvModal()" class="text-slate-400 hover:text-red-500 bg-white rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" id="editInvForm" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan / Keterangan Baru</label>
                        <textarea name="reason" id="editReason" required rows="3" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none"></textarea>
                        <div class="mt-2 p-3 bg-teal-50 border border-teal-100 rounded text-xs text-teal-800 font-medium">
                            Sistem hanya mengizinkan pengubahan keterangan teks untuk menjaga integritas jurnal akuntansi. Jika terjadi kesalahan pada angka Qty (jumlah), Anda wajib menekan tombol <b>Hapus</b> untuk membatalkan jurnal, dan membuat Stock Opname baru.
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeEditInvModal()" class="px-5 py-2.5 text-slate-600 hover:bg-slate-100 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white px-6 py-2.5 rounded-lg font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Mutasi Stok (Transfer Antar Gudang) -->
        <div id="transferModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-[55] p-4 backdrop-blur-sm transition-all">
            <div id="transferModalContent" class="bg-white rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-blue-50">
                    <h3 class="text-xl font-bold text-blue-900 flex items-center gap-2">
                        <i data-feather="repeat" class="w-5 h-5"></i> Transfer Stok Internal
                    </h3>
                    <button type="button" onclick="closeTransferModal()" class="text-slate-400 hover:text-red-500 bg-white rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="transferForm" action="{{ route('inventory.transfer') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-rose-800 mb-1">Gudang Asal (Keluar)</label>
                            <select name="from_warehouse_id" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-rose-50/30">
                                <option value="" disabled selected>-- Pilih Gudang Asal --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-emerald-800 mb-1">Gudang Tujuan (Masuk)</label>
                            <select name="to_warehouse_id" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-emerald-50/30">
                                <option value="" disabled selected>-- Pilih Gudang Tujuan --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Pilih Produk</label>
                            <select name="product_sku" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="" disabled selected>-- Pilih Produk --</option>
                                @foreach ($products as $p) <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-1">Jumlah Pemindahan</label>
                            <input type="text" name="quantity" required placeholder="Berapa kuantitas?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Catatan Pengiriman Internal (Opsional)</label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="hidden">
                        <textarea name="notes" rows="2" placeholder="Cth: Menggunakan mobil box B 1234 CD, driver Budi..." class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                    </div>

                    <div class="p-3 bg-blue-50 border border-blue-100 rounded text-xs text-blue-800 font-medium">
                        <b>Info Akuntansi:</b> Transaksi ini adalah mutasi barang fisik dan <b>tidak akan</b> memengaruhi Harga Pokok Penjualan (HPP) maupun mencetak beban jurnal di Buku Besar.
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                        <button type="button" onclick="closeTransferModal()" class="px-5 py-2.5 text-slate-600 hover:bg-slate-100 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 transition-colors shadow-md">
                            <i data-feather="repeat" class="w-4 h-4"></i> Proses Pindahkan Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- HELPER JAVASCRIPT GLOBAL & SWEETALERT2     -->
    <!-- ========================================== -->
    <script>
        // --- SWEETALERT2: PESAN GLOBAL (SESSION) ---
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Gagal!',
                    text: '{{ session('error') }}',
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        // --- SWEETALERT2: KONFIRMASI HAPUS / ROLLBACK ---
        function confirmDelete(event, form) {
            event.preventDefault();

            Swal.fire({
                title: 'Batalkan Stock Opname?',
                html: `Yakin ingin membatalkan Penyesuaian Stok ini secara permanen?<br><br><span class="text-sm text-red-500 font-medium">Stok fisik akan dikembalikan (Rollback) ke posisi semula!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> Ya, Batalkan!',
                cancelButtonText: 'Kembali',
                reverseButtons: true,
                didOpen: () => { if (typeof feather !== 'undefined') feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses Pembatalan...',
                        text: 'Melakukan rollback stok dan menghapus jurnal...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                    form.submit();
                }
            });
        }

        // --- SWEETALERT2: ANIMASI LOADING SAAT SUBMIT ---
        ['invForm', 'transferForm'].forEach(formId => {
            const form = document.getElementById(formId);
            if(form) {
                form.addEventListener('submit', function() {
                    Swal.fire({
                        title: 'Menyimpan Data...',
                        text: 'Sistem sedang memproses transaksi dan mutasi gudang.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                });
            }
        });

        // --- FORMAT ANGKA RIBUAN ---
        function formatRibuan(inputElement) {
            let value = inputElement.value.replace(/[^0-9]/g, '');
            if (value !== '') {
                inputElement.value = parseInt(value, 10).toLocaleString('id-ID');
            } else {
                inputElement.value = '';
            }
        }

        function unformatRibuan(formElement) {
            let formattedInputs = formElement.querySelectorAll('.format-ribuan');
            formattedInputs.forEach(input => {
                input.value = input.value.replace(/\./g, '');
            });
        }

        // --- LOGIKA MODAL AJAX (TAMBAH GUDANG CEPAT) ---
        function openQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.getElementById('quickWarehouseForm').reset();
            }, 150);
        }

        async function submitQuickWarehouse(e) {
            e.preventDefault();
            const form = document.getElementById('quickWarehouseForm');
            const btn = document.getElementById('btnSaveWarehouse');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerHTML = '<i class="w-4 h-4 animate-spin border-2 border-white border-t-transparent rounded-full inline-block mr-2"></i> Menyimpan...';

            try {
                const response = await fetch("{{ route('warehouses.store') }}", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },
                    body: formData
                });
                const result = await response.json();

                if (response.ok && result.success) {
                    const newOption = document.createElement("option");
                    newOption.value = result.warehouse.id;
                    newOption.text = `[${result.warehouse.code}] ${result.warehouse.name}`;

                    const dropdown = document.getElementById('inpWarehouse'); // Id select gudang di form inv
                    dropdown.add(newOption);
                    dropdown.value = result.warehouse.id;

                    closeQuickWarehouseModal();

                    Swal.fire({
                        icon: 'success',
                        title: 'Tersimpan!',
                        text: 'Gudang berhasil ditambahkan dan dipilih.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan!',
                        text: result.message || 'Kode Gudang mungkin sudah digunakan.',
                        confirmButtonColor: '#3b82f6'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Jaringan',
                    text: 'Tidak dapat menghubungi server. Periksa koneksi internet Anda.',
                    confirmButtonColor: '#3b82f6'
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-feather="save" class="w-4 h-4"></i> Simpan Data';
                feather.replace();
            }
        }

        // --- LOGIKA MODAL INVENTORI / STOCK OPNAME UTAMA ---
        function openInvModal(mode, adj = null) {
            const modal = document.getElementById('invModal');
            const form = document.getElementById('invForm');
            const content = document.getElementById('invModalContent');

            if (mode === 'edit') {
                document.getElementById('invModalTitle').innerText = "Edit Data Stock Opname";
                document.getElementById('invFormMethod').value = "PUT";
                form.action = `/inventory/${adj.id}`;

                document.getElementById('inpDate').value = adj.date.split(' ')[0];
                document.getElementById('inpWarehouse').value = adj.warehouse_id;
                document.getElementById('inpProduct').value = adj.product_sku;
                document.getElementById('inpType').value = adj.type;

                const qtyInput = document.getElementById('inpQty');
                qtyInput.value = adj.quantity;
                formatRibuan(qtyInput);

                document.getElementById('inpReason').value = adj.reason;
            } else {
                document.getElementById('invModalTitle').innerText = "Form Penyesuaian Stok Gudang";
                document.getElementById('invFormMethod').value = "POST";
                form.action = "{{ route('inventory.adjust') }}";
                form.reset();
                document.getElementById('inpDate').value = '{{ date("Y-m-d") }}';
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeInvModal() {
            const modal = document.getElementById('invModal');
            const content = document.getElementById('invModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL EDIT ALASAN (KHUSUS) ---
        function openEditInvModal(adj) {
            const modal = document.getElementById('editInvModal');
            const form = document.getElementById('editInvForm');
            const content = document.getElementById('editInvModalContent');

            form.action = `/inventory/${adj.id}`;
            document.getElementById('editReason').value = adj.reason;

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeEditInvModal() {
            const modal = document.getElementById('editInvModal');
            const content = document.getElementById('editInvModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL TRANSFER STOK ---
        function openTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex justify-between items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="archive" class="text-teal-600 dark:text-teal-400 w-7 h-7"></i> Stok & Penyesuaian
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">Sesuaikan jumlah stok fisik per Gudang dan otomatis catat selisih persediaan
                </p>
            </div>

            <!-- Cek Hak Akses CREATE (C) -->
            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <button onclick="openInvModal('create')"
                    class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                    <i data-feather="plus" class="w-4 h-4"></i> Stock Opname
                </button>
            @endif
        </div>

        <!-- Tabel Riwayat Penyesuaian Stok -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-white dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-28">Tanggal</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Gudang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">Tipe Mutasi</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">Selisih Qty</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right w-36">Nilai Barang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Alasan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <!-- Menampilkan Tanggal beserta JAM (H:i) dari waktu aktual sistem -->
                                <td class="p-4 text-sm font-mono text-slate-500 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($adj->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="p-4 text-sm font-bold text-indigo-700 dark:text-indigo-400">{{ $adj->warehouse->name ?? '-' }}</td>
                                <td class="p-4 text-sm font-bold text-slate-700 dark:text-slate-200">[{{ $adj->product_sku }}]
                                    {{ $adj->product->name }}</td>
                                <td class="p-4 text-center">
                                    @if ($adj->type === 'Penambahan')
                                        <span class="inline-flex items-center gap-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-up-right" class="w-3 h-3"></i> Tambah
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-down-right" class="w-3 h-3"></i> Kurang
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-sm font-bold text-center text-slate-800 dark:text-white">
                                    {{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit }}</td>
                                <td class="p-4 text-sm font-medium text-slate-600 dark:text-slate-300 text-right">Rp
                                    {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                                <td class="p-4 text-sm text-slate-500 dark:text-slate-400 italic">{{ $adj->reason }}</td>

                                <!-- KOLOM AKSI (UPDATE & DELETE) -->
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">

                                        <!-- Cek Hak Akses UPDATE (U) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Inventori'))
                                            <button onclick="openInvModal('edit', {{ json_encode($adj) }})"
                                                class="text-blue-500 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                                                title="Ubah Keseluruhan Data">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- Cek Hak Akses DELETE (D) DENGAN SWAL -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Inventori'))
                                            <form action="{{ route('inventory.destroy', $adj->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="confirmDelete(event, this)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200 dark:hover:border-red-800"
                                                    title="Batalkan & Hapus">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500 dark:text-slate-400">Belum ada riwayat penyesuaian stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Dinamis (Create & Edit) -->
        <div id="invModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="invModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 id="invModalTitle" class="text-xl font-bold text-slate-800 dark:text-white">Form Penyesuaian Stok Gudang</h3>
                    <button type="button" onclick="closeInvModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="invForm" action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <input type="hidden" name="_method" id="invFormMethod" value="POST">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal</label>
                            <input type="date" name="date" id="inpDate" required value="{{ date('Y-m-d') }}" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 dark:color-scheme-dark transition-colors">
                            <style>.dark\:color-scheme-dark::-webkit-calendar-picker-indicator { filter: invert(1); }</style>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-bold text-indigo-900 dark:text-indigo-400">Lokasi Gudang</label>
                                <button type="button" onclick="openQuickWarehouseModal()" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline flex items-center gap-1">
                                    <i data-feather="plus" class="w-3 h-3"></i> Tambah Baru
                                </button>
                            </div>
                            <select name="warehouse_id" id="inpWarehouse" required class="w-full border border-indigo-200 dark:border-indigo-800/50 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 transition-colors">
                                <option value="" disabled selected>-- Pilih Gudang --</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-teal-900 dark:text-teal-400 mb-1">Pilih Produk</label>
                        <select name="product_sku" id="inpProduct" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                            <option value="" disabled selected>-- Pilih Produk --</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-100 dark:border-teal-900/30 transition-colors">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Tipe Penyesuaian</label>
                            <select name="type" id="inpType" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold transition-colors">
                                <option value="Penambahan">➕ Penambahan Stok</option>
                                <option value="Pengurangan">➖ Pengurangan Stok</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Kuantitas Selisih</label>
                            <input type="text" name="quantity" id="inpQty" required placeholder="Berapa qty?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan Penyesuaian</label>
                        <textarea name="reason" id="inpReason" required rows="2" placeholder="Cth: Barang rusak..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeInvModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-md transition-colors">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan & Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL POP-UP TAMBAH GUDANG CEPAT -->
        <div id="quickWarehouseModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[60] p-4 backdrop-blur-sm transition-all">
            <div id="quickWarehouseContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-indigo-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">Tambah Gudang Baru</h3>
                    <button type="button" onclick="closeQuickWarehouseModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="quickWarehouseForm" onsubmit="submitQuickWarehouse(event)" class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode Gudang</label>
                        <input type="text" name="code" required placeholder="Misal: WH-002" class="w-full border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono uppercase transition-colors">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Gudang / Cabang</label>
                        <input type="text" name="name" required placeholder="Misal: Gudang Transit Jakarta" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-medium transition-colors">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alamat Lokasi (Opsional)</label>
                        <textarea name="location" rows="3" placeholder="Alamat lengkap gudang..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm resize-none transition-colors"></textarea>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeQuickWarehouseModal()" class="px-4 py-2 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-sm font-bold transition-colors">Batal</button>
                        <button type="submit" id="btnSaveWarehouse" class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Edit Keterangan Stock Opname -->
        <div id="editInvModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="editInvModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-xl font-bold text-slate-800 dark:text-white">Ubah Keterangan Opname</h3>
                    <button type="button" onclick="closeEditInvModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" id="editInvForm" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan / Keterangan Baru</label>
                        <textarea name="reason" id="editReason" required rows="3" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                        <div class="mt-2 p-3 bg-teal-50 dark:bg-teal-900/20 border border-teal-100 dark:border-teal-900/30 rounded text-xs text-teal-800 dark:text-teal-400 font-medium transition-colors">
                            Sistem hanya mengizinkan pengubahan keterangan teks untuk menjaga integritas jurnal akuntansi. Jika terjadi kesalahan pada angka Qty (jumlah), Anda wajib menekan tombol <b class="dark:text-teal-300">Hapus</b> untuk membatalkan jurnal, dan membuat Stock Opname baru.
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeEditInvModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Mutasi Stok (Transfer Antar Gudang) -->
        <div id="transferModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[55] p-4 backdrop-blur-sm transition-all">
            <div id="transferModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-blue-50 dark:bg-blue-900/30">
                    <h3 class="text-xl font-bold text-blue-900 dark:text-blue-400 flex items-center gap-2">
                        <i data-feather="repeat" class="w-5 h-5"></i> Transfer Stok Internal
                    </h3>
                    <button type="button" onclick="closeTransferModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="transferForm" action="{{ route('inventory.transfer') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-rose-800 dark:text-rose-400 mb-1">Gudang Asal (Keluar)</label>
                            <select name="from_warehouse_id" required class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-rose-50/30 dark:bg-rose-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>-- Pilih Gudang Asal --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-emerald-800 dark:text-emerald-400 mb-1">Gudang Tujuan (Masuk)</label>
                            <select name="to_warehouse_id" required class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-emerald-50/30 dark:bg-emerald-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>-- Pilih Gudang Tujuan --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Produk</label>
                            <select name="product_sku" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                                <option value="" disabled selected>-- Pilih Produk --</option>
                                @foreach ($products as $p) <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Jumlah Pemindahan</label>
                            <input type="text" name="quantity" required placeholder="Berapa kuantitas?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Pengiriman Internal (Opsional)</label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="hidden">
                        <textarea name="notes" rows="2" placeholder="Cth: Menggunakan mobil box B 1234 CD, driver Budi..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 resize-none transition-colors"></textarea>
                    </div>

                    <div class="p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-900/30 rounded text-xs text-blue-800 dark:text-blue-400 font-medium transition-colors">
                        <b class="dark:text-blue-300">Info Akuntansi:</b> Transaksi ini adalah mutasi barang fisik dan <b>tidak akan</b> memengaruhi Harga Pokok Penjualan (HPP) maupun mencetak beban jurnal di Buku Besar.
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeTransferModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 transition-colors shadow-md">
                            <i data-feather="repeat" class="w-4 h-4"></i> Proses Pindahkan Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- HELPER JAVASCRIPT GLOBAL & SWEETALERT2     -->
    <!-- ========================================== -->
    <script>
        // --- SWEETALERT2: PESAN GLOBAL (SESSION) ---
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Gagal!',
                    text: '{{ session('error') }}',
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        // --- SWEETALERT2: KONFIRMASI HAPUS / ROLLBACK ---
        function confirmDelete(event, form) {
            event.preventDefault();

            Swal.fire({
                title: 'Batalkan Stock Opname?',
                html: `Yakin ingin membatalkan Penyesuaian Stok ini secara permanen?<br><br><span class="text-sm text-red-500 font-medium">Stok fisik akan dikembalikan (Rollback) ke posisi semula!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> Ya, Batalkan!',
                cancelButtonText: 'Kembali',
                reverseButtons: true,
                didOpen: () => { if (typeof feather !== 'undefined') feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses Pembatalan...',
                        text: 'Melakukan rollback stok dan menghapus jurnal...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                    form.submit();
                }
            });
        }

        // --- SWEETALERT2: ANIMASI LOADING SAAT SUBMIT ---
        ['invForm', 'transferForm'].forEach(formId => {
            const form = document.getElementById(formId);
            if(form) {
                form.addEventListener('submit', function() {
                    Swal.fire({
                        title: 'Menyimpan Data...',
                        text: 'Sistem sedang memproses transaksi dan mutasi gudang.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                });
            }
        });

        // --- FORMAT ANGKA RIBUAN ---
        function formatRibuan(inputElement) {
            let value = inputElement.value.replace(/[^0-9]/g, '');
            if (value !== '') {
                inputElement.value = parseInt(value, 10).toLocaleString('id-ID');
            } else {
                inputElement.value = '';
            }
        }

        function unformatRibuan(formElement) {
            let formattedInputs = formElement.querySelectorAll('.format-ribuan');
            formattedInputs.forEach(input => {
                input.value = input.value.replace(/\./g, '');
            });
        }

        // --- LOGIKA MODAL AJAX (TAMBAH GUDANG CEPAT) ---
        function openQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.getElementById('quickWarehouseForm').reset();
            }, 150);
        }

        async function submitQuickWarehouse(e) {
            e.preventDefault();
            const form = document.getElementById('quickWarehouseForm');
            const btn = document.getElementById('btnSaveWarehouse');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerHTML = '<i class="w-4 h-4 animate-spin border-2 border-white border-t-transparent rounded-full inline-block mr-2"></i> Menyimpan...';

            try {
                const response = await fetch("{{ route('warehouses.store') }}", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },
                    body: formData
                });
                const result = await response.json();

                if (response.ok && result.success) {
                    const newOption = document.createElement("option");
                    newOption.value = result.warehouse.id;
                    newOption.text = `[${result.warehouse.code}] ${result.warehouse.name}`;

                    const dropdown = document.getElementById('inpWarehouse'); // Id select gudang di form inv
                    dropdown.add(newOption);
                    dropdown.value = result.warehouse.id;

                    closeQuickWarehouseModal();

                    Swal.fire({
                        icon: 'success',
                        title: 'Tersimpan!',
                        text: 'Gudang berhasil ditambahkan dan dipilih.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan!',
                        text: result.message || 'Kode Gudang mungkin sudah digunakan.',
                        confirmButtonColor: '#3b82f6'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Jaringan',
                    text: 'Tidak dapat menghubungi server. Periksa koneksi internet Anda.',
                    confirmButtonColor: '#3b82f6'
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-feather="save" class="w-4 h-4"></i> Simpan Data';
                feather.replace();
            }
        }

        // --- LOGIKA MODAL INVENTORI / STOCK OPNAME UTAMA ---
        function openInvModal(mode, adj = null) {
            const modal = document.getElementById('invModal');
            const form = document.getElementById('invForm');
            const content = document.getElementById('invModalContent');

            if (mode === 'edit') {
                document.getElementById('invModalTitle').innerText = "Edit Data Stock Opname";
                document.getElementById('invFormMethod').value = "PUT";
                form.action = `/inventory/${adj.id}`;

                document.getElementById('inpDate').value = adj.date.split(' ')[0];
                document.getElementById('inpWarehouse').value = adj.warehouse_id;
                document.getElementById('inpProduct').value = adj.product_sku;
                document.getElementById('inpType').value = adj.type;

                const qtyInput = document.getElementById('inpQty');
                qtyInput.value = adj.quantity;
                formatRibuan(qtyInput);

                document.getElementById('inpReason').value = adj.reason;
            } else {
                document.getElementById('invModalTitle').innerText = "Form Penyesuaian Stok Gudang";
                document.getElementById('invFormMethod').value = "POST";
                form.action = "{{ route('inventory.adjust') }}";
                form.reset();
                document.getElementById('inpDate').value = '{{ date("Y-m-d") }}';
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeInvModal() {
            const modal = document.getElementById('invModal');
            const content = document.getElementById('invModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL EDIT ALASAN (KHUSUS) ---
        function openEditInvModal(adj) {
            const modal = document.getElementById('editInvModal');
            const form = document.getElementById('editInvForm');
            const content = document.getElementById('editInvModalContent');

            form.action = `/inventory/${adj.id}`;
            document.getElementById('editReason').value = adj.reason;

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeEditInvModal() {
            const modal = document.getElementById('editInvModal');
            const content = document.getElementById('editInvModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL TRANSFER STOK ---
        function openTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="archive" class="text-teal-600 dark:text-teal-400 w-7 h-7"></i> Stok & Penyesuaian
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">Sesuaikan jumlah stok fisik per Gudang dan otomatis catat selisih persediaan
                </p>
            </div>

            <!-- Cek Hak Akses CREATE (C) -->
            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <!-- TOMBOL MUTASI ANTAR GUDANG YANG SEBELUMNYA HILANG KINI DITAMBAHKAN -->
                    <button onclick="openTransferModal()"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="repeat" class="w-4 h-4"></i> Mutasi Antar Gudang
                    </button>

                    <button onclick="openInvModal('create')"
                        class="w-full sm:w-auto bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> Stock Opname
                    </button>
                </div>
            @endif
        </div>

        <!-- Tabel Riwayat Penyesuaian Stok -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-white dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-28">Tanggal</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Gudang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">Tipe Mutasi</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">Selisih Qty</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right w-36">Nilai Barang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Alasan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="p-4 text-sm font-mono text-slate-500 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($adj->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="p-4 text-sm font-bold text-indigo-700 dark:text-indigo-400">{{ $adj->warehouse->name ?? '-' }}</td>
                                <td class="p-4 text-sm font-bold text-slate-700 dark:text-slate-200">[{{ $adj->product_sku }}]
                                    {{ $adj->product->name }}</td>
                                <td class="p-4 text-center">
                                    @if ($adj->type === 'Penambahan')
                                        <span class="inline-flex items-center gap-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-up-right" class="w-3 h-3"></i> Tambah
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-down-right" class="w-3 h-3"></i> Kurang
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-sm font-bold text-center text-slate-800 dark:text-white">
                                    {{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit }}</td>
                                <td class="p-4 text-sm font-medium text-slate-600 dark:text-slate-300 text-right">Rp
                                    {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                                <td class="p-4 text-sm text-slate-500 dark:text-slate-400 italic">{{ $adj->reason }}</td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">

                                        @if (\App\Models\CompanySetting::canAction('U', 'Inventori'))
                                            <button onclick="openInvModal('edit', {{ json_encode($adj) }})"
                                                class="text-blue-500 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                                                title="Ubah Keseluruhan Data">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        @if (\App\Models\CompanySetting::canAction('D', 'Inventori'))
                                            <form action="{{ route('inventory.destroy', $adj->id) }}" method="POST" class="inline" onsubmit="confirmDelete(event, this)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200 dark:hover:border-red-800"
                                                    title="Batalkan & Hapus">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500 dark:text-slate-400">Belum ada riwayat penyesuaian stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Dinamis (Create & Edit) -->
        <div id="invModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="invModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 id="invModalTitle" class="text-xl font-bold text-slate-800 dark:text-white">Form Penyesuaian Stok Gudang</h3>
                    <button type="button" onclick="closeInvModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="invForm" action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <input type="hidden" name="_method" id="invFormMethod" value="POST">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal</label>
                            <input type="date" name="date" id="inpDate" required value="{{ date('Y-m-d') }}" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 dark:color-scheme-dark transition-colors">
                            <style>.dark\:color-scheme-dark::-webkit-calendar-picker-indicator { filter: invert(1); }</style>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-bold text-indigo-900 dark:text-indigo-400">Lokasi Gudang</label>
                                <button type="button" onclick="openQuickWarehouseModal()" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline flex items-center gap-1">
                                    <i data-feather="plus" class="w-3 h-3"></i> Tambah Baru
                                </button>
                            </div>
                            <select name="warehouse_id" id="inpWarehouse" required class="w-full border border-indigo-200 dark:border-indigo-800/50 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 transition-colors">
                                <option value="" disabled selected>-- Pilih Gudang --</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-teal-900 dark:text-teal-400 mb-1">Pilih Produk</label>
                        <select name="product_sku" id="inpProduct" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                            <option value="" disabled selected>-- Pilih Produk --</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-100 dark:border-teal-900/30 transition-colors">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Tipe Penyesuaian</label>
                            <select name="type" id="inpType" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold transition-colors">
                                <option value="Penambahan">➕ Penambahan Stok</option>
                                <option value="Pengurangan">➖ Pengurangan Stok</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Kuantitas Selisih</label>
                            <input type="text" name="quantity" id="inpQty" required placeholder="Berapa qty?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan Penyesuaian</label>
                        <textarea name="reason" id="inpReason" required rows="2" placeholder="Cth: Barang rusak..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeInvModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-md transition-colors">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan & Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL POP-UP TAMBAH GUDANG CEPAT -->
        <div id="quickWarehouseModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[60] p-4 backdrop-blur-sm transition-all">
            <div id="quickWarehouseContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-indigo-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">Tambah Gudang Baru</h3>
                    <button type="button" onclick="closeQuickWarehouseModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="quickWarehouseForm" onsubmit="submitQuickWarehouse(event)" class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode Gudang</label>
                        <input type="text" name="code" required placeholder="Misal: WH-002" class="w-full border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono uppercase transition-colors">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Gudang / Cabang</label>
                        <input type="text" name="name" required placeholder="Misal: Gudang Transit Jakarta" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-medium transition-colors">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alamat Lokasi (Opsional)</label>
                        <textarea name="location" rows="3" placeholder="Alamat lengkap gudang..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm resize-none transition-colors"></textarea>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeQuickWarehouseModal()" class="px-4 py-2 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-sm font-bold transition-colors">Batal</button>
                        <button type="submit" id="btnSaveWarehouse" class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Edit Keterangan Stock Opname -->
        <div id="editInvModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="editInvModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-xl font-bold text-slate-800 dark:text-white">Ubah Keterangan Opname</h3>
                    <button type="button" onclick="closeEditInvModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" id="editInvForm" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan / Keterangan Baru</label>
                        <textarea name="reason" id="editReason" required rows="3" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                        <div class="mt-2 p-3 bg-teal-50 dark:bg-teal-900/20 border border-teal-100 dark:border-teal-900/30 rounded text-xs text-teal-800 dark:text-teal-400 font-medium transition-colors">
                            Sistem hanya mengizinkan pengubahan keterangan teks untuk menjaga integritas jurnal akuntansi. Jika terjadi kesalahan pada angka Qty (jumlah), Anda wajib menekan tombol <b class="dark:text-teal-300">Hapus</b> untuk membatalkan jurnal, dan membuat Stock Opname baru.
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeEditInvModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Mutasi Stok (Transfer Antar Gudang) -->
        <div id="transferModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[55] p-4 backdrop-blur-sm transition-all">
            <div id="transferModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-blue-50 dark:bg-blue-900/30">
                    <h3 class="text-xl font-bold text-blue-900 dark:text-blue-400 flex items-center gap-2">
                        <i data-feather="repeat" class="w-5 h-5"></i> Transfer Stok Internal
                    </h3>
                    <button type="button" onclick="closeTransferModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="transferForm" action="{{ route('inventory.transfer') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-rose-800 dark:text-rose-400 mb-1">Gudang Asal (Keluar)</label>
                            <select name="from_warehouse_id" required class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-rose-50/30 dark:bg-rose-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>-- Pilih Gudang Asal --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-emerald-800 dark:text-emerald-400 mb-1">Gudang Tujuan (Masuk)</label>
                            <select name="to_warehouse_id" required class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-emerald-50/30 dark:bg-emerald-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>-- Pilih Gudang Tujuan --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Produk</label>
                            <select name="product_sku" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                                <option value="" disabled selected>-- Pilih Produk --</option>
                                @foreach ($products as $p) <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Jumlah Pemindahan</label>
                            <input type="text" name="quantity" required placeholder="Berapa kuantitas?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Pengiriman Internal (Opsional)</label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="hidden">
                        <textarea name="notes" rows="2" placeholder="Cth: Menggunakan mobil box B 1234 CD, driver Budi..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 resize-none transition-colors"></textarea>
                    </div>

                    <div class="p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-900/30 rounded text-xs text-blue-800 dark:text-blue-400 font-medium transition-colors">
                        <b class="dark:text-blue-300">Info Akuntansi:</b> Transaksi ini adalah mutasi barang fisik dan <b>tidak akan</b> memengaruhi Harga Pokok Penjualan (HPP) maupun mencetak beban jurnal di Buku Besar.
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeTransferModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 transition-colors shadow-md">
                            <i data-feather="repeat" class="w-4 h-4"></i> Proses Pindahkan Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- HELPER JAVASCRIPT GLOBAL & SWEETALERT2     -->
    <!-- ========================================== -->
    <script>
        // --- SWEETALERT2: PESAN GLOBAL (SESSION) ---
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Gagal!',
                    text: '{{ session('error') }}',
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        // --- SWEETALERT2: KONFIRMASI HAPUS / ROLLBACK ---
        function confirmDelete(event, form) {
            event.preventDefault();

            Swal.fire({
                title: 'Batalkan Stock Opname?',
                html: `Yakin ingin membatalkan Penyesuaian Stok ini secara permanen?<br><br><span class="text-sm text-red-500 font-medium">Stok fisik akan dikembalikan (Rollback) ke posisi semula!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> Ya, Batalkan!',
                cancelButtonText: 'Kembali',
                reverseButtons: true,
                didOpen: () => { if (typeof feather !== 'undefined') feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses Pembatalan...',
                        text: 'Melakukan rollback stok dan menghapus jurnal...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                    form.submit();
                }
            });
        }

        // --- SWEETALERT2: ANIMASI LOADING SAAT SUBMIT ---
        ['invForm', 'transferForm'].forEach(formId => {
            const form = document.getElementById(formId);
            if(form) {
                form.addEventListener('submit', function() {
                    Swal.fire({
                        title: 'Menyimpan Data...',
                        text: 'Sistem sedang memproses transaksi dan mutasi gudang.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                });
            }
        });

        // --- FORMAT ANGKA RIBUAN ---
        function formatRibuan(inputElement) {
            let value = inputElement.value.replace(/[^0-9]/g, '');
            if (value !== '') {
                inputElement.value = parseInt(value, 10).toLocaleString('id-ID');
            } else {
                inputElement.value = '';
            }
        }

        function unformatRibuan(formElement) {
            let formattedInputs = formElement.querySelectorAll('.format-ribuan');
            formattedInputs.forEach(input => {
                input.value = input.value.replace(/\./g, '');
            });
        }

        // --- LOGIKA MODAL AJAX (TAMBAH GUDANG CEPAT) ---
        function openQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.getElementById('quickWarehouseForm').reset();
            }, 150);
        }

        async function submitQuickWarehouse(e) {
            e.preventDefault();
            const form = document.getElementById('quickWarehouseForm');
            const btn = document.getElementById('btnSaveWarehouse');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerHTML = '<i class="w-4 h-4 animate-spin border-2 border-white border-t-transparent rounded-full inline-block mr-2"></i> Menyimpan...';

            try {
                const response = await fetch("{{ route('warehouses.store') }}", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },
                    body: formData
                });
                const result = await response.json();

                if (response.ok && result.success) {
                    const newOption = document.createElement("option");
                    newOption.value = result.warehouse.id;
                    newOption.text = `[${result.warehouse.code}] ${result.warehouse.name}`;

                    const dropdown = document.getElementById('inpWarehouse'); // Id select gudang di form inv
                    dropdown.add(newOption);
                    dropdown.value = result.warehouse.id;

                    closeQuickWarehouseModal();

                    Swal.fire({
                        icon: 'success',
                        title: 'Tersimpan!',
                        text: 'Gudang berhasil ditambahkan dan dipilih.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan!',
                        text: result.message || 'Kode Gudang mungkin sudah digunakan.',
                        confirmButtonColor: '#3b82f6'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Jaringan',
                    text: 'Tidak dapat menghubungi server. Periksa koneksi internet Anda.',
                    confirmButtonColor: '#3b82f6'
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-feather="save" class="w-4 h-4"></i> Simpan Data';
                feather.replace();
            }
        }

        // --- LOGIKA MODAL INVENTORI / STOCK OPNAME UTAMA ---
        function openInvModal(mode, adj = null) {
            const modal = document.getElementById('invModal');
            const form = document.getElementById('invForm');
            const content = document.getElementById('invModalContent');

            if (mode === 'edit') {
                document.getElementById('invModalTitle').innerText = "Edit Data Stock Opname";
                document.getElementById('invFormMethod').value = "PUT";
                form.action = `/inventory/${adj.id}`;

                document.getElementById('inpDate').value = adj.date.split(' ')[0];
                document.getElementById('inpWarehouse').value = adj.warehouse_id;
                document.getElementById('inpProduct').value = adj.product_sku;
                document.getElementById('inpType').value = adj.type;

                const qtyInput = document.getElementById('inpQty');
                qtyInput.value = adj.quantity;
                formatRibuan(qtyInput);

                document.getElementById('inpReason').value = adj.reason;
            } else {
                document.getElementById('invModalTitle').innerText = "Form Penyesuaian Stok Gudang";
                document.getElementById('invFormMethod').value = "POST";
                form.action = "{{ route('inventory.adjust') }}";
                form.reset();
                document.getElementById('inpDate').value = '{{ date("Y-m-d") }}';
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeInvModal() {
            const modal = document.getElementById('invModal');
            const content = document.getElementById('invModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL EDIT ALASAN (KHUSUS) ---
        function openEditInvModal(adj) {
            const modal = document.getElementById('editInvModal');
            const form = document.getElementById('editInvForm');
            const content = document.getElementById('editInvModalContent');

            form.action = `/inventory/${adj.id}`;
            document.getElementById('editReason').value = adj.reason;

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeEditInvModal() {
            const modal = document.getElementById('editInvModal');
            const content = document.getElementById('editInvModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL TRANSFER STOK ---
        function openTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <!-- Tom Select (Vanilla JS Searchable Dropdown) -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <style>
        /* Penyesuaian Tom Select agar menyatu dengan Tailwind & Dark Mode */
        .ts-control { background-color: transparent !important; border: none !important; padding: 0.25rem !important; color: inherit !important; box-shadow: none !important; min-height: 0 !important; }
        .dark .ts-control { color: #f8fafc !important; }
        .ts-control > input { color: inherit !important; }
        /* PERBAIKAN Z-INDEX DI SINI AGAR DROPDOWN TIDAK TENGGELAM DI BELAKANG MODAL */
        .ts-dropdown { background-color: #ffffff; border-color: #e2e8f0; border-radius: 0.5rem; overflow: hidden; font-size: 0.875rem; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); z-index: 9999 !important; }
        .dark .ts-dropdown { background-color: #1e293b; border-color: #334155; color: #f8fafc; }
        .ts-dropdown .option { padding: 0.5rem 1rem; }
        .dark .ts-dropdown .option:hover, .dark .ts-dropdown .active { background-color: #334155 !important; color: #ffffff !important; }
        .ts-wrapper.single .ts-control:after { border-color: #94a3b8 transparent transparent transparent; right: 10px; }
        .ts-wrapper.focus .ts-control { box-shadow: none !important; }
    </style>

    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="archive" class="text-teal-600 dark:text-teal-400 w-7 h-7"></i> Stok & Penyesuaian
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">Sesuaikan jumlah stok fisik per Gudang dan otomatis catat selisih persediaan
                </p>
            </div>

            <!-- Cek Hak Akses CREATE (C) -->
            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <button onclick="openTransferModal()"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="repeat" class="w-4 h-4"></i> Mutasi Antar Gudang
                    </button>

                    <button onclick="openInvModal('create')"
                        class="w-full sm:w-auto bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> Stock Opname
                    </button>
                </div>
            @endif
        </div>

        <!-- Tabel Riwayat Penyesuaian Stok -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-white dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-28">Tanggal</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Gudang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">Tipe Mutasi</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">Selisih Qty</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right w-36">Nilai Barang</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Alasan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="p-4 text-sm font-mono text-slate-500 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($adj->created_at)->format('d/m/Y H:i') }}</td>
                                <td class="p-4 text-sm font-bold text-indigo-700 dark:text-indigo-400">{{ $adj->warehouse->name ?? '-' }}</td>
                                <td class="p-4 text-sm font-bold text-slate-700 dark:text-slate-200">[{{ $adj->product_sku }}]
                                    {{ $adj->product->name }}</td>
                                <td class="p-4 text-center">
                                    @if ($adj->type === 'Penambahan')
                                        <span class="inline-flex items-center gap-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-up-right" class="w-3 h-3"></i> Tambah
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-down-right" class="w-3 h-3"></i> Kurang
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-sm font-bold text-center text-slate-800 dark:text-white">
                                    {{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit }}</td>
                                <td class="p-4 text-sm font-medium text-slate-600 dark:text-slate-300 text-right">Rp
                                    {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                                <td class="p-4 text-sm text-slate-500 dark:text-slate-400 italic">{{ $adj->reason }}</td>
                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">

                                        @if (\App\Models\CompanySetting::canAction('U', 'Inventori'))
                                            <button onclick="openInvModal('edit', {{ json_encode($adj) }})"
                                                class="text-blue-500 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                                                title="Ubah Keseluruhan Data">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        @if (\App\Models\CompanySetting::canAction('D', 'Inventori'))
                                            <form action="{{ route('inventory.destroy', $adj->id) }}" method="POST" class="inline" onsubmit="confirmDelete(event, this)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200 dark:hover:border-red-800"
                                                    title="Batalkan & Hapus">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500 dark:text-slate-400">Belum ada riwayat penyesuaian stok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Dinamis (Create & Edit) -->
        <div id="invModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="invModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 id="invModalTitle" class="text-xl font-bold text-slate-800 dark:text-white">Form Penyesuaian Stok Gudang</h3>
                    <button type="button" onclick="closeInvModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="invForm" action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <input type="hidden" name="_method" id="invFormMethod" value="POST">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Tanggal</label>
                            <input type="date" name="date" id="inpDate" required value="{{ date('Y-m-d') }}" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 dark:color-scheme-dark transition-colors">
                            <style>.dark\:color-scheme-dark::-webkit-calendar-picker-indicator { filter: invert(1); }</style>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-bold text-indigo-900 dark:text-indigo-400">Lokasi Gudang</label>
                                <button type="button" onclick="openQuickWarehouseModal()" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline flex items-center gap-1">
                                    <i data-feather="plus" class="w-3 h-3"></i> Tambah Baru
                                </button>
                            </div>
                            <!-- Diterapkan TomSelect disini dengan dropdownParent body -->
                            <select name="warehouse_id" id="inpWarehouse" required class="w-full border border-indigo-200 dark:border-indigo-800/50 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 transition-colors">
                                <option value="" disabled selected>-- Pilih Gudang --</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-teal-900 dark:text-teal-400 mb-1">Pilih Produk</label>
                        <!-- Diterapkan TomSelect disini dengan dropdownParent body -->
                        <select name="product_sku" id="inpProduct" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                            <option value="" disabled selected>-- Ketik untuk mencari Produk --</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4 bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-100 dark:border-teal-900/30 transition-colors">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Tipe Penyesuaian</label>
                            <select name="type" id="inpType" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold transition-colors">
                                <option value="Penambahan">➕ Penambahan Stok</option>
                                <option value="Pengurangan">➖ Pengurangan Stok</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Kuantitas Selisih</label>
                            <input type="text" name="quantity" id="inpQty" required placeholder="Berapa qty?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan Penyesuaian</label>
                        <textarea name="reason" id="inpReason" required rows="2" placeholder="Cth: Barang rusak..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeInvModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-md transition-colors">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan & Jurnal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL POP-UP TAMBAH GUDANG CEPAT -->
        <div id="quickWarehouseModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[60] p-4 backdrop-blur-sm transition-all">
            <div id="quickWarehouseContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-indigo-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">Tambah Gudang Baru</h3>
                    <button type="button" onclick="closeQuickWarehouseModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="quickWarehouseForm" onsubmit="submitQuickWarehouse(event)" class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Kode Gudang</label>
                        <input type="text" name="code" required placeholder="Misal: WH-002" class="w-full border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono uppercase transition-colors">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Gudang / Cabang</label>
                        <input type="text" name="name" required placeholder="Misal: Gudang Transit Jakarta" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-medium transition-colors">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alamat Lokasi (Opsional)</label>
                        <textarea name="location" rows="3" placeholder="Alamat lengkap gudang..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm resize-none transition-colors"></textarea>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeQuickWarehouseModal()" class="px-4 py-2 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-sm font-bold transition-colors">Batal</button>
                        <button type="submit" id="btnSaveWarehouse" class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Edit Keterangan Stock Opname -->
        <div id="editInvModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="editInvModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-xl font-bold text-slate-800 dark:text-white">Ubah Keterangan Opname</h3>
                    <button type="button" onclick="closeEditInvModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" id="editInvForm" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan / Keterangan Baru</label>
                        <textarea name="reason" id="editReason" required rows="3" class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                        <div class="mt-2 p-3 bg-teal-50 dark:bg-teal-900/20 border border-teal-100 dark:border-teal-900/30 rounded text-xs text-teal-800 dark:text-teal-400 font-medium transition-colors">
                            Sistem hanya mengizinkan pengubahan keterangan teks untuk menjaga integritas jurnal akuntansi. Jika terjadi kesalahan pada angka Qty (jumlah), Anda wajib menekan tombol <b class="dark:text-teal-300">Hapus</b> untuk membatalkan jurnal, dan membuat Stock Opname baru.
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeEditInvModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Mutasi Stok (Transfer Antar Gudang) -->
        <div id="transferModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[55] p-4 backdrop-blur-sm transition-all">
            <div id="transferModalContent" class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center transition-colors">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-blue-50 dark:bg-blue-900/30">
                    <h3 class="text-xl font-bold text-blue-900 dark:text-blue-400 flex items-center gap-2">
                        <i data-feather="repeat" class="w-5 h-5"></i> Transfer Stok Internal
                    </h3>
                    <button type="button" onclick="closeTransferModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="transferForm" action="{{ route('inventory.transfer') }}" method="POST" class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-rose-800 dark:text-rose-400 mb-1">Gudang Asal (Keluar)</label>
                            <!-- Diterapkan TomSelect disini dengan dropdownParent body -->
                            <select name="from_warehouse_id" id="transferFromWarehouse" required class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-rose-50/30 dark:bg-rose-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>-- Ketik untuk mencari Gudang Asal --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-emerald-800 dark:text-emerald-400 mb-1">Gudang Tujuan (Masuk)</label>
                            <!-- Diterapkan TomSelect disini dengan dropdownParent body -->
                            <select name="to_warehouse_id" id="transferToWarehouse" required class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-emerald-50/30 dark:bg-emerald-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>-- Ketik untuk mencari Gudang Tujuan --</option>
                                @foreach ($warehouses as $wh) <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}</option> @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Pilih Produk</label>
                            <!-- Diterapkan TomSelect disini dengan dropdownParent body -->
                            <select name="product_sku" id="transferProduct" required class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                                <option value="" disabled selected>-- Ketik untuk mencari Produk --</option>
                                @foreach ($products as $p) <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option> @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">Jumlah Pemindahan</label>
                            <input type="text" name="quantity" id="inpTransferQty" required placeholder="Berapa kuantitas?" oninput="formatRibuan(this)" class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Catatan Pengiriman Internal (Opsional)</label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="hidden">
                        <textarea name="notes" rows="2" placeholder="Cth: Menggunakan mobil box B 1234 CD, driver Budi..." class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 resize-none transition-colors"></textarea>
                    </div>

                    <div class="p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-900/30 rounded text-xs text-blue-800 dark:text-blue-400 font-medium transition-colors">
                        <b class="dark:text-blue-300">Info Akuntansi:</b> Transaksi ini adalah mutasi barang fisik dan <b>tidak akan</b> memengaruhi Harga Pokok Penjualan (HPP) maupun mencetak beban jurnal di Buku Besar.
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeTransferModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">Batal</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 transition-colors shadow-md">
                            <i data-feather="repeat" class="w-4 h-4"></i> Proses Pindahkan Stok
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- HELPER JAVASCRIPT GLOBAL & SWEETALERT2     -->
    <!-- ========================================== -->
    <script>
        // --- INISIALISASI TOM SELECT UNTUK SELURUH DROPDOWN MODAL ---
        document.addEventListener('DOMContentLoaded', function() {
            const tsConfig = {
                create: false,
                dropdownParent: "body",
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            };

            // Inisialisasi Select Form Stock Opname
            if (document.getElementById('inpWarehouse')) new TomSelect('#inpWarehouse', tsConfig);
            if (document.getElementById('inpProduct')) new TomSelect('#inpProduct', tsConfig);

            // Inisialisasi Select Form Transfer
            if (document.getElementById('transferFromWarehouse')) new TomSelect('#transferFromWarehouse', tsConfig);
            if (document.getElementById('transferToWarehouse')) new TomSelect('#transferToWarehouse', tsConfig);
            if (document.getElementById('transferProduct')) new TomSelect('#transferProduct', tsConfig);
        });

        // --- SWEETALERT2: PESAN GLOBAL (SESSION) ---
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Gagal!',
                    text: '{{ session('error') }}',
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        // --- SWEETALERT2: KONFIRMASI HAPUS / ROLLBACK ---
        function confirmDelete(event, form) {
            event.preventDefault();

            Swal.fire({
                title: 'Batalkan Stock Opname?',
                html: `Yakin ingin membatalkan Penyesuaian Stok ini secara permanen?<br><br><span class="text-sm text-red-500 font-medium">Stok fisik akan dikembalikan (Rollback) ke posisi semula!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> Ya, Batalkan!',
                cancelButtonText: 'Kembali',
                reverseButtons: true,
                didOpen: () => { if (typeof feather !== 'undefined') feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Memproses Pembatalan...',
                        text: 'Melakukan rollback stok dan menghapus jurnal...',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                    form.submit();
                }
            });
        }

        // --- SWEETALERT2: ANIMASI LOADING SAAT SUBMIT ---
        ['invForm', 'transferForm'].forEach(formId => {
            const form = document.getElementById(formId);
            if(form) {
                form.addEventListener('submit', function() {
                    Swal.fire({
                        title: 'Menyimpan Data...',
                        text: 'Sistem sedang memproses transaksi dan mutasi gudang.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => { Swal.showLoading(); }
                    });
                });
            }
        });

        // --- FORMAT ANGKA RIBUAN ---
        function formatRibuan(inputElement) {
            let value = inputElement.value.replace(/[^0-9]/g, '');
            if (value !== '') {
                inputElement.value = parseInt(value, 10).toLocaleString('id-ID');
            } else {
                inputElement.value = '';
            }
        }

        function unformatRibuan(formElement) {
            let formattedInputs = formElement.querySelectorAll('.format-ribuan');
            formattedInputs.forEach(input => {
                input.value = input.value.replace(/\./g, '');
            });
        }

        // --- LOGIKA MODAL AJAX (TAMBAH GUDANG CEPAT) ---
        function openQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.getElementById('quickWarehouseForm').reset();
            }, 150);
        }

        async function submitQuickWarehouse(e) {
            e.preventDefault();
            const form = document.getElementById('quickWarehouseForm');
            const btn = document.getElementById('btnSaveWarehouse');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerHTML = '<i class="w-4 h-4 animate-spin border-2 border-white border-t-transparent rounded-full inline-block mr-2"></i> Menyimpan...';

            try {
                const response = await fetch("{{ route('warehouses.store') }}", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },
                    body: formData
                });
                const result = await response.json();

                if (response.ok && result.success) {
                    // Update ke Semua Dropdown Gudang yang aktif menggunakan Tom Select
                    ['inpWarehouse', 'transferFromWarehouse', 'transferToWarehouse'].forEach(id => {
                        const dropdown = document.getElementById(id);
                        if(dropdown) {
                            if (dropdown.tomselect) {
                                dropdown.tomselect.addOption({
                                    value: result.warehouse.id,
                                    text: `[${result.warehouse.code}] ${result.warehouse.name}`
                                });
                                // Otomatis pilih gudang baru hanya di form utama (inpWarehouse)
                                if(id === 'inpWarehouse') dropdown.tomselect.setValue(result.warehouse.id);
                            } else {
                                const newOption = document.createElement("option");
                                newOption.value = result.warehouse.id;
                                newOption.text = `[${result.warehouse.code}] ${result.warehouse.name}`;
                                dropdown.add(newOption);
                                if(id === 'inpWarehouse') dropdown.value = result.warehouse.id;
                            }
                        }
                    });

                    closeQuickWarehouseModal();

                    Swal.fire({
                        icon: 'success',
                        title: 'Tersimpan!',
                        text: 'Gudang berhasil ditambahkan dan dipilih.',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal Menyimpan!',
                        text: result.message || 'Kode Gudang mungkin sudah digunakan.',
                        confirmButtonColor: '#3b82f6'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Jaringan',
                    text: 'Tidak dapat menghubungi server. Periksa koneksi internet Anda.',
                    confirmButtonColor: '#3b82f6'
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-feather="save" class="w-4 h-4"></i> Simpan Data';
                feather.replace();
            }
        }

        // --- LOGIKA MODAL INVENTORI / STOCK OPNAME UTAMA ---
        function openInvModal(mode, adj = null) {
            const modal = document.getElementById('invModal');
            const form = document.getElementById('invForm');
            const content = document.getElementById('invModalContent');

            if (mode === 'edit') {
                document.getElementById('invModalTitle').innerText = "Edit Data Stock Opname";
                document.getElementById('invFormMethod').value = "PUT";
                form.action = `/inventory/${adj.id}`;

                document.getElementById('inpDate').value = adj.date.split(' ')[0];

                let whSelect = document.getElementById('inpWarehouse');
                if(whSelect.tomselect) whSelect.tomselect.setValue(adj.warehouse_id);
                else whSelect.value = adj.warehouse_id;

                let prSelect = document.getElementById('inpProduct');
                if(prSelect.tomselect) prSelect.tomselect.setValue(adj.product_sku);
                else prSelect.value = adj.product_sku;

                document.getElementById('inpType').value = adj.type;

                const qtyInput = document.getElementById('inpQty');
                qtyInput.value = adj.quantity;
                formatRibuan(qtyInput);

                document.getElementById('inpReason').value = adj.reason;
            } else {
                document.getElementById('invModalTitle').innerText = "Form Penyesuaian Stok Gudang";
                document.getElementById('invFormMethod').value = "POST";
                form.action = "{{ route('inventory.adjust') }}";
                form.reset();
                document.getElementById('inpDate').value = '{{ date("Y-m-d") }}';

                // Reset Dropdowns
                if(document.getElementById('inpWarehouse').tomselect) document.getElementById('inpWarehouse').tomselect.clear();
                if(document.getElementById('inpProduct').tomselect) document.getElementById('inpProduct').tomselect.clear();
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeInvModal() {
            const modal = document.getElementById('invModal');
            const content = document.getElementById('invModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL EDIT ALASAN (KHUSUS) ---
        function openEditInvModal(adj) {
            const modal = document.getElementById('editInvModal');
            const form = document.getElementById('editInvForm');
            const content = document.getElementById('editInvModalContent');

            form.action = `/inventory/${adj.id}`;
            document.getElementById('editReason').value = adj.reason;

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeEditInvModal() {
            const modal = document.getElementById('editInvModal');
            const content = document.getElementById('editInvModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }

        // --- LOGIKA MODAL TRANSFER STOK ---
        function openTransferModal() {
            const modal = document.getElementById('transferModal');
            const form = document.getElementById('transferForm');
            const content = document.getElementById('transferModalContent');

            // Reset Form dan TomSelect
            form.reset();
            if(document.getElementById('transferFromWarehouse').tomselect) document.getElementById('transferFromWarehouse').tomselect.clear();
            if(document.getElementById('transferToWarehouse').tomselect) document.getElementById('transferToWarehouse').tomselect.clear();
            if(document.getElementById('transferProduct').tomselect) document.getElementById('transferProduct').tomselect.clear();

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 150);
        }
    </script>
@endsection --}}

@extends('layouts.app')

@section('content')
    <!-- Tom Select (Vanilla JS Searchable Dropdown) -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <style>
        .ts-control {
            background-color: transparent !important;
            border: none !important;
            padding: 0.25rem !important;
            color: inherit !important;
            box-shadow: none !important;
            min-height: 0 !important;
        }

        .dark .ts-control {
            color: #f8fafc !important;
        }

        .ts-control>input {
            color: inherit !important;
        }

        .ts-dropdown {
            background-color: #ffffff;
            border-color: #e2e8f0;
            border-radius: 0.5rem;
            overflow: hidden;
            font-size: 0.875rem;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            z-index: 9999 !important;
        }

        .dark .ts-dropdown {
            background-color: #1e293b;
            border-color: #334155;
            color: #f8fafc;
        }

        .ts-dropdown .option {
            padding: 0.5rem 1rem;
        }

        .dark .ts-dropdown .option:hover,
        .dark .ts-dropdown .active {
            background-color: #334155 !important;
            color: #ffffff !important;
        }

        .ts-wrapper.single .ts-control:after {
            border-color: #94a3b8 transparent transparent transparent;
            right: 10px;
        }

        .ts-wrapper.focus .ts-control {
            box-shadow: none !important;
        }
    </style>

    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="archive" class="text-teal-600 dark:text-teal-400 w-7 h-7"></i>
                    {{ __('Stok & Penyesuaian') }}
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">
                    {{ __('Sesuaikan jumlah stok fisik per Gudang dan otomatis catat selisih persediaan') }}</p>
            </div>

            <!-- Cek Hak Akses CREATE (C) -->
            @if (\App\Models\CompanySetting::canAction('C', 'Inventori'))
                <div class="flex flex-col sm:flex-row gap-3 w-full sm:w-auto">
                    <button onclick="openTransferModal()"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="repeat" class="w-4 h-4"></i> {{ __('Mutasi Antar Gudang') }}
                    </button>
                    <button onclick="openInvModal('create')"
                        class="w-full sm:w-auto bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> {{ __('Stock Opname') }}
                    </button>
                    <button onclick="openStockInModal()"
                        class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-500 dark:hover:bg-emerald-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="arrow-down-circle" class="w-4 h-4"></i> {{ __('Barang Masuk') }}
                    </button>
                    <button onclick="openStockOutModal()"
                        class="w-full sm:w-auto bg-rose-600 hover:bg-rose-700 dark:bg-rose-500 dark:hover:bg-rose-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="arrow-up-circle" class="w-4 h-4"></i> {{ __('Barang Keluar') }}
                    </button>
                </div>
            @endif
        </div>

        <!-- Tabel Riwayat Penyesuaian Stok -->
        <div
            class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead
                        class="bg-white dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-28">
                                {{ __('Tanggal') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Gudang') }}
                            </th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Produk') }}
                            </th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">
                                {{ __('Tipe Mutasi') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">
                                {{ __('Selisih Qty') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right w-36">
                                {{ __('Nilai Barang') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Alasan') }}
                            </th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">
                                {{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($adjustments as $adj)
                            <tr
                                class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                {{-- <td class="p-4 text-sm font-mono text-slate-500 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($adj->created_at)->format('d/m/Y H:i') }}</td> --}}
                                <td class="p-4 text-sm font-mono text-slate-500 dark:text-slate-400">
                                    {{ \Carbon\Carbon::parse($adj->date)->format('d/m/Y') }}
                                </td>
                                <td class="p-4 text-sm font-bold text-indigo-700 dark:text-indigo-400">
                                    {{ $adj->warehouse->name ?? '-' }}</td>
                                <td class="p-4 text-sm font-bold text-slate-700 dark:text-slate-200">
                                    [{{ $adj->product_sku }}]
                                    {{ $adj->product->name }}</td>
                                <td class="p-4 text-center">
                                    @if ($adj->type === 'Penambahan')
                                        <span
                                            class="inline-flex items-center gap-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-up-right" class="w-3 h-3"></i> {{ __('Tambah') }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 px-2 py-1 rounded text-xs font-bold transition-colors">
                                            <i data-feather="arrow-down-right" class="w-3 h-3"></i> {{ __('Kurang') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 text-sm font-bold text-center text-slate-800 dark:text-white">
                                    {{ number_format($adj->quantity, 0, ',', '.') }} {{ $adj->product->unit }}</td>
                                <td class="p-4 text-sm font-medium text-slate-600 dark:text-slate-300 text-right">Rp
                                    {{ number_format($adj->total_value, 0, ',', '.') }}</td>
                                <td class="p-4 text-sm text-slate-500 dark:text-slate-400 italic">{{ $adj->reason }}</td>
                                {{-- <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">

                                        @if (\App\Models\CompanySetting::canAction('U', 'Inventori'))
                                            <button onclick="openInvModal('edit', {{ json_encode($adj) }})"
                                                class="text-blue-500 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                                                title="{{ __('Ubah Keseluruhan Data') }}">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        @if (\App\Models\CompanySetting::canAction('D', 'Inventori'))
                                            <form action="{{ route('inventory.destroy', $adj->id) }}" method="POST"
                                                class="inline" onsubmit="confirmDelete(event, this)">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200 dark:hover:border-red-800"
                                                    title="{{ __('Batalkan & Hapus') }}">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td> --}}

                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        {{-- Link Lihat Foto Bukti Opname --}}
                                        {{-- @if ($adj->evidence_photo)
                                            <a href="{{ asset('storage/' . $adj->evidence_photo) }}" target="_blank"
                                                data-turbo="false"
                                                class="text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 p-2 rounded-lg transition-colors"
                                                title="{{ __('Lihat Foto Bukti Berita Acara') }}">
                                                <i data-feather="image" class="w-4 h-4"></i>
                                            </a>
                                        @endif --}}

                                        @if ($adj->evidence_photo)
                                            <a href="{{ \Illuminate\Support\Facades\Storage::disk('s3')->url($adj->evidence_photo) }}"
                                                target="_blank" data-turbo="false"
                                                class="text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/30 p-2 rounded-lg transition-colors"
                                                title="{{ __('Lihat Foto Bukti Berita Acara') }}">
                                                <i data-feather="image" class="w-4 h-4"></i>
                                            </a>
                                        @endif

                                        {{-- Status & Tombol Approve jika Menunggu Approval --}}
                                        @if ($adj->status === 'Menunggu Approval')
                                            @if (in_array(Auth::user()->role, ['Direktur', 'Developer', 'HEAD/SPV']) ||
                                                    \App\Models\CompanySetting::canAction('U', 'Persetujuan'))
                                                <form action="{{ route('inventory.approve', $adj->id) }}" method="POST"
                                                    class="inline"
                                                    onsubmit="return confirm('Setujui barang keluar ini dan potong stok sekarang?')">
                                                    @csrf
                                                    <button type="submit"
                                                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1 shadow-sm transition-colors">
                                                        <i data-feather="check" class="w-3.5 h-3.5"></i>
                                                        {{ __('Approve') }}
                                                    </button>
                                                </form>
                                            @else
                                                <span
                                                    class="px-2.5 py-1 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded-full text-[11px] font-bold">
                                                    {{ __('Menunggu Bos') }}
                                                </span>
                                            @endif
                                        @else
                                            <span
                                                class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 rounded-full text-[11px] font-bold">
                                                {{ __('Approved') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-8 text-center text-slate-500 dark:text-slate-400">
                                    {{ __('Belum ada riwayat penyesuaian stok.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Form Dinamis (Create & Edit) -->
        <div id="invModal"
            class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="invModalContent"
                class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div
                    class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 id="invModalTitle" class="text-xl font-bold text-slate-800 dark:text-white">
                        {{ __('Form Penyesuaian Stok Gudang') }}</h3>
                    <button type="button" onclick="closeInvModal()"
                        class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                {{-- <form id="invForm" action="{{ route('inventory.adjust') }}" method="POST" class="p-6 space-y-4"
                    onsubmit="unformatRibuan(this)"> --}}
                <form id="invForm" action="{{ route('inventory.adjust') }}" method="POST" enctype="multipart/form-data"
                    class="p-6 space-y-4" onsubmit="unformatRibuan(this)">
                    @csrf
                    <input type="hidden" name="_method" id="invFormMethod" value="POST">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal') }}</label>
                            <input type="date" name="date" id="inpDate" required value="{{ date('Y-m-d') }}"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 dark:color-scheme-dark transition-colors">
                            <style>
                                .dark\:color-scheme-dark::-webkit-calendar-picker-indicator {
                                    filter: invert(1);
                                }
                            </style>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label
                                    class="block text-sm font-bold text-indigo-900 dark:text-indigo-400">{{ __('Lokasi Gudang') }}</label>
                                <button type="button" onclick="openQuickWarehouseModal()"
                                    class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 hover:underline flex items-center gap-1">
                                    <i data-feather="plus" class="w-3 h-3"></i> {{ __('Tambah Baru') }}
                                </button>
                            </div>
                            <select name="warehouse_id" id="inpWarehouse" required
                                class="w-full border border-indigo-200 dark:border-indigo-800/50 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 transition-colors">
                                <option value="" disabled selected>{{ __('-- Pilih Gudang --') }}</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-bold text-teal-900 dark:text-teal-400 mb-1">{{ __('Pilih Produk') }}</label>
                        <select name="product_sku" id="inpProduct" required
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                            <option value="" disabled selected>{{ __('-- Ketik untuk mencari Produk --') }}</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- <div
                        class="grid grid-cols-2 gap-4 bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-100 dark:border-teal-900/30 transition-colors">
                        <div>
                            <label
                                class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tipe Penyesuaian') }}</label>
                            <select name="type" id="inpType" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 font-bold transition-colors">
                                <option value="Penambahan">➕ {{ __('Penambahan Stok') }}</option>
                                <option value="Pengurangan">➖ {{ __('Pengurangan Stok') }}</option>
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('Kuantitas Selisih') }}</label>
                            <input type="text" name="quantity" id="inpQty" required
                                placeholder="{{ __('Berapa qty?') }}" oninput="formatRibuan(this)"
                                class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-teal-500 transition-colors">
                        </div>
                    </div> --}}

                    <div
                        class="grid grid-cols-3 gap-3 bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-100 dark:border-teal-900/30 transition-colors">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Stok Sistem') }}</label>
                            <input type="text" id="inpSystemStock" readonly value="0"
                                class="w-full border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-lg p-2.5 text-center font-bold">
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-teal-800 dark:text-teal-300 mb-1">{{ __('Stok Fisik (Nyata)') }}</label>
                            <input type="number" name="physical_stock" id="inpPhysicalStock" required min="0"
                                oninput="calcOpnameDiff()" placeholder="0"
                                class="w-full border-2 border-teal-500 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-black outline-none">
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-1">{{ __('Selisih (Fisik - Sistem)') }}</label>
                            <input type="text" id="inpDiffPreview" readonly value="0"
                                class="w-full border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 rounded-lg p-2.5 text-center font-black">
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Upload Foto Bukti Opname (Wajib jika selisih ≠ 0, Max 2MB)') }}</label>
                        <input type="file" name="evidence_photo" id="inpEvidencePhoto" accept="image/*"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-xs">
                    </div>

                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Alasan Penyesuaian') }}</label>
                        <textarea name="reason" id="inpReason" required rows="2" placeholder="{{ __('Cth: Barang rusak...') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeInvModal()"
                            class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">{{ __('Batal') }}</button>
                        <button type="submit"
                            class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-md transition-colors">
                            <i data-feather="save" class="w-4 h-4"></i> {{ __('Simpan & Jurnal') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL POP-UP TAMBAH GUDANG CEPAT -->
        <div id="quickWarehouseModal"
            class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[60] p-4 backdrop-blur-sm transition-all">
            <div id="quickWarehouseContent"
                class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-indigo-600 transform transition-transform scale-95 origin-center transition-colors">
                <div
                    class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">{{ __('Tambah Gudang Baru') }}</h3>
                    <button type="button" onclick="closeQuickWarehouseModal()"
                        class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="quickWarehouseForm" onsubmit="submitQuickWarehouse(event)" class="p-5 space-y-4">
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Kode Gudang') }}</label>
                        <input type="text" name="code" required placeholder="{{ __('Misal: WH-002') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-mono uppercase transition-colors">
                    </div>
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama Gudang / Cabang') }}</label>
                        <input type="text" name="name" required
                            placeholder="{{ __('Misal: Gudang Transit Jakarta') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-medium transition-colors">
                    </div>
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Alamat Lokasi (Opsional)') }}</label>
                        <textarea name="location" rows="3" placeholder="{{ __('Alamat lengkap gudang...') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-indigo-500 text-sm resize-none transition-colors"></textarea>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeQuickWarehouseModal()"
                            class="px-4 py-2 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-sm font-bold transition-colors">{{ __('Batal') }}</button>
                        <button type="submit" id="btnSaveWarehouse"
                            class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> {{ __('Simpan Data') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Edit Keterangan Stock Opname -->
        <div id="editInvModal"
            class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div id="editInvModalContent"
                class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col border-t-4 border-teal-600 transform transition-transform scale-95 origin-center transition-colors">
                <div
                    class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 class="text-xl font-bold text-slate-800 dark:text-white">{{ __('Ubah Keterangan Opname') }}</h3>
                    <button type="button" onclick="closeEditInvModal()"
                        class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>
                <form method="POST" id="editInvForm" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Alasan / Keterangan Baru') }}</label>
                        <textarea name="reason" id="editReason" required rows="3"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-teal-500 resize-none transition-colors"></textarea>
                        <div
                            class="mt-2 p-3 bg-teal-50 dark:bg-teal-900/20 border border-teal-100 dark:border-teal-900/30 rounded text-xs text-teal-800 dark:text-teal-400 font-medium transition-colors">
                            {{ __('Sistem hanya mengizinkan pengubahan keterangan teks untuk menjaga integritas jurnal akuntansi. Jika terjadi kesalahan pada angka Qty (jumlah), Anda wajib menekan tombol') }}
                            <b class="dark:text-teal-300">{{ __('Hapus') }}</b>
                            {{ __('untuk membatalkan jurnal, dan membuat Stock Opname baru.') }}
                        </div>
                    </div>
                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeEditInvModal()"
                            class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">{{ __('Batal') }}</button>
                        <button type="submit"
                            class="bg-teal-600 hover:bg-teal-700 dark:bg-teal-500 dark:hover:bg-teal-600 text-white px-6 py-2.5 rounded-lg font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> {{ __('Simpan Perubahan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Form Mutasi Stok (Transfer Antar Gudang) -->
        <div id="transferModal"
            class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-[55] p-4 backdrop-blur-sm transition-all">
            <div id="transferModalContent"
                class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center transition-colors">
                <div
                    class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-blue-50 dark:bg-blue-900/30">
                    <h3 class="text-xl font-bold text-blue-900 dark:text-blue-400 flex items-center gap-2">
                        <i data-feather="repeat" class="w-5 h-5"></i> {{ __('Transfer Stok Internal') }}
                    </h3>
                    <button type="button" onclick="closeTransferModal()"
                        class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="transferForm" action="{{ route('inventory.transfer') }}" method="POST" class="p-6 space-y-4"
                    onsubmit="unformatRibuan(this)">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-sm font-bold text-rose-800 dark:text-rose-400 mb-1">{{ __('Gudang Asal (Keluar)') }}</label>
                            <select name="from_warehouse_id" id="transferFromWarehouse" required
                                class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-rose-50/30 dark:bg-rose-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>{{ __('-- Ketik untuk mencari Gudang Asal --') }}
                                </option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-bold text-emerald-800 dark:text-emerald-400 mb-1">{{ __('Gudang Tujuan (Masuk)') }}</label>
                            <select name="to_warehouse_id" id="transferToWarehouse" required
                                class="w-full border border-slate-300 dark:border-slate-600 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 font-semibold bg-emerald-50/30 dark:bg-emerald-900/20 text-slate-800 dark:text-white transition-colors">
                                <option value="" disabled selected>
                                    {{ __('-- Ketik untuk mencari Gudang Tujuan --') }}</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('Pilih Produk') }}</label>
                            <select name="product_sku" id="transferProduct" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                                <option value="" disabled selected>{{ __('-- Ketik untuk mencari Produk --') }}
                                </option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-1">{{ __('Jumlah Pemindahan') }}</label>
                            <input type="text" name="quantity" id="inpTransferQty" required
                                placeholder="{{ __('Berapa kuantitas?') }}" oninput="formatRibuan(this)"
                                class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 text-center font-bold outline-none focus:ring-2 focus:ring-blue-500 transition-colors">
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan Pengiriman Internal (Opsional)') }}</label>
                        <input type="date" name="date" required value="{{ date('Y-m-d') }}" class="hidden">
                        <textarea name="notes" rows="2"
                            placeholder="{{ __('Cth: Menggunakan mobil box B 1234 CD, driver Budi...') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 resize-none transition-colors"></textarea>
                    </div>

                    <div
                        class="p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-900/30 rounded text-xs text-blue-800 dark:text-blue-400 font-medium transition-colors">
                        <b class="dark:text-blue-300">{{ __('Info Akuntansi:') }}</b>
                        {{ __('Transaksi ini adalah mutasi barang fisik dan') }} <b>{{ __('tidak akan') }}</b>
                        {{ __('memengaruhi Harga Pokok Penjualan (HPP) maupun mencetak beban jurnal di Buku Besar.') }}
                    </div>

                    <div class="flex justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="closeTransferModal()"
                            class="px-5 py-2.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg font-bold transition-colors">{{ __('Batal') }}</button>
                        <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg font-bold flex items-center gap-2 transition-colors shadow-md">
                            <i data-feather="repeat" class="w-4 h-4"></i> {{ __('Proses Pindahkan Stok') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Modal Form Barang Keluar -->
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
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal') }}</label>
                            <input type="date" name="date" required value="{{ date('Y-m-d') }}"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tujuan Pengeluaran') }}</label>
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
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Gudang Asal') }}</label>
                            <select name="warehouse_id" id="outWarehouse" required onchange="fetchOutStockInfo()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Gudang --') }}</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Pilih Barang') }}</label>
                            <select name="product_sku" id="outProduct" required onchange="fetchOutStockInfo()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Produk --') }}</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 items-center">
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Qty Keluar') }}</label>
                            <input type="number" name="quantity" id="outQty" required min="1"
                                oninput="checkApprovalWarning()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold text-center">
                        </div>
                        <div
                            class="p-3 bg-slate-50 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-700 text-xs">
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
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Keterangan') }}</label>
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
        <!-- Modal Form Barang Masuk (Include/Exclude PPN + Surat Jalan S3) -->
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
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal Masuk') }}</label>
                            <input type="date" name="date" required value="{{ date('Y-m-d') }}"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 dark:color-scheme-dark">
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Supplier / Nama PG') }}</label>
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
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Gudang Tujuan') }}</label>
                            <select name="warehouse_id" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Gudang Tujuan --') }}</option>
                                @foreach ($warehouses as $wh)
                                    <option value="{{ $wh->id }}">[{{ $wh->code }}] {{ $wh->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Pilih Barang') }}</label>
                            <select name="product_sku" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5">
                                <option value="" disabled selected>{{ __('-- Pilih Produk --') }}</option>
                                @foreach ($products as $p)
                                    <option value="{{ $p->sku }}">[{{ $p->sku }}] {{ $p->name }}
                                        ({{ $p->unit ?: 'Unit' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Qty Masuk') }}</label>
                            <input type="number" name="quantity" id="inQty" required min="1" value="1"
                                oninput="calcStockInTax()"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold text-center">
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Harga Beli / Unit (Rp)') }}</label>
                            <input type="text" name="price" id="inPrice" required placeholder="0"
                                oninput="formatRibuan(this); calcStockInTax();"
                                class="format-ribuan w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold text-right">
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Tipe Pajak (PPN 11%)') }}</label>
                            <select name="tax_mode" id="inTaxMode" required onchange="calcStockInTax()"
                                class="w-full border border-emerald-300 dark:border-emerald-700 bg-emerald-50/50 dark:bg-emerald-900/20 text-slate-800 dark:text-white rounded-lg p-2.5 font-bold">
                                <option value="include">{{ __('Include PPN') }}</option>
                                <option value="exclude">{{ __('Exclude PPN') }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- PREVIEW OTOMATIS DPP & PPN -->
                    <div
                        class="grid grid-cols-3 gap-3 bg-slate-50 dark:bg-slate-900/50 p-3.5 rounded-lg border border-slate-200 dark:border-slate-700 text-center">
                        <div>
                            <p class="text-[11px] font-bold uppercase text-slate-400">{{ __('Total DPP') }}</p>
                            <p id="inPreviewDpp" class="text-sm font-black text-slate-800 dark:text-white mt-0.5">Rp 0</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase text-slate-400">{{ __('Total PPN (11%)') }}</p>
                            <p id="inPreviewPpn" class="text-sm font-black text-amber-600 dark:text-amber-400 mt-0.5">Rp 0
                            </p>
                        </div>
                        <div>
                            <p class="text-[11px] font-bold uppercase text-slate-400">{{ __('Grand Total') }}</p>
                            <p id="inPreviewTotal"
                                class="text-sm font-black text-emerald-600 dark:text-emerald-400 mt-0.5">Rp 0</p>
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Upload Surat Jalan (JPG / PNG / PDF, Max 2MB)') }}</label>
                        <input type="file" name="surat_jalan" required accept=".jpg,.jpeg,.png,.pdf"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-xs">
                    </div>

                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan / No. Surat Jalan (Opsional)') }}</label>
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

    <!-- ========================================== -->
    <!-- HELPER JAVASCRIPT GLOBAL & SWEETALERT2     -->
    <!-- ========================================== -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tsConfig = {
                create: false,
                dropdownParent: "body",
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            };

            if (document.getElementById('inpWarehouse')) new TomSelect('#inpWarehouse', tsConfig);
            if (document.getElementById('inpProduct')) new TomSelect('#inpProduct', tsConfig);

            if (document.getElementById('transferFromWarehouse')) new TomSelect('#transferFromWarehouse', tsConfig);
            if (document.getElementById('transferToWarehouse')) new TomSelect('#transferToWarehouse', tsConfig);
            if (document.getElementById('transferProduct')) new TomSelect('#transferProduct', tsConfig);
        });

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
        });

        function confirmDelete(event, form) {
            event.preventDefault();

            Swal.fire({
                title: @json(__('Batalkan Stock Opname?')),
                html: `${@json(__('Yakin ingin membatalkan Penyesuaian Stok ini secara permanen?'))}<br><br><span class="text-sm text-red-500 font-medium">${@json(__('Stok fisik akan dikembalikan (Rollback) ke posisi semula!'))}</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> ' +
                    @json(__('Ya, Batalkan!')),
                cancelButtonText: @json(__('Kembali')),
                reverseButtons: true,
                didOpen: () => {
                    if (typeof feather !== 'undefined') feather.replace();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: @json(__('Memproses Pembatalan...')),
                        text: @json(__('Melakukan rollback stok dan menghapus jurnal...')),
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    form.submit();
                }
            });
        }

        ['invForm', 'transferForm', 'stockInForm'].forEach(formId => {
            const form = document.getElementById(formId);
            if (form) {
                form.addEventListener('submit', function() {
                    Swal.fire({
                        title: @json(__('Menyimpan Data...')),
                        text: @json(__('Sistem sedang memproses transaksi dan mutasi gudang.')),
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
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
                setTimeout(() => {
                    modal.classList.add('hidden');
                }, 150);
            }

            function calcStockInTax() {
                const qty = parseInt(document.getElementById('inQty')?.value || 0, 10);
                const rawPrice = (document.getElementById('inPrice')?.value || '0').replace(/\./g, '');
                const price = parseFloat(rawPrice) || 0;
                const mode = document.getElementById('inTaxMode')?.value || 'include';

                let totalDpp = 0,
                    totalPpn = 0,
                    grandTotal = 0;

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
        });

        function formatRibuan(inputElement) {
            let value = inputElement.value.replace(/[^0-9]/g, '');
            if (value !== '') {
                inputElement.value = parseInt(value, 10).toLocaleString('id-ID');
            } else {
                inputElement.value = '';
            }
        }

        function unformatRibuan(formElement) {
            let formattedInputs = formElement.querySelectorAll('.format-ribuan');
            formattedInputs.forEach(input => {
                input.value = input.value.replace(/\./g, '');
            });
        }

        function openQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeQuickWarehouseModal() {
            const modal = document.getElementById('quickWarehouseModal');
            const content = document.getElementById('quickWarehouseContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
                document.getElementById('quickWarehouseForm').reset();
            }, 150);
        }

        async function submitQuickWarehouse(e) {
            e.preventDefault();
            const form = document.getElementById('quickWarehouseForm');
            const btn = document.getElementById('btnSaveWarehouse');
            const formData = new FormData(form);

            btn.disabled = true;
            btn.innerHTML =
                '<i class="w-4 h-4 animate-spin border-2 border-white border-t-transparent rounded-full inline-block mr-2"></i> ' +
                @json(__('Menyimpan...'));

            try {
                const response = await fetch("{{ route('warehouses.store') }}", {
                    method: "POST",
                    headers: {
                        "X-CSRF-TOKEN": "{{ csrf_token() }}",
                        "Accept": "application/json"
                    },
                    body: formData
                });
                const result = await response.json();

                if (response.ok && result.success) {
                    ['inpWarehouse', 'transferFromWarehouse', 'transferToWarehouse'].forEach(id => {
                        const dropdown = document.getElementById(id);
                        if (dropdown) {
                            if (dropdown.tomselect) {
                                dropdown.tomselect.addOption({
                                    value: result.warehouse.id,
                                    text: `[${result.warehouse.code}] ${result.warehouse.name}`
                                });
                                if (id === 'inpWarehouse') dropdown.tomselect.setValue(result.warehouse.id);
                            } else {
                                const newOption = document.createElement("option");
                                newOption.value = result.warehouse.id;
                                newOption.text = `[${result.warehouse.code}] ${result.warehouse.name}`;
                                dropdown.add(newOption);
                                if (id === 'inpWarehouse') dropdown.value = result.warehouse.id;
                            }
                        }
                    });

                    closeQuickWarehouseModal();

                    Swal.fire({
                        icon: 'success',
                        title: @json(__('Tersimpan!')),
                        text: @json(__('Gudang berhasil ditambahkan dan dipilih.')),
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: @json(__('Gagal Menyimpan!')),
                        text: result.message || @json(__('Kode Gudang mungkin sudah digunakan.')),
                        confirmButtonColor: '#3b82f6'
                    });
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: @json(__('Kesalahan Jaringan')),
                    text: @json(__('Tidak dapat menghubungi server. Periksa koneksi internet Anda.')),
                    confirmButtonColor: '#3b82f6'
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i data-feather="save" class="w-4 h-4"></i> ' + @json(__('Simpan Data'));
                feather.replace();
            }
        }

        function openInvModal(mode, adj = null) {
            const modal = document.getElementById('invModal');
            const form = document.getElementById('invForm');
            const content = document.getElementById('invModalContent');

            if (mode === 'edit') {
                document.getElementById('invModalTitle').innerText = @json(__('Edit Data Stock Opname'));
                document.getElementById('invFormMethod').value = "PUT";
                form.action = `/inventory/${adj.id}`;

                document.getElementById('inpDate').value = adj.date.split(' ')[0];

                let whSelect = document.getElementById('inpWarehouse');
                if (whSelect.tomselect) whSelect.tomselect.setValue(adj.warehouse_id);
                else whSelect.value = adj.warehouse_id;

                let prSelect = document.getElementById('inpProduct');
                if (prSelect.tomselect) prSelect.tomselect.setValue(adj.product_sku);
                else prSelect.value = adj.product_sku;

                document.getElementById('inpType').value = adj.type;

                const qtyInput = document.getElementById('inpQty');
                qtyInput.value = adj.quantity;
                formatRibuan(qtyInput);

                document.getElementById('inpReason').value = adj.reason;
            } else {
                document.getElementById('invModalTitle').innerText = @json(__('Form Penyesuaian Stok Gudang'));
                document.getElementById('invFormMethod').value = "POST";
                form.action = "{{ route('inventory.adjust') }}";
                form.reset();
                document.getElementById('inpDate').value = '{{ date('Y-m-d') }}';

                if (document.getElementById('inpWarehouse').tomselect) document.getElementById('inpWarehouse').tomselect
                    .clear();
                if (document.getElementById('inpProduct').tomselect) document.getElementById('inpProduct').tomselect
                    .clear();
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeInvModal() {
            const modal = document.getElementById('invModal');
            const content = document.getElementById('invModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        function openEditInvModal(adj) {
            const modal = document.getElementById('editInvModal');
            const form = document.getElementById('editInvForm');
            const content = document.getElementById('editInvModalContent');

            form.action = `/inventory/${adj.id}`;
            document.getElementById('editReason').value = adj.reason;

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeEditInvModal() {
            const modal = document.getElementById('editInvModal');
            const content = document.getElementById('editInvModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        function openTransferModal() {
            const modal = document.getElementById('transferModal');
            const form = document.getElementById('transferForm');
            const content = document.getElementById('transferModalContent');

            form.reset();
            if (document.getElementById('transferFromWarehouse').tomselect) document.getElementById('transferFromWarehouse')
                .tomselect.clear();
            if (document.getElementById('transferToWarehouse').tomselect) document.getElementById('transferToWarehouse')
                .tomselect.clear();
            if (document.getElementById('transferProduct').tomselect) document.getElementById('transferProduct').tomselect
                .clear();

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeTransferModal() {
            const modal = document.getElementById('transferModal');
            const content = document.getElementById('transferModalContent');
            content.classList.remove('scale-100');
            content.classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        let currentOutHpp = 0;

        async function fetchOpnameSystemStock() {
            const wh = document.getElementById('inpWarehouse')?.value;
            const sku = document.getElementById('inpProduct')?.value;
            if (!wh || !sku) return;

            const res = await fetch(
                `{{ route('inventory.getStock') }}?warehouse_id=${wh}&product_sku=${encodeURIComponent(sku)}`);
            const data = await res.json();
            document.getElementById('inpSystemStock').value = data.stock;
            calcOpnameDiff();
        }

        function calcOpnameDiff() {
            const sys = parseInt(document.getElementById('inpSystemStock')?.value || 0, 10);
            const phy = parseInt(document.getElementById('inpPhysicalStock')?.value || 0, 10);
            const diff = phy - sys;
            const diffEl = document.getElementById('inpDiffPreview');
            if (!diffEl) return;

            diffEl.value = (diff > 0 ? '+' : '') + diff;
            diffEl.className =
                'w-full border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 rounded-lg p-2.5 text-center font-black ' +
                (diff > 0 ? 'text-emerald-600' : (diff < 0 ? 'text-red-600' : 'text-slate-500'));
        }

        document.getElementById('inpWarehouse')?.addEventListener('change', fetchOpnameSystemStock);
        document.getElementById('inpProduct')?.addEventListener('change', fetchOpnameSystemStock);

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
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }
    </script>
@endsection
