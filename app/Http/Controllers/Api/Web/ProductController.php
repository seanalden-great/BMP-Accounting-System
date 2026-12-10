<?php

// namespace App\Http\Controllers\Api\Web;

// use App\Http\Controllers\Controller;
// use App\Models\AuditLog;
// use App\Models\Category;
// use App\Models\Product;
// use App\Models\ProductStock;
// use App\Models\PurchaseItem;
// use App\Models\SaleItem;
// use App\Models\StockAdjustment;
// use App\Models\Warehouse;
// use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
// use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Storage;

// class ProductController extends Controller
// {
//     private function generateNextSku(): string
//     {
//         $last = Product::withTrashed()
//             ->where('sku', 'LIKE', 'BRG%')
//             ->orderByRaw('LENGTH(sku) DESC, sku DESC')
//             ->first();

//         if ($last && preg_match('/^BRG(\d+)$/i', $last->sku, $matches)) {
//             $nextNumber = intval($matches[1]) + 1;
//         } else {
//             $nextNumber = Product::withTrashed()->count() + 1;
//         }

//         return 'BRG' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
//     }

//     private function resolveImageUrl(?string $path): ?string
//     {
//         if (!$path) {
//             return null;
//         }
//         try {
//             return Storage::disk('s3')->url($path);
//         } catch (\Throwable $e) {
//             return $path;
//         }
//     }

//     // GET /api/web/products?search=...
//     public function index(Request $request): JsonResponse
//     {
//         $search = $request->query('search');
//         $query = Product::withSum('stocks as total_stock', 'quantity');

//         if ($search) {
//             $query->where(function ($q) use ($search) {
//                 $q->where('name', 'LIKE', '%' . $search . '%')
//                     ->orWhere('sku', 'LIKE', '%' . $search . '%')
//                     ->orWhere('category', 'LIKE', '%' . $search . '%');
//             });
//         }

//         $products = $query->orderBy('id', 'desc')->get()->map(function ($p) {
//             $arr = $p->toArray();
//             $arr['total_stock'] = (int) ($p->total_stock ?? 0);
//             $arr['min_stock']   = (int) ($p->min_stock ?? 0);
//             $arr['buy_price']   = (float) ($p->buy_price ?? 0);
//             $arr['sell_price']  = (float) ($p->sell_price ?? 0);
//             $arr['hpp']         = (float) ($p->hpp ?? 0);
//             $arr['image_url']   = $this->resolveImageUrl($p->image);
//             return $arr;
//         })->values();

//         $categories = Category::orderBy('name', 'asc')->get();
//         $nextSku = $this->generateNextSku();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'products'   => $products,
//                 'categories' => $categories,
//                 'search'     => $search,
//                 'nextSku'    => $nextSku,
//             ],
//         ]);
//     }

//     // GET /api/web/products/{id}
//     public function show(int $id): JsonResponse
//     {
//         $product = Product::withSum('stocks as total_stock', 'quantity')->findOrFail($id);

//         $productData = $product->toArray();
//         $productData['total_stock'] = (int) ($product->total_stock ?? 0);
//         $productData['min_stock']   = (int) ($product->min_stock ?? 0);
//         $productData['buy_price']   = (float) ($product->buy_price ?? 0);
//         $productData['sell_price']  = (float) ($product->sell_price ?? 0);
//         $productData['hpp']         = (float) ($product->hpp ?? 0);
//         $productData['image_url']   = $this->resolveImageUrl($product->image);

//         // 1. Sebaran stok per gudang
//         $stocks = ProductStock::with('warehouse')
//             ->where('product_sku', $product->sku)
//             ->get()
//             ->values();

//         // 2. Riwayat Pembelian (PO) - Barang Masuk
//         $purchaseHistory = PurchaseItem::with('purchase.contact')
//             ->where('product_sku', $product->sku)
//             ->get()
//             ->sortByDesc(fn($item) => $item->purchase->date ?? '')
//             ->values();

//         // 3. Riwayat Penjualan (SO) - Barang Keluar
//         $saleHistory = SaleItem::with('sale.contact')
//             ->where('product_sku', $product->sku)
//             ->get()
//             ->sortByDesc(fn($item) => $item->sale->date ?? '')
//             ->values();

//         // 4. Riwayat Penyesuaian Stok (Stock Opname)
//         $adjustments = StockAdjustment::with('warehouse')
//             ->where('product_sku', $product->sku)
//             ->orderBy('date', 'desc')
//             ->orderBy('id', 'desc')
//             ->get()
//             ->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'product'         => $productData,
//                 'stocks'          => $stocks,
//                 'purchaseHistory' => $purchaseHistory,
//                 'saleHistory'     => $saleHistory,
//                 'adjustments'     => $adjustments,
//             ],
//         ]);
//     }

//     // POST /api/web/products (Mendukung multipart/form-data untuk upload foto ke S3)
//     public function store(Request $request): JsonResponse
//     {
//         $validated = $request->validate([
//             'sku'       => 'required|string|max:50|unique:products,sku',
//             'name'      => 'required|string|max:150',
//             'category'  => 'nullable|string|max:50',
//             'unit'      => 'nullable|string|max:20',
//             'min_stock' => 'nullable|integer|min:0',
//             'image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
//         ]);

