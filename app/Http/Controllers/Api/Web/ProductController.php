<?php

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\PurchaseItem;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    private function generateNextSku(): string
    {
        $last = Product::withTrashed()
            ->where('sku', 'LIKE', 'BRG%')
            ->orderByRaw('LENGTH(sku) DESC, sku DESC')
            ->first();

        if ($last && preg_match('/^BRG(\d+)$/i', $last->sku, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = Product::withTrashed()->count() + 1;
        }

        return 'BRG' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    private function resolveImageUrl(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        try {
            return Storage::disk('s3')->url($path);
        } catch (\Throwable $e) {
            return $path;
        }
    }

    // GET /api/web/products?search=...
    public function index(Request $request): JsonResponse
    {
        $search = $request->query('search');
        $query = Product::withSum('stocks as total_stock', 'quantity');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                    ->orWhere('sku', 'LIKE', '%' . $search . '%')
                    ->orWhere('category', 'LIKE', '%' . $search . '%');
            });
        }

        $products = $query->orderBy('id', 'desc')->get()->map(function ($p) {
            $arr = $p->toArray();
            $arr['total_stock'] = (int) ($p->total_stock ?? 0);
            $arr['min_stock']   = (int) ($p->min_stock ?? 0);
            $arr['buy_price']   = (float) ($p->buy_price ?? 0);
            $arr['sell_price']  = (float) ($p->sell_price ?? 0);
            $arr['hpp']         = (float) ($p->hpp ?? 0);
            $arr['image_url']   = $this->resolveImageUrl($p->image);
            return $arr;
        })->values();

        $categories = Category::orderBy('name', 'asc')->get();
        $nextSku = $this->generateNextSku();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'products'   => $products,
                'categories' => $categories,
                'search'     => $search,
                'nextSku'    => $nextSku,
            ],
        ]);
    }

    // GET /api/web/products/{id}
    public function show(int $id): JsonResponse
    {
        $product = Product::withSum('stocks as total_stock', 'quantity')->findOrFail($id);

        $productData = $product->toArray();
        $productData['total_stock'] = (int) ($product->total_stock ?? 0);
        $productData['min_stock']   = (int) ($product->min_stock ?? 0);
        $productData['buy_price']   = (float) ($product->buy_price ?? 0);
        $productData['sell_price']  = (float) ($product->sell_price ?? 0);
        $productData['hpp']         = (float) ($product->hpp ?? 0);
        $productData['image_url']   = $this->resolveImageUrl($product->image);

        // 1. Sebaran stok per gudang
        $stocks = ProductStock::with('warehouse')
            ->where('product_sku', $product->sku)
            ->get()
            ->values();

        // 2. Riwayat Pembelian (PO) - Barang Masuk
        $purchaseHistory = PurchaseItem::with('purchase.contact')
            ->where('product_sku', $product->sku)
            ->get()
            ->sortByDesc(fn($item) => $item->purchase->date ?? '')
            ->values();

        // 3. Riwayat Penjualan (SO) - Barang Keluar
        $saleHistory = SaleItem::with('sale.contact')
            ->where('product_sku', $product->sku)
            ->get()
            ->sortByDesc(fn($item) => $item->sale->date ?? '')
            ->values();

        // 4. Riwayat Penyesuaian Stok (Stock Opname)
        $adjustments = StockAdjustment::with('warehouse')
            ->where('product_sku', $product->sku)
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'product'         => $productData,
                'stocks'          => $stocks,
                'purchaseHistory' => $purchaseHistory,
                'saleHistory'     => $saleHistory,
                'adjustments'     => $adjustments,
            ],
        ]);
    }

    // POST /api/web/products (Mendukung multipart/form-data untuk upload foto ke S3)
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sku'       => 'required|string|max:50|unique:products,sku',
            'name'      => 'required|string|max:150',
            'category'  => 'nullable|string|max:50',
            'unit'      => 'nullable|string|max:20',
            'min_stock' => 'nullable|integer|min:0',
            'image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        try {
            $validated['buy_price']  = 0;
            $validated['sell_price'] = 0;
            $validated['hpp']        = 0;
            $validated['stock']      = 0;
            $validated['min_stock']  = $validated['min_stock'] ?? 0;

            if ($request->hasFile('image')) {
                $validated['image'] = $request->file('image')->storePublicly('products', 's3');
            }

            $product = Product::create($validated);

            AuditLog::record(
                'TAMBAH',
                'Produk',
                "Menambah Master Produk baru: [{$product->sku}] {$product->name}",
                'products',
                null,
                $product->toArray()
            );

            $data = $product->toArray();
            $data['image_url'] = $this->resolveImageUrl($product->image);

            return response()->json([
                'status'  => 'success',
                'message' => 'Master Produk berhasil ditambahkan.',
                'data'    => $data,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menyimpan produk: ' . $e->getMessage(),
            ], 500);
        }
    }

    // PUT /api/web/products/{id} (Kirim POST + _method=PUT jika menyertakan file gambar)
    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'sku'       => 'required|string|max:50|unique:products,sku,' . $product->id,
            'name'      => 'required|string|max:150',
            'category'  => 'nullable|string|max:50',
            'unit'      => 'nullable|string|max:20',
            'min_stock' => 'nullable|integer|min:0',
            'image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        try {
            $oldData = $product->toArray();
            $validated['min_stock'] = $validated['min_stock'] ?? 0;

            if ($request->hasFile('image')) {
                if ($product->image && Storage::disk('s3')->exists($product->image)) {
                    Storage::disk('s3')->delete($product->image);
                }
                $validated['image'] = $request->file('image')->storePublicly('products', 's3');
            }

            $product->update($validated);
            $fresh = $product->fresh();

            AuditLog::record(
                'EDIT',
                'Produk',
                "Mengubah Master Produk: [{$fresh->sku}] {$fresh->name}",
                'products',
                $oldData,
                $fresh->toArray()
            );

            $data = $fresh->toArray();
            $data['image_url'] = $this->resolveImageUrl($fresh->image);

            return response()->json([
                'status'  => 'success',
                'message' => 'Master Produk berhasil diperbarui.',
                'data'    => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal memperbarui produk: ' . $e->getMessage(),
            ], 500);
        }
    }

    // DELETE /api/web/products/{id}
    public function destroy(int $id): JsonResponse
    {
        try {
            $product = Product::findOrFail($id);
            $oldData = $product->toArray();
            $product->delete();

            AuditLog::record(
                'HAPUS',
                'Produk',
                "Menghapus (Soft Delete) Master Produk: [{$product->sku}] {$product->name}",
                'products',
                $oldData,
                ['deleted_at' => now()->toDateTimeString()]
            );

            return response()->json([
                'status'  => 'success',
                'message' => 'Produk berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal menghapus produk. Mungkin produk masih dipakai transaksi atau memiliki sisa stok.',
            ], 500);
        }
    }

    // GET /api/web/products/export?search=...&type=internal|pajak&format=csv|json
    public function export(Request $request)
    {
        $search = $request->query('search');
        $type   = $request->query('type', 'internal');
        $format = $request->query('format', 'json');

        $warehouses = Warehouse::orderBy('id', 'asc')->get();
        $colspan = 7 + $warehouses->count();

        $query = Product::with(['stocks'])->withSum('stocks as total_stock', 'quantity');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                    ->orWhere('sku', 'LIKE', '%' . $search . '%')
                    ->orWhere('category', 'LIKE', '%' . $search . '%');
            });
        }
        $products = $query->orderBy('name', 'asc')->get();

        $reportName = $type === 'pajak' ? 'DAFTAR MASTER PRODUK (PAJAK)' : 'DAFTAR MASTER PRODUK (INTERNAL)';
        if ($search) {
            $reportName .= ' (Pencarian: ' . strtoupper($search) . ')';
        }

        if ($format === 'csv') {
            $headers = [
                'Content-type'        => 'application/vnd.ms-excel',
                'Content-Disposition' => "attachment; filename=Produk_{$type}.xls",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($products, $reportName, $warehouses, $colspan) {
                echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
                echo '<table border="0" style="font-family: Arial, sans-serif;">';
                echo '<tr><th colspan="' . $colspan . '" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
                echo '<tr><th colspan="' . $colspan . '" style="font-size:14px; font-weight:bold; text-align:center;">' . htmlspecialchars($reportName) . '</th></tr>';
                echo '<tr><td colspan="' . $colspan . '"></td></tr></table>';

                echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
                echo '<thead style="background-color: #e2e8f0;"><tr>';
                echo '<th style="padding:8px; text-align:center;">No.</th>';
                echo '<th style="padding:8px; text-align:center;">SKU</th>';
                echo '<th style="padding:8px; text-align:center;">Nama Produk</th>';
                echo '<th style="padding:8px; text-align:center;">Kategori</th>';
                echo '<th style="padding:8px; text-align:center;">Satuan</th>';
                echo '<th style="padding:8px; text-align:center;">HPP Berjalan</th>';
                echo '<th style="padding:8px; text-align:center;">Total Stok</th>';
                foreach ($warehouses as $wh) {
                    echo '<th style="padding:8px; text-align:center;">' . htmlspecialchars($wh->name) . '</th>';
                }
                echo '</tr></thead><tbody>';

                $no = 1;
                foreach ($products as $p) {
                    $stok = (int) ($p->total_stock ?? 0);
                    echo '<tr>';
                    echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
                    echo '<td style="padding:8px; font-weight:bold;">' . htmlspecialchars($p->sku) . '</td>';
                    echo '<td style="padding:8px; font-weight:bold;">' . htmlspecialchars($p->name) . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . htmlspecialchars($p->category ?: '-') . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . htmlspecialchars($p->unit ?: '-') . '</td>';
                    echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($p->hpp, 0, ',', '.') . '</td>';
                    echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . $stok . '</td>';
                    foreach ($warehouses as $wh) {
                        $stockInWh = $p->stocks->where('warehouse_id', $wh->id)->first();
                        $qty = $stockInWh ? (int) $stockInWh->quantity : 0;
                        echo '<td style="padding:8px; text-align:center;">' . $qty . '</td>';
                    }
                    echo '</tr>';
                }

                echo '</tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        // Format JSON untuk Print Preview (pengganti export_print.blade.php)
        $formattedProducts = $products->map(function ($p) use ($warehouses) {
            $warehouseStocks = [];
            foreach ($warehouses as $wh) {
                $stockInWh = $p->stocks->where('warehouse_id', $wh->id)->first();
                $warehouseStocks[$wh->id] = $stockInWh ? (int) $stockInWh->quantity : 0;
            }
            return [
                'id'               => $p->id,
                'sku'              => $p->sku,
                'name'             => $p->name,
                'category'         => $p->category,
                'unit'             => $p->unit,
                'hpp'              => (float) $p->hpp,
                'total_stock'      => (int) ($p->total_stock ?? 0),
                'warehouse_stocks' => $warehouseStocks,
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'reportName' => $reportName,
                'warehouses' => $warehouses,
                'products'   => $formattedProducts,
            ],
        ]);
    }

    // GET /api/web/products/{id}/export-ledger?format=csv|json
    public function exportLedger(Request $request, int $id)
    {
        $product = Product::findOrFail($id);
        $format = $request->query('format', 'json');

        $purchases = PurchaseItem::with('purchase.contact')
            ->where('product_sku', $product->sku)
            ->get()
            ->map(function ($item) {
                $dt = Carbon::parse($item->purchase->date ?? $item->created_at)->startOfDay();
                return [
                    'sort_date' => $dt->timestamp,
                    'date'      => $dt->format('Y-m-d'),
                    'type'      => 'Barang Masuk (PO)',
                    'ref'       => $item->purchase->reference_no ?? '-',
                    'contact'   => $item->purchase->contact->name ?? '-',
                    'qty_in'    => (int) $item->quantity,
                    'qty_out'   => 0,
                    'price'     => (float) $item->price,
                ];
            });

        $sales = SaleItem::with('sale.contact')
            ->where('product_sku', $product->sku)
            ->get()
            ->map(function ($item) {
                $dt = Carbon::parse($item->sale->date ?? $item->created_at)->startOfDay();
                return [
                    'sort_date' => $dt->timestamp,
                    'date'      => $dt->format('Y-m-d'),
                    'type'      => 'Barang Keluar (SO)',
                    'ref'       => $item->sale->reference_no ?? '-',
                    'contact'   => $item->sale->contact->name ?? '-',
                    'qty_in'    => 0,
                    'qty_out'   => (int) $item->quantity,
                    'price'     => (float) $item->price,
                ];
            });

        $adjustments = StockAdjustment::with('warehouse')
            ->where('product_sku', $product->sku)
            ->get()
            ->map(function ($item) {
                $isAdd = $item->type === 'Penambahan';
                $dt = Carbon::parse($item->date ?? $item->created_at)->startOfDay();
                return [
                    'sort_date' => $dt->timestamp,
                    'date'      => $dt->format('Y-m-d'),
                    'type'      => 'Stock Opname',
                    'ref'       => 'ADJ-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT),
                    'contact'   => $item->warehouse->name ?? 'Gudang',
                    'qty_in'    => $isAdd ? (int) $item->quantity : 0,
                    'qty_out'   => !$isAdd ? (int) $item->quantity : 0,
                    'price'     => 0.0,
                ];
            });

        $movements = collect()->merge($purchases)->merge($sales)->merge($adjustments)->sortBy('sort_date')->values();

        $runningBalance = 0;
        $history = [];
        foreach ($movements as $m) {
            $runningBalance += $m['qty_in'] - $m['qty_out'];
            $m['balance'] = $runningBalance;
            unset($m['sort_date']);
            $history[] = $m;
        }

        $reportTitle = 'KARTU STOK (BIN CARD) - ' . strtoupper($product->name);
        Carbon::setLocale('id');
        $dateExport = Carbon::now()->translatedFormat('d F Y H:i');

        if ($format === 'csv') {
            $headers = [
                'Content-type'        => 'text/csv',
                'Content-Disposition' => "attachment; filename=Kartu_Stok_{$product->sku}.csv",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($product, $history, $reportTitle, $dateExport) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
                fputcsv($file, [$reportTitle]);
                fputcsv($file, ['SKU: ' . $product->sku, 'Kategori: ' . ($product->category ?? '-')]);
                fputcsv($file, ['Diekspor pada: ' . $dateExport]);
                fputcsv($file, []);
                fputcsv($file, ['Tanggal', 'No. Referensi', 'Keterangan', 'Kontak / Gudang', 'Masuk (Qty)', 'Keluar (Qty)', 'Saldo Sisa', 'Harga Ref (Rp)']);

                foreach ($history as $row) {
                    fputcsv($file, [
                        Carbon::parse($row['date'])->format('d/m/Y'),
                        $row['ref'],
                        $row['type'],
                        $row['contact'],
                        $row['qty_in'],
                        $row['qty_out'],
                        $row['balance'],
                        $row['price'],
                    ]);
                }
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'product'     => $product,
                'history'     => $history,
                'reportTitle' => $reportTitle,
                'dateExport'  => $dateExport,
            ],
        ]);
    }
}
