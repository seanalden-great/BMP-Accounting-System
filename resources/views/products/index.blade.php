{{-- <!-- resources/views/products/index.blade.php -->
@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10 relative">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                <i data-feather="package" class="w-7 h-7 text-blue-600"></i> Daftar Produk
            </h1>
            <p class="text-slate-500 mt-1">Kelola data barang, jasa, dan inventori Anda</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('categories.index') }}" class="bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                <i data-feather="tag" class="w-4 h-4 text-purple-600"></i> Kelola Kategori
            </a>
            <button onclick="openProductModal('create')" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                <i data-feather="plus" class="w-4 h-4"></i> Tambah Produk
            </button>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1000px]">
                <thead class="bg-white border-b border-slate-200">
                    <tr>
                        <th class="p-4 text-sm font-semibold text-slate-600 w-24">SKU</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Nama Produk</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Kategori</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center">Satuan</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Beli</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right">HPP</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Jual</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center">Stok</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                        <td class="p-4 text-sm font-mono font-medium text-blue-600">{{ $product->sku }}</td>
                        <td class="p-4 text-sm font-medium text-slate-800">{{ $product->name }}</td>
                        <td class="p-4 text-sm"><span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $product->category }}</span></td>
                        <td class="p-4 text-sm text-center text-slate-600">{{ $product->unit ?: '-' }}</td>
                        <td class="p-4 text-sm text-slate-600 text-right">{{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : '-' }}</td>
                        <td class="p-4 text-sm font-medium text-orange-600 text-right">
                            {!! $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : '<span class="text-slate-400 italic text-xs">Otomatis</span>' !!}
                        </td>
                        <td class="p-4 text-sm font-semibold text-slate-800 text-right">{{ $product->sell_price > 0 ? 'Rp ' . number_format($product->sell_price, 0, ',', '.') : '-' }}</td>
                        <td class="p-4 text-sm text-center">
                            <span class="font-semibold {{ $product->stock < 10 ? 'text-red-500' : 'text-slate-700' }}">{{ $product->stock }}</span>
                        </td>
                        <td class="p-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button onclick="openProductModal('edit', {{ $product }})" class="text-blue-500 hover:bg-blue-100 p-1.5 rounded transition-colors"><i data-feather="edit" class="w-4 h-4"></i></button>
                                <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:bg-red-100 p-1.5 rounded transition-colors"><i data-feather="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="p-8 text-center text-slate-500">Produk tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL FORM PRODUK -->
    <div id="productModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="flex justify-between items-center p-5 border-b border-slate-200">
                <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800">Tambah Produk Baru</h3>
                <button onclick="closeProductModal()" class="text-slate-400 hover:text-slate-700 transition-colors"><i data-feather="x" class="w-5 h-5"></i></button>
            </div>

            <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 overflow-y-auto custom-scrollbar">
                @csrf
                <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Produk</label>
                        <input type="text" name="name" id="inpName" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">SKU</label>
                        <input type="text" name="sku" id="inpSku" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                        <select name="category" id="inpCategory" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            <option value="" disabled selected>Pilih Kategori...</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Satuan (Unit)</label>
                        <input type="text" name="unit" id="inpUnit" required value="Pcs" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Stok Awal</label>
                        <input type="number" name="stock" id="inpStock" min="0" required value="0" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Harga Beli Dasar</label>
                        <input type="number" name="buy_price" id="inpBuy" min="0" value="0" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Harga Jual</label>
                        <input type="number" name="sell_price" id="inpSell" min="0" required value="0" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-bold text-blue-700">
                    </div>
                </div>
                <div class="mt-8 flex justify-end gap-3">
                    <button type="button" onclick="closeProductModal()" class="px-4 py-2 text-slate-600 hover:bg-slate-100 rounded-lg text-sm font-medium transition-colors">Batal</button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-medium transition-colors">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openProductModal(mode, product = null) {
        const modal = document.getElementById('productModal');
        const form = document.getElementById('productForm');

        if (mode === 'edit') {
            document.getElementById('prodModalTitle').innerText = "Edit Produk";
            document.getElementById('prodFormMethod').value = "PUT";
            form.action = `/products/${product.id}`;

            document.getElementById('inpSku').value = product.sku;
            // document.getElementById('inpSku').readOnly = true; // SKU biasanya tidak boleh diedit
            document.getElementById('inpName').value = product.name;
            document.getElementById('inpCategory').value = product.category;
            document.getElementById('inpUnit').value = product.unit;
            document.getElementById('inpStock').value = product.stock;
            document.getElementById('inpBuy').value = product.buy_price;
            document.getElementById('inpSell').value = product.sell_price;
        } else {
            document.getElementById('prodModalTitle').innerText = "Tambah Produk Baru";
            document.getElementById('prodFormMethod').value = "POST";
            form.action = "{{ route('products.store') }}";

            form.reset();
            document.getElementById('inpSku').readOnly = false;
        }

        modal.classList.remove('hidden');
    }

    function closeProductModal() {
        document.getElementById('productModal').classList.add('hidden');
    }
</script>
@endsection --}}

{{-- <!-- resources/views/products/index.blade.php -->
@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10 relative">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                <i data-feather="package" class="w-7 h-7 text-blue-600"></i> Daftar Produk
            </h1>
            <p class="text-slate-500 mt-1">Kelola data master barang dan jasa Anda</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('categories.index') }}" class="bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                <i data-feather="tag" class="w-4 h-4 text-purple-600"></i> Kelola Kategori
            </a>
            <button onclick="openProductModal('create')" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                <i data-feather="plus" class="w-4 h-4"></i> Tambah Master Produk
            </button>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1000px]">
                <thead class="bg-white border-b border-slate-200">
                    <tr>
                        <th class="p-4 text-sm font-semibold text-slate-600 w-24">SKU</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Nama Produk</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Kategori</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center">Satuan</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Beli Akhir</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right">HPP Berjalan</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center">Stok (All Gudang)</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                        <td class="p-4 text-sm font-mono font-medium text-blue-600">{{ $product->sku }}</td>
                        <td class="p-4 text-sm font-bold text-slate-800">{{ $product->name }}</td>
                        <td class="p-4 text-sm"><span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700">{{ $product->category }}</span></td>
                        <td class="p-4 text-sm text-center text-slate-600">{{ $product->unit ?: '-' }}</td>

                        <!-- Harga Beli Terakhir (Dari Transaksi Pembelian) -->
                        <td class="p-4 text-sm text-slate-600 text-right">{{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}</td>

                        <!-- HPP Berjalan (Moving Average) -->
                        <td class="p-4 text-sm font-bold text-orange-600 text-right">
                            {{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}
                        </td>

                        <!-- Total Stok Dinamis dari Gudang -->
                        @php $totalStock = $product->total_stock ?? 0; @endphp
                        <td class="p-4 text-sm text-center">
                            <span class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500' : 'text-emerald-600' }}">
                                {{ $totalStock }}
                            </span>
                        </td>

                        <td class="p-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button onclick="openProductModal('edit', {{ json_encode($product) }})" class="text-blue-500 hover:bg-blue-100 p-1.5 rounded transition-colors" title="Edit Master Produk"><i data-feather="edit" class="w-4 h-4"></i></button>
                                <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:bg-red-100 p-1.5 rounded transition-colors" title="Hapus Produk"><i data-feather="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="p-8 text-center text-slate-500">Master Produk tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL FORM PRODUK (Sudah Disederhanakan) -->
    <div id="productModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-md overflow-hidden flex flex-col">
            <div class="flex justify-between items-center p-5 border-b border-slate-200">
                <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800">Tambah Produk Baru</h3>
                <button onclick="closeProductModal()" class="text-slate-400 hover:text-slate-700 transition-colors"><i data-feather="x" class="w-5 h-5"></i></button>
            </div>

            <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                @csrf
                <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">SKU (Kode Barang)</label>
                    <input type="text" name="sku" id="inpSku" required placeholder="Misal: BRG-001" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Produk</label>
                    <input type="text" name="name" id="inpName" required placeholder="Nama lengkap barang" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                        <select name="category" id="inpCategory" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                            <option value="" disabled selected>Pilih Kategori...</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Satuan (Unit)</label>
                        <input type="text" name="unit" id="inpUnit" required value="Pcs" placeholder="Pcs, Kg, Liter" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>
                </div>

                <div class="bg-blue-50 text-blue-800 text-xs p-3 rounded-lg border border-blue-100 flex items-start gap-2 mt-4">
                    <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <p><strong>Info ERP:</strong> Stok Awal, HPP, dan Harga Jual diatur secara otomatis melalui modul Pembelian, Penjualan, dan Penyesuaian Stok (Inventori).</p>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeProductModal()" class="px-4 py-2 text-slate-600 hover:bg-slate-100 rounded-lg text-sm font-bold transition-colors">Batal</button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-bold transition-colors">Simpan Master</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openProductModal(mode, product = null) {
        const modal = document.getElementById('productModal');
        const form = document.getElementById('productForm');

        if (mode === 'edit') {
            document.getElementById('prodModalTitle').innerText = "Edit Master Produk";
            document.getElementById('prodFormMethod').value = "PUT";
            form.action = `/products/${product.id}`;

            document.getElementById('inpSku').value = product.sku;
            document.getElementById('inpName').value = product.name;
            document.getElementById('inpCategory').value = product.category;
            document.getElementById('inpUnit').value = product.unit;
        } else {
            document.getElementById('prodModalTitle').innerText = "Tambah Produk Baru";
            document.getElementById('prodFormMethod').value = "POST";
            form.action = "{{ route('products.store') }}";

            form.reset();
            document.getElementById('inpUnit').value = 'Pcs'; // Default value
        }

        modal.classList.remove('hidden');
    }

    function closeProductModal() {
        document.getElementById('productModal').classList.add('hidden');
    }
</script>
@endsection --}}