//         try {
//             $validated['buy_price']  = 0;
//             $validated['sell_price'] = 0;
//             $validated['hpp']        = 0;
//             $validated['stock']      = 0;
//             $validated['min_stock']  = $validated['min_stock'] ?? 0;

//             if ($request->hasFile('image')) {
//                 $validated['image'] = $request->file('image')->storePublicly('products', 's3');
//             }

//             $product = Product::create($validated);

//             AuditLog::record(
//                 'TAMBAH',
//                 'Produk',
//                 "Menambah Master Produk baru: [{$product->sku}] {$product->name}",
//                 'products',
//                 null,
//                 $product->toArray()
//             );

//             $data = $product->toArray();
//             $data['image_url'] = $this->resolveImageUrl($product->image);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Master Produk berhasil ditambahkan.',
//                 'data'    => $data,
//             ], 201);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menyimpan produk: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // PUT /api/web/products/{id} (Kirim POST + _method=PUT jika menyertakan file gambar)
//     public function update(Request $request, int $id): JsonResponse
//     {
//         $product = Product::findOrFail($id);

//         $validated = $request->validate([
//             'sku'       => 'required|string|max:50|unique:products,sku,' . $product->id,
//             'name'      => 'required|string|max:150',
//             'category'  => 'nullable|string|max:50',
//             'unit'      => 'nullable|string|max:20',
//             'min_stock' => 'nullable|integer|min:0',
//             'image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
//         ]);

//         try {
//             $oldData = $product->toArray();
//             $validated['min_stock'] = $validated['min_stock'] ?? 0;

//             if ($request->hasFile('image')) {
//                 if ($product->image && Storage::disk('s3')->exists($product->image)) {
//                     Storage::disk('s3')->delete($product->image);
//                 }
//                 $validated['image'] = $request->file('image')->storePublicly('products', 's3');
//             }

//             $product->update($validated);
//             $fresh = $product->fresh();

//             AuditLog::record(
//                 'EDIT',
//                 'Produk',
//                 "Mengubah Master Produk: [{$fresh->sku}] {$fresh->name}",
//                 'products',
//                 $oldData,
//                 $fresh->toArray()
//             );

//             $data = $fresh->toArray();
//             $data['image_url'] = $this->resolveImageUrl($fresh->image);

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Master Produk berhasil diperbarui.',
//                 'data'    => $data,
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal memperbarui produk: ' . $e->getMessage(),
//             ], 500);
//         }
//     }

//     // DELETE /api/web/products/{id}
//     public function destroy(int $id): JsonResponse
//     {
//         try {
//             $product = Product::findOrFail($id);
//             $oldData = $product->toArray();
//             $product->delete();

//             AuditLog::record(
//                 'HAPUS',
//                 'Produk',
//                 "Menghapus (Soft Delete) Master Produk: [{$product->sku}] {$product->name}",
//                 'products',
//                 $oldData,
//                 ['deleted_at' => now()->toDateTimeString()]
//             );

//             return response()->json([
//                 'status'  => 'success',
//                 'message' => 'Produk berhasil dihapus.',
//             ]);
//         } catch (\Exception $e) {
//             return response()->json([
//                 'status'  => 'error',
//                 'message' => 'Gagal menghapus produk. Mungkin produk masih dipakai transaksi atau memiliki sisa stok.',
//             ], 500);
//         }
//     }

//     // GET /api/web/products/export?search=...&type=internal|pajak&format=csv|json
//     public function export(Request $request)
//     {
//         $search = $request->query('search');
//         $type   = $request->query('type', 'internal');
//         $format = $request->query('format', 'json');

//         $warehouses = Warehouse::orderBy('id', 'asc')->get();
//         $colspan = 7 + $warehouses->count();

//         $query = Product::with(['stocks'])->withSum('stocks as total_stock', 'quantity');
//         if ($search) {
//             $query->where(function ($q) use ($search) {
//                 $q->where('name', 'LIKE', '%' . $search . '%')
//                     ->orWhere('sku', 'LIKE', '%' . $search . '%')
//                     ->orWhere('category', 'LIKE', '%' . $search . '%');
//             });
//         }
//         $products = $query->orderBy('name', 'asc')->get();

//         $reportName = $type === 'pajak' ? 'DAFTAR MASTER PRODUK (PAJAK)' : 'DAFTAR MASTER PRODUK (INTERNAL)';
//         if ($search) {
//             $reportName .= ' (Pencarian: ' . strtoupper($search) . ')';
//         }

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'application/vnd.ms-excel',
//                 'Content-Disposition' => "attachment; filename=Produk_{$type}.xls",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($products, $reportName, $warehouses, $colspan) {
//                 echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body>';
//                 echo '<table border="0" style="font-family: Arial, sans-serif;">';
//                 echo '<tr><th colspan="' . $colspan . '" style="font-size:16px; font-weight:bold; text-align:center;">PT. BERLIAN MANDIRI PERKASA</th></tr>';
//                 echo '<tr><th colspan="' . $colspan . '" style="font-size:14px; font-weight:bold; text-align:center;">' . htmlspecialchars($reportName) . '</th></tr>';
//                 echo '<tr><td colspan="' . $colspan . '"></td></tr></table>';