{{-- <!-- resources/views/products/index.blade.php -->
@extends('layouts.app')

@section('content')
<div class="space-y-6 pb-10 relative">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                <i data-feather="package" class="w-7 h-7 text-blue-600"></i> Daftar Produk
            </h1>
            <p class="text-slate-500 mt-1">Kelola data master barang dan jasa Anda</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('categories.index') }}" class="bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                <i data-feather="tag" class="w-4 h-4 text-purple-600"></i> Kelola Kategori
            </a>
            <button onclick="openProductModal('create')" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center gap-2">
                <i data-feather="plus" class="w-4 h-4"></i> Tambah Master Produk
            </button>
        </div>
    </div>

    <!-- FITUR PENCARIAN (SEARCH BAR) -->
    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
        <form action="{{ route('products.index') }}" method="GET" class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative flex-1 w-full">
                <i data-feather="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-5 h-5"></i>
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama produk, SKU, atau kategori..." class="w-full pl-10 pr-4 py-2.5 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 font-medium text-slate-700">
            </div>
            <button type="submit" class="bg-slate-800 hover:bg-slate-900 text-white px-6 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto flex items-center justify-center gap-2 shadow-sm">
                Cari Produk
            </button>
            @if (!empty($search))
            <a href="{{ route('products.index') }}" title="Hapus Pencarian" class="bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto text-center border border-red-200 flex items-center justify-center">
                <i data-feather="x" class="w-4 h-4"></i>
            </a>
            @endif
        </form>
    </div>

    <!-- Tabel Daftar Produk -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse min-w-[1000px]">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="p-4 text-sm font-semibold text-slate-600 w-24">SKU</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Nama Produk</th>
                        <th class="p-4 text-sm font-semibold text-slate-600">Kategori</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center">Satuan</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Beli Akhir</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-right">HPP Berjalan</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center">Stok (All Gudang)</th>
                        <th class="p-4 text-sm font-semibold text-slate-600 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                        <td class="p-4 text-sm font-mono font-medium text-blue-600">{{ $product->sku }}</td>
                        <td class="p-4 text-sm font-bold text-slate-800">{{ $product->name }}</td>
                        <td class="p-4 text-sm"><span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">{{ $product->category }}</span></td>
                        <td class="p-4 text-sm text-center text-slate-600 font-semibold">{{ $product->unit ?: '-' }}</td>

                        <!-- Harga Beli Terakhir (Dari Transaksi Pembelian) -->
                        <td class="p-4 text-sm text-slate-600 text-right font-medium">{{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}</td>

                        <!-- HPP Berjalan (Moving Average) -->
                        <td class="p-4 text-sm font-bold text-orange-600 text-right">
                            {{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}
                        </td>

                        <!-- Total Stok Dinamis dari Gudang -->
                        @php $totalStock = $product->total_stock ?? 0; @endphp
                        <td class="p-4 text-sm text-center">
                            <span class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500' : 'text-emerald-600' }}">
                                {{ $totalStock }}
                            </span>
                        </td>

                        <td class="p-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button onclick="openProductModal('edit', {{ json_encode($product) }})" class="text-blue-500 hover:bg-blue-100 p-2 rounded-lg transition-colors" title="Edit Master Produk"><i data-feather="edit" class="w-4 h-4"></i></button>
                                <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:bg-red-100 p-2 rounded-lg transition-colors" title="Hapus Produk"><i data-feather="trash-2" class="w-4 h-4"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="p-10 text-center">
                            <i data-feather="search" class="w-10 h-10 text-slate-300 mx-auto mb-3"></i>
                            <p class="text-slate-500 font-medium">@if (!empty($search)) Produk dengan kata kunci "<b>{{ $search }}</b>" tidak ditemukan. @else Belum ada data Master Produk. @endif</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL FORM PRODUK -->
    <div id="productModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl shadow-lg w-full max-w-md overflow-hidden flex flex-col">
            <div class="flex justify-between items-center p-5 border-b border-slate-200">
                <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800">Tambah Produk Baru</h3>
                <button onclick="closeProductModal()" class="text-slate-400 hover:text-slate-700 transition-colors"><i data-feather="x" class="w-5 h-5"></i></button>
            </div>

            <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                @csrf
                <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">SKU (Kode Barang)</label>
                    <input type="text" name="sku" id="inpSku" required placeholder="Misal: BRG-001" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Produk</label>
                    <input type="text" name="name" id="inpName" required placeholder="Nama lengkap barang" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                        <select name="category" id="inpCategory" required class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                            <option value="" disabled selected>Pilih Kategori...</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Satuan (Unit)</label>
                        <input type="text" name="unit" id="inpUnit" required value="Pcs" placeholder="Pcs, Kg, Liter" class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                    </div>
                </div>

                <div class="bg-blue-50 text-blue-800 text-xs p-3 rounded-lg border border-blue-100 flex items-start gap-2 mt-4">
                    <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                    <p><strong>Info ERP:</strong> Stok Awal, HPP, dan Harga Jual diatur secara otomatis melalui modul Pembelian, Penjualan, dan Penyesuaian Stok (Inventori).</p>
                </div>

                <div class="mt-8 flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeProductModal()" class="px-5 py-2.5 text-slate-600 hover:bg-slate-100 rounded-lg text-sm font-bold transition-colors">Batal</button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-bold transition-colors">Simpan Master</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openProductModal(mode, product = null) {
        const modal = document.getElementById('productModal');
        const form = document.getElementById('productForm');

        if (mode === 'edit') {
            document.getElementById('prodModalTitle').innerText = "Edit Master Produk";
            document.getElementById('prodFormMethod').value = "PUT";
            form.action = `/products/${product.id}`;

            document.getElementById('inpSku').value = product.sku;
            document.getElementById('inpName').value = product.name;
            document.getElementById('inpCategory').value = product.category;
            document.getElementById('inpUnit').value = product.unit;
        } else {
            document.getElementById('prodModalTitle').innerText = "Tambah Produk Baru";
            document.getElementById('prodFormMethod').value = "POST";
            form.action = "{{ route('products.store') }}";

            form.reset();
            document.getElementById('inpUnit').value = 'Pcs'; // Default value
        }

        modal.classList.remove('hidden');
    }

    function closeProductModal() {
        document.getElementById('productModal').classList.add('hidden');
    }
</script>
@endsection --}}