//                 echo '<table border="1" style="font-family: Arial, sans-serif; font-size: 12px; border-collapse: collapse;">';
//                 echo '<thead style="background-color: #e2e8f0;"><tr>';
//                 echo '<th style="padding:8px; text-align:center;">No.</th>';
//                 echo '<th style="padding:8px; text-align:center;">SKU</th>';
//                 echo '<th style="padding:8px; text-align:center;">Nama Produk</th>';
//                 echo '<th style="padding:8px; text-align:center;">Kategori</th>';
//                 echo '<th style="padding:8px; text-align:center;">Satuan</th>';
//                 echo '<th style="padding:8px; text-align:center;">HPP Berjalan</th>';
//                 echo '<th style="padding:8px; text-align:center;">Total Stok</th>';
//                 foreach ($warehouses as $wh) {
//                     echo '<th style="padding:8px; text-align:center;">' . htmlspecialchars($wh->name) . '</th>';
//                 }
//                 echo '</tr></thead><tbody>';

//                 $no = 1;
//                 foreach ($products as $p) {
//                     $stok = (int) ($p->total_stock ?? 0);
//                     echo '<tr>';
//                     echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . htmlspecialchars($p->sku) . '</td>';
//                     echo '<td style="padding:8px; font-weight:bold;">' . htmlspecialchars($p->name) . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . htmlspecialchars($p->category ?: '-') . '</td>';
//                     echo '<td style="padding:8px; text-align:center;">' . htmlspecialchars($p->unit ?: '-') . '</td>';
//                     echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($p->hpp, 0, ',', '.') . '</td>';
//                     echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . $stok . '</td>';
//                     foreach ($warehouses as $wh) {
//                         $stockInWh = $p->stocks->where('warehouse_id', $wh->id)->first();
//                         $qty = $stockInWh ? (int) $stockInWh->quantity : 0;
//                         echo '<td style="padding:8px; text-align:center;">' . $qty . '</td>';
//                     }
//                     echo '</tr>';
//                 }

//                 echo '</tbody></table></body></html>';
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         // Format JSON untuk Print Preview (pengganti export_print.blade.php)
//         $formattedProducts = $products->map(function ($p) use ($warehouses) {
//             $warehouseStocks = [];
//             foreach ($warehouses as $wh) {
//                 $stockInWh = $p->stocks->where('warehouse_id', $wh->id)->first();
//                 $warehouseStocks[$wh->id] = $stockInWh ? (int) $stockInWh->quantity : 0;
//             }
//             return [
//                 'id'               => $p->id,
//                 'sku'              => $p->sku,
//                 'name'             => $p->name,
//                 'category'         => $p->category,
//                 'unit'             => $p->unit,
//                 'hpp'              => (float) $p->hpp,
//                 'total_stock'      => (int) ($p->total_stock ?? 0),
//                 'warehouse_stocks' => $warehouseStocks,
//             ];
//         })->values();

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'reportName' => $reportName,
//                 'warehouses' => $warehouses,
//                 'products'   => $formattedProducts,
//             ],
//         ]);
//     }

//     // GET /api/web/products/{id}/export-ledger?format=csv|json
//     public function exportLedger(Request $request, int $id)
//     {
//         $product = Product::findOrFail($id);
//         $format = $request->query('format', 'json');

//         $purchases = PurchaseItem::with('purchase.contact')
//             ->where('product_sku', $product->sku)
//             ->get()
//             ->map(function ($item) {
//                 $dt = Carbon::parse($item->purchase->date ?? $item->created_at)->startOfDay();
//                 return [
//                     'sort_date' => $dt->timestamp,
//                     'date'      => $dt->format('Y-m-d'),
//                     'type'      => 'Barang Masuk (PO)',
//                     'ref'       => $item->purchase->reference_no ?? '-',
//                     'contact'   => $item->purchase->contact->name ?? '-',
//                     'qty_in'    => (int) $item->quantity,
//                     'qty_out'   => 0,
//                     'price'     => (float) $item->price,
//                 ];
//             });

//         $sales = SaleItem::with('sale.contact')
//             ->where('product_sku', $product->sku)
//             ->get()
//             ->map(function ($item) {
//                 $dt = Carbon::parse($item->sale->date ?? $item->created_at)->startOfDay();
//                 return [
//                     'sort_date' => $dt->timestamp,
//                     'date'      => $dt->format('Y-m-d'),
//                     'type'      => 'Barang Keluar (SO)',
//                     'ref'       => $item->sale->reference_no ?? '-',
//                     'contact'   => $item->sale->contact->name ?? '-',
//                     'qty_in'    => 0,
//                     'qty_out'   => (int) $item->quantity,
//                     'price'     => (float) $item->price,
//                 ];
//             });

//         $adjustments = StockAdjustment::with('warehouse')
//             ->where('product_sku', $product->sku)
//             ->get()
//             ->map(function ($item) {
//                 $isAdd = $item->type === 'Penambahan';
//                 $dt = Carbon::parse($item->date ?? $item->created_at)->startOfDay();
//                 return [
//                     'sort_date' => $dt->timestamp,
//                     'date'      => $dt->format('Y-m-d'),
//                     'type'      => 'Stock Opname',
//                     'ref'       => 'ADJ-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT),
//                     'contact'   => $item->warehouse->name ?? 'Gudang',
//                     'qty_in'    => $isAdd ? (int) $item->quantity : 0,
//                     'qty_out'   => !$isAdd ? (int) $item->quantity : 0,
//                     'price'     => 0.0,
//                 ];
//             });

//         $movements = collect()->merge($purchases)->merge($sales)->merge($adjustments)->sortBy('sort_date')->values();

//         $runningBalance = 0;
//         $history = [];
//         foreach ($movements as $m) {
//             $runningBalance += $m['qty_in'] - $m['qty_out'];
//             $m['balance'] = $runningBalance;
//             unset($m['sort_date']);
//             $history[] = $m;
//         }

//         $reportTitle = 'KARTU STOK (BIN CARD) - ' . strtoupper($product->name);
//         Carbon::setLocale('id');
//         $dateExport = Carbon::now()->translatedFormat('d F Y H:i');

//         if ($format === 'csv') {
//             $headers = [
//                 'Content-type'        => 'text/csv',
//                 'Content-Disposition' => "attachment; filename=Kartu_Stok_{$product->sku}.csv",
//                 'Pragma'              => 'no-cache',
//                 'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
//                 'Expires'             => '0',
//             ];

//             $callback = function () use ($product, $history, $reportTitle, $dateExport) {
//                 $file = fopen('php://output', 'w');
//                 fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
//                 fputcsv($file, [$reportTitle]);
//                 fputcsv($file, ['SKU: ' . $product->sku, 'Kategori: ' . ($product->category ?? '-')]);
//                 fputcsv($file, ['Diekspor pada: ' . $dateExport]);
//                 fputcsv($file, []);
//                 fputcsv($file, ['Tanggal', 'No. Referensi', 'Keterangan', 'Kontak / Gudang', 'Masuk (Qty)', 'Keluar (Qty)', 'Saldo Sisa', 'Harga Ref (Rp)']);

//                 foreach ($history as $row) {
//                     fputcsv($file, [
//                         Carbon::parse($row['date'])->format('d/m/Y'),
//                         $row['ref'],
//                         $row['type'],
//                         $row['contact'],
//                         $row['qty_in'],
//                         $row['qty_out'],
//                         $row['balance'],
//                         $row['price'],
//                     ]);
//                 }
//                 fclose($file);
//             };

//             return response()->stream($callback, 200, $headers);
//         }

//         return response()->json([
//             'status' => 'success',
//             'data'   => [
//                 'product'     => $product,
//                 'history'     => $history,
//                 'reportTitle' => $reportTitle,
//                 'dateExport'  => $dateExport,
//             ],
//         ]);
//     }
// }