{{-- <!-- resources/views/products/index.blade.php -->
@extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                    <i data-feather="package" class="w-7 h-7 text-blue-600"></i> Daftar Produk
                </h1>
                <p class="text-slate-500 mt-1">Kelola data master barang dan jasa Anda</p>
            </div>
            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto mt-4 sm:mt-0">
                <!-- Dropdown Ekspor -->
                <div class="relative group">
                    <button
                        class="w-full sm:w-auto bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 px-4 py-2.5 rounded-lg font-bold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-feather="printer" class="w-4 h-4"></i> Ekspor Data
                    </button>
                    <div
                        class="absolute right-0 mt-1 w-56 bg-white border border-slate-200 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-50 overflow-hidden">
                        <div class="px-3 py-2 bg-slate-50 border-b font-bold text-xs text-slate-400 uppercase">Lap. Internal
                            (Asli)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Unduh Excel
                            (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700 border-b">Cetak
                            PDF / Layar</a>

                        <div class="px-3 py-2 bg-purple-50 border-b font-bold text-xs text-purple-500 uppercase">Lap. Pajak
                            (Tax)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Unduh Excel
                            (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Cetak PDF /
                            Layar</a>
                    </div>
                </div>

                @if (\App\Models\CompanySetting::canAction('C', 'Produk'))
                    <a href="{{ route('categories.index') }}"
                        class="w-full sm:w-auto bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="tag" class="w-4 h-4 text-purple-600"></i> Kelola Kategori
                    </a>
                    <button onclick="openProductModal('create')"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> Tambah Master Produk
                    </button>
                @endif
            </div>
        </div>

        <!-- FITUR PENCARIAN (LIVE SEARCH MENGGUNAKAN AJAX) -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
            <!-- Cegah form disubmit dengan tombol Enter secara native -->
            <form id="searchForm" onsubmit="event.preventDefault();" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i data-feather="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-5 h-5"></i>

                    <!-- Input ini akan didengarkan oleh JavaScript setiap kali ada ketikan -->
                    <input type="text" id="searchInput" autocomplete="off" value="{{ $search ?? '' }}"
                        placeholder="Ketik nama produk, kode SKU, atau kategori barang di sini..."
                        class="w-full pl-10 pr-10 py-2.5 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 font-medium text-slate-700 transition-all">

                    <!-- Animasi Loading (Bawaan disembunyikan) -->
                    <div id="searchLoading" class="hidden absolute right-4 top-1/2 -translate-y-1/2">
                        <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                </div>

                <!-- Tombol Reset Manual (Hilang jika input kosong) -->
                <button type="button" id="btnResetSearch" onclick="resetSearch()"
                    class="bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto flex items-center justify-center border border-red-200 {{ empty($search) ? 'hidden' : '' }}"
                    title="Bersihkan Pencarian">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Produk -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 w-24">SKU</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Nama Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Kategori</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Satuan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Beli Akhir</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right">HPP Berjalan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Stok (All Gudang)</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center w-24">Aksi</th>
                        </tr>
                    </thead>

                    <!-- Beri ID "tableBody" agar JavaScript mudah mencari area yang harus diganti datanya -->
                    <tbody id="tableBody" class="transition-opacity duration-200 ease-in-out">
                        @forelse($products as $product)
                            <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                <td class="p-4 text-sm font-mono font-medium text-blue-600">{{ $product->sku }}</td>
                                <td class="p-4 text-sm font-bold text-slate-800">{{ $product->name }}</td>
                                <td class="p-4 text-sm"><span
                                        class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">{{ $product->category }}</span>
                                </td>
                                <td class="p-4 text-sm text-center text-slate-600 font-semibold">
                                    {{ $product->unit ?: '-' }}</td>

                                <td class="p-4 text-sm text-slate-600 text-right font-medium">
                                    {{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}
                                </td>

                                <td class="p-4 text-sm font-bold text-orange-600 text-right">
                                    {{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}
                                </td>

                                @php $totalStock = $product->total_stock ?? 0; @endphp
                                <td class="p-4 text-sm text-center">
                                    <span
                                        class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500' : 'text-emerald-600' }}">
                                        {{ $totalStock }}
                                    </span>
                                </td>

                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- TOMBOL DETAIL (READ) -> Selalu muncul asal bisa melihat menu Produk -->
                                        <a href="{{ route('products.show', $product->id) }}"
                                            class="text-indigo-600 hover:bg-indigo-50 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-indigo-200"
                                            title="Lihat Riwayat Kartu Stok & Detail">
                                            <i data-feather="eye" class="w-4 h-4"></i>
                                        </a>

                                        <!-- TOMBOL EDIT (UPDATE) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Produk'))
                                            <button onclick="openProductModal('edit', {{ json_encode($product) }})"
                                                class="text-blue-500 hover:bg-blue-100 p-2 rounded-lg transition-colors"
                                                title="Edit Master Produk"><i data-feather="edit"
                                                    class="w-4 h-4"></i></button>
                                        @endif

                                        <!-- TOMBOL HAPUS (DELETE) -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Produk'))
                                            <form action="{{ route('products.destroy', $product->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 hover:bg-red-100 p-2 rounded-lg transition-colors"
                                                    title="Hapus Produk"><i data-feather="trash-2"
                                                        class="w-4 h-4"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-10 text-center">
                                    <i data-feather="search" class="w-10 h-10 text-slate-300 mx-auto mb-3"></i>
                                    <p class="text-slate-500 font-medium">
                                        @if (!empty($search))
                                            Produk dengan kata kunci "
                                            <b>{{ $search }}</b>" tidak ditemukan.
                                        @else
                                            Belum ada data Master Produk.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM PRODUK -->
        <div id="productModal" class="hidden fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-xl shadow-lg w-full max-w-md overflow-hidden flex flex-col">
                <div class="flex justify-between items-center p-5 border-b border-slate-200">
                    <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800">Tambah Produk Baru</h3>
                    <button onclick="closeProductModal()" class="text-slate-400 hover:text-slate-700 transition-colors"><i
                            data-feather="x" class="w-5 h-5"></i></button>
                </div>

                <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">SKU (Kode Barang)</label>
                        <input type="text" name="sku" id="inpSku" required placeholder="Misal: BRG-001"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Produk</label>
                        <input type="text" name="name" id="inpName" required placeholder="Nama lengkap barang"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                            <select name="category" id="inpCategory" required
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                                <option value="" disabled selected>Pilih Kategori...</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Satuan (Unit)</label>
                            <input type="text" name="unit" id="inpUnit" required value="Pcs"
                                placeholder="Pcs, Kg, Liter"
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                        </div>
                    </div>

                    <div
                        class="bg-blue-50 text-blue-800 text-xs p-3 rounded-lg border border-blue-100 flex items-start gap-2 mt-4">
                        <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <p><strong>Info ERP:</strong> Stok Awal, HPP, Harga Jual, dan Harga Beli diatur secara otomatis
                            melalui modul Pembelian, Penjualan, dan Penyesuaian Stok (Inventori).</p>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2">
                        <button type="button" onclick="closeProductModal()"
                            class="px-5 py-2.5 text-slate-600 hover:bg-slate-100 rounded-lg text-sm font-bold transition-colors">Batal</button>
                        <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-bold transition-colors">Simpan
                            Master</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // ==========================================
        // LOGIKA LIVE SEARCH (PENCARIAN TANPA ENTER)
        // ==========================================
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');
        const searchLoading = document.getElementById('searchLoading');
        const btnResetSearch = document.getElementById('btnResetSearch');

        searchInput.addEventListener('input', function() {
            // Hapus antrean pencarian sebelumnya agar tidak dobel/spam membebani server
            clearTimeout(searchTimeout);

            const query = this.value;

            // Tampilkan atau sembunyikan tombol silang merah muda
            if (query.length > 0) {
                btnResetSearch.classList.remove('hidden');
            } else {
                btnResetSearch.classList.add('hidden');
            }

            // Tampilkan animasi roda berputar dan beri efek buram pada tabel
            searchLoading.classList.remove('hidden');
            tableBody.style.opacity = '0.4';

            // Beri jeda 350 milidetik sebelum menembak ke server agar efisien
            searchTimeout = setTimeout(() => {
                // Kita pinjam rute Index biasa, dan potong tabel isinya
                const url = `{{ route('products.index') }}?search=${encodeURIComponent(query)}`;

                fetch(url)
                    .then(response => response.text())
                    .then(html => {
                        // Ekstrak bagian 'tableBody' saja dari respons HTML utuh
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const newTbody = doc.getElementById('tableBody').innerHTML;

                        // Timpa tabel yang lama dengan yang baru didapat
                        tableBody.innerHTML = newTbody;

                        // Kembalikan UI ke wujud normal
                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');

                        // Supaya ikon-ikon aksi (pensil & kotak sampah) muncul kembali
                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching live search results:', error);
                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');
                    });
            }, 350);
        });

        // Fungsi klik tombol X (Reset Search)
        function resetSearch() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input')); // Picu event seolah kita menghapus teks manual
            searchInput.focus();
        }


        // ==========================================
        // LOGIKA MODAL PRODUK
        // ==========================================
        function openProductModal(mode, product = null) {
            const modal = document.getElementById('productModal');
            const form = document.getElementById('productForm');

            if (mode === 'edit') {
                document.getElementById('prodModalTitle').innerText = "Edit Master Produk";
                document.getElementById('prodFormMethod').value = "PUT";
                form.action = `/products/${product.id}`;

                document.getElementById('inpSku').value = product.sku;
                document.getElementById('inpName').value = product.name;
                document.getElementById('inpCategory').value = product.category;
                document.getElementById('inpUnit').value = product.unit;
            } else {
                document.getElementById('prodModalTitle').innerText = "Tambah Produk Baru";
                document.getElementById('prodFormMethod').value = "POST";
                form.action = "{{ route('products.store') }}";

                form.reset();
                document.getElementById('inpUnit').value = 'Pcs'; // Default value
            }

            modal.classList.remove('hidden');
        }

        function closeProductModal() {
            document.getElementById('productModal').classList.add('hidden');
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                    <i data-feather="package" class="w-7 h-7 text-blue-600"></i> Daftar Produk
                </h1>
                <p class="text-slate-500 mt-1">Kelola data master barang dan jasa Anda</p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto mt-4 sm:mt-0">
                <!-- Dropdown Ekspor -->
                <div class="relative group z-20">
                    <button
                        class="w-full sm:w-auto bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 px-4 py-2.5 rounded-lg font-bold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-feather="printer" class="w-4 h-4"></i> Ekspor Data
                    </button>
                    <div class="absolute right-0 mt-1 w-56 bg-white border border-slate-200 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all overflow-hidden">
                        <div class="px-3 py-2 bg-slate-50 border-b font-bold text-xs text-slate-400 uppercase">Lap. Internal (Asli)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Unduh Excel (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700 border-b">Cetak PDF / Layar</a>

                        <div class="px-3 py-2 bg-purple-50 border-b font-bold text-xs text-purple-500 uppercase">Lap. Pajak (Tax)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Unduh Excel (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Cetak PDF / Layar</a>
                    </div>
                </div>

                @if (\App\Models\CompanySetting::canAction('C', 'Produk'))
                    <a href="{{ route('categories.index') }}"
                        class="w-full sm:w-auto bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="tag" class="w-4 h-4 text-purple-600"></i> Kelola Kategori
                    </a>
                    <button onclick="openProductModal('create')"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> Tambah Master Produk
                    </button>
                @endif
            </div>
        </div>

        <!-- FITUR PENCARIAN (LIVE SEARCH MENGGUNAKAN AJAX) -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
            <!-- Cegah form disubmit dengan tombol Enter secara native -->
            <form id="searchForm" onsubmit="event.preventDefault();" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i data-feather="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-5 h-5"></i>
                    <!-- Input ini akan didengarkan oleh JavaScript setiap kali ada ketikan -->
                    <input type="text" id="searchInput" autocomplete="off" value="{{ $search ?? '' }}"
                        placeholder="Ketik nama produk, kode SKU, atau kategori barang di sini..."
                        class="w-full pl-10 pr-10 py-2.5 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 font-medium text-slate-700 transition-all">

                    <!-- Animasi Loading (Bawaan disembunyikan) -->
                    <div id="searchLoading" class="hidden absolute right-4 top-1/2 -translate-y-1/2">
                        <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                </div>

                <!-- Tombol Reset Manual (Hilang jika input kosong) -->
                <button type="button" id="btnResetSearch" onclick="resetSearch()"
                    class="bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto flex items-center justify-center border border-red-200 {{ empty($search) ? 'hidden' : '' }}"
                    title="Bersihkan Pencarian">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Produk -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1000px]">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 w-24">SKU</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Nama Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Kategori</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Satuan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Beli Akhir</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right">HPP Berjalan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Stok (All Gudang)</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center w-28">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="tableBody" class="transition-opacity duration-200 ease-in-out">
                        @forelse($products as $product)
                            <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                <td class="p-4 text-sm font-mono font-medium text-blue-600">{{ $product->sku }}</td>
                                <td class="p-4 text-sm font-bold text-slate-800">{{ $product->name }}</td>
                                <td class="p-4 text-sm"><span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">{{ $product->category }}</span></td>
                                <td class="p-4 text-sm text-center text-slate-600 font-semibold">{{ $product->unit ?: '-' }}</td>
                                <td class="p-4 text-sm text-slate-600 text-right font-medium">{{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}</td>
                                <td class="p-4 text-sm font-bold text-orange-600 text-right">{{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}</td>

                                @php $totalStock = $product->total_stock ?? 0; @endphp
                                <td class="p-4 text-sm text-center">
                                    <span class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500' : 'text-emerald-600' }}">{{ $totalStock }}</span>
                                </td>

                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- TOMBOL DETAIL (READ) -->
                                        <a href="{{ route('products.show', $product->id) }}"
                                            class="text-indigo-600 hover:bg-indigo-50 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-indigo-200"
                                            title="Lihat Riwayat Kartu Stok & Detail">
                                            <i data-feather="eye" class="w-4 h-4"></i>
                                        </a>

                                        <!-- TOMBOL EDIT (UPDATE) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Produk'))
                                            <button onclick="openProductModal('edit', {{ json_encode($product) }})"
                                                class="text-blue-500 hover:bg-blue-100 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200"
                                                title="Edit Master Produk">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- TOMBOL HAPUS (DELETE) DENGAN SWAL -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Produk'))
                                            <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="confirmDelete(event, this, '{{ $product->name }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 hover:bg-red-100 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200"
                                                    title="Hapus Produk">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-10 text-center">
                                    <i data-feather="search" class="w-10 h-10 text-slate-300 mx-auto mb-3"></i>
                                    <p class="text-slate-500 font-medium">
                                        @if (!empty($search))
                                            Produk dengan kata kunci "<b>{{ $search }}</b>" tidak ditemukan.
                                        @else
                                            Belum ada data Master Produk.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM PRODUK -->
        <div id="productModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center" id="productModalContent">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800">Tambah Produk Baru</h3>
                    <button type="button" onclick="closeProductModal()" class="text-slate-400 hover:text-red-500 bg-white rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">SKU (Kode Barang)</label>
                        <input type="text" name="sku" id="inpSku" required placeholder="Misal: BRG-001"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase bg-slate-50">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Produk</label>
                        <input type="text" name="name" id="inpName" required placeholder="Nama lengkap barang"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                            <select name="category" id="inpCategory" required
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                                <option value="" disabled selected>Pilih Kategori...</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Satuan (Unit)</label>
                            <input type="text" name="unit" id="inpUnit" required value="Pcs" placeholder="Pcs, Kg, Liter"
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                        </div>
                    </div>

                    <div class="bg-blue-50 text-blue-800 text-xs p-3 rounded-lg border border-blue-100 flex items-start gap-2 mt-4">
                        <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <p><strong>Info ERP:</strong> Stok Awal, HPP, Harga Jual, dan Harga Beli diatur otomatis melalui modul Pembelian, Penjualan, dan Penyesuaian.</p>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2">
                        <button type="button" onclick="closeProductModal()" class="px-5 py-2.5 text-slate-600 font-bold hover:bg-slate-100 rounded-lg text-sm transition-colors">Batal</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Master
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PENGENDALI JAVASCRIPT & SWEETALERT2 -->
    <script>
        // ==========================================
        // SWEETALERT2 UNTUK PESAN SUKSES / ERROR GLOBAL (DARI SESSION)
        // ==========================================
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    toast: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Gagal!',
                    text: '{{ session('error') }}',
                    timer: 4500,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        // ==========================================
        // SWEETALERT2 UNTUK KONFIRMASI HAPUS (DELETE)
        // ==========================================
        function confirmDelete(event, form, productName) {
            event.preventDefault(); // Hentikan form agar tidak langsung submit

            Swal.fire({
                title: 'Hapus Produk?',
                html: `Anda yakin ingin menghapus produk <b>"${productName}"</b> secara permanen?<br><br><span class="text-sm text-red-500">Tindakan ini tidak dapat dibatalkan!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444', // Merah
                cancelButtonColor: '#64748b',  // Abu-abu
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true, // Tombol Batal di kiri, Hapus di kanan
                didOpen: () => { feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Tampilkan animasi Loading saat proses hapus berjalan
                    Swal.fire({
                        title: 'Menghapus Data...',
                        text: 'Mohon tunggu sebentar.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    // Lanjutkan pengiriman form ke backend
                    form.submit();
                }
            });
        }

        // ==========================================
        // TAMPILKAN SWAL LOADING SAAT FORM DISUBMIT
        // ==========================================
        document.getElementById('productForm').addEventListener('submit', function() {
            Swal.fire({
                title: 'Menyimpan Data...',
                text: 'Sistem sedang memproses data master produk Anda.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        // ==========================================
        // LOGIKA MODAL PRODUK (UI HTML MURNI)
        // ==========================================
        function openProductModal(mode, product = null) {
            const modal = document.getElementById('productModal');
            const form = document.getElementById('productForm');
            const content = document.getElementById('productModalContent');

            if (mode === 'edit') {
                document.getElementById('prodModalTitle').innerText = "Edit Master Produk";
                document.getElementById('prodFormMethod').value = "PUT";
                form.action = `/products/${product.id}`;

                document.getElementById('inpSku').value = product.sku;
                document.getElementById('inpName').value = product.name;
                document.getElementById('inpCategory').value = product.category;
                document.getElementById('inpUnit').value = product.unit;
            } else {
                document.getElementById('prodModalTitle').innerText = "Tambah Produk Baru";
                document.getElementById('prodFormMethod').value = "POST";
                form.action = "{{ route('products.store') }}";

                form.reset();
                document.getElementById('inpUnit').value = 'Pcs';
            }

            modal.classList.remove('hidden');
            // Sedikit trik animasi CSS untuk pop-up modal agar terlihat lembut
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeProductModal() {
            const modal = document.getElementById('productModal');
            const content = document.getElementById('productModalContent');

            content.classList.remove('scale-100');
            content.classList.add('scale-95');

            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        // ==========================================
        // LOGIKA LIVE SEARCH (PENCARIAN TANPA ENTER)
        // ==========================================
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');
        const searchLoading = document.getElementById('searchLoading');
        const btnResetSearch = document.getElementById('btnResetSearch');

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value;

            if (query.length > 0) { btnResetSearch.classList.remove('hidden'); }
            else { btnResetSearch.classList.add('hidden'); }

            searchLoading.classList.remove('hidden');
            tableBody.style.opacity = '0.4';

            searchTimeout = setTimeout(() => {
                const url = `{{ route('products.index') }}?search=${encodeURIComponent(query)}`;
                fetch(url)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        tableBody.innerHTML = doc.getElementById('tableBody').innerHTML;

                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');

                        if (typeof feather !== 'undefined') { feather.replace(); }
                    })
                    .catch(error => {
                        console.error('Error fetching live search results:', error);
                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');
                    });
            }, 350);
        });

        function resetSearch() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 flex items-center gap-3">
                    <i data-feather="package" class="w-7 h-7 text-blue-600"></i> Daftar Produk
                </h1>
                <p class="text-slate-500 mt-1">Kelola data master barang dan jasa Anda</p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto mt-4 sm:mt-0">
                <!-- Dropdown Ekspor -->
                <div class="relative group z-20">
                    <button
                        class="w-full sm:w-auto bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 px-4 py-2.5 rounded-lg font-bold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-feather="printer" class="w-4 h-4"></i> Ekspor Data
                    </button>
                    <div class="absolute right-0 mt-1 w-56 bg-white border border-slate-200 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all overflow-hidden">
                        <div class="px-3 py-2 bg-slate-50 border-b font-bold text-xs text-slate-400 uppercase">Lap. Internal (Asli)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Unduh Excel (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700 border-b">Cetak PDF / Layar</a>

                        <div class="px-3 py-2 bg-purple-50 border-b font-bold text-xs text-purple-500 uppercase">Lap. Pajak (Tax)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Unduh Excel (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 font-semibold text-slate-700">Cetak PDF / Layar</a>
                    </div>
                </div>

                @if (\App\Models\CompanySetting::canAction('C', 'Produk'))
                    <a href="{{ route('categories.index') }}"
                        class="w-full sm:w-auto bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="tag" class="w-4 h-4 text-purple-600"></i> Kelola Kategori
                    </a>
                    <button onclick="openProductModal('create')"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> Tambah Master Produk
                    </button>
                @endif
            </div>
        </div>

        <!-- FITUR PENCARIAN (LIVE SEARCH MENGGUNAKAN AJAX) -->
        <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200">
            <!-- Cegah form disubmit dengan tombol Enter secara native -->
            <form id="searchForm" onsubmit="event.preventDefault();" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i data-feather="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 w-5 h-5"></i>
                    <!-- Input ini akan didengarkan oleh JavaScript setiap kali ada ketikan -->
                    <input type="text" id="searchInput" autocomplete="off" value="{{ $search ?? '' }}"
                        placeholder="Ketik nama produk, kode SKU, atau kategori barang di sini..."
                        class="w-full pl-10 pr-10 py-2.5 border border-slate-300 rounded-lg outline-none focus:ring-2 focus:ring-blue-500 font-medium text-slate-700 transition-all">

                    <!-- Animasi Loading (Bawaan disembunyikan) -->
                    <div id="searchLoading" class="hidden absolute right-4 top-1/2 -translate-y-1/2">
                        <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                </div>

                <!-- Tombol Reset Manual (Hilang jika input kosong) -->
                <button type="button" id="btnResetSearch" onclick="resetSearch()"
                    class="bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto flex items-center justify-center border border-red-200 {{ empty($search) ? 'hidden' : '' }}"
                    title="Bersihkan Pencarian">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Produk -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1050px]">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 w-24">SKU</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Nama Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600">Kategori</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Satuan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Beli Akhir</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right">HPP Berjalan</th>

                            <!-- KOLOM BARU: HARGA JUAL ACUAN -->
                            <th class="p-4 text-sm font-semibold text-slate-600 text-right">Harga Jual Acuan</th>

                            <th class="p-4 text-sm font-semibold text-slate-600 text-center">Stok (All Gudang)</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 text-center w-28">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="tableBody" class="transition-opacity duration-200 ease-in-out">
                        @forelse($products as $product)
                            <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                <td class="p-4 text-sm font-mono font-medium text-blue-600">{{ $product->sku }}</td>
                                <td class="p-4 text-sm font-bold text-slate-800">{{ $product->name }}</td>
                                <td class="p-4 text-sm"><span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200">{{ $product->category }}</span></td>
                                <td class="p-4 text-sm text-center text-slate-600 font-semibold">{{ $product->unit ?: '-' }}</td>
                                <td class="p-4 text-sm text-slate-600 text-right font-medium">{{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}</td>
                                <td class="p-4 text-sm font-bold text-orange-600 text-right">{{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}</td>

                                <!-- SEL BARU: DATA HARGA JUAL -->
                                <td class="p-4 text-sm font-bold text-indigo-600 text-right">{{ $product->sell_price > 0 ? 'Rp ' . number_format($product->sell_price, 0, ',', '.') : 'Rp 0' }}</td>

                                @php $totalStock = $product->total_stock ?? 0; @endphp
                                <td class="p-4 text-sm text-center">
                                    <span class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500' : 'text-emerald-600' }}">{{ $totalStock }}</span>
                                </td>

                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- TOMBOL DETAIL (READ) -->
                                        <a href="{{ route('products.show', $product->id) }}"
                                            class="text-indigo-600 hover:bg-indigo-50 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-indigo-200"
                                            title="Lihat Riwayat Kartu Stok & Detail">
                                            <i data-feather="eye" class="w-4 h-4"></i>
                                        </a>

                                        <!-- TOMBOL EDIT (UPDATE) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Produk'))
                                            <button onclick="openProductModal('edit', {{ json_encode($product) }})"
                                                class="text-blue-500 hover:bg-blue-100 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200"
                                                title="Edit Master Produk">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- TOMBOL HAPUS (DELETE) DENGAN SWAL -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Produk'))
                                            <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="confirmDelete(event, this, '{{ $product->name }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 hover:bg-red-100 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200"
                                                    title="Hapus Produk">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-10 text-center">
                                    <i data-feather="search" class="w-10 h-10 text-slate-300 mx-auto mb-3"></i>
                                    <p class="text-slate-500 font-medium">
                                        @if (!empty($search))
                                            Produk dengan kata kunci "<b>{{ $search }}</b>" tidak ditemukan.
                                        @else
                                            Belum ada data Master Produk.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM PRODUK -->
        <div id="productModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div class="bg-white rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center" id="productModalContent">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 bg-slate-50">
                    <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800">Tambah Produk Baru</h3>
                    <button type="button" onclick="closeProductModal()" class="text-slate-400 hover:text-red-500 bg-white rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">SKU (Kode Barang)</label>
                        <input type="text" name="sku" id="inpSku" required placeholder="Misal: BRG-001"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase bg-slate-50">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Produk</label>
                        <input type="text" name="name" id="inpName" required placeholder="Nama lengkap barang"
                            class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Kategori</label>
                            <select name="category" id="inpCategory" required
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                                <option value="" disabled selected>Pilih Kategori...</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Satuan (Unit)</label>
                            <input type="text" name="unit" id="inpUnit" required value="Pcs" placeholder="Pcs, Kg, Liter"
                                class="w-full border border-slate-300 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700">
                        </div>
                    </div>

                    <div class="bg-blue-50 text-blue-800 text-xs p-3 rounded-lg border border-blue-100 flex items-start gap-2 mt-4">
                        <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <p><strong>Info ERP:</strong> Stok Awal, HPP, Harga Jual, dan Harga Beli diatur otomatis melalui modul Pembelian, Penjualan, dan Penyesuaian.</p>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2">
                        <button type="button" onclick="closeProductModal()" class="px-5 py-2.5 text-slate-600 font-bold hover:bg-slate-100 rounded-lg text-sm transition-colors">Batal</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Master
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PENGENDALI JAVASCRIPT & SWEETALERT2 -->
    <script>
        // ==========================================
        // SWEETALERT2 UNTUK PESAN SUKSES / ERROR GLOBAL (DARI SESSION)
        // ==========================================
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    toast: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Gagal!',
                    text: '{{ session('error') }}',
                    timer: 4500,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        // ==========================================
        // SWEETALERT2 UNTUK KONFIRMASI HAPUS (DELETE)
        // ==========================================
        function confirmDelete(event, form, productName) {
            event.preventDefault(); // Hentikan form agar tidak langsung submit

            Swal.fire({
                title: 'Hapus Produk?',
                html: `Anda yakin ingin menghapus produk <b>"${productName}"</b> secara permanen?<br><br><span class="text-sm text-red-500">Tindakan ini tidak dapat dibatalkan!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444', // Merah
                cancelButtonColor: '#64748b',  // Abu-abu
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true, // Tombol Batal di kiri, Hapus di kanan
                didOpen: () => { feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Tampilkan animasi Loading saat proses hapus berjalan
                    Swal.fire({
                        title: 'Menghapus Data...',
                        text: 'Mohon tunggu sebentar.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    // Lanjutkan pengiriman form ke backend
                    form.submit();
                }
            });
        }

        // ==========================================
        // TAMPILKAN SWAL LOADING SAAT FORM DISUBMIT
        // ==========================================
        document.getElementById('productForm').addEventListener('submit', function() {
            Swal.fire({
                title: 'Menyimpan Data...',
                text: 'Sistem sedang memproses data master produk Anda.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        // ==========================================
        // LOGIKA MODAL PRODUK (UI HTML MURNI)
        // ==========================================
        function openProductModal(mode, product = null) {
            const modal = document.getElementById('productModal');
            const form = document.getElementById('productForm');
            const content = document.getElementById('productModalContent');

            if (mode === 'edit') {
                document.getElementById('prodModalTitle').innerText = "Edit Master Produk";
                document.getElementById('prodFormMethod').value = "PUT";
                form.action = `/products/${product.id}`;

                document.getElementById('inpSku').value = product.sku;
                document.getElementById('inpName').value = product.name;
                document.getElementById('inpCategory').value = product.category;
                document.getElementById('inpUnit').value = product.unit;
            } else {
                document.getElementById('prodModalTitle').innerText = "Tambah Produk Baru";
                document.getElementById('prodFormMethod').value = "POST";
                form.action = "{{ route('products.store') }}";

                form.reset();
                document.getElementById('inpUnit').value = 'Pcs';
            }

            modal.classList.remove('hidden');
            // Sedikit trik animasi CSS untuk pop-up modal agar terlihat lembut
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeProductModal() {
            const modal = document.getElementById('productModal');
            const content = document.getElementById('productModalContent');

            content.classList.remove('scale-100');
            content.classList.add('scale-95');

            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        // ==========================================
        // LOGIKA LIVE SEARCH (PENCARIAN TANPA ENTER)
        // ==========================================
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');
        const searchLoading = document.getElementById('searchLoading');
        const btnResetSearch = document.getElementById('btnResetSearch');

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value;

            if (query.length > 0) { btnResetSearch.classList.remove('hidden'); }
            else { btnResetSearch.classList.add('hidden'); }

            searchLoading.classList.remove('hidden');
            tableBody.style.opacity = '0.4';

            searchTimeout = setTimeout(() => {
                const url = `{{ route('products.index') }}?search=${encodeURIComponent(query)}`;
                fetch(url)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        tableBody.innerHTML = doc.getElementById('tableBody').innerHTML;

                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');

                        if (typeof feather !== 'undefined') { feather.replace(); }
                    })
                    .catch(error => {
                        console.error('Error fetching live search results:', error);
                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');
                    });
            }, 350);
        });

        function resetSearch() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="package" class="w-7 h-7 text-blue-600 dark:text-blue-400"></i> Daftar Produk
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">Kelola data master barang dan jasa Anda</p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto mt-4 sm:mt-0">
                <!-- Dropdown Ekspor -->
                <div class="relative group z-20">
                    <button
                        class="w-full sm:w-auto bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-900/30 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 px-4 py-2.5 rounded-lg font-bold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-feather="printer" class="w-4 h-4"></i> Ekspor Data
                    </button>
                    <div class="absolute right-0 mt-1 w-56 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all overflow-hidden">
                        <div class="px-3 py-2 bg-slate-50 dark:bg-slate-700/50 border-b dark:border-slate-700 font-bold text-xs text-slate-400 dark:text-slate-300 uppercase">Lap. Internal (Asli)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">Unduh Excel (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 border-b dark:border-slate-700 transition-colors">Cetak PDF / Layar</a>

                        <div class="px-3 py-2 bg-purple-50 dark:bg-purple-900/20 border-b dark:border-slate-700 font-bold text-xs text-purple-500 dark:text-purple-400 uppercase">Lap. Pajak (Tax)</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">Unduh Excel (CSV)</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">Cetak PDF / Layar</a>
                    </div>
                </div>

                @if (\App\Models\CompanySetting::canAction('C', 'Produk'))
                    <a href="{{ route('categories.index') }}"
                        class="w-full sm:w-auto bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="tag" class="w-4 h-4 text-purple-600 dark:text-purple-400"></i> Kelola Kategori
                    </a>
                    <button onclick="openProductModal('create')"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> Tambah Master Produk
                    </button>
                @endif
            </div>
        </div>

        <!-- FITUR PENCARIAN (LIVE SEARCH MENGGUNAKAN AJAX) -->
        <div class="bg-white dark:bg-slate-800 p-4 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 transition-colors">
            <!-- Cegah form disubmit dengan tombol Enter secara native -->
            <form id="searchForm" onsubmit="event.preventDefault();" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i data-feather="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 w-5 h-5"></i>
                    <!-- Input ini akan didengarkan oleh JavaScript setiap kali ada ketikan -->
                    <input type="text" id="searchInput" autocomplete="off" value="{{ $search ?? '' }}"
                        placeholder="Ketik nama produk, kode SKU, atau kategori barang di sini..."
                        class="w-full pl-10 pr-10 py-2.5 border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-700 dark:text-white rounded-lg outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-all">

                    <!-- Animasi Loading (Bawaan disembunyikan) -->
                    <div id="searchLoading" class="hidden absolute right-4 top-1/2 -translate-y-1/2">
                        <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                </div>

                <!-- Tombol Reset Manual (Hilang jika input kosong) -->
                <button type="button" id="btnResetSearch" onclick="resetSearch()"
                    class="bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-900/30 px-4 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto flex items-center justify-center {{ empty($search) ? 'hidden' : '' }}"
                    title="Bersihkan Pencarian">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Produk -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1050px]">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-24">SKU</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Nama Produk</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">Kategori</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">Satuan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">Harga Beli Akhir</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">HPP Berjalan</th>
                            <!-- KOLOM BARU: HARGA JUAL ACUAN -->
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">Harga Jual Acuan</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">Stok (All Gudang)</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">Aksi</th>
                        </tr>
                    </thead>

                    <tbody id="tableBody" class="transition-opacity duration-200 ease-in-out">
                        @forelse($products as $product)
                            <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="p-4 text-sm font-mono font-medium text-blue-600 dark:text-blue-400">{{ $product->sku }}</td>
                                <td class="p-4 text-sm font-bold text-slate-800 dark:text-white">{{ $product->name }}</td>
                                <td class="p-4 text-sm"><span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-600 transition-colors">{{ $product->category }}</span></td>
                                <td class="p-4 text-sm text-center text-slate-600 dark:text-slate-400 font-semibold">{{ $product->unit ?: '-' }}</td>
                                <td class="p-4 text-sm text-slate-600 dark:text-slate-400 text-right font-medium">{{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}</td>
                                <td class="p-4 text-sm font-bold text-orange-600 dark:text-orange-400 text-right">{{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}</td>

                                <!-- SEL BARU: DATA HARGA JUAL -->
                                <td class="p-4 text-sm font-bold text-indigo-600 dark:text-indigo-400 text-right">{{ $product->sell_price > 0 ? 'Rp ' . number_format($product->sell_price, 0, ',', '.') : 'Rp 0' }}</td>

                                @php $totalStock = $product->total_stock ?? 0; @endphp
                                <td class="p-4 text-sm text-center">
                                    <span class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $totalStock }}</span>
                                </td>

                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- TOMBOL DETAIL (READ) -->
                                        <a href="{{ route('products.show', $product->id) }}"
                                            class="text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-indigo-200 dark:hover:border-indigo-800"
                                            title="Lihat Riwayat Kartu Stok & Detail">
                                            <i data-feather="eye" class="w-4 h-4"></i>
                                        </a>

                                        <!-- TOMBOL EDIT (UPDATE) -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Produk'))
                                            <button onclick="openProductModal('edit', {{ json_encode($product) }})"
                                                class="text-blue-500 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                                                title="Edit Master Produk">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- TOMBOL HAPUS (DELETE) DENGAN SWAL -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Produk'))
                                            <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="confirmDelete(event, this, '{{ $product->name }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200 dark:hover:border-red-800"
                                                    title="Hapus Produk">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-10 text-center">
                                    <i data-feather="search" class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3"></i>
                                    <p class="text-slate-500 dark:text-slate-400 font-medium">
                                        @if (!empty($search))
                                            Produk dengan kata kunci "<b>{{ $search }}</b>" tidak ditemukan.
                                        @else
                                            Belum ada data Master Produk.
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM PRODUK -->
        <div id="productModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center transition-colors" id="productModalContent">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800 dark:text-white">Tambah Produk Baru</h3>
                    <button type="button" onclick="closeProductModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">SKU (Kode Barang)</label>
                        <input type="text" name="sku" id="inpSku" required placeholder="Misal: BRG-001"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase transition-colors">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Nama Produk</label>
                        <input type="text" name="name" id="inpName" required placeholder="Nama lengkap barang"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium transition-colors">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Kategori</label>
                            <select name="category" id="inpCategory" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700 dark:text-slate-200 transition-colors">
                                <option value="" disabled selected>Pilih Kategori...</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">Satuan (Unit)</label>
                            <input type="text" name="unit" id="inpUnit" required value="Pcs" placeholder="Pcs, Kg, Liter"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium transition-colors">
                        </div>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 text-blue-800 dark:text-blue-400 text-xs p-3 rounded-lg border border-blue-100 dark:border-blue-900/30 flex items-start gap-2 mt-4 transition-colors">
                        <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <p><strong>Info ERP:</strong> Stok Awal, HPP, Harga Jual, dan Harga Beli diatur otomatis melalui modul Pembelian, Penjualan, dan Penyesuaian.</p>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2">
                        <button type="button" onclick="closeProductModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 font-bold hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-sm transition-colors">Batal</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> Simpan Master
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PENGENDALI JAVASCRIPT & SWEETALERT2 -->
    <script>
        // ==========================================
        // SWEETALERT2 UNTUK PESAN SUKSES / ERROR GLOBAL (DARI SESSION)
        // ==========================================
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    toast: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Aksi Gagal!',
                    text: '{{ session('error') }}',
                    timer: 4500,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        // ==========================================
        // SWEETALERT2 UNTUK KONFIRMASI HAPUS (DELETE)
        // ==========================================
        function confirmDelete(event, form, productName) {
            event.preventDefault(); // Hentikan form agar tidak langsung submit

            Swal.fire({
                title: 'Hapus Produk?',
                html: `Anda yakin ingin menghapus produk <b>"${productName}"</b> secara permanen?<br><br><span class="text-sm text-red-500">Tindakan ini tidak dapat dibatalkan!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444', // Merah
                cancelButtonColor: '#64748b',  // Abu-abu
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> Ya, Hapus!',
                cancelButtonText: 'Batal',
                reverseButtons: true, // Tombol Batal di kiri, Hapus di kanan
                didOpen: () => { feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Tampilkan animasi Loading saat proses hapus berjalan
                    Swal.fire({
                        title: 'Menghapus Data...',
                        text: 'Mohon tunggu sebentar.',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    // Lanjutkan pengiriman form ke backend
                    form.submit();
                }
            });
        }

        // ==========================================
        // TAMPILKAN SWAL LOADING SAAT FORM DISUBMIT
        // ==========================================
        document.getElementById('productForm').addEventListener('submit', function() {
            Swal.fire({
                title: 'Menyimpan Data...',
                text: 'Sistem sedang memproses data master produk Anda.',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        // ==========================================
        // LOGIKA MODAL PRODUK (UI HTML MURNI)
        // ==========================================
        function openProductModal(mode, product = null) {
            const modal = document.getElementById('productModal');
            const form = document.getElementById('productForm');
            const content = document.getElementById('productModalContent');

            if (mode === 'edit') {
                document.getElementById('prodModalTitle').innerText = "Edit Master Produk";
                document.getElementById('prodFormMethod').value = "PUT";
                form.action = `/products/${product.id}`;

                document.getElementById('inpSku').value = product.sku;
                document.getElementById('inpName').value = product.name;
                document.getElementById('inpCategory').value = product.category;
                document.getElementById('inpUnit').value = product.unit;
            } else {
                document.getElementById('prodModalTitle').innerText = "Tambah Produk Baru";
                document.getElementById('prodFormMethod').value = "POST";
                form.action = "{{ route('products.store') }}";

                form.reset();
                document.getElementById('inpUnit').value = 'Pcs';
            }

            modal.classList.remove('hidden');
            // Sedikit trik animasi CSS untuk pop-up modal agar terlihat lembut
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeProductModal() {
            const modal = document.getElementById('productModal');
            const content = document.getElementById('productModalContent');

            content.classList.remove('scale-100');
            content.classList.add('scale-95');

            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        // ==========================================
        // LOGIKA LIVE SEARCH (PENCARIAN TANPA ENTER)
        // ==========================================
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');
        const searchLoading = document.getElementById('searchLoading');
        const btnResetSearch = document.getElementById('btnResetSearch');

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value;

            if (query.length > 0) { btnResetSearch.classList.remove('hidden'); }
            else { btnResetSearch.classList.add('hidden'); }

            searchLoading.classList.remove('hidden');
            tableBody.style.opacity = '0.4';

            searchTimeout = setTimeout(() => {
                const url = `{{ route('products.index') }}?search=${encodeURIComponent(query)}`;
                fetch(url)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        tableBody.innerHTML = doc.getElementById('tableBody').innerHTML;

                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');

                        if (typeof feather !== 'undefined') { feather.replace(); }
                    })
                    .catch(error => {
                        console.error('Error fetching live search results:', error);
                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');
                    });
            }, 350);
        });

        function resetSearch() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        }
    </script>
@endsection --}}

{{-- @extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="package" class="w-7 h-7 text-blue-600 dark:text-blue-400"></i> {{ __('Daftar Produk') }}
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">{{ __('Kelola data master barang dan jasa Anda') }}</p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto mt-4 sm:mt-0">
                <!-- Dropdown Ekspor -->
                <div class="relative group z-20">
                    <button
                        class="w-full sm:w-auto bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-900/30 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 px-4 py-2.5 rounded-lg font-bold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-feather="printer" class="w-4 h-4"></i> {{ __('Ekspor Data') }}
                    </button>
                    <div class="absolute right-0 mt-1 w-56 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all overflow-hidden">
                        <div class="px-3 py-2 bg-slate-50 dark:bg-slate-700/50 border-b dark:border-slate-700 font-bold text-xs text-slate-400 dark:text-slate-300 uppercase">{{ __('Lap. Internal (Asli)') }}</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">{{ __('Unduh Excel (CSV)') }}</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 border-b dark:border-slate-700 transition-colors">{{ __('Cetak PDF / Layar') }}</a>

                        <div class="px-3 py-2 bg-purple-50 dark:bg-purple-900/20 border-b dark:border-slate-700 font-bold text-xs text-purple-500 dark:text-purple-400 uppercase">{{ __('Lap. Pajak (Tax)') }}</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">{{ __('Unduh Excel (CSV)') }}</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">{{ __('Cetak PDF / Layar') }}</a>
                    </div>
                </div>

                @if (\App\Models\CompanySetting::canAction('C', 'Produk'))
                    <a href="{{ route('categories.index') }}"
                        class="w-full sm:w-auto bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="tag" class="w-4 h-4 text-purple-600 dark:text-purple-400"></i> {{ __('Kelola Kategori') }}
                    </a>
                    <button onclick="openProductModal('create')"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> {{ __('Tambah Master Produk') }}
                    </button>
                @endif
            </div>
        </div>

        <!-- FITUR PENCARIAN (LIVE SEARCH) -->
        <div class="bg-white dark:bg-slate-800 p-4 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 transition-colors">
            <form id="searchForm" onsubmit="event.preventDefault();" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i data-feather="search" class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 w-5 h-5"></i>
                    <input type="text" id="searchInput" autocomplete="off" value="{{ $search ?? '' }}"
                        placeholder="{{ __('Ketik nama produk, kode SKU, atau kategori barang di sini...') }}"
                        class="w-full pl-10 pr-10 py-2.5 border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-700 dark:text-white rounded-lg outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-all">

                    <div id="searchLoading" class="hidden absolute right-4 top-1/2 -translate-y-1/2">
                        <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                </div>

                <button type="button" id="btnResetSearch" onclick="resetSearch()"
                    class="bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-900/30 px-4 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto flex items-center justify-center {{ empty($search) ? 'hidden' : '' }}"
                    title="{{ __('Bersihkan Pencarian') }}">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Produk -->
        <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1050px]">
                    <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-24">{{ __('SKU') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Nama Produk') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Kategori') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">{{ __('Satuan') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">{{ __('Harga Beli Akhir') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">{{ __('HPP Berjalan') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">{{ __('Harga Jual Acuan') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">{{ __('Stok (All Gudang)') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>

                    <tbody id="tableBody" class="transition-opacity duration-200 ease-in-out">
                        @forelse($products as $product)
                            <tr class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="p-4 text-sm font-mono font-medium text-blue-600 dark:text-blue-400">{{ $product->sku }}</td>
                                <td class="p-4 text-sm font-bold text-slate-800 dark:text-white">{{ $product->name }}</td>
                                <td class="p-4 text-sm"><span class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-600 transition-colors">{{ $product->category }}</span></td>
                                <td class="p-4 text-sm text-center text-slate-600 dark:text-slate-400 font-semibold">{{ $product->unit ?: '-' }}</td>
                                <td class="p-4 text-sm text-slate-600 dark:text-slate-400 text-right font-medium">{{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}</td>
                                <td class="p-4 text-sm font-bold text-orange-600 dark:text-orange-400 text-right">{{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}</td>
                                <td class="p-4 text-sm font-bold text-indigo-600 dark:text-indigo-400 text-right">{{ $product->sell_price > 0 ? 'Rp ' . number_format($product->sell_price, 0, ',', '.') : 'Rp 0' }}</td>

                                @php $totalStock = $product->total_stock ?? 0; @endphp
                                <td class="p-4 text-sm text-center">
                                    <span class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $totalStock }}</span>
                                </td>

                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- TOMBOL DETAIL -->
                                        <a href="{{ route('products.show', $product->id) }}"
                                            class="text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-indigo-200 dark:hover:border-indigo-800"
                                            title="{{ __('Lihat Riwayat Kartu Stok & Detail') }}">
                                            <i data-feather="eye" class="w-4 h-4"></i>
                                        </a>

                                        <!-- TOMBOL EDIT -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Produk'))
                                            <button onclick="openProductModal('edit', {{ json_encode($product) }})"
                                                class="text-blue-500 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                                                title="{{ __('Edit Master Produk') }}">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- TOMBOL HAPUS -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Produk'))
                                            <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="confirmDelete(event, this, '{{ $product->name }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200 dark:hover:border-red-800"
                                                    title="{{ __('Hapus Produk') }}">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-10 text-center">
                                    <i data-feather="search" class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3"></i>
                                    <p class="text-slate-500 dark:text-slate-400 font-medium">
                                        @if (!empty($search))
                                            {{ __('Produk dengan kata kunci "') }}<b>{{ $search }}</b>{{ __('" tidak ditemukan.') }}
                                        @else
                                            {{ __('Belum ada data Master Produk.') }}
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM PRODUK -->
        <div id="productModal" class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center transition-colors" id="productModalContent">
                <div class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800 dark:text-white">{{ __('Tambah Produk Baru') }}</h3>
                    <button type="button" onclick="closeProductModal()" class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('SKU (Kode Barang)') }}</label>
                        <input type="text" name="sku" id="inpSku" required placeholder="{{ __('Misal: BRG-001') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase transition-colors">
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama Produk') }}</label>
                        <input type="text" name="name" id="inpName" required placeholder="{{ __('Nama lengkap barang') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium transition-colors">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Kategori') }}</label>
                            <select name="category" id="inpCategory" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700 dark:text-slate-200 transition-colors">
                                <option value="" disabled selected>{{ __('Pilih Kategori...') }}</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Satuan (Unit)') }}</label>
                            <input type="text" name="unit" id="inpUnit" required value="Pcs" placeholder="{{ __('Pcs, Kg, Liter') }}"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium transition-colors">
                        </div>
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 text-blue-800 dark:text-blue-400 text-xs p-3 rounded-lg border border-blue-100 dark:border-blue-900/30 flex items-start gap-2 mt-4 transition-colors">
                        <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <p><strong>{{ __('Info ERP:') }}</strong> {{ __('Stok Awal, HPP, Harga Jual, dan Harga Beli diatur otomatis melalui modul Pembelian, Penjualan, dan Penyesuaian.') }}</p>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2">
                        <button type="button" onclick="closeProductModal()" class="px-5 py-2.5 text-slate-600 dark:text-slate-400 font-bold hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-sm transition-colors">{{ __('Batal') }}</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> {{ __('Simpan Master') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PENGENDALI JAVASCRIPT & SWEETALERT2 -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: '{{ __("Berhasil!") }}',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    toast: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: '{{ __("Aksi Gagal!") }}',
                    text: '{{ session('error') }}',
                    timer: 4500,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        function confirmDelete(event, form, productName) {
            event.preventDefault();

            Swal.fire({
                title: '{{ __("Hapus Produk?") }}',
                html: `{!! __("Anda yakin ingin menghapus produk <b>\"") !!}${productName}{!! __("\"</b> secara permanen?<br><br><span class=\"text-sm text-red-500\">Tindakan ini tidak dapat dibatalkan!</span>") !!}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> {{ __("Ya, Hapus!") }}',
                cancelButtonText: '{{ __("Batal") }}',
                reverseButtons: true,
                didOpen: () => { feather.replace(); }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: '{{ __("Menghapus Data...") }}',
                        text: '{{ __("Mohon tunggu sebentar.") }}',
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

        document.getElementById('productForm').addEventListener('submit', function() {
            Swal.fire({
                title: '{{ __("Menyimpan Data...") }}',
                text: '{{ __("Sistem sedang memproses data master produk Anda.") }}',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        function openProductModal(mode, product = null) {
            const modal = document.getElementById('productModal');
            const form = document.getElementById('productForm');
            const content = document.getElementById('productModalContent');

            if (mode === 'edit') {
                document.getElementById('prodModalTitle').innerText = '{{ __("Edit Master Produk") }}';
                document.getElementById('prodFormMethod').value = "PUT";
                form.action = `/products/${product.id}`;

                document.getElementById('inpSku').value = product.sku;
                document.getElementById('inpName').value = product.name;
                document.getElementById('inpCategory').value = product.category;
                document.getElementById('inpUnit').value = product.unit;
            } else {
                document.getElementById('prodModalTitle').innerText = '{{ __("Tambah Produk Baru") }}';
                document.getElementById('prodFormMethod').value = "POST";
                form.action = "{{ route('products.store') }}";

                form.reset();
                document.getElementById('inpUnit').value = 'Pcs';
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeProductModal() {
            const modal = document.getElementById('productModal');
            const content = document.getElementById('productModalContent');

            content.classList.remove('scale-100');
            content.classList.add('scale-95');

            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        // ==========================================
        // LOGIKA LIVE SEARCH (PENCARIAN TANPA ENTER)
        // ==========================================
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');
        const searchLoading = document.getElementById('searchLoading');
        const btnResetSearch = document.getElementById('btnResetSearch');

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value;

            if (query.length > 0) { btnResetSearch.classList.remove('hidden'); }
            else { btnResetSearch.classList.add('hidden'); }

            searchLoading.classList.remove('hidden');
            tableBody.style.opacity = '0.4';

            searchTimeout = setTimeout(() => {
                const url = `{{ route('products.index') }}?search=${encodeURIComponent(query)}`;
                fetch(url)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        tableBody.innerHTML = doc.getElementById('tableBody').innerHTML;

                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');

                        if (typeof feather !== 'undefined') { feather.replace(); }
                    })
                    .catch(error => {
                        console.error('Error fetching live search results:', error);
                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');
                    });
            }, 350);
        });

        function resetSearch() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        }
    </script>
@endsection --}}

@extends('layouts.app')

@section('content')
    <div class="space-y-6 pb-10 relative">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800 dark:text-white flex items-center gap-3 transition-colors">
                    <i data-feather="package" class="w-7 h-7 text-blue-600 dark:text-blue-400"></i> {{ __('Daftar Produk') }}
                </h1>
                <p class="text-slate-500 dark:text-slate-400 mt-1 transition-colors">
                    {{ __('Kelola data master barang dan jasa Anda') }}</p>
            </div>

            <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto mt-4 sm:mt-0">
                <!-- Dropdown Ekspor -->
                <div class="relative group z-20">
                    <button
                        class="w-full sm:w-auto bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-900/30 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 text-emerald-700 dark:text-emerald-400 px-4 py-2.5 rounded-lg font-bold text-sm shadow-sm transition-colors flex items-center justify-center gap-2">
                        <i data-feather="printer" class="w-4 h-4"></i> {{ __('Ekspor Data') }}
                    </button>
                    <div
                        class="absolute right-0 mt-1 w-56 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all overflow-hidden">
                        <div
                            class="px-3 py-2 bg-slate-50 dark:bg-slate-700/50 border-b dark:border-slate-700 font-bold text-xs text-slate-400 dark:text-slate-300 uppercase">
                            {{ __('Lap. Internal (Asli)') }}</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">{{ __('Unduh Excel (CSV)') }}</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'internal', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 border-b dark:border-slate-700 transition-colors">{{ __('Cetak PDF / Layar') }}</a>

                        <div
                            class="px-3 py-2 bg-purple-50 dark:bg-purple-900/20 border-b dark:border-slate-700 font-bold text-xs text-purple-500 dark:text-purple-400 uppercase">
                            {{ __('Lap. Pajak (Tax)') }}</div>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'csv']) }}"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">{{ __('Unduh Excel (CSV)') }}</a>
                        <a href="{{ route('products.export', ['search' => request('search'), 'type' => 'pajak', 'format' => 'pdf']) }}"
                            target="_blank"
                            class="block px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-slate-700/50 font-semibold text-slate-700 dark:text-slate-200 transition-colors">{{ __('Cetak PDF / Layar') }}</a>
                    </div>
                </div>

                @if (\App\Models\CompanySetting::canAction('C', 'Produk'))
                    <a href="{{ route('categories.index') }}"
                        class="w-full sm:w-auto bg-white dark:bg-slate-700 border border-slate-300 dark:border-slate-600 hover:bg-slate-50 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 px-4 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="tag" class="w-4 h-4 text-purple-600 dark:text-purple-400"></i>
                        {{ __('Kelola Kategori') }}
                    </a>
                    <button onclick="openProductModal('create')"
                        class="w-full sm:w-auto bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-5 py-2.5 rounded-lg font-medium transition-colors shadow-sm flex items-center justify-center gap-2">
                        <i data-feather="plus" class="w-4 h-4"></i> {{ __('Tambah Master Produk') }}
                    </button>
                @endif
            </div>
        </div>

        <!-- FITUR PENCARIAN (LIVE SEARCH) -->
        <div
            class="bg-white dark:bg-slate-800 p-4 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 transition-colors">
            <form id="searchForm" onsubmit="event.preventDefault();" class="flex flex-col sm:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <i data-feather="search"
                        class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 dark:text-slate-500 w-5 h-5"></i>
                    <input type="text" id="searchInput" autocomplete="off" value="{{ $search ?? '' }}"
                        placeholder="{{ __('Ketik nama produk, kode SKU, atau kategori barang di sini...') }}"
                        class="w-full pl-10 pr-10 py-2.5 border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-700 dark:text-white rounded-lg outline-none focus:ring-2 focus:ring-blue-500 font-medium transition-all">

                    <div id="searchLoading" class="hidden absolute right-4 top-1/2 -translate-y-1/2">
                        <div class="w-4 h-4 border-2 border-blue-500 border-t-transparent rounded-full animate-spin"></div>
                    </div>
                </div>

                <button type="button" id="btnResetSearch" onclick="resetSearch()"
                    class="bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-900/30 px-4 py-2.5 rounded-lg font-bold transition-colors w-full sm:w-auto flex items-center justify-center {{ empty($search) ? 'hidden' : '' }}"
                    title="{{ __('Bersihkan Pencarian') }}">
                    <i data-feather="x" class="w-5 h-5"></i>
                </button>
            </form>
        </div>

        <!-- Tabel Daftar Produk -->
        <div
            class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden transition-colors">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[1050px]">
                    <thead
                        class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-700 transition-colors">
                        <tr>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 w-24">
                                {{ __('SKU') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">
                                {{ __('Nama Produk') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300">{{ __('Kategori') }}
                            </th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">
                                {{ __('Satuan') }}</th>
                            @if (Auth::user()->role !== 'Gudang')
                                <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">
                                    {{ __('Harga Beli Akhir') }}</th>
                            @endif
                            @if (Auth::user()->role !== 'Gudang')
                                <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">
                                    {{ __('HPP Berjalan') }}</th>
                            @endif
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-right">
                                {{ __('Harga Jual Acuan') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center">
                                {{ __('Stok (All Gudang)') }}</th>
                            <th class="p-4 text-sm font-semibold text-slate-600 dark:text-slate-300 text-center w-28">
                                {{ __('Aksi') }}</th>
                        </tr>
                    </thead>

                    <tbody id="tableBody" class="transition-opacity duration-200 ease-in-out">
                        @forelse($products as $product)
                            <tr
                                class="border-b border-slate-50 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50 transition-colors">
                                <td class="p-4 text-sm font-mono font-medium text-blue-600 dark:text-blue-400">
                                    {{ $product->sku }}</td>
                                {{-- <td class="p-4 text-sm font-bold text-slate-800 dark:text-white">{{ $product->name }}</td> --}}
                                <td class="p-4 text-sm font-bold text-slate-800 dark:text-white">
                                    <div class="flex items-center gap-3">
                                        {{-- @if ($product->image)
                                            <img src="{{ asset('storage/' . $product->image) }}"
                                                alt="{{ $product->name }}"
                                                class="w-9 h-9 rounded-lg object-cover border border-slate-200 dark:border-slate-600 shrink-0">
                                        @endif --}}
                                        @if ($product->image)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('s3')->url($product->image) }}"
                                                alt="{{ $product->name }}"
                                                class="w-9 h-9 rounded-lg object-cover border border-slate-200 dark:border-slate-600 shrink-0">
                                        @endif
                                        <span>{{ $product->name }}</span>
                                    </div>
                                </td>
                                <td class="p-4 text-sm"><span
                                        class="px-3 py-1 rounded-full text-xs font-medium bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-600 transition-colors">{{ $product->category }}</span>
                                </td>
                                <td class="p-4 text-sm text-center text-slate-600 dark:text-slate-400 font-semibold">
                                    {{ $product->unit ?: '-' }}</td>
                                <td class="p-4 text-sm text-slate-600 dark:text-slate-400 text-right font-medium">
                                    {{ $product->buy_price > 0 ? 'Rp ' . number_format($product->buy_price, 0, ',', '.') : 'Rp 0' }}
                                </td>
                                <td class="p-4 text-sm font-bold text-orange-600 dark:text-orange-400 text-right">
                                    {{ $product->hpp > 0 ? 'Rp ' . number_format($product->hpp, 0, ',', '.') : 'Rp 0' }}
                                </td>
                                <td class="p-4 text-sm font-bold text-indigo-600 dark:text-indigo-400 text-right">
                                    {{ $product->sell_price > 0 ? 'Rp ' . number_format($product->sell_price, 0, ',', '.') : 'Rp 0' }}
                                </td>

                                {{-- @php $totalStock = $product->total_stock ?? 0; @endphp
                                <td class="p-4 text-sm text-center">
                                    <span
                                        class="font-bold text-lg {{ $totalStock <= 0 ? 'text-red-500 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $totalStock }}</span>
                                </td> --}}

                                @php
                                    $totalStock = $product->total_stock ?? 0;
                                    $isLowStock =
                                        $totalStock <= 0 ||
                                        ($product->min_stock > 0 && $totalStock < $product->min_stock);
                                @endphp
                                <td class="p-4 text-sm text-center">
                                    <span
                                        class="font-bold text-lg {{ $isLowStock ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ $totalStock }}
                                    </span>
                                    @if ($product->min_stock > 0)
                                        <div
                                            class="text-[10px] {{ $isLowStock ? 'text-red-500 font-bold' : 'text-slate-400' }}">
                                            Min: {{ $product->min_stock }}
                                        </div>
                                    @endif
                                </td>

                                <td class="p-4 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- TOMBOL DETAIL -->
                                        <a href="{{ route('products.show', $product->id) }}"
                                            class="text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-indigo-200 dark:hover:border-indigo-800"
                                            title="{{ __('Lihat Riwayat Kartu Stok & Detail') }}">
                                            <i data-feather="eye" class="w-4 h-4"></i>
                                        </a>

                                        <!-- TOMBOL EDIT -->
                                        @if (\App\Models\CompanySetting::canAction('U', 'Produk'))
                                            <button onclick="openProductModal('edit', {{ json_encode($product) }})"
                                                class="text-blue-500 dark:text-blue-400 hover:bg-blue-100 dark:hover:bg-blue-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-blue-200 dark:hover:border-blue-800"
                                                title="{{ __('Edit Master Produk') }}">
                                                <i data-feather="edit" class="w-4 h-4"></i>
                                            </button>
                                        @endif

                                        <!-- TOMBOL HAPUS -->
                                        @if (\App\Models\CompanySetting::canAction('D', 'Produk'))
                                            <form action="{{ route('products.destroy', $product->id) }}" method="POST"
                                                class="inline"
                                                onsubmit="confirmDelete(event, this, '{{ $product->name }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="text-red-500 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 p-2 rounded-lg transition-colors shadow-sm border border-transparent hover:border-red-200 dark:hover:border-red-800"
                                                    title="{{ __('Hapus Produk') }}">
                                                    <i data-feather="trash-2" class="w-4 h-4"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-10 text-center">
                                    <i data-feather="search"
                                        class="w-10 h-10 text-slate-300 dark:text-slate-600 mx-auto mb-3"></i>
                                    <p class="text-slate-500 dark:text-slate-400 font-medium">
                                        @if (!empty($search))
                                            {{ __('Produk dengan kata kunci "') }}<b>{{ $search }}</b>{{ __('" tidak ditemukan.') }}
                                        @else
                                            {{ __('Belum ada data Master Produk.') }}
                                        @endif
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL FORM PRODUK -->
        <div id="productModal"
            class="hidden fixed inset-0 bg-black/70 flex items-center justify-center z-50 p-4 backdrop-blur-sm transition-all">
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border-t-4 border-blue-600 transform transition-transform scale-95 origin-center transition-colors"
                id="productModalContent">
                <div
                    class="flex justify-between items-center p-5 border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/50">
                    <h3 id="prodModalTitle" class="text-lg font-bold text-slate-800 dark:text-white">
                        {{ __('Tambah Produk Baru') }}</h3>
                    <button type="button" onclick="closeProductModal()"
                        class="text-slate-400 dark:text-slate-500 hover:text-red-500 dark:hover:text-red-400 bg-white dark:bg-slate-700 rounded-full p-1 shadow-sm transition-colors">
                        <i data-feather="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form id="productForm" method="POST" action="{{ route('products.store') }}" class="p-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="prodFormMethod" value="POST">

                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('SKU (Kode Barang)') }}</label>
                        <input type="text" name="sku" id="inpSku" required
                            placeholder="{{ __('Misal: BRG-001') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-mono uppercase transition-colors">
                    </div>

                    <div>
                        <label
                            class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama Produk') }}</label>
                        <input type="text" name="name" id="inpName" required
                            placeholder="{{ __('Nama lengkap barang') }}"
                            class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium transition-colors">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Stok Minimum') }}</label>
                            <input type="number" name="min_stock" id="inpMinStock" min="0" value="0"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-bold transition-colors">
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Foto Barang (Max 2MB)') }}</label>
                            <input type="file" name="image" id="inpImage" accept="image/*"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2 text-xs transition-colors">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Kategori') }}</label>
                            <select name="category" id="inpCategory" required
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium text-slate-700 dark:text-slate-200 transition-colors">
                                <option value="" disabled selected>{{ __('Pilih Kategori...') }}</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->name }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1">{{ __('Satuan (Unit)') }}</label>
                            <input type="text" name="unit" id="inpUnit" required value="Pcs"
                                placeholder="{{ __('Pcs, Kg, Liter') }}"
                                class="w-full border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-800 dark:text-white rounded-lg p-2.5 outline-none focus:ring-2 focus:ring-blue-500 text-sm font-medium transition-colors">
                        </div>
                    </div>

                    <div
                        class="bg-blue-50 dark:bg-blue-900/20 text-blue-800 dark:text-blue-400 text-xs p-3 rounded-lg border border-blue-100 dark:border-blue-900/30 flex items-start gap-2 mt-4 transition-colors">
                        <i data-feather="info" class="w-4 h-4 shrink-0 mt-0.5"></i>
                        <p><strong>{{ __('Info ERP:') }}</strong>
                            {{ __('Stok Awal, HPP, Harga Jual, dan Harga Beli diatur otomatis melalui modul Pembelian, Penjualan, dan Penyesuaian.') }}
                        </p>
                    </div>

                    <div class="mt-8 flex justify-end gap-3 pt-2">
                        <button type="button" onclick="closeProductModal()"
                            class="px-5 py-2.5 text-slate-600 dark:text-slate-400 font-bold hover:bg-slate-100 dark:hover:bg-slate-700 rounded-lg text-sm transition-colors">{{ __('Batal') }}</button>
                        <button type="submit"
                            class="bg-blue-600 hover:bg-blue-700 dark:bg-blue-500 dark:hover:bg-blue-600 text-white px-6 py-2.5 rounded-lg text-sm font-bold shadow-md transition-colors flex items-center gap-2">
                            <i data-feather="save" class="w-4 h-4"></i> {{ __('Simpan Master') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- PENGENDALI JAVASCRIPT & SWEETALERT2 -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: '{{ __('Berhasil!') }}',
                    text: '{{ session('success') }}',
                    timer: 3500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    toast: false,
                    position: 'center'
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: '{{ __('Aksi Gagal!') }}',
                    text: '{{ session('error') }}',
                    timer: 4500,
                    timerProgressBar: true,
                    showConfirmButton: true,
                    confirmButtonColor: '#ef4444'
                });
            @endif
        });

        function confirmDelete(event, form, productName) {
            event.preventDefault();

            Swal.fire({
                title: '{{ __('Hapus Produk?') }}',
                html: `{!! __("Anda yakin ingin menghapus produk <b>\"") !!}${productName}{!! __(
                    "\"</b> secara permanen?<br><br><span class=\"text-sm text-red-500\">Tindakan ini tidak dapat dibatalkan!</span>",
                ) !!}`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<i data-feather="trash-2" class="w-4 h-4 inline mr-1"></i> {{ __('Ya, Hapus!') }}',
                cancelButtonText: '{{ __('Batal') }}',
                reverseButtons: true,
                didOpen: () => {
                    feather.replace();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: '{{ __('Menghapus Data...') }}',
                        text: '{{ __('Mohon tunggu sebentar.') }}',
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

        document.getElementById('productForm').addEventListener('submit', function() {
            Swal.fire({
                title: '{{ __('Menyimpan Data...') }}',
                text: '{{ __('Sistem sedang memproses data master produk Anda.') }}',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        });

        function openProductModal(mode, product = null) {
            const modal = document.getElementById('productModal');
            const form = document.getElementById('productForm');
            const content = document.getElementById('productModalContent');

            if (mode === 'edit') {
                document.getElementById('prodModalTitle').innerText = '{{ __('Edit Master Produk') }}';
                document.getElementById('prodFormMethod').value = "PUT";
                form.action = `/products/${product.id}`;

                document.getElementById('inpSku').value = product.sku;
                document.getElementById('inpName').value = product.name;
                document.getElementById('inpCategory').value = product.category;
                document.getElementById('inpUnit').value = product.unit;
                document.getElementById('inpMinStock').value = product.min_stock ?? 0;
            } else {
                document.getElementById('prodModalTitle').innerText = '{{ __('Tambah Produk Baru') }}';
                document.getElementById('inpSku').value = '{{ $nextSku ?? 'BRG001' }}';
                document.getElementById('inpMinStock').value = 0;
                document.getElementById('prodFormMethod').value = "POST";
                form.action = "{{ route('products.store') }}";

                form.reset();
                document.getElementById('inpUnit').value = 'Pcs';
            }

            modal.classList.remove('hidden');
            setTimeout(() => {
                content.classList.remove('scale-95');
                content.classList.add('scale-100');
            }, 10);
        }

        function closeProductModal() {
            const modal = document.getElementById('productModal');
            const content = document.getElementById('productModalContent');

            content.classList.remove('scale-100');
            content.classList.add('scale-95');

            setTimeout(() => {
                modal.classList.add('hidden');
            }, 150);
        }

        // ==========================================
        // LOGIKA LIVE SEARCH (PENCARIAN TANPA ENTER)
        // ==========================================
        let searchTimeout;
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('tableBody');
        const searchLoading = document.getElementById('searchLoading');
        const btnResetSearch = document.getElementById('btnResetSearch');

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value;

            if (query.length > 0) {
                btnResetSearch.classList.remove('hidden');
            } else {
                btnResetSearch.classList.add('hidden');
            }

            searchLoading.classList.remove('hidden');
            tableBody.style.opacity = '0.4';

            searchTimeout = setTimeout(() => {
                const url = `{{ route('products.index') }}?search=${encodeURIComponent(query)}`;
                fetch(url)
                    .then(response => response.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        tableBody.innerHTML = doc.getElementById('tableBody').innerHTML;

                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');

                        if (typeof feather !== 'undefined') {
                            feather.replace();
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching live search results:', error);
                        tableBody.style.opacity = '1';
                        searchLoading.classList.add('hidden');
                    });
            }, 350);
        });

        function resetSearch() {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
            searchInput.focus();
        }
    </script>
@endsection