namespace App\Http\Controllers\Api\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    private const CACHE_VER_KEY = 'api_web_products_ver';

    private function cacheKey(string $suffix): string
    {
        $ver = Cache::get(self::CACHE_VER_KEY, 1);
        return "api_web_products_v{$ver}_{$suffix}";
    }

    private function clearRelatedCaches(): void
    {
        Cache::put(self::CACHE_VER_KEY, (int) Cache::get(self::CACHE_VER_KEY, 1) + 1, now()->addDays(7));
        Cache::put('api_web_purchases_ver', (int) Cache::get('api_web_purchases_ver', 1) + 1, now()->addDays(7));
        Cache::put('api_web_sales_ver', (int) Cache::get('api_web_sales_ver', 1) + 1, now()->addDays(7));
        Cache::forget('api_web_dashboard_v2');
    }

    private function generateNextSku(): string
    {
        $last = Product::withTrashed()
            ->where('sku', 'LIKE', 'BRG%')
            ->orderByRaw('LENGTH(sku) DESC, sku DESC')
            ->first(['sku']);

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
        $search = trim((string) $request->query('search', ''));
        $key    = $this->cacheKey('index_' . ($search !== '' ? md5(strtolower($search)) : 'all'));

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($search) {
            // 1 query LEFT JOIN + GROUP BY (menggantikan correlated subquery withSum)
            $query = Product::query()
                ->leftJoin('product_stocks', 'products.sku', '=', 'product_stocks.product_sku')
                ->select(
                    'products.id',
                    'products.sku',
                    'products.name',
                    'products.category',
                    'products.unit',
                    'products.buy_price',
                    'products.sell_price',
                    'products.hpp',
                    'products.min_stock',
                    'products.image',
                    DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as total_stock')
                )
                ->groupBy(
                    'products.id',
                    'products.sku',
                    'products.name',
                    'products.category',
                    'products.unit',
                    'products.buy_price',
                    'products.sell_price',
                    'products.hpp',
                    'products.min_stock',
                    'products.image'
                );

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('products.name', 'LIKE', '%' . $search . '%')
                        ->orWhere('products.sku', 'LIKE', '%' . $search . '%')
                        ->orWhere('products.category', 'LIKE', '%' . $search . '%');
                });
            }

            $products = $query->orderByDesc('products.id')->get()->map(function ($p) {
                return [
                    'id'          => (int) $p->id,
                    'sku'         => $p->sku,
                    'name'        => $p->name,
                    'category'    => $p->category,
                    'unit'        => $p->unit,
                    'buy_price'   => (float) ($p->buy_price ?? 0),
                    'sell_price'  => (float) ($p->sell_price ?? 0),
                    'hpp'         => (float) ($p->hpp ?? 0),
                    'min_stock'   => (int) ($p->min_stock ?? 0),
                    'total_stock' => (int) ($p->total_stock ?? 0),
                    'image'       => $p->image,
                    'image_url'   => $this->resolveImageUrl($p->image),
                ];
            })->values();

            $categories = Category::orderBy('name', 'asc')->get(['id', 'name']);
            $nextSku    = $this->generateNextSku();

            return [
                'products'   => $products,
                'categories' => $categories,
                'search'     => $search !== '' ? $search : null,
                'nextSku'    => $nextSku,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
        ]);
    }

    // GET /api/web/products/{id}
    public function show(Request $request, int $id): JsonResponse
    {
        $key = $this->cacheKey("show_{$id}");

        if ($request->boolean('refresh')) {
            Cache::forget($key);
        }

        $payload = Cache::remember($key, now()->addSeconds(60), function () use ($id) {
            $product = Product::findOrFail($id);

            // 1. Sebaran stok per gudang (1 query LEFT JOIN; total_stock dihitung dari sini tanpa query ekstra)
            $stocks = DB::table('product_stocks')
                ->leftJoin('warehouses', 'product_stocks.warehouse_id', '=', 'warehouses.id')
                ->where('product_stocks.product_sku', $product->sku)
                ->orderBy('product_stocks.warehouse_id', 'asc')
                ->get([
                    'product_stocks.id',
                    'product_stocks.warehouse_id',
                    'product_stocks.product_sku',
                    'product_stocks.quantity',
                    'warehouses.code as warehouse_code',
                    'warehouses.name as warehouse_name',
                ])
                ->map(fn($st) => [
                    'id'           => (int) $st->id,
                    'warehouse_id' => (int) $st->warehouse_id,
                    'product_sku'  => $st->product_sku,
                    'quantity'     => (int) $st->quantity,
                    'warehouse'    => [
                        'id'   => (int) $st->warehouse_id,
                        'code' => $st->warehouse_code,
                        'name' => $st->warehouse_name ?? 'Gudang Utama',
                    ],
                ])
                ->values();

            $totalStock = (int) $stocks->sum('quantity');

            $productData = [
                'id'          => (int) $product->id,
                'sku'         => $product->sku,
                'name'        => $product->name,
                'category'    => $product->category,
                'unit'        => $product->unit,
                'total_stock' => $totalStock,
                'min_stock'   => (int) ($product->min_stock ?? 0),
                'buy_price'   => (float) ($product->buy_price ?? 0),
                'sell_price'  => (float) ($product->sell_price ?? 0),
                'hpp'         => (float) ($product->hpp ?? 0),
                'image'       => $product->image,
                'image_url'   => $this->resolveImageUrl($product->image),
            ];

            // 2. Riwayat Pembelian (PO) - 1 query JOIN + sort langsung di MySQL
            $purchaseHistory = DB::table('purchase_items')
                ->leftJoin('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                ->leftJoin('contacts', 'purchases.contact_id', '=', 'contacts.id')
                ->where('purchase_items.product_sku', $product->sku)
                ->orderByDesc('purchases.date')
                ->orderByDesc('purchase_items.id')
                ->get([
                    'purchase_items.id',
                    'purchase_items.purchase_id',
                    'purchase_items.product_sku',
                    'purchase_items.quantity',
                    'purchase_items.price',
                    'purchases.date as purchase_date',
                    'purchases.reference_no as purchase_ref',
                    'contacts.name as contact_name',
                ])
                ->map(fn($item) => [
                    'id'          => (int) $item->id,
                    'purchase_id' => (int) $item->purchase_id,
                    'product_sku' => $item->product_sku,
                    'quantity'    => (int) $item->quantity,
                    'price'       => (float) $item->price,
                    'purchase'    => [
                        'id'           => (int) $item->purchase_id,
                        'date'         => $item->purchase_date,
                        'reference_no' => $item->purchase_ref,
                        'contact'      => ['name' => $item->contact_name ?? '-'],
                    ],
                ])
                ->values();

            // 3. Riwayat Penjualan (SO) - 1 query JOIN + sort langsung di MySQL
            $saleHistory = DB::table('sale_items')
                ->leftJoin('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
                ->where('sale_items.product_sku', $product->sku)
                ->orderByDesc('sales.date')
                ->orderByDesc('sale_items.id')
                ->get([
                    'sale_items.id',
                    'sale_items.sale_id',
                    'sale_items.product_sku',
                    'sale_items.quantity',
                    'sale_items.price',
                    'sales.date as sale_date',
                    'sales.reference_no as sale_ref',
                    'contacts.name as contact_name',
                ])
                ->map(fn($item) => [
                    'id'          => (int) $item->id,
                    'sale_id'     => (int) $item->sale_id,
                    'product_sku' => $item->product_sku,
                    'quantity'    => (int) $item->quantity,
                    'price'       => (float) $item->price,
                    'sale'        => [
                        'id'           => (int) $item->sale_id,
                        'date'         => $item->sale_date,
                        'reference_no' => $item->sale_ref,
                        'contact'      => ['name' => $item->contact_name ?? '-'],
                    ],
                ])
                ->values();

            // 4. Riwayat Penyesuaian Stok (Stock Opname) - 1 query JOIN
            $adjustments = DB::table('stock_adjustments')
                ->leftJoin('warehouses', 'stock_adjustments.warehouse_id', '=', 'warehouses.id')
                ->where('stock_adjustments.product_sku', $product->sku)
                ->orderByDesc('stock_adjustments.date')
                ->orderByDesc('stock_adjustments.id')
                ->get([
                    'stock_adjustments.id',
                    'stock_adjustments.date',
                    'stock_adjustments.type',
                    'stock_adjustments.quantity',
                    'stock_adjustments.reason',
                    'warehouses.name as warehouse_name',
                ])
                ->map(fn($adj) => [
                    'id'        => (int) $adj->id,
                    'date'      => $adj->date,
                    'type'      => $adj->type,
                    'quantity'  => (int) $adj->quantity,
                    'reason'    => $adj->reason,
                    'warehouse' => ['name' => $adj->warehouse_name ?? '-'],
                ])
                ->values();

            return [
                'product'         => $productData,
                'stocks'          => $stocks,
                'purchaseHistory' => $purchaseHistory,
                'saleHistory'     => $saleHistory,
                'adjustments'     => $adjustments,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data'   => $payload,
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

            $this->clearRelatedCaches();

            $data              = $product->toArray();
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
            $oldData                = $product->toArray();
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

            $this->clearRelatedCaches();

            $data              = $fresh->toArray();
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

            $this->clearRelatedCaches();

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
        $search = trim((string) $request->query('search', ''));
        $type   = $request->query('type', 'internal');
        $format = $request->query('format', 'json');

        $warehouses = Warehouse::orderBy('id', 'asc')->get(['id', 'name']);
        $colspan    = 7 + $warehouses->count();

        $query = Product::with('stocks:id,warehouse_id,product_sku,quantity');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', '%' . $search . '%')
                    ->orWhere('sku', 'LIKE', '%' . $search . '%')
                    ->orWhere('category', 'LIKE', '%' . $search . '%');
            });
        }
        $products = $query->orderBy('name', 'asc')->get(['id', 'sku', 'name', 'category', 'unit', 'hpp']);

        $reportName = $type === 'pajak' ? 'DAFTAR MASTER PRODUK (PAJAK)' : 'DAFTAR MASTER PRODUK (INTERNAL)';
        if ($search !== '') {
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
                    $stockMap = $p->stocks->pluck('quantity', 'warehouse_id');
                    $stok     = (int) $stockMap->sum();
                    echo '<tr>';
                    echo '<td style="padding:8px; text-align:center;">' . $no++ . '</td>';
                    echo '<td style="padding:8px; font-weight:bold;">' . htmlspecialchars($p->sku) . '</td>';
                    echo '<td style="padding:8px; font-weight:bold;">' . htmlspecialchars($p->name) . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . htmlspecialchars($p->category ?: '-') . '</td>';
                    echo '<td style="padding:8px; text-align:center;">' . htmlspecialchars($p->unit ?: '-') . '</td>';
                    echo '<td style="padding:8px; text-align:right;">Rp ' . number_format($p->hpp, 0, ',', '.') . '</td>';
                    echo '<td style="padding:8px; text-align:center; font-weight:bold;">' . $stok . '</td>';
                    foreach ($warehouses as $wh) {
                        $qty = (int) ($stockMap[$wh->id] ?? 0);
                        echo '<td style="padding:8px; text-align:center;">' . $qty . '</td>';
                    }
                    echo '</tr>';
                }

                echo '</tbody></table></body></html>';
            };

            return response()->stream($callback, 200, $headers);
        }

        // Format JSON untuk Print Preview (lookup O(1) dengan pluck)
        $formattedProducts = $products->map(function ($p) use ($warehouses) {
            $stockMap        = $p->stocks->pluck('quantity', 'warehouse_id');
            $warehouseStocks = [];
            foreach ($warehouses as $wh) {
                $warehouseStocks[$wh->id] = (int) ($stockMap[$wh->id] ?? 0);
            }
            return [
                'id'               => (int) $p->id,
                'sku'              => $p->sku,
                'name'             => $p->name,
                'category'         => $p->category,
                'unit'             => $p->unit,
                'hpp'              => (float) $p->hpp,
                'total_stock'      => (int) $stockMap->sum(),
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
    // public function exportLedger(Request $request, int $id)
    // {
    //     $product = Product::findOrFail($id);
    //     $format  = $request->query('format', 'json');

    //     $purchases = DB::table('purchase_items')
    //         ->leftJoin('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
    //         ->leftJoin('contacts', 'purchases.contact_id', '=', 'contacts.id')
    //         ->where('purchase_items.product_sku', $product->sku)
    //         ->get([
    //             'purchase_items.quantity',
    //             'purchase_items.price',
    //             'purchases.created_at',
    //             'purchases.date as doc_date',
    //             'purchases.reference_no',
    //             'contacts.name as contact_name',
    //         ])
    //         ->map(function ($item) {
    //             $dt = Carbon::parse($item->doc_date ?? $item->created_at)->startOfDay();
    //             return [
    //                 'sort_date' => $dt->timestamp,
    //                 'date'      => $dt->format('Y-m-d'),
    //                 'type'      => 'Barang Masuk (PO)',
    //                 'ref'       => $item->reference_no ?? '-',
    //                 'contact'   => $item->contact_name ?? '-',
    //                 'qty_in'    => (int) $item->quantity,
    //                 'qty_out'   => 0,
    //                 'price'     => (float) $item->price,
    //             ];
    //         });

    //     $sales = DB::table('sale_items')
    //         ->leftJoin('sales', 'sale_items.sale_id', '=', 'sales.id')
    //         ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
    //         ->where('sale_items.product_sku', $product->sku)
    //         ->get([
    //             'sale_items.quantity',
    //             'sale_items.price',
    //             'sales.created_at',
    //             'sales.date as doc_date',
    //             'sales.reference_no',
    //             'contacts.name as contact_name',
    //         ])
    //         ->map(function ($item) {
    //             $dt = Carbon::parse($item->doc_date ?? $item->created_at)->startOfDay();
    //             return [
    //                 'sort_date' => $dt->timestamp,
    //                 'date'      => $dt->format('Y-m-d'),
    //                 'type'      => 'Barang Keluar (SO)',
    //                 'ref'       => $item->reference_no ?? '-',
    //                 'contact'   => $item->contact_name ?? '-',
    //                 'qty_in'    => 0,
    //                 'qty_out'   => (int) $item->quantity,
    //                 'price'     => (float) $item->price,
    //             ];
    //         });

    //     $adjustments = DB::table('stock_adjustments')
    //         ->leftJoin('warehouses', 'stock_adjustments.warehouse_id', '=', 'warehouses.id')
    //         ->where('stock_adjustments.product_sku', $product->sku)
    //         ->get([
    //             'stock_adjustments.id',
    //             'stock_adjustments.date',
    //             'stock_adjustments.type',
    //             'stock_adjustments.quantity',
    //             'stock_adjustments.created_at',
    //             'warehouses.name as warehouse_name',
    //         ])
    //         ->map(function ($item) {
    //             $isAdd = $item->type === 'Penambahan';
    //             $dt    = Carbon::parse($item->date ?? $item->created_at)->startOfDay();
    //             return [
    //                 'sort_date' => $dt->timestamp,
    //                 'date'      => $dt->format('Y-m-d'),
    //                 'type'      => 'Stock Opname',
    //                 'ref'       => 'ADJ-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT),
    //                 'contact'   => $item->warehouse_name ?? 'Gudang',
    //                 'qty_in'    => $isAdd ? (int) $item->quantity : 0,
    //                 'qty_out'   => !$isAdd ? (int) $item->quantity : 0,
    //                 'price'     => 0.0,
    //             ];
    //         });

    //     $movements = collect()->merge($purchases)->merge($sales)->merge($adjustments)->sortBy('sort_date')->values();

    //     $runningBalance = 0;
    //     $history        = [];
    //     foreach ($movements as $m) {
    //         $runningBalance += $m['qty_in'] - $m['qty_out'];
    //         $m['balance']    = $runningBalance;
    //         unset($m['sort_date']);
    //         $history[] = $m;
    //     }

    //     $reportTitle = 'KARTU STOK (BIN CARD) - ' . strtoupper($product->name);
    //     Carbon::setLocale('id');
    //     $dateExport = Carbon::now()->translatedFormat('d F Y H:i');

    //     if ($format === 'csv') {
    //         $headers = [
    //             'Content-type'        => 'text/csv',
    //             'Content-Disposition' => "attachment; filename=Kartu_Stok_{$product->sku}.csv",
    //             'Pragma'              => 'no-cache',
    //             'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
    //             'Expires'             => '0',
    //         ];

    //         $callback = function () use ($product, $history, $reportTitle, $dateExport) {
    //             $file = fopen('php://output', 'w');
    //             fputcsv($file, ['PT. BERLIAN MANDIRI PERKASA']);
    //             fputcsv($file, [$reportTitle]);
    //             fputcsv($file, ['SKU: ' . $product->sku, 'Kategori: ' . ($product->category ?? '-')]);
    //             fputcsv($file, ['Diekspor pada: ' . $dateExport]);
    //             fputcsv($file, []);
    //             fputcsv($file, ['Tanggal', 'No. Referensi', 'Keterangan', 'Kontak / Gudang', 'Masuk (Qty)', 'Keluar (Qty)', 'Saldo Sisa', 'Harga Ref (Rp)']);

    //             foreach ($history as $row) {
    //                 fputcsv($file, [
    //                     Carbon::parse($row['date'])->format('d/m/Y'),
    //                     $row['ref'],
    //                     $row['type'],
    //                     $row['contact'],
    //                     $row['qty_in'],
    //                     $row['qty_out'],
    //                     $row['balance'],
    //                     $row['price'],
    //                 ]);
    //             }
    //             fclose($file);
    //         };

    //         return response()->stream($callback, 200, $headers);
    //     }

    //     return response()->json([
    //         'status' => 'success',
    //         'data'   => [
    //             'product'     => $product,
    //             'history'     => $history,
    //             'reportTitle' => $reportTitle,
    //             'dateExport'  => $dateExport,
    //         ],
    //     ]);
    // }

    // GET /api/web/products/{id}/export-ledger
    public function exportLedger(Request $request, int $id)
    {
        $product = Product::findOrFail($id);
        $format  = $request->query('format', 'json');

        $purchases = DB::table('purchase_items')
            ->leftJoin('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->leftJoin('contacts', 'purchases.contact_id', '=', 'contacts.id')
            ->where('purchase_items.product_sku', $product->sku)
            ->select(
                'purchase_items.id as sort_id',
                'purchase_items.quantity',
                'purchase_items.price',
                'purchases.id as doc_id',
                'purchases.date as doc_date',
                'purchases.reference_no',
                'contacts.name as contact_name'
            )
            ->get();

        $sales = DB::table('sale_items')
            ->leftJoin('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('contacts', 'sales.contact_id', '=', 'contacts.id')
            ->where('sale_items.product_sku', $product->sku)
            ->select(
                'sale_items.id as sort_id',
                'sale_items.quantity',
                'sale_items.price',
                'sales.id as doc_id',
                'sales.date as doc_date',
                'sales.reference_no',
                'contacts.name as contact_name'
            )
            ->get();

        $adjustments = DB::table('stock_adjustments')
            ->leftJoin('warehouses', 'stock_adjustments.warehouse_id', '=', 'warehouses.id')
            ->where('stock_adjustments.product_sku', $product->sku)
            ->select(
                'stock_adjustments.id as sort_id',
                'stock_adjustments.date as doc_date',
                'stock_adjustments.type',
                'stock_adjustments.quantity',
                'stock_adjustments.reason',
                'warehouses.name as warehouse_name'
            )
            ->get();

        $rawHistory = [];

        foreach ($purchases as $p) {
            $rawHistory[] = [
                'date'     => $p->doc_date ?: Carbon::now()->toDateString(),
                'order'    => 1,
                'sort_id'  => (int) $p->sort_id,
                'type'     => 'Barang Masuk (PO)',
                'ref'      => $p->reference_no ?: ('PO #' . $p->doc_id),
                'contact'  => $p->contact_name ?: 'Supplier',
                'qty_in'   => (int) $p->quantity,
                'qty_out'  => 0,
                'price'    => (float) $p->price,
            ];
        }

        foreach ($sales as $s) {
            $rawHistory[] = [
                'date'     => $s->doc_date ?: Carbon::now()->toDateString(),
                'order'    => 2,
                'sort_id'  => (int) $s->sort_id,
                'type'     => 'Barang Keluar (SO)',
                'ref'      => $s->reference_no ?: ('SO #' . $s->doc_id),
                'contact'  => $s->contact_name ?: 'Customer',
                'qty_in'   => 0,
                'qty_out'  => (int) $s->quantity,
                'price'    => (float) $s->price,
            ];
        }

        foreach ($adjustments as $a) {
            $isAdd = $a->type === 'Penambahan';
            $wh    = $a->warehouse_name ?: 'Gudang';
            $note  = $a->reason ? "{$wh} - {$a->reason}" : $wh;

            $rawHistory[] = [
                'date'     => $a->doc_date ?: Carbon::now()->toDateString(),
                'order'    => 3,
                'sort_id'  => (int) $a->sort_id,
                'type'     => "Stock Opname ({$a->type})",
                'ref'      => 'ADJ #' . $a->sort_id,
                'contact'  => $note,
                'qty_in'   => $isAdd ? (int) $a->quantity : 0,
                'qty_out'  => $isAdd ? 0 : (int) $a->quantity,
                'price'    => 0,
            ];
        }

        // Urutkan kronologis berdasarkan tanggal -> jenis -> id (tanpa created_at)
        usort($rawHistory, function (array $a, array $b) {
            $dateCmp = strcmp((string) $a['date'], (string) $b['date']);
            if ($dateCmp !== 0) {
                return $dateCmp;
            }
            if ($a['order'] !== $b['order']) {
                return $a['order'] <=> $b['order'];
            }
            return $a['sort_id'] <=> $b['sort_id'];
        });

        // Hitung saldo berjalan
        $runningBalance = 0;
        $history        = [];
        foreach ($rawHistory as $row) {
            $runningBalance += ($row['qty_in'] - $row['qty_out']);
            $history[] = [
                'date'    => $row['date'],
                'type'    => $row['type'],
                'ref'     => $row['ref'],
                'contact' => $row['contact'],
                'qty_in'  => $row['qty_in'],
                'qty_out' => $row['qty_out'],
                'balance' => $runningBalance,
                'price'   => $row['price'],
            ];
        }

        if ($format === 'csv') {
            $headers = [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=Kartu_Stok_{$product->sku}.csv",
                'Pragma'              => 'no-cache',
                'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
                'Expires'             => '0',
            ];

            $callback = function () use ($history) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Tanggal', 'No. Dokumen', 'Jenis Mutasi', 'Keterangan / Relasi', 'Masuk', 'Keluar', 'Saldo Sisa', 'Harga Satuan']);
                foreach ($history as $row) {
                    fputcsv($file, [
                        $row['date'],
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
                'reportTitle' => 'KARTU STOK (BIN CARD)',
                'dateExport'  => Carbon::now()->format('d/m/Y H:i'),
                'history'     => $history,
            ],
        ]);
    }
}
